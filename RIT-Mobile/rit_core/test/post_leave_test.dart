import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'fixtures.dart';
import 'support.dart';
import 'widget_test.dart' show baseServer, pumpApp, openModule;

// ---------------------------------------------------------------- server stand-ins
Map<String, dynamic> entryJson(String id, String type, String from, String to, {String fs = 'FN', String ts = 'AN', String state = 'open', int? requestId}) => {
      'entry_id': id.padRight(32, id),
      'type': type,
      'type_label': {'a': 'Absent', 'la': 'Late', 'pe': 'Permission'}[type],
      'from_date': from,
      'from_session': fs,
      'to_date': to,
      'to_session': ts,
      'label': from == to ? '$from $fs' : '$from to $to',
      'state': state,
      'can_request': state == 'open',
      'request_id': requestId,
    };

final eAbsentOne = entryJson('a', 'a', '2026-11-04', '2026-11-04');
final eAbsentMulti = entryJson('b', 'a', '2026-11-06', '2026-11-09');
final eLate = entryJson('c', 'la', '2026-11-11', '2026-11-11', ts: 'FN');
final eWaiting = entryJson('d', 'pe', '2026-11-12', '2026-11-12', state: 'waiting', requestId: 5);
String idOf(Map<String, dynamic> e) => e['entry_id'] as String;

Map<String, dynamic> optionsJson({List<Map<String, dynamic>>? entries, List<String> od = const ['Official', 'Training']}) => {
      'ok': true,
      'today': '2026-11-17',
      'server_time': '2026-11-17 10:00:00',
      'window': {'days': 45, 'earliest': '2026-10-03'},
      'entries': entries ?? [eAbsentOne, eAbsentMulti, eLate, eWaiting],
      'applications': [
        {'value': 'Unauthorized', 'label': 'Unauthorized'},
        {'value': 'Others', 'label': 'Others'}
      ],
      'kinds': [
        {'value': 'Personal', 'label': 'Personal leave'},
        {'value': 'OD', 'label': 'On duty (OD)'},
        {'value': 'OFF', 'label': 'Off'},
      ],
      'od_types': od,
      'reason_max_length': 500,
    };

Map<String, dynamic> dayJson(String date, String weekday, String session, String type, {String time = '', List<Map<String, String>> classes = const []}) =>
    {'date': date, 'weekday': weekday, 'session': session, 'leave_type': type, 'label': type, 'session_time': time, 'classes': classes};

Map<String, dynamic> planJson(List<Map<String, dynamic>> days, {bool light = false}) => {
      'days': days,
      'taken': light ? {'CL': 0, 'EL': 0, 'OD': 0, 'OFF': 0, 'LOP': 0, 'LATE': 1, 'PERMISSION': 0, 'total': 1} : {'CL': 1, 'EL': 0, 'OD': 0, 'OFF': 0, 'LOP': 1, 'LATE': 0, 'PERMISSION': 0, 'total': 2},
      'available': {'CL': 4, 'EL': 'Unlimited', 'OD': 0, 'OFF': 0},
    };

final absentDays = [
  dayJson('2026-11-06', 'Friday', 'fullday', 'CL', classes: [
    {'subject': 'Anatomy (Le)', 'detail': 'I BDS - Dental', 'from': '08:30 am', 'to': '10:30 am'}
  ]),
  dayJson('2026-11-07', 'Saturday', 'fullday', 'LOP'),
];
final lateDays = [dayJson('2026-11-11', 'Wednesday', 'forenoon', 'la', time: '09:41')];

http.Response preview(List<Map<String, dynamic>> days, {bool light = false, String token = 'p'}) =>
    FakeServer.json({'ok': true, 'request': {}, 'plan': planJson(days, light: light), 'can_submit': true, 'preview_token': token.padRight(48, token), 'expires_in': 600});

