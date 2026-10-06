import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'support.dart';
import 'widget_test.dart' show baseServer, pumpApp, openModule, tab, reveal;

// ---------------------------------------------------------------- server stand-ins
Map<String, dynamic> optionsJson({bool forenoonBlocked = false, List<String> od = const ['Others']}) => {
      'ok': true,
      'today': '2026-11-17',
      'kinds': [
        {'value': 'Personal', 'label': 'Personal leave'},
        {'value': 'OD', 'label': 'On duty (OD)'},
        {'value': 'OFF', 'label': 'Off'},
      ],
      'od_types': od,
      'modes': [
        {'value': 'single', 'label': 'One day (full or half)'},
        {'value': 'multi', 'label': 'More than one day'},
      ],
      'sessions': [
        {'value': 'fullday', 'label': 'Full day'},
        {'value': 'forenoon', 'label': 'Forenoon'},
        {'value': 'afternoon', 'label': 'Afternoon'},
      ],
      'window': {'single_first': '2026-11-17', 'single_last': '2027-11-17', 'multi_first': '2026-11-18', 'multi_last_start': '2027-11-16', 'multi_last_end': '2027-11-17'},
      'non_working_dates': ['2026-11-22', '2026-11-29'],
      'forenoon_not_available_today': forenoonBlocked,
      'reason_max_length': 500,
    };

Map<String, dynamic> dayJson(String date, String weekday, String session, String type, {List<Map<String, String>> classes = const []}) =>
    {'date': date, 'weekday': weekday, 'session': session, 'leave_type': type, 'label': type, 'classes': classes};

Map<String, dynamic> planJson(List<Map<String, dynamic>> days) => {
      'days': days,
      'taken': {'CL': 2, 'EL': 0, 'OD': 0, 'OFF': 0, 'LOP': 1, 'total': 3},
      'available': {'CL': 9, 'EL': 'Unlimited', 'OD': 0, 'OFF': 0},
    };

final threeDays = [
  dayJson('2026-11-18', 'Wednesday', 'fullday', 'LOP'),
  dayJson('2026-11-19', 'Thursday', 'fullday', 'CL', classes: [
    {'subject': 'Anotomy (Le)', 'detail': 'I BDS - Dental', 'from': '08:30 am', 'to': '10:30 am'}
  ]),
  dayJson('2026-11-20', 'Friday', 'fullday', 'CL'),
];

class PreLeaveServer {
  PreLeaveServer({List<Map<String, dynamic>>? days}) : server = baseServer() {
    server.routes['GET pre_leave_options.php'] = (_) => options();
    server.routes['GET csrf.php'] = (_) => FakeServer.json({'ok': true, 'csrf_token': 'tok${++tokens}'});
    server.routes['POST pre_leave_preview.php'] = (r) {
      previewBodies.add(jsonDecode(r.body) as Map<String, dynamic>);
      return previewAnswer?.call(r) ??
          FakeServer.json({'ok': true, 'request': {}, 'plan': planJson(days ?? threeDays), 'can_submit': true, 'preview_token': 'a' * 48, 'expires_in': 600});
    };
    server.routes['POST pre_leave_submit.php'] = (r) {
      final b = jsonDecode(r.body) as Map<String, dynamic>;
      submitBodies.add(b);
      return submitAnswer?.call(r) ??
          FakeServer.json({
            'ok': true,
            'message': 'Your Pre-Leave request has been submitted.',
            'request': {'id': 11, 'receipt_id': 'LR7', 'reference': '8', 'status': 0, 'status_label': 'Pending'},
            'plan': planJson(days ?? threeDays),
            'classes_count': 1
          });
    };
  }
  final FakeServer server;
  int tokens = 0;
  http.Response Function() options = () => FakeServer.json(optionsJson());
  http.Response Function(http.Request)? previewAnswer;
  http.Response Function(http.Request)? submitAnswer;
  final List<Map<String, dynamic>> previewBodies = [];
  final List<Map<String, dynamic>> submitBodies = [];
}

ApiClient clientFor(FakeServer s) => ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: MemorySessionStore(), client: s.client, timeout: const Duration(seconds: 2));

http.Response err(int status, String code, String message, {Map<String, String>? fields}) =>
    FakeServer.json({'ok': false, 'error': {'code': code, 'message': message, 'fields': ?fields}}, status);

Future<PreLeaveController> ready(PreLeaveServer ps, {DateTime Function()? clock}) async {
  final c = PreLeaveController(StaffRepository(clientFor(ps.server)), clock: clock);
  await c.loadOptions();
  return c;
}

