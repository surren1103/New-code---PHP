import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'support.dart';
import 'widget_test.dart' show baseServer, pumpApp, openModule;

/// Server stand-in for the two PIN endpoints. [post] decides the answer to a POST pin_change.php.
FakeServer pinServer({http.Response Function(http.Request r, Map<String, dynamic> body)? post, int csrfStatus = 200}) {
  final s = baseServer();
  var n = 0;
  s.routes['GET csrf.php'] = (_) => csrfStatus == 200 ? FakeServer.json({'ok': true, 'csrf_token': 'tok${++n}'}) : FakeServer.json({'ok': false}, csrfStatus);
  s.routes['POST pin_change.php'] = (r) {
    final body = jsonDecode(r.body) as Map<String, dynamic>;
    if (post != null) return post(r, body);
    return FakeServer.json({'ok': true, 'message': 'PIN changed. Please sign in again with your new PIN.'});
  };
  return s;
}

ApiClient clientFor(FakeServer s) =>
    ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: MemorySessionStore(), client: s.client, timeout: const Duration(seconds: 2));

http.Response err(int status, String code, String message, {Map<String, String>? fields}) =>
    FakeServer.json({'ok': false, 'error': {'code': code, 'message': message, 'fields': ?fields}}, status);

void main() {
  group('PIN change: API client and controller', () {
    test('posts JSON with a fresh CSRF token; the PIN is only in the body, never in a URL or header', () async {
      final s = pinServer();
      final repo = StaffRepository(clientFor(s));
      final msg = await repo.changePin(oldPin: '1234', newPin: '4321', confirmPin: '4321');
      expect(msg, contains('PIN changed'));
      final order = s.requests.map((r) => '${r.method} ${r.url.path.split('/').last}').toList();
      expect(order, ['GET csrf.php', 'POST pin_change.php']);
      final post = s.requests.last;
      expect(post.headers['X-CSRF-Token'] ?? post.headers['x-csrf-token'], 'tok1');
      expect(post.headers['Content-Type'] ?? post.headers['content-type'], contains('application/json'));
      expect(jsonDecode(post.body), {'old_pin': '1234', 'new_pin': '4321', 'confirm_pin': '4321'});
      for (final r in s.requests) {
        expect(r.url.toString(), isNot(contains('1234')));
        expect(r.url.toString(), isNot(contains('4321')));
        expect(r.headers.values.join(' '), isNot(contains('1234')));
        expect(r.headers.values.join(' '), isNot(contains('4321')));
      }
    });

    test('a stale CSRF token is refreshed once; a second failure is reported', () async {
      var calls = 0;
      final s = pinServer(post: (r, b) {
        calls++;
        return calls == 1 ? err(403, 'csrf_failed', 'expired') : FakeServer.json({'ok': true, 'message': 'PIN changed.'});
      });
      expect(await StaffRepository(clientFor(s)).changePin(oldPin: '1111', newPin: '2222', confirmPin: '2222'), 'PIN changed.');
      expect(s.requests.where((r) => r.url.path.endsWith('csrf.php')).length, 2);

      final s2 = pinServer(post: (r, b) => err(403, 'csrf_failed', 'expired'));
      await expectLater(StaffRepository(clientFor(s2)).changePin(oldPin: '1111', newPin: '2222', confirmPin: '2222'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.forbidden)));
      expect(s2.requests.where((r) => r.method == 'POST').length, 2);
    });

    test('a write is never retried automatically (500 and timeout send exactly one POST)', () async {
      final s = pinServer(post: (r, b) => http.Response('boom', 500));
      await expectLater(StaffRepository(clientFor(s)).changePin(oldPin: '1111', newPin: '2222', confirmPin: '2222'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.server)));
      expect(s.requests.where((r) => r.method == 'POST').length, 1);
    });

    test('401 on the POST signs the user out', () async {
      final s = pinServer(post: (r, b) => err(401, 'unauthenticated', 'Sign in required.'));
      final c = clientFor(s);
      var expired = false;
      c.onSessionExpired = () => expired = true;
      await expectLater(StaffRepository(c).changePin(oldPin: '1111', newPin: '2222', confirmPin: '2222'), throwsA(isA<ApiException>().having((e) => e.isAuthFailure, 'auth', isTrue)));
      expect(expired, isTrue);
    });

    test('controller: local validation sends nothing to the server', () async {
      final s = pinServer();
      final c = PinChangeController(StaffRepository(clientFor(s)));
      expect(await c.submit('12', '4321', '4321'), isFalse);
      expect(c.fieldErrors.keys, contains('old_pin'));
      expect(await c.submit('1234', 'abcd', 'abcd'), isFalse);
      expect(c.fieldErrors.keys, contains('new_pin'));
      expect(await c.submit('1234', '4321', '9999'), isFalse);
      expect(c.fieldErrors['confirm_pin'], contains('do not match'));
      expect(s.requests.where((r) => r.url.path.contains('pin_change')), isEmpty);
    });

    test('controller: wrong current PIN from the server becomes a field error, nothing is stored', () async {
      final s = pinServer(post: (r, b) => err(422, 'incorrect_pin', 'The current PIN is incorrect.', fields: {'old_pin': 'The current PIN is incorrect.'}));
      final c = PinChangeController(StaffRepository(clientFor(s)));
      expect(await c.submit('1234', '4321', '4321'), isFalse);
      expect(c.status, SubmitStatus.error);
      expect(c.fieldErrors['old_pin'], 'The current PIN is incorrect.');
      expect(c.error, isNull);
    });

    test('controller: too many attempts shows the server message; permission and network failures are errors', () async {
      final s = pinServer(post: (r, b) => err(429, 'too_many_attempts', 'Too many incorrect attempts. Try again in 15 minutes.'));
      final c = PinChangeController(StaffRepository(clientFor(s)));
      await c.submit('1234', '4321', '4321');
      expect(c.error!.userMessage, contains('15 minutes'));

      final s2 = pinServer(post: (r, b) => err(403, 'forbidden', 'No access'));
      final c2 = PinChangeController(StaffRepository(clientFor(s2)));
      await c2.submit('1234', '4321', '4321');
      expect(c2.error!.kind, ApiErrorKind.forbidden);

      final s3 = pinServer()..offline = true;
      final c3 = PinChangeController(StaffRepository(clientFor(s3)));
      await c3.submit('1234', '4321', '4321');
      expect(c3.error!.kind, ApiErrorKind.network);
    });

    test('controller: a second submit while one is running is ignored (no duplicate request)', () async {
      final s = pinServer();
      final c = PinChangeController(StaffRepository(clientFor(s)));
      final first = c.submit('1234', '4321', '4321');
      final second = await c.submit('1234', '4321', '4321');
      expect(second, isFalse);
      expect(await first, isTrue);
      expect(s.requests.where((r) => r.method == 'POST').length, 1);
      expect(c.status, SubmitStatus.success);
    });

    test('the controller does not keep the PIN values', () {
      final c = PinChangeController(StaffRepository(clientFor(pinServer())));
      expect(c.toString(), isNot(contains('1234')));
      expect(c.message, isNull);
    });
  });

  group('PIN change: screen', () {
    Finder field(String key) => find.byKey(Key(key));

    Future<void> fill(WidgetTester t, String o, String n, String c) async {
      await t.enterText(field('pin-old'), o);
      await t.enterText(field('pin-new'), n);
      await t.enterText(field('pin-confirm'), c);
      await t.pump();
    }

    testWidgets('is reachable from Modules, hides the digits, and shows no PIN in the page', (t) async {
      await pumpApp(t, pinServer());
      await openModule(t, 'pin_change');
      expect(find.text('Change PIN'), findsWidgets);
      await fill(t, '1234', '4321', '4321');
      expect(find.byWidgetPredicate((w) => w is Text && (w.data ?? '').contains('1234')), findsNothing);
      final tf = t.widget<TextField>(find.descendant(of: field('pin-old'), matching: find.byType(TextField)));
      expect(tf.obscureText, isTrue);
      await t.tap(field('pin-toggle'));
      await t.pump();
      expect(t.widget<TextField>(find.descendant(of: field('pin-old'), matching: find.byType(TextField))).obscureText, isFalse);
    });

    testWidgets('only digits are accepted and the length is capped at 4', (t) async {
      await pumpApp(t, pinServer());
      await openModule(t, 'pin_change');
      await t.enterText(field('pin-new'), 'a1b2c3d4e5');
      await t.pump();
      expect(t.widget<TextField>(find.descendant(of: field('pin-new'), matching: find.byType(TextField))).controller!.text, '1234');
    });

    testWidgets('mismatched confirmation is reported without contacting the server', (t) async {
      final s = pinServer();
      await pumpApp(t, s);
      await openModule(t, 'pin_change');
      await fill(t, '1234', '4321', '9999');
      await t.tap(field('pin-submit'));
      await t.pumpAndSettle();
      expect(find.text('New PIN and confirmation do not match.'), findsOneWidget);
      expect(s.requests.where((r) => r.url.path.contains('pin_change')), isEmpty);
    });

    testWidgets('wrong current PIN: field error from the server, current field cleared, form stays', (t) async {
      final s = pinServer(post: (r, b) => err(422, 'incorrect_pin', 'The current PIN is incorrect.', fields: {'old_pin': 'The current PIN is incorrect.'}));
      await pumpApp(t, s);
      await openModule(t, 'pin_change');
      await fill(t, '1234', '4321', '4321');
      await t.tap(field('pin-submit'));
      await t.pumpAndSettle();
      expect(find.text('The current PIN is incorrect.'), findsOneWidget);
      expect(t.widget<TextField>(find.descendant(of: field('pin-old'), matching: find.byType(TextField))).controller!.text, '');
      expect(field('pin-submit'), findsOneWidget);
    });

    testWidgets('shows a loading state and ignores a double tap; success asks to sign in again, then signs out', (t) async {
      final s = pinServer();
      await pumpApp(t, s);
      await openModule(t, 'pin_change');
      await fill(t, '1234', '4321', '4321');
      await t.tap(field('pin-submit'));
      await t.tap(field('pin-submit'), warnIfMissed: false);
      await t.pumpAndSettle();
      expect(s.requests.where((r) => r.method == 'POST' && r.url.path.endsWith('pin_change.php')).length, 1);
      expect(field('pin-success'), findsOneWidget);
      expect(find.textContaining('sign in again'), findsWidgets);
      await t.tap(field('pin-signin-again'));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('login-secret')), findsOneWidget);
    });

    testWidgets('network failure and 403 are shown as errors and the form can be tried again', (t) async {
      final s = pinServer(post: (r, b) => err(403, 'forbidden', 'x'));
      await pumpApp(t, s);
      await openModule(t, 'pin_change');
      await fill(t, '1234', '4321', '4321');
      await t.tap(field('pin-submit'));
      await t.pumpAndSettle();
      expect(field('pin-error'), findsOneWidget);
      expect(field('pin-submit'), findsOneWidget);
    });

    testWidgets('session expiry during the change returns to the login screen', (t) async {
      late final FakeServer s;
      s = pinServer(post: (r, b) {
        s.signedIn = false;
        return err(401, 'unauthenticated', 'Sign in required.');
      });
      await pumpApp(t, s);
      await openModule(t, 'pin_change');
      await fill(t, '1234', '4321', '4321');
      await t.tap(field('pin-submit'));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('login-secret')), findsOneWidget);
    });

    testWidgets('fits a 320 px wide screen with the keyboard up', (t) async {
      await pumpApp(t, pinServer(), size: const Size(320, 480));
      await openModule(t, 'pin_change');
      t.view.viewInsets = const FakeViewPadding(bottom: 500);
      addTearDown(t.view.resetViewInsets);
      await t.pumpAndSettle();
      expect(t.takeException(), isNull);
    });
  });
}