class PostLeaveServer {
  PostLeaveServer() : server = baseServer(modules: staffModulesJson(postLeave: true)) {
    server.routes['GET post_leave_options.php'] = (_) {
      optionsCalls++;
      return options();
    };
    server.routes['GET csrf.php'] = (_) => FakeServer.json({'ok': true, 'csrf_token': 'tok${++tokens}'});
    server.routes['POST post_leave_preview.php'] = (r) {
      previewBodies.add(jsonDecode(r.body) as Map<String, dynamic>);
      return previewAnswer?.call(r) ?? preview(absentDays);
    };
    server.routes['POST post_leave_submit.php'] = (r) async {
      submitBodies.add(jsonDecode(r.body) as Map<String, dynamic>);
      if (submitGate != null) await submitGate!.future;
      return submitAnswer?.call(r) ??
          FakeServer.json({
            'ok': true,
            'message': 'Your Post-Leave request has been submitted.',
            'request': {'id': 21, 'receipt_id': 'DR9', 'reference': '10', 'status': 0, 'status_label': 'Pending'},
            'plan': planJson(absentDays),
            'classes_count': 1
          });
    };
  }
  final FakeServer server;
  int tokens = 0;
  int optionsCalls = 0;
  http.Response Function() options = () => FakeServer.json(optionsJson());
  http.Response Function(http.Request)? previewAnswer;
  http.Response Function(http.Request)? submitAnswer;
  Completer<void>? submitGate;
  final List<Map<String, dynamic>> previewBodies = [];
  final List<Map<String, dynamic>> submitBodies = [];
}

ApiClient clientFor(FakeServer s) => ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: MemorySessionStore(), client: s.client, timeout: const Duration(seconds: 2));

http.Response err(int status, String code, String message, {Map<String, String>? fields}) =>
    FakeServer.json({'ok': false, 'error': {'code': code, 'message': message, 'fields': ?fields}}, status);

Future<PostLeaveController> ready(PostLeaveServer ps, {DateTime Function()? clock}) async {
  final c = PostLeaveController(StaffRepository(clientFor(ps.server)), clock: clock);
  await c.loadOptions();
  return c;
}

Future<void> reachReview(PostLeaveController c, {String kind = 'Personal', Map<String, dynamic>? entry, String od = ''}) async {
  c.selectEntry(c.options!.entries.firstWhere((e) => e.id == idOf(entry ?? eAbsentMulti)));
  await c.next();
  c.setApply('Others');
  if (c.entry!.isAbsent) {
    c.setKind(kind);
    if (kind == 'OD') c.setOdType(od);
  }
  await c.next();
  c.setReason('forgot to apply');
  await c.next();
}

