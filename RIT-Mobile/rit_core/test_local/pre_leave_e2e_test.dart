// REAL Flutter client <-> REAL PHP server (local disposable test container). Not part of the normal test run.
//   flutter test test_local/pre_leave_e2e_test.dart --dart-define=RIT_ORIGIN=http://127.0.0.1:8099 \
//     --dart-define=RIT_TEST_ID=<staff id with the Pre-Leave right> --dart-define=RIT_TEST_SECRET=<its PIN> \
//     --dart-define=RIT_TEST_NONE_ID=<staff id WITHOUT the right> --dart-define=RIT_TEST_NONE_SECRET=<its PIN>
// run_phase_d.py wraps this, checks the database rows it creates and removes them again.
import 'package:flutter_test/flutter_test.dart';
import 'package:rit_core/rit_core.dart';

const origin = String.fromEnvironment('RIT_ORIGIN');
const id = String.fromEnvironment('RIT_TEST_ID');
const pin = String.fromEnvironment('RIT_TEST_SECRET');
const noneId = String.fromEnvironment('RIT_TEST_NONE_ID');
const nonePin = String.fromEnvironment('RIT_TEST_NONE_SECRET');

ApiClient client() => ApiClient(config: AppConfig(role: AppRole.staff, origin: origin), store: MemorySessionStore());

void main() {
  test('options, preview, submit, duplicate, reused token, rejected dates and permission, with the real client', () async {
    expect(origin, isNotEmpty);
    final api = client();
    await api.signIn(id, pin);
    final repo = StaffRepository(api);

    final o = await repo.preLeaveOptions();
    expect(o.kinds.map((k) => k.value), ['Personal', 'OD', 'OFF']);
    expect(o.nonWorkingDates, contains('2026-11-22'));
    expect(o.singleLast.compareTo(o.singleFirst), greaterThan(0));

    // the review is calculated by the server; the app only sent intent
    const intent = PreLeaveIntent(kind: 'Personal', mode: 'multi', fromDate: '2026-11-18', toDate: '2026-11-20', reason: "E2E <test> O'Brien");
    final p = await repo.preLeavePreview(intent);
    expect(p.plan.days.map((d) => d.date), ['2026-11-18', '2026-11-19', '2026-11-20']);
    expect(p.plan.days.every((d) => const {'CL', 'EL', 'OD', 'OFF', 'LOP'}.contains(d.leaveType)), isTrue);
    expect(p.token.length, 48);

    // a token cannot be used for a different request
    await expectLater(repo.preLeaveSubmit(intent.copyWith(toDate: '2026-11-21'), p.token), throwsA(isA<ApiException>().having((e) => e.code, 'code', 'preview_mismatch')));
    // the failed attempt burned it
    await expectLater(repo.preLeaveSubmit(intent, p.token), throwsA(isA<ApiException>().having((e) => e.code, 'code', 'preview_used')));

    final p2 = await repo.preLeavePreview(intent);
    final r = await repo.preLeaveSubmit(intent, p2.token);
    expect(r.receiptId, startsWith('LR'));
    expect(r.statusLabel, 'Pending');
    expect(r.plan.days.map((d) => d.leaveType), p2.plan.days.map((d) => d.leaveType)); // the stored types are the reviewed ones

    // the same days again are a duplicate
    await expectLater(repo.preLeavePreview(intent), throwsA(isA<ApiException>().having((e) => e.code, 'code', 'request_exists')));
    // a reused token after success
    await expectLater(repo.preLeaveSubmit(intent, p2.token), throwsA(isA<ApiException>().having((e) => e.code, 'code', 'preview_used')));

    // the server refuses dates the form should not allow
    await expectLater(repo.preLeavePreview(const PreLeaveIntent(kind: 'Personal', mode: 'single', fromDate: '2026-11-22')), throwsA(isA<ApiException>().having((e) => e.fields.keys, 'fields', contains('from_date'))));
    await expectLater(repo.preLeavePreview(const PreLeaveIntent(kind: 'Personal', mode: 'single', fromDate: '2020-01-01')), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.validation)));
    await expectLater(repo.preLeavePreview(const PreLeaveIntent(kind: 'OD', odType: 'Not a real type', mode: 'single', fromDate: '2026-11-24')), throwsA(isA<ApiException>().having((e) => e.fields.keys, 'fields', contains('od_type'))));

    // half days next to each other work; the controller drives the same calls as the screen
    final c = PreLeaveController(repo);
    await c.loadOptions();
    c.setKind('Personal');
    await c.next();
    c.setFromDate('2026-11-25');
    c.setSession('forenoon');
    await c.next();
    c.setReason('half day');
    await c.next();
    expect(c.step, PreLeaveStep.review);
    expect(c.preview!.plan.days.single.session, 'forenoon');
    await c.next();
    await c.submit();
    expect(c.step, PreLeaveStep.result);
    expect(c.result!.receiptId, startsWith('LR'));

    await api.signOut();

    // staff without the Pre-Leave right
    final other = client();
    await other.signIn(noneId, nonePin);
    final orepo = StaffRepository(other);
    await expectLater(orepo.preLeaveOptions(), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.forbidden)));
    await expectLater(orepo.preLeavePreview(intent), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.forbidden)));
    await other.signOut();

    // a signed-out client is told to sign in
    await expectLater(repo.preLeaveOptions(), throwsA(isA<ApiException>().having((e) => e.isAuthFailure, 'auth', isTrue)));
  });
}