Future<void> reachReview(PreLeaveController c) async {
  c.setKind('Personal');
  await c.next();
  c.setMode('multi');
  c.setFromDate('2026-11-18');
  c.setToDate('2026-11-20');
  await c.next();
  c.setReason('family function');
  await c.next();
}

void main() {
  group('Pre-Leave: models and repository', () {
    test('options parse', () {
      final o = PreLeaveOptions.fromJson(optionsJson());
      expect(o.kinds.map((k) => k.value), ['Personal', 'OD', 'OFF']);
      expect(o.odTypes, ['Others']);
      expect(o.nonWorkingDates, contains('2026-11-22'));
      expect(o.reasonMax, 500);
    });
    test('the intent JSON has no per-date leave type and drops fields that do not apply', () {
      const single = PreLeaveIntent(kind: 'Personal', mode: 'single', fromDate: '2026-11-18', session: 'forenoon', reason: 'r', odType: 'Others', toDate: '2026-11-30');
      expect(single.toJson(), {'kind': 'Personal', 'od_type': '', 'mode': 'single', 'from_date': '2026-11-18', 'to_date': '', 'session': 'forenoon', 'reason': 'r'});
      const multi = PreLeaveIntent(kind: 'OD', odType: 'Others', mode: 'multi', fromDate: '2026-11-18', toDate: '2026-11-20', session: 'forenoon');
      expect(multi.toJson()['session'], '');
      expect(multi.toJson().keys, isNot(contains('leave_type')));
    });
    test('preview needs a token and can_submit; result needs a receipt number', () {
      expect(() => PreLeavePreview.fromJson({'ok': true, 'plan': planJson(threeDays), 'can_submit': true, 'preview_token': '', 'expires_in': 1}), throwsA(isA<ApiException>()));
      expect(() => PreLeaveResult.fromJson({'ok': true, 'request': {'receipt_id': ''}, 'plan': planJson(threeDays)}), throwsA(isA<ApiException>()));
      final p = PreLeavePreview.fromJson({'ok': true, 'plan': planJson(threeDays), 'can_submit': true, 'preview_token': 'x' * 48, 'expires_in': 600}, now: DateTime(2026, 1, 1, 10));
      expect(p.expiresAt, DateTime(2026, 1, 1, 10, 10));
      expect(p.isExpired(now: DateTime(2026, 1, 1, 10, 9)), isFalse);
      expect(p.isExpired(now: DateTime(2026, 1, 1, 10, 10)), isTrue);
      expect(p.plan.classCount, 1);
    });
  });

  group('Pre-Leave: controller', () {
    test('step order, nothing is sent before the review step, and the review request holds intent only', () async {
      final ps = PreLeaveServer();
      final c = await ready(ps);
      expect(c.step, PreLeaveStep.type);
      c.setKind('Personal');
      await c.next();
      expect(c.step, PreLeaveStep.when);
      c.setMode('multi');
      c.setFromDate('2026-11-18');
      c.setToDate('2026-11-20');
      await c.next();
      expect(c.step, PreLeaveStep.reason);
      expect(ps.server.requests.where((r) => r.url.path.contains('pre_leave_preview')), isEmpty);
      c.setReason('family function');
      await c.next();
      expect(c.step, PreLeaveStep.review);
      expect(c.preview, isNotNull);
      expect(ps.previewBodies.single, {'kind': 'Personal', 'od_type': '', 'mode': 'multi', 'from_date': '2026-11-18', 'to_date': '2026-11-20', 'session': '', 'reason': 'family function'});
      expect(c.preview!.plan.days.map((d) => d.leaveType), ['LOP', 'CL', 'CL']); // decided by the server
    });

    test('each step blocks obvious mistakes without calling the server', () async {
      final ps = PreLeaveServer();
      final c = await ready(ps);
      await c.next();
      expect(c.fieldErrors.keys, contains('kind'));
      c.setKind('OD');
      await c.next();
      expect(c.fieldErrors.keys, contains('od_type'));
      c.setOdType('Others');
      await c.next();
      expect(c.step, PreLeaveStep.when);
      await c.next();
      expect(c.fieldErrors.keys, contains('from_date'));
      c.setMode('multi');
      c.setFromDate('2026-11-18');
      await c.next();
      expect(c.fieldErrors.keys, contains('to_date'));
      c.setToDate('2026-11-19');
      await c.next();
      c.setReason('x' * 501);
      await c.next();
      expect(c.fieldErrors.keys, contains('reason'));
      expect(ps.server.requests.where((r) => r.url.path.contains('pre_leave_')).length, 1); // only the options call
    });

    test('changing anything after the review drops the review; a new one is needed', () async {
      final ps = PreLeaveServer();
      final c = await ready(ps);
      await reachReview(c);
      expect(c.preview, isNotNull);
      c.setReason('another reason');
      expect(c.preview, isNull);
      await c.requestReview();
      expect(ps.previewBodies.length, 2);
    });

    test('changing the mode clears dates and session; an earlier end date is cleared when the start moves past it', () async {
      final c = await ready(PreLeaveServer());
      c.setMode('multi');
      c.setFromDate('2026-11-18');
      c.setToDate('2026-11-20');
      c.setFromDate('2026-11-25');
      expect(c.intent.toDate, '');
      c.setMode('single');
      expect(c.intent.fromDate, '');
      expect(c.intent.session, 'fullday');
    });

    test('forenoon is reset to full day when today is chosen and the server says forenoon is closed', () async {
      final ps = PreLeaveServer()..options = () => FakeServer.json(optionsJson(forenoonBlocked: true));
      final c = await ready(ps);
      c.setSession('forenoon');
      c.setFromDate('2026-11-17');
      expect(c.intent.session, 'fullday');
    });

    test('submit sends the intent plus the preview token, never a per-date leave type, and ends on the result step', () async {
      final ps = PreLeaveServer();
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      expect(c.step, PreLeaveStep.confirm);
      await c.submit();
      expect(c.step, PreLeaveStep.result);
      expect(c.result!.receiptId, 'LR7');
      expect(c.result!.statusLabel, 'Pending');
      final b = ps.submitBodies.single;
      expect(b['preview_token'], 'a' * 48);
      expect(b.keys.toSet(), {'kind', 'od_type', 'mode', 'from_date', 'to_date', 'session', 'reason', 'preview_token'});
      expect(c.preview, isNull);
    });

    test('a second tap while submitting is ignored (exactly one POST)', () async {
      final ps = PreLeaveServer();
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      final first = c.submit();
      final second = c.submit();
      await Future.wait([first, second]);
      expect(ps.submitBodies.length, 1);
      expect(c.step, PreLeaveStep.result);
    });

    test('an expired review is refused locally and nothing is sent', () async {
      var now = DateTime(2026, 11, 17, 10);
      final ps = PreLeaveServer();
      final c = await ready(ps, clock: () => now);
      c.setKind('Personal');
      await c.next();
      c.setFromDate('2026-11-18');
      await c.next();
      await c.next();
      expect(c.preview, isNotNull);
      now = now.add(const Duration(minutes: 11));
      await c.next();
      expect(c.step, PreLeaveStep.review);
      expect(c.message, contains('expired'));
      expect(c.preview, isNull);
      await c.submit();
      expect(ps.submitBodies, isEmpty);
    });

    test('preview rejected by the server: field errors send the user back to the right step', () async {
      final ps = PreLeaveServer()..previewAnswer = (_) => err(422, 'validation_error', 'The selected date is not a working day.', fields: {'from_date': 'The selected date is not a working day.'});
      final c = await ready(ps);
      c.setKind('Personal');
      await c.next();
      c.setFromDate('2026-11-22');
      await c.next();
      await c.next();
      expect(c.step, PreLeaveStep.when);
      expect(c.fieldErrors['from_date'], contains('working day'));
      expect(c.message, contains('working day'));
    });

    test('an existing request is reported on the date step', () async {
      final ps = PreLeaveServer()..previewAnswer = (_) => err(409, 'request_exists', 'Leave request exist on 2026-11-18');
      final c = await ready(ps);
      c.setKind('Personal');
      await c.next();
      c.setFromDate('2026-11-18');
      await c.next();
      await c.next();
      expect(c.step, PreLeaveStep.when);
      expect(c.message, 'Leave request exist on 2026-11-18');
    });

    for (final code in ['preview_expired', 'preview_used', 'preview_invalid', 'preview_mismatch', 'preview_stale']) {
      test('submit answered $code: back to the review step, review dropped (the token is burned)', () async {
        final ps = PreLeaveServer()..submitAnswer = (_) => err(409, code, 'x');
        final c = await ready(ps);
        await reachReview(c);
        await c.next();
        await c.submit();
        expect(c.step, PreLeaveStep.review);
        expect(c.preview, isNull);
        expect(c.message, isNotEmpty);
        expect(c.result, isNull);
      });
    }

    test('submit failures: rate limit, busy, server error and network keep the user safe and require a new review', () async {
      for (final answer in <http.Response Function(http.Request)>[
        (_) => err(429, 'too_many_requests', 'Too many leave requests in the last hour. Please try again later.'),
        (_) => err(503, 'busy', 'The system is busy.'),
        (_) => http.Response('boom', 500),
      ]) {
        final ps = PreLeaveServer()..submitAnswer = answer;
        final c = await ready(ps);
        await reachReview(c);
        await c.next();
        await c.submit();
        expect(c.error, isNotNull);
        expect(c.preview, isNull);
        expect(c.result, isNull);
      }
      final ps = PreLeaveServer();
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      ps.server.offline = true;
      await c.submit();
      expect(c.error!.kind, ApiErrorKind.network);
      expect(c.preview, isNull);
    });

    test('too many requests shows the server message', () async {
      final ps = PreLeaveServer()..submitAnswer = (_) => err(429, 'too_many_requests', 'Too many leave requests in the last hour. Please try again later.');
      final c = await ready(ps);
      await reachReview(c);
      await c.next();
      await c.submit();
      expect(c.error!.userMessage, contains('last hour'));
    });

    test('session expiry (401) is reported to the app', () async {
      final ps = PreLeaveServer()..submitAnswer = (_) => err(401, 'unauthenticated', 'Sign in required.');
      final api = clientFor(ps.server);
      var expired = false;
      api.onSessionExpired = () => expired = true;
      final c = PreLeaveController(StaffRepository(api));
      await c.loadOptions();
      await reachReview(c);
      await c.next();
      await c.submit();
      expect(expired, isTrue);
    });

    test('options failure is kept for a retry; access denied is a forbidden error', () async {
      final ps = PreLeaveServer()..options = () => err(403, 'forbidden', 'You do not have access to this module.');
      final c = PreLeaveController(StaffRepository(clientFor(ps.server)));
      await c.loadOptions();
      expect(c.optionsStatus, LoadStatus.error);
      expect(c.optionsError!.kind, ApiErrorKind.forbidden);
      ps.options = () => FakeServer.json(optionsJson());
      await c.loadOptions();
      expect(c.optionsStatus, LoadStatus.loaded);
    });

    test('back never leaves the result step and never works while busy', () async {
      final c = await ready(PreLeaveServer());
      c.back();
      expect(c.step, PreLeaveStep.type);
      await reachReview(c);
      await c.next();
      await c.submit();
      c.back();
      expect(c.step, PreLeaveStep.result);
    });
  });

  group('Pre-Leave: screen', () {
    Finder byKey(String k) => find.byKey(Key(k));

    // the picker the user sees: choose the day number in the open calendar
    Future<void> chooseDay(WidgetTester t, String fieldKey, String day) async {
      await reveal(t, byKey(fieldKey));
      await t.tap(byKey(fieldKey));
      await t.pumpAndSettle();
      await t.tap(find.text(day).last);
      await t.pump();
      await t.tap(find.text('OK'));
      await t.pumpAndSettle();
    }

    PreLeaveServer pls() => PreLeaveServer();

    testWidgets('reachable from Modules and from the Leave screen', (t) async {
      final ps = pls();
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      expect(byKey('pl-step-title'), findsOneWidget);
      expect(find.textContaining('Step 1 of 6'), findsOneWidget);
      await t.pageBack();
      await t.pumpAndSettle();
      await tab(t, 'Modules');
      await t.tap(byKey('module-leave'));
      await t.pumpAndSettle();
      expect(byKey('leave-new-prelave'), findsOneWidget);
      await t.tap(byKey('leave-new-prelave'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 1 of 6'), findsOneWidget);
    });

    testWidgets('full single-day flow with the real calendar: type, when, reason, server review, confirm, result', (t) async {
      final ps = pls();
      ps.previewAnswer = (r) => FakeServer.json({'ok': true, 'request': {}, 'plan': planJson([dayJson('2026-11-18', 'Wednesday', 'forenoon', 'CL', classes: [{'subject': 'Anotomy (Le)', 'detail': 'I BDS - Dental', 'from': '08:30 am', 'to': '10:30 am'}])]), 'can_submit': true, 'preview_token': 'b' * 48, 'expires_in': 600});
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      // step 1: next is refused until a type is chosen
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      expect(byKey('pl-error-kind'), findsOneWidget);
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      // step 2
      expect(find.textContaining('Step 2 of 6'), findsOneWidget);
      await chooseDay(t, 'pl-from', '18');
      expect(find.textContaining('18 Nov 2026'), findsWidgets);
      await t.tap(byKey('pl-session-forenoon'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      // step 3
      expect(find.textContaining('Step 3 of 6'), findsOneWidget);
      await t.enterText(byKey('pl-reason'), 'Family function');
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      // step 4: the server's decision is displayed, not chosen
      expect(find.textContaining('Step 4 of 6'), findsOneWidget);
      expect(ps.previewBodies.single['reason'], 'Family function');
      expect(ps.previewBodies.single['session'], 'forenoon');
      expect(byKey('pl-day-2026-11-18'), findsOneWidget);
      expect(find.descendant(of: byKey('pl-day-2026-11-18'), matching: find.text('CL')), findsOneWidget);
      expect(find.text('Forenoon'), findsWidgets);
      expect(find.textContaining('Anotomy (Le)'), findsOneWidget);
      expect(find.byType(DropdownButton<String>), findsNothing);
      expect(find.byType(RadioListTile<String>), findsNothing);
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      // step 5
      expect(find.text('You are about to submit this Pre-Leave Request.'), findsOneWidget);
      expect(find.text('Family function'), findsOneWidget);
      await t.tap(byKey('pl-submit'));
      await t.pumpAndSettle();
      // step 6
      expect(find.textContaining('Step 6 of 6'), findsOneWidget);
      expect(byKey('pl-receipt'), findsOneWidget);
      expect(find.text('LR7'), findsOneWidget);
      expect(find.text('Pending'), findsOneWidget);
      expect(ps.submitBodies.single['preview_token'], 'b' * 48);
      expect(ps.submitBodies.single.keys, isNot(contains('leave_type')));
      await t.tap(byKey('pl-done'));
      await t.pumpAndSettle();
      expect(byKey('pl-receipt'), findsNothing);
    });

    testWidgets('multi-day: the server decision for each date (LOP, CL, CL) and the totals are shown', (t) async {
      final ps = pls();
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-mode-multi'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '18');
      await chooseDay(t, 'pl-to', '20');
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      expect(ps.previewBodies.single['mode'], 'multi');
      expect(ps.previewBodies.single['to_date'], '2026-11-20');
      for (final e in {'2026-11-18': 'LOP', '2026-11-19': 'CL', '2026-11-20': 'CL'}.entries) {
        expect(find.descendant(of: byKey('pl-day-${e.key}'), matching: find.text(e.value)), findsOneWidget, reason: e.key);
      }
      expect(find.textContaining('Loss of pay'), findsOneWidget);
      expect(byKey('pl-total'), findsOneWidget);
      expect(find.textContaining('decided by the HRMS'), findsOneWidget);
    });

    testWidgets('OD asks what the OD is for; non-working days cannot be picked; "To" waits for "From"', (t) async {
      final ps = pls();
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-OD'));
      await t.pump();
      expect(byKey('pl-od-Others'), findsOneWidget);
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      expect(byKey('pl-error-od_type'), findsOneWidget);
      await t.tap(byKey('pl-od-Others'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-mode-multi'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-to'));
      await t.pumpAndSettle();
      expect(find.byType(DatePickerDialog), findsNothing); // disabled until a start date exists
      await reveal(t, byKey('pl-from'));
      await t.tap(byKey('pl-from'));
      await t.pumpAndSettle();
      await t.tap(find.text('22'));   // Sunday: not selectable
      await t.pump();
      await t.tap(find.text('OK'));
      await t.pumpAndSettle();
      expect(find.textContaining('22 Nov 2026'), findsNothing);
    });

    testWidgets('forenoon is disabled for today when the server says the morning has started', (t) async {
      final ps = pls()..options = () => FakeServer.json(optionsJson(forenoonBlocked: true));
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '17');
      expect(find.text('Forenoon is not available for today.'), findsOneWidget);
      final chip = t.widget<ChoiceChip>(byKey('pl-session-forenoon'));
      expect(chip.onSelected, isNull);
    });

    testWidgets('server says a request already exists: the user lands back on the date step with the message', (t) async {
      final ps = pls()..previewAnswer = (_) => err(409, 'request_exists', 'Leave request exist on 2026-11-18');
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '18');
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 2 of 6'), findsOneWidget);
      expect(find.text('Leave request exist on 2026-11-18'), findsOneWidget);
    });

    testWidgets('submit refused because the calculation changed: message, back on review with "Review again", then it works', (t) async {
      var attempt = 0;
      final ps = pls()
        ..submitAnswer = (r) {
          attempt++;
          return attempt == 1
              ? err(409, 'preview_stale', 'changed')
              : FakeServer.json({'ok': true, 'message': 'Your Pre-Leave request has been submitted.', 'request': {'id': 12, 'receipt_id': 'LR8', 'reference': '9', 'status': 0, 'status_label': 'Pending'}, 'plan': planJson(threeDays), 'classes_count': 0});
        };
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '18');
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-submit'));
      await t.pumpAndSettle();
      expect(find.textContaining('changed since you reviewed'), findsOneWidget);
      expect(byKey('pl-review-again'), findsOneWidget);
      await t.tap(byKey('pl-review-again'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-submit'));
      await t.pumpAndSettle();
      expect(find.text('LR8'), findsOneWidget);
      expect(ps.previewBodies.length, 2);
    });

    testWidgets('double tap on Submit sends one request', (t) async {
      final ps = pls();
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '18');
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-submit'));
      await t.tap(byKey('pl-submit'), warnIfMissed: false);
      await t.pumpAndSettle();
      expect(ps.submitBodies.length, 1);
    });

    testWidgets('network failure on submit shows an error and keeps the user on the review step', (t) async {
      final ps = pls();
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '18');
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      ps.server.offline = true;
      await t.tap(byKey('pl-submit'));
      await t.pumpAndSettle();
      expect(byKey('pl-error'), findsOneWidget);
      expect(find.textContaining('No internet connection'), findsOneWidget);
      expect(byKey('pl-review-again'), findsOneWidget);
    });

    testWidgets('options failure: error with retry; no permission: access denied without retry', (t) async {
      var fail = true;
      final ps = pls()..options = () => fail ? http.Response('x', 500) : FakeServer.json(optionsJson());
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      expect(find.text('Something went wrong'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(byKey('pl-kind-Personal'), findsOneWidget);
      final denied = pls()..options = () => err(403, 'forbidden', 'x');
      await pumpApp(t, denied.server);
      await openModule(t, 'pre_leave');
      expect(find.text('Access denied'), findsOneWidget);
      expect(find.text('Try again'), findsNothing);
    });

    testWidgets('the system back button steps back through the form before it leaves it', (t) async {
      final ps = pls();
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      expect(find.textContaining('Step 2 of 6'), findsOneWidget);
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      expect(find.textContaining('Step 1 of 6'), findsOneWidget);
      expect(byKey('pl-kind-Personal'), findsOneWidget); // still in the form
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      expect(byKey('pl-kind-Personal'), findsNothing);   // left the form
    });

    testWidgets('session expiry while submitting returns to the sign-in screen', (t) async {
      late PreLeaveServer ps;
      ps = pls()
        ..submitAnswer = (r) {
          ps.server.signedIn = false;
          return err(401, 'unauthenticated', 'Sign in required.');
        };
      await pumpApp(t, ps.server);
      await openModule(t, 'pre_leave');
      await t.tap(byKey('pl-kind-Personal'));
      await t.pump();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await chooseDay(t, 'pl-from', '18');
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-next'));
      await t.pumpAndSettle();
      await t.tap(byKey('pl-submit'));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('login-secret')), findsOneWidget);
    });

    for (final w in [320.0, 360.0, 412.0]) {
      testWidgets('no overflow at ${w.toInt()} dp on every step', (t) async {
        final ps = pls();
        await pumpApp(t, ps.server, size: Size(w, 700));
        await openModule(t, 'pre_leave');
        expect(t.takeException(), isNull);
        await t.tap(byKey('pl-kind-OD'));
        await t.pump();
        await t.tap(byKey('pl-od-Others'));
        await t.pump();
        await t.tap(byKey('pl-next'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        await t.tap(byKey('pl-mode-multi'));
        await t.pumpAndSettle();
        await chooseDay(t, 'pl-from', '18');
        await chooseDay(t, 'pl-to', '20');
        await t.tap(byKey('pl-next'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        t.view.viewInsets = const FakeViewPadding(bottom: 300);
        addTearDown(t.view.resetViewInsets);
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        t.view.resetViewInsets();
        await t.tap(byKey('pl-next'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        await t.tap(byKey('pl-next'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        await t.tap(byKey('pl-submit'));
        await t.pumpAndSettle();
        expect(t.takeException(), isNull);
        expect(byKey('pl-receipt'), findsOneWidget);
      });
    }
  });
}