void main() {
  group('Post-Leave: models and repository', () {
    test('options parse: entries, applications, kinds, OD types, window, reason limit', () {
      final o = PostLeaveOptions.fromJson(optionsJson());
      expect(o.entries.length, 4);
      expect(o.requestable.map((e) => e.type), ['a', 'a', 'la']);
      expect(o.entries.last.isWaiting, isTrue);
      expect(o.entries.last.canRequest, isFalse);
      expect(o.applications.map((a) => a.value), ['Unauthorized', 'Others']);
      expect(o.kinds.map((a) => a.value), ['Personal', 'OD', 'OFF']);
      expect(o.odTypes, ['Official', 'Training']);
      expect(o.windowDays, 45);
      expect(o.reasonMax, 500);
      expect(o.entries.first.isAbsent, isTrue);
      expect(o.entries[2].isAbsent, isFalse);
    });
    test('an entry without an id is malformed; a non-object is malformed', () {
      expect(() => PostLeaveEntry.fromJson({'type': 'a'}), throwsA(isA<ApiException>()));
      expect(() => PostLeaveOptions.fromJson('x'), throwsA(isA<ApiException>()));
    });
    test('empty entries parse to an empty list', () {
      expect(PostLeaveOptions.fromJson(optionsJson(entries: [])).entries, isEmpty);
    });
    test('the intent JSON holds only entry_id, leave_apply, kind, od_type and reason', () {
      const i = PostLeaveIntent(entryId: 'e', leaveApply: 'Others', kind: 'OD', odType: 'Official', reason: '  r  ');
      final j = i.toJson(isAbsent: true);
      expect(j.keys.toSet(), {'entry_id', 'leave_apply', 'kind', 'od_type', 'reason'});
      expect(j, {'entry_id': 'e', 'leave_apply': 'Others', 'kind': 'OD', 'od_type': 'Official', 'reason': 'r'});
      for (final forbidden in ['staff_id', 'employee_id', 'date', 'from_date', 'to_date', 'session', 'leave_type', 'total', 'status', 'tasks']) {
        expect(j.keys, isNot(contains(forbidden)));
      }
    });
    test('kind and OD type are never sent for a Late/Permission entry or for a non-OD kind', () {
      const i = PostLeaveIntent(entryId: 'e', leaveApply: 'Unauthorized', kind: 'OD', odType: 'Official');
      expect(i.toJson(isAbsent: false)['kind'], '');
      expect(i.toJson(isAbsent: false)['od_type'], '');
      expect(const PostLeaveIntent(entryId: 'e', leaveApply: 'Others', kind: 'Personal', odType: 'Official').toJson(isAbsent: true)['od_type'], '');
    });
    test('preview needs a token and can_submit; result needs a receipt number', () {
      expect(() => PostLeavePreview.fromJson({'ok': true, 'plan': planJson(absentDays), 'can_submit': true, 'preview_token': '', 'expires_in': 1}), throwsA(isA<ApiException>()));
      expect(() => PostLeavePreview.fromJson({'ok': true, 'plan': planJson(absentDays), 'can_submit': false, 'preview_token': 'x', 'expires_in': 1}), throwsA(isA<ApiException>()));
      expect(() => PostLeaveResult.fromJson({'ok': true, 'request': {'receipt_id': ''}, 'plan': planJson(absentDays)}), throwsA(isA<ApiException>()));
      final p = PostLeavePreview.fromJson({'ok': true, 'plan': planJson(absentDays), 'can_submit': true, 'preview_token': 'x' * 48, 'expires_in': 600}, now: DateTime(2026, 1, 1, 10));
      expect(p.expiresAt, DateTime(2026, 1, 1, 10, 10));
      expect(p.isExpired(now: DateTime(2026, 1, 1, 10, 9)), isFalse);
      expect(p.isExpired(now: DateTime(2026, 1, 1, 10, 10)), isTrue);
      expect(p.plan.classCount, 1);
      expect(p.plan.isLeaveBased, isTrue);
    });
    test('plan parsing: server types, Late/Permission plans are not leave based, session text kept', () {
      final plan = PostLeavePlan.fromJson(planJson(lateDays, light: true));
      expect(plan.isLeaveBased, isFalse);
      expect(plan.days.single.chip, 'Late');
      expect(plan.days.single.sessionTime, '09:41');
      expect(plan.days.single.sessionLabel, 'Forenoon');
      expect(plan.taken['LATE'], '1');
      expect(PostLeavePlan.fromJson(planJson(absentDays)).available['EL'], 'Unlimited');
    });
    test('result parses id, receipt, reference, status', () {
      final r = PostLeaveResult.fromJson({'ok': true, 'message': 'm', 'request': {'id': 3, 'receipt_id': 'DR3', 'reference': '4', 'status_label': 'Pending'}, 'plan': planJson(absentDays), 'classes_count': 2});
      expect([r.id, r.receiptId, r.reference, r.statusLabel, r.classesCount], [3, 'DR3', '4', 'Pending', 2]);
    });
  });

  group('Post-Leave: controller', () {
    test('step order; nothing is sent to preview/submit before the review step', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      expect(c.step, PostLeaveStep.entry);
      c.selectEntry(c.options!.entries[1]);
      await c.next();
      expect(c.step, PostLeaveStep.details);
      c.setApply('Others');
      c.setKind('Personal');
      await c.next();
      expect(c.step, PostLeaveStep.reason);
      expect(ps.previewBodies, isEmpty);
      c.setReason('x');
      await c.next();
      expect(c.step, PostLeaveStep.review);
      expect(ps.previewBodies.length, 1);
      expect(ps.submitBodies, isEmpty);
    });

    test('an entry must be chosen; a waiting entry cannot be chosen', () async {
      final c = await ready(PostLeaveServer());
      await c.next();
      expect(c.step, PostLeaveStep.entry);
      expect(c.fieldErrors['entry_id'], isNotNull);
      c.selectEntry(c.options!.entries.last); // waiting
      expect(c.intent.entryId, '');
      await c.next();
      expect(c.step, PostLeaveStep.entry);
    });

    test('Personal: the preview request is intent only, the submit adds the token', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      await reachReview(c, kind: 'Personal');
      expect(ps.previewBodies.single, {'entry_id': idOf(eAbsentMulti), 'leave_apply': 'Others', 'kind': 'Personal', 'od_type': '', 'reason': 'forgot to apply'});
      expect(c.preview!.plan.days.map((d) => d.leaveType), ['CL', 'LOP']);
      await c.next();
      expect(c.step, PostLeaveStep.confirm);
      await c.submit();
      expect(c.step, PostLeaveStep.result);
      expect(c.result!.receiptId, 'DR9');
      expect(ps.submitBodies.single, {...ps.previewBodies.single, 'preview_token': 'p' * 48});
    });

    test('OD needs an OD type and sends it', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      c.selectEntry(c.options!.entries[0]);
      await c.next();
      c.setApply('Unauthorized');
      c.setKind('OD');
      await c.next();
      expect(c.step, PostLeaveStep.details);
      expect(c.fieldErrors['od_type'], isNotNull);
      c.setOdType('Training');
      await c.next();
      c.setReason('');
      await c.next();
      expect(ps.previewBodies.single['kind'], 'OD');
      expect(ps.previewBodies.single['od_type'], 'Training');
      expect(ps.previewBodies.single['leave_apply'], 'Unauthorized');
    });

    test('OFF sends no OD type, and changing from OD to OFF drops the OD type', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      c.selectEntry(c.options!.entries[0]);
      c.setKind('OD');
      c.setOdType('Official');
      c.setKind('OFF');
      expect(c.intent.odType, '');
      await reachReview(c, kind: 'OFF', entry: eAbsentOne);
      expect(ps.previewBodies.single['kind'], 'OFF');
      expect(ps.previewBodies.single['od_type'], '');
    });

    test('Late/Permission: no kind is needed or sent, the server preview is still required', () async {
      final ps = PostLeaveServer()..previewAnswer = (_) => preview(lateDays, light: true);
      final c = await ready(ps);
      c.selectEntry(c.options!.entries[2]);
      await c.next();
      c.setApply('Others');
      await c.next(); // no kind validation for a Late entry
      expect(c.step, PostLeaveStep.reason);
      await c.next();
      expect(c.step, PostLeaveStep.review);
      expect(ps.previewBodies.single['kind'], '');
      expect(ps.previewBodies.single['od_type'], '');
      expect(c.preview!.plan.days.single.leaveType, 'la');
      await c.next();
      await c.submit();
      expect(ps.submitBodies.single['kind'], '');
      expect(ps.submitBodies.single['preview_token'], 'p' * 48);
    });

    test('changing the intent after a review drops the review', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      await reachReview(c);
      expect(c.preview, isNotNull);
      c.setReason('changed');
      expect(c.preview, isNull);
    });

    test('validation errors from the server go back to the right step with the field message', () async {
      final ps = PostLeaveServer()..previewAnswer = (_) => err(422, 'validation_error', 'Choose what the OD is for.', fields: {'od_type': 'Choose what the OD is for.'});
      final c = await ready(ps);
      await reachReview(c);
      expect(c.step, PostLeaveStep.details);
      expect(c.fieldErrors['od_type'], 'Choose what the OD is for.');
      expect(c.preview, isNull);
    });

    test('preview error: a server failure keeps the user on review with an error and a way to retry', () async {
      final ps = PostLeaveServer()..previewAnswer = (_) => http.Response('x', 500);
      final c = await ready(ps);
      await reachReview(c);
      expect(c.step, PostLeaveStep.review);
      expect(c.error!.kind, ApiErrorKind.server);
      expect(c.preview, isNull);
      ps.previewAnswer = null;
      await c.requestReview();
      expect(c.preview, isNotNull);
      expect(c.error, isNull);
    });

    test('network error on preview is reported and retryable', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      ps.server.offline = true;
      await reachReview(c);
      expect(c.error!.isRetryable, isTrue);
      ps.server.offline = false;
      await c.requestReview();
      expect(c.preview, isNotNull);
    });

    test('stale preview (409 preview_stale): the user must review again, the old token is dropped', () async {
      final ps = PostLeaveServer()..submitAnswer = (_) => err(409, 'preview_stale', 'The calculation changed since you reviewed it. Please review it again.');
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      await c.submit();
      expect(c.step, PostLeaveStep.review);
      expect(c.preview, isNull);
      expect(c.message, contains('changed'));
      ps.submitAnswer = null;
      await c.requestReview();
      await c.next();
      await c.submit();
      expect(c.step, PostLeaveStep.result);
      expect(ps.submitBodies.length, 2);
    });

    for (final code in ['preview_expired', 'preview_used', 'preview_invalid', 'preview_mismatch', 'preview_required']) {
      test('server says $code -> back to review with a fresh review needed', () async {
        final ps = PostLeaveServer()..submitAnswer = (_) => err(code == 'preview_required' ? 422 : 409, code, 'x');
        final c = await ready(ps);
        await reachReview(c);
        await c.next();
        await c.submit();
        expect(c.step, PostLeaveStep.review);
        expect(c.preview, isNull);
        expect(c.message, isNotNull);
      });
    }

    test('expired token on the device: submit does not call the server, the user is asked to review again', () async {
      var now = DateTime.now();
      final ps = PostLeaveServer();
      final c = await ready(ps, clock: () => now);
      await reachReview(c);
      await c.next();
      now = now.add(const Duration(minutes: 11));
      await c.submit();
      expect(ps.submitBodies, isEmpty);
      expect(c.step, PostLeaveStep.review);
      expect(c.message, contains('expired'));
    });

    test('duplicate submit guard: two quick submits send one request', () async {
      final ps = PostLeaveServer()..submitGate = Completer<void>();
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      final a = c.submit();
      final b = c.submit();
      await Future<void>.delayed(const Duration(milliseconds: 20));
      expect(c.submitting, isTrue);
      ps.submitGate!.complete();
      await Future.wait([a, b]);
      expect(ps.submitBodies.length, 1);
      expect(c.step, PostLeaveStep.result);
      await c.submit(); // already done: nothing else is sent
      expect(ps.submitBodies.length, 1);
    });

    test('duplicate preview guard and back is blocked while busy', () async {
      final ps = PostLeaveServer();
      final c = await ready(ps);
      c.selectEntry(c.options!.entries[1]);
      c.setApply('Others');
      c.setKind('OFF');
      final a = c.requestReview();
      final b = c.requestReview();
      c.back();
      await Future.wait([a, b]);
      expect(ps.previewBodies.length, 1);
      expect(c.step, PostLeaveStep.review);
    });

    test('request exists (409): back to the list, the list is reloaded', () async {
      final ps = PostLeaveServer()..previewAnswer = (_) => err(409, 'request_exists', 'A request for this entry is already waiting for approval.');
      final c = await ready(ps);
      final before = ps.optionsCalls;
      await reachReview(c);
      expect(c.step, PostLeaveStep.entry);
      expect(c.message, contains('already waiting'));
      expect(ps.optionsCalls, before + 1);
      expect(c.intent.entryId, '');
    });

    test('entry not found (422 on entry_id): back to the list, reloaded', () async {
      final ps = PostLeaveServer()..previewAnswer = (_) => err(422, 'validation_error', 'This entry is not available for a Post-Leave request.', fields: {'entry_id': 'This entry is not available for a Post-Leave request.'});
      final c = await ready(ps);
      await reachReview(c);
      expect(c.step, PostLeaveStep.entry);
      expect(ps.optionsCalls, 2);
    });

    test('404 is reported as a not-found error', () async {
      final ps = PostLeaveServer()..previewAnswer = (_) => err(404, 'not_found', 'x');
      final c = await ready(ps);
      await reachReview(c);
      expect(c.error!.kind, ApiErrorKind.notFound);
    });

    test('session expiry (401) on submit is an authentication failure', () async {
      final ps = PostLeaveServer()..submitAnswer = (_) => err(401, 'unauthenticated', 'x');
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      await c.submit();
      expect(c.error!.isAuthFailure, isTrue);
    });

    test('permission denied: options 403 is a forbidden error; submit 403 is too', () async {
      final ps = PostLeaveServer()..options = () => err(403, 'forbidden', 'You do not have access to this module.');
      final c = PostLeaveController(StaffRepository(clientFor(ps.server)));
      await c.loadOptions();
      expect(c.optionsStatus, LoadStatus.error);
      expect(c.optionsError!.kind, ApiErrorKind.forbidden);
      final ps2 = PostLeaveServer()..submitAnswer = (_) => err(403, 'forbidden', 'x');
      final c2 = await ready(ps2);
      await reachReview(c2);
      await c2.next();
      await c2.submit();
      expect(c2.error!.kind, ApiErrorKind.forbidden);
      expect(c2.preview, isNull);
      expect(c2.errorText, 'You do not have permission to submit a Post-Leave request.');
      // the same 403 on the options/preview keeps the generic wording
      expect(c.optionsError!.userMessage, 'You do not have permission to view this.');
    });

    test('rate limited (429) and busy (503) are reported and a new review is needed', () async {
      final ps = PostLeaveServer()..submitAnswer = (_) => err(429, 'too_many_requests', 'Too many Post-Leave requests in the last hour. Please try again later.');
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      await c.submit();
      expect(c.error!.kind, ApiErrorKind.rateLimited);
      expect(c.preview, isNull);
      final ps2 = PostLeaveServer()..submitAnswer = (_) => err(503, 'busy', 'The system is busy. Please try again in a moment.');
      final c2 = await ready(ps2);
      await reachReview(c2);
      await c2.next();
      await c2.submit();
      expect(c2.error!.kind, ApiErrorKind.serverUnavailable);
      expect(c2.step, PostLeaveStep.review);
    });

    test('empty list and failing options', () async {
      final ps = PostLeaveServer()..options = () => FakeServer.json(optionsJson(entries: []));
      final c = await ready(ps);
      expect(c.options!.entries, isEmpty);
      final ps2 = PostLeaveServer()..options = () => http.Response('x', 503);
      final c2 = PostLeaveController(StaffRepository(clientFor(ps2.server)));
      await c2.loadOptions();
      expect(c2.optionsStatus, LoadStatus.error);
      ps2.options = () => FakeServer.json(optionsJson());
      await c2.loadOptions();
      expect(c2.optionsStatus, LoadStatus.loaded);
    });

    test('back never leaves the result step', () async {
      final c = await ready(PostLeaveServer());
      c.back();
      expect(c.step, PostLeaveStep.entry);
      await reachReview(c);
      await c.next();
      await c.submit();
      c.back();
      expect(c.step, PostLeaveStep.result);
    });
  });

  group('Post-Leave: screens', () {
    Finder byKey(String k) => find.byKey(Key(k));

    Future<void> openNew(WidgetTester t, PostLeaveServer ps) async {
      await pumpApp(t, ps.server);
      await openModule(t, 'post_leave');
      await t.tap(byKey('postleave-new'));
      await t.pumpAndSettle();
    }

    Future<void> chooseEntry(WidgetTester t, Map<String, dynamic> e) async {
      await t.tap(byKey('prl-entry-${idOf(e)}'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
    }

    testWidgets('history screen offers New Post-Leave request; the new flow opens on step 1 with the entries', (t) async {
      final ps = PostLeaveServer();
      await openNew(t, ps);
      expect(find.textContaining('Step 1 of 6'), findsOneWidget);
      expect(byKey('prl-entry-${idOf(eAbsentOne)}'), findsOneWidget);
      expect(find.text('Waiting for approval'), findsOneWidget);
      expect(find.text('Absent'), findsWidgets);
      expect(find.text('Late'), findsOneWidget);
    });

    testWidgets('full Absent / OD flow: entry, type, OD type, reason, server review, confirmation dialog, receipt, history refresh', (t) async {
      final ps = PostLeaveServer();
      var leaveCalls = 0;
      final inner = ps.server.routes['GET staff_leave.php'];
      ps.server.routes['GET staff_leave.php'] = (r) {
        leaveCalls++;
        return inner!(r);
      };
      await openNew(t, ps);
      final before = leaveCalls;
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(byKey('prl-error-entry_id'), findsOneWidget);
      await chooseEntry(t, eAbsentMulti);
      expect(find.textContaining('Step 2 of 6'), findsOneWidget);
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(byKey('prl-error-leave_apply'), findsOneWidget);
      expect(byKey('prl-error-kind'), findsOneWidget);
      await t.tap(byKey('prl-apply-Unauthorized'));
      await t.tap(byKey('prl-kind-OD'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(byKey('prl-error-od_type'), findsOneWidget);
      await t.tap(byKey('prl-od-Official'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 3 of 6'), findsOneWidget);
      await t.enterText(byKey('prl-reason'), 'Forgot to apply');
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      // review: the server decided, nothing to choose
      expect(find.textContaining('Step 4 of 6'), findsOneWidget);
      expect(ps.previewBodies.single, {'entry_id': idOf(eAbsentMulti), 'leave_apply': 'Unauthorized', 'kind': 'OD', 'od_type': 'Official', 'reason': 'Forgot to apply'});
      expect(find.descendant(of: byKey('prl-type-2026-11-06-fullday'), matching: find.text('CL')), findsOneWidget);
      expect(find.descendant(of: byKey('prl-type-2026-11-07-fullday'), matching: find.text('LOP')), findsOneWidget);
      expect(find.textContaining('Anatomy (Le)'), findsOneWidget);
      expect(byKey('prl-total'), findsOneWidget);
      expect(find.byType(DropdownButton<String>), findsNothing);
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(find.text('You are about to submit this Post-Leave request.'), findsOneWidget);
      expect(find.text('OD · Official'), findsOneWidget);
      // the dialog: cancel keeps everything, nothing sent
      await t.tap(byKey('prl-submit'));
      await t.pumpAndSettle();
      expect(byKey('prl-dialog'), findsOneWidget);
      await t.tap(byKey('prl-dialog-no'));
      await t.pumpAndSettle();
      expect(ps.submitBodies, isEmpty);
      expect(find.textContaining('Step 5 of 6'), findsOneWidget);
      await t.tap(byKey('prl-submit'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-dialog-yes'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 6 of 6'), findsOneWidget);
      expect(find.text('DR9'), findsOneWidget);
      expect(find.text('10'), findsOneWidget);
      expect(find.text('Pending'), findsOneWidget);
      expect(ps.submitBodies.single['preview_token'], 'p' * 48);
      expect(ps.submitBodies.single.keys.toSet(), {'entry_id', 'leave_apply', 'kind', 'od_type', 'reason', 'preview_token'});
      await t.tap(byKey('prl-done'));
      await t.pumpAndSettle();
      expect(byKey('prl-receipt'), findsNothing);
      expect(find.text('Post-Leave requests'), findsWidgets);
      expect(leaveCalls, greaterThan(before)); // the history was reloaded
    });

    testWidgets('Late entry: no leave kind is offered, the server result (Late) is shown before confirmation', (t) async {
      final ps = PostLeaveServer()..previewAnswer = (_) => preview(lateDays, light: true);
      await openNew(t, ps);
      await chooseEntry(t, eLate);
      expect(byKey('prl-kind-Personal'), findsNothing);
      expect(byKey('prl-no-kind'), findsOneWidget);
      await t.tap(byKey('prl-apply-Others'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 4 of 6'), findsOneWidget);
      expect(find.descendant(of: byKey('prl-type-2026-11-11-forenoon'), matching: find.text('Late')), findsOneWidget);
      expect(find.text('09:41'), findsOneWidget);
      expect(find.textContaining('Total 1 session'), findsOneWidget);
      expect(find.text('CL'), findsNothing);
    });

    testWidgets('empty state when nothing needs regularising', (t) async {
      final ps = PostLeaveServer()..options = () => FakeServer.json(optionsJson(entries: []));
      await openNew(t, ps);
      expect(byKey('prl-empty'), findsOneWidget);
      expect(byKey('prl-next'), findsNothing);
    });

    testWidgets('options error shows a retry and then the list', (t) async {
      var fail = true;
      final ps = PostLeaveServer();
      ps.options = () => fail ? http.Response('x', 503) : FakeServer.json(optionsJson());
      await openNew(t, ps);
      expect(find.text('Try again'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(byKey('prl-entry-${idOf(eAbsentOne)}'), findsOneWidget);
    });

    testWidgets('permission denied (403) on the options', (t) async {
      final ps = PostLeaveServer()..options = () => err(403, 'forbidden', 'You do not have access to this module.');
      await openNew(t, ps);
      expect(find.textContaining('do not have permission'), findsOneWidget);
    });

    testWidgets('session expiry (401) sends the user to sign in', (t) async {
      final ps = PostLeaveServer()..options = () => err(401, 'unauthenticated', 'Sign in required.');
      await openNew(t, ps);
      expect(find.textContaining('session has expired'), findsWidgets);
      expect(find.byKey(const Key('login-submit')), findsOneWidget);
    });

    testWidgets('stale preview on submit: message shown, the user reviews again and submits', (t) async {
      final ps = PostLeaveServer()..submitAnswer = (_) => err(409, 'preview_stale', 'changed');
      await openNew(t, ps);
      await chooseEntry(t, eAbsentOne);
      await t.tap(byKey('prl-apply-Others'));
      await t.tap(byKey('prl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-submit'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-dialog-yes'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 4 of 6'), findsOneWidget);
      expect(byKey('prl-message'), findsOneWidget);
      expect(find.textContaining('changed since you reviewed'), findsOneWidget);
      expect(byKey('prl-review-again'), findsOneWidget);
      ps.submitAnswer = null;
      await t.tap(byKey('prl-review-again'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-submit'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-dialog-yes'));
      await t.pumpAndSettle();
      expect(byKey('prl-receipt'), findsOneWidget);
    });

    testWidgets('double tap on Submit while the request is running sends one request and shows progress', (t) async {
      final ps = PostLeaveServer()..submitGate = Completer<void>();
      await openNew(t, ps);
      await chooseEntry(t, eAbsentOne);
      await t.tap(byKey('prl-apply-Others'));
      await t.tap(byKey('prl-kind-OFF'));
      await t.pump();
      for (var i = 0; i < 3; i++) {
        await t.tap(byKey('prl-next'));
        await t.pumpAndSettle();
      }
      await t.tap(byKey('prl-submit'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-dialog-yes'));
      await t.pump();
      await t.pump(const Duration(milliseconds: 50));
      expect(byKey('prl-submitting'), findsOneWidget);
      expect(t.widget<FilledButton>(byKey('prl-submit')).onPressed, isNull);
      expect(t.widget<OutlinedButton>(byKey('prl-back')).onPressed, isNull);
      ps.submitGate!.complete();
      await t.pumpAndSettle();
      expect(ps.submitBodies.length, 1);
      expect(byKey('prl-receipt'), findsOneWidget);
    });

    testWidgets('a failed preview is never retried automatically: one request, even after a minute and an app resume', (t) async {
      final ps = PostLeaveServer()..previewAnswer = (_) => http.Response('x', 503);
      await openNew(t, ps);
      await chooseEntry(t, eAbsentOne);
      await t.tap(byKey('prl-apply-Others'));
      await t.tap(byKey('prl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(byKey('prl-error'), findsOneWidget);
      expect(ps.previewBodies.length, 1);
      await t.pump(const Duration(minutes: 1));
      for (final st in [AppLifecycleState.inactive, AppLifecycleState.hidden, AppLifecycleState.paused, AppLifecycleState.hidden, AppLifecycleState.inactive, AppLifecycleState.resumed]) {
        t.binding.handleAppLifecycleStateChanged(st);
      }
      await t.pump(const Duration(minutes: 1));
      expect(ps.previewBodies.length, 1);
      expect(byKey('prl-review-again'), findsOneWidget);
      ps.previewAnswer = null;
      await t.tap(byKey('prl-review-again'));
      await t.pumpAndSettle();
      expect(ps.previewBodies.length, 2); // only the explicit tap sends another
    });

    testWidgets('request exists on preview: message, list reloaded', (t) async {
      final ps = PostLeaveServer()..previewAnswer = (_) => err(409, 'request_exists', 'A request for this entry is already waiting for approval.');
      await openNew(t, ps);
      await chooseEntry(t, eAbsentOne);
      await t.tap(byKey('prl-apply-Others'));
      await t.tap(byKey('prl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('prl-next'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 1 of 6'), findsOneWidget);
      expect(find.textContaining('already waiting'), findsOneWidget);
    });

    for (final w in [320.0, 360.0, 412.0]) {
      testWidgets('no overflow at ${w.toInt()} dp on the entry and review screens', (t) async {
        final ps = PostLeaveServer()..previewAnswer = (_) => preview(absentDays);
        await pumpApp(t, ps.server, size: Size(w, 640));
        await openModule(t, 'post_leave');
        await t.tap(byKey('postleave-new'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        await t.tap(byKey('prl-entry-${idOf(eAbsentMulti)}'));
        await t.pump();
        await t.tap(byKey('prl-next'));
        await t.pumpAndSettle();
        await t.tap(byKey('prl-apply-Others'));
        await t.tap(byKey('prl-kind-Personal'));
        await t.pump();
        await t.tap(byKey('prl-next'));
        await t.pumpAndSettle();
        await t.tap(byKey('prl-next'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
      });
    }
  });
}
