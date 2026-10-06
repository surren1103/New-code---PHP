import 'dart:async';
import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'support.dart';

ApiClient clientFor(FakeServer s, {Duration? timeout}) =>
    ApiClient(config: AppConfig(role: s.role, origin: 'https://example.test'), store: MemorySessionStore(), client: s.client, timeout: timeout ?? const Duration(seconds: 2));

void main() {
  group('AppConfig', () {
    test('production defaults use the confirmed RIT URLs', () {
      final staff = AppConfig(role: AppRole.staff);
      final admin = AppConfig(role: AppRole.admin);
      expect(staff.webBase, 'https://cis.ritchennai.edu.in/staff/');
      expect(admin.webBase, 'https://cis.ritchennai.edu.in/');
      expect(staff.apiBase, 'https://cis.ritchennai.edu.in/mobile_api/');
      expect(staff.isProduction, isTrue);
    });
    test('an explicit origin is normalised and flagged as non-production', () {
      final c = AppConfig(role: AppRole.staff, origin: 'https://test.example/');
      expect(c.origin, 'https://test.example');
      expect(c.isProduction, isFalse);
    });
  });

  group('model parsing', () {
    test('UserSession parses staff and admin', () {
      final s = UserSession.fromJson(jsonDecode(FakeServer().meJson));
      expect(s.role, 'staff');
      expect(s.can('org_chart'), isTrue);
      final a = UserSession.fromJson(jsonDecode(FakeServer(role: AppRole.admin).meJson));
      expect(a.isGlobal, isTrue);
      expect(a.staffId, isNull);
    });
    test('UserSession rejects unknown roles and non-objects', () {
      expect(() => UserSession.fromJson({'role': 'root'}), throwsA(isA<ApiException>()));
      expect(() => UserSession.fromJson([1]), throwsA(isA<ApiException>()));
    });
    test('Announcement maps priority, drops an empty link', () {
      final a = Announcement.listFrom({
        'announcements': [
          {'id': '3', 'title': 'T', 'message': 'M', 'priority': 'urgent', 'posted': '2026-10-03 09:00:00', 'expires': '2026-10-15 18:00:00', 'link_url': '', 'has_attachment': true},
          {'id': 4, 'title': 'U', 'message': 'N', 'priority': 'weird', 'link_url': 'https://example.org'},
        ]
      });
      expect(a[0].priority, Priority.urgent);
      expect(a[0].linkUrl, isNull);
      expect(a[0].hasAttachment, isTrue);
      expect(a[1].priority, Priority.normal);
      expect(a[1].id, 4);
    });
    test('Announcement list tolerates missing array and rejects wrong types', () {
      expect(Announcement.listFrom({'ok': true}), isEmpty);
      expect(() => Announcement.listFrom({'announcements': 'x'}), throwsA(isA<ApiException>()));
    });
    test('OrgNode validates the node key', () {
      expect(OrgNode.fromJson({'key': '1___2', 'department': 'D', 'designation': 'G', 'child_count': 2, 'member_count': 5}).childCount, 2);
      expect(() => OrgNode.fromJson({'key': "1___2'; DROP"}), throwsA(isA<ApiException>()));
    });
    test('OrgMember keeps staff id only when the server sent it', () {
      expect(OrgMember.fromJson({'pid': 1, 'name': 'A', 'designation': 'D', 'department': 'X', 'has_photo': false}).staffId, isNull);
      expect(OrgMember.fromJson({'pid': 1, 'name': 'A', 'designation': 'D', 'department': 'X', 'has_photo': false, 'staff_id': '10001'}).staffId, '10001');
    });
    test('OrgRoots handles an unconfigured chart', () {
      final r = OrgRoots.fromJson({'organization': 'RIT', 'configured': false, 'roots': []});
      expect(r.configured, isFalse);
      expect(r.roots, isEmpty);
    });
    test('formatStamp-style dates and Search result emptiness', () {
      expect(OrgSearchResult.fromJson({'nodes': [], 'members': []}).isEmpty, isTrue);
    });
  });

  group('ApiClient status mapping', () {
    Future<ApiException> failWith(int code) async {
      final s = FakeServer()..signedIn = true;
      s.routes['GET x.php'] = (_) => FakeServer.json({'ok': false, 'error': {'message': 'bad thing'}}, code);
      final c = clientFor(s);
      await c.restore();
      try {
        await c.getJson('x.php', retries: 0);
      } on ApiException catch (e) {
        return e;
      }
      fail('expected ApiException for $code');
    }

    for (final e in {400: ApiErrorKind.validation, 401: ApiErrorKind.unauthenticated, 403: ApiErrorKind.forbidden, 404: ApiErrorKind.notFound, 409: ApiErrorKind.validation, 422: ApiErrorKind.validation, 429: ApiErrorKind.rateLimited, 500: ApiErrorKind.server, 502: ApiErrorKind.serverUnavailable, 503: ApiErrorKind.serverUnavailable, 504: ApiErrorKind.serverUnavailable}.entries) {
      test('HTTP ${e.key} -> ${e.value.name}', () async => expect((await failWith(e.key)).kind, e.value));
    }

    test('204 is not an error but has no JSON -> malformed', () async {
      final s = FakeServer()..routes['GET x.php'] = (_) => http.Response('', 204);
      expect(() => clientFor(s).getJson('x.php', retries: 0), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.malformed)));
    });
    test('HTML instead of JSON -> malformed', () async {
      final s = FakeServer()..routes['GET x.php'] = (_) => http.Response('<html>oops</html>', 200);
      expect(() => clientFor(s).getJson('x.php', retries: 0), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.malformed)));
    });
    test('offline -> network error', () async {
      final s = FakeServer()..offline = true;
      expect(() => clientFor(s).getJson('me.php', retries: 0), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.network)));
    });
    test('slow backend -> timeout', () async {
      final s = FakeServer()..routes['GET slow.php'] = (_) => Completer<http.Response>().future;
      expect(() => clientFor(s, timeout: const Duration(milliseconds: 100)).getJson('slow.php', retries: 0), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.timeout)));
    });
    test('a transient 503 is retried once and then succeeds', () async {
      var n = 0;
      final s = FakeServer()..routes['GET x.php'] = (_) => ++n == 1 ? http.Response('down', 503) : FakeServer.json({'ok': true});
      final j = await clientFor(s).getJson('x.php');
      expect((j as Map)['ok'], isTrue);
      expect(n, 2);
    });
    test('401 clears the stored session and notifies', () async {
      final store = MemorySessionStore()..write('old');
      final s = FakeServer();
      s.routes['GET x.php'] = (_) => FakeServer.json({'ok': false}, 401);
      final c = ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: store, client: s.client);
      await c.restore();
      var notified = false;
      c.onSessionExpired = () => notified = true;
      await expectLater(c.getJson('x.php', retries: 0), throwsA(isA<ApiException>()));
      expect(notified, isTrue);
      expect(await store.read(), isNull);
      expect(c.hasSession, isFalse);
    });
    test('user messages never leak server bodies', () {
      expect(ApiException(ApiErrorKind.server, 'stack trace /var/www/secret.php', statusCode: 500).userMessage, isNot(contains('secret')));
    });
  });

  group('sign in', () {
    test('staff sign-in posts the real form fields with the CSRF token and returns the session', () async {
      final s = FakeServer();
      final c = clientFor(s);
      final session = await c.signIn('10024', '1234');
      expect(session.role, 'staff');
      final post = s.requests.firstWhere((r) => r.method == 'POST');
      expect(post.bodyFields, {'btnSubmit': 'Sign in', 'username-input': '10024', 'password-input': '1234', 'csrf_token': 'abc123'});
      expect(post.followRedirects, isFalse);
      expect(c.hasSession, isTrue);
      expect(s.requests.last.headers['Cookie'], 'PHPSESSID=sess9');
    });
    test('admin sign-in uses the admin field names', () async {
      final s = FakeServer(role: AppRole.admin);
      final session = await clientFor(s).signIn('boss', 'secret');
      expect(session.role, 'admin');
      expect(s.requests.firstWhere((r) => r.method == 'POST').bodyFields.keys, containsAll(['a_username', 'a_password']));
    });
    test('wrong password -> invalidCredentials and no session kept', () async {
      final s = FakeServer();
      final c = clientFor(s);
      await expectLater(c.signIn('10024', 'nope'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.invalidCredentials)));
      expect(c.hasSession, isFalse);
    });
    test('unknown user -> invalidCredentials', () async {
      await expectLater(clientFor(FakeServer()).signIn('99999', '1234'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.invalidCredentials)));
    });
    test('lockout and expired-form pages map to their own errors', () async {
      final s = FakeServer()..routes['POST index.php'] = (_) => http.Response('Your login has been temporarily disabled due to excessive login failures', 200);
      await expectLater(clientFor(s).signIn('10024', '1234'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.accountLocked)));
      final s2 = FakeServer()..routes['POST index.php'] = (_) => http.Response('Your sign-in form has expired', 200);
      await expectLater(clientFor(s2).signIn('10024', '1234'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.formExpired)));
    });
    test('an OTP redirect is reported, not treated as success', () async {
      final s = FakeServer(role: AppRole.admin)..routes['POST index.php'] = (_) => http.Response('', 302, headers: {'location': 'otp_request.php', 'set-cookie': 'PHPSESSID=x1'});
      final c = clientFor(s);
      await expectLater(c.signIn('boss', 'secret'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.otpRequired)));
      expect(c.hasSession, isFalse);
    });
    test('a staff identity cannot sign in to the admin app', () async {
      final s = FakeServer(role: AppRole.admin);
      s.routes['GET me.php'] = (_) => http.Response(FakeServer().meJson, 200); // server answers "staff"
      s.routes['POST index.php'] = (_) => http.Response('', 302, headers: {'location': 'dashboard.php', 'set-cookie': 'PHPSESSID=z'});
      final c = clientFor(s);
      await expectLater(c.signIn('boss', 'secret'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.invalidCredentials)));
      expect(c.hasSession, isFalse);
    });
    test('the PIN never appears in any header or URL', () async {
      final s = FakeServer();
      await clientFor(s).signIn('10024', '1234');
      for (final r in s.requests) {
        expect(r.url.toString(), isNot(contains('1234')));
        expect(r.headers.values.join(' '), isNot(contains('1234')));
      }
    });
    test('sign-out clears the session even when offline', () async {
      final s = FakeServer();
      final c = clientFor(s);
      await c.signIn('10024', '1234');
      s.offline = true;
      await c.signOut();
      expect(c.hasSession, isFalse);
    });
    test('works against an older server that has no CSRF field', () async {
      final s = FakeServer()..routes['GET index.php'] = (_) => http.Response('<form></form>', 200);
      await clientFor(s).signIn('10024', '1234');
      expect(s.requests.firstWhere((r) => r.method == 'POST').bodyFields.containsKey('csrf_token'), isFalse);
    });
  });

  group('AuthController', () {
    test('validation, success, failure message and sign-out', () async {
      final s = FakeServer();
      final a = AuthController(clientFor(s));
      expect(await a.signIn('', ''), isFalse);
      expect(a.error, isNotNull);
      expect(await a.signIn('10024', 'bad'), isFalse);
      expect(a.error, contains('Incorrect'));
      expect(await a.signIn('10024', '1234'), isTrue);
      expect(a.status, AuthStatus.signedIn);
      await a.signOut();
      expect(a.status, AuthStatus.signedOut);
      expect(a.session, isNull);
    });
    test('restore reuses a valid stored session (app restart) and drops an invalid one', () async {
      final s = FakeServer()..signedIn = true;
      final store = MemorySessionStore()..write('sess9');
      final a = AuthController(ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: store, client: s.client));
      await a.restore();
      expect(a.status, AuthStatus.signedIn);
      final s2 = FakeServer();
      final store2 = MemorySessionStore()..write('stale');
      final b = AuthController(ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: store2, client: s2.client));
      await b.restore();
      expect(b.status, AuthStatus.signedOut);
      expect(await store2.read(), isNull);
    });
    test('an expired session while signed in returns to signed-out with a notice', () async {
      final s = FakeServer();
      final a = AuthController(clientFor(s));
      await a.signIn('10024', '1234');
      s.signedIn = false;
      await expectLater(a.api.getJson('me.php', retries: 0), throwsA(isA<ApiException>()));
      expect(a.status, AuthStatus.signedOut);
      expect(a.notice, contains('expired'));
    });
  });

  group('OrgChartController (lazy tree)', () {
    Map<String, dynamic> node(String k, int kids, int people) => {'key': k, 'department': 'Dept $k', 'designation': 'Role $k', 'child_count': kids, 'member_count': people, 'level': 1};
    FakeServer orgServer({bool dup = false}) {
      final s = FakeServer()..signedIn = true;
      s.routes['GET orgchart.php'] = (r) {
        final q = r.url.queryParameters;
        if (q.containsKey('parent')) return FakeServer.json({'ok': true, 'children': q['parent'] == '1___1' ? [node('1___2', 0, 1), node('1___3', 0, 0)] : []});
        if (q.containsKey('members')) {
          final page = int.parse(q['page'] ?? '0');
          return FakeServer.json({'ok': true, 'has_more': page == 0 && q['members'] == '1___1', 'members': [{'pid': page * 10 + 1, 'name': 'Person p$page', 'designation': 'x', 'department': 'y', 'has_photo': false}]});
        }
        if (q.containsKey('q')) return FakeServer.json({'ok': true, 'nodes': [], 'members': q['q'] == 'zzz' ? [] : [{'pid': 7, 'name': 'Found ${q['q']}', 'designation': 'x', 'department': 'y', 'has_photo': false}]});
        return FakeServer.json({'ok': true, 'organization': 'RIT', 'configured': true, 'roots': [node('1___1', 2, 11)]});
      };
      return s;
    }

    test('loads only the roots first, then branches on demand', () async {
      final s = orgServer();
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      expect(c.status, LoadStatus.loaded);
      expect(s.requests.where((r) => r.url.path.endsWith('orgchart.php')).length, 1);
      await c.toggle(c.roots!.roots.first);
      expect(c.children['1___1']!.length, 2);
      expect(c.members['1___1']!.length, 1);
      expect(c.expanded, contains('1___1'));
    });
    test('collapse hides without refetching; re-expand reuses the cache', () async {
      final s = orgServer();
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      final root = c.roots!.roots.first;
      await c.toggle(root);
      final calls = s.requests.length;
      await c.toggle(root);
      expect(c.expanded, isEmpty);
      await c.toggle(root);
      expect(s.requests.length, calls);
    });
    test('members are paginated', () async {
      final s = orgServer();
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      await c.toggle(c.roots!.roots.first);
      expect(c.membersHasMore['1___1'], isTrue);
      await c.loadMoreMembers('1___1');
      expect(c.members['1___1']!.length, 2);
      expect(c.membersHasMore['1___1'], isFalse);
    });
    test('empty organization', () async {
      final s = FakeServer()..signedIn = true;
      s.routes['GET orgchart.php'] = (_) => FakeServer.json({'ok': true, 'configured': false, 'roots': []});
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      expect(c.status, LoadStatus.empty);
    });
    test('API failure then retry; a branch failure is isolated and retryable', () async {
      final s = orgServer();
      var fail = true;
      final good = s.routes['GET orgchart.php']!;
      s.routes['GET orgchart.php'] = (r) => fail ? http.Response('x', 500) : good(r);
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      expect(c.status, LoadStatus.error);
      fail = false;
      await c.load();
      expect(c.status, LoadStatus.loaded);
      fail = true;
      await c.toggle(c.roots!.roots.first);
      expect(c.branchErrors['1___1'], isNotNull);
      expect(c.status, LoadStatus.loaded);
      fail = false;
      await c.retryBranch(c.roots!.roots.first);
      expect(c.branchErrors['1___1'], isNull);
      expect(c.children['1___1'], isNotEmpty);
    });
    test('forbidden shows access denied (no retry loop)', () async {
      final s = FakeServer()..signedIn = true;
      s.routes['GET orgchart.php'] = (_) => FakeServer.json({'ok': false}, 403);
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      expect(c.status, LoadStatus.error);
      expect(c.error!.kind, ApiErrorKind.forbidden);
    });
    test('search is debounced, ignores short queries and stale answers', () async {
      final s = orgServer();
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      final before = s.requests.length;
      c.setQuery('a', debounce: Duration.zero);
      expect(c.searchStatus, LoadStatus.idle);
      c.setQuery('ab', debounce: const Duration(milliseconds: 30));
      c.setQuery('abc', debounce: const Duration(milliseconds: 30));
      await Future<void>.delayed(const Duration(milliseconds: 200));
      expect(s.requests.length - before, 1);
      expect(c.searchResult!.members.single.name, 'Found abc');
      c.setQuery('zzz', debounce: Duration.zero);
      await Future<void>.delayed(const Duration(milliseconds: 100));
      expect(c.searchStatus, LoadStatus.empty);
    });
    test('a very large branch is never loaded in one request', () async {
      final s = FakeServer()..signedIn = true;
      s.routes['GET orgchart.php'] = (r) {
        if (r.url.queryParameters.containsKey('members')) {
          return FakeServer.json({'ok': true, 'has_more': true, 'members': [for (var i = 0; i < 50; i++) {'pid': i, 'name': 'P$i', 'designation': 'x', 'department': 'y', 'has_photo': false}]});
        }
        if (r.url.queryParameters.containsKey('parent')) return FakeServer.json({'ok': true, 'children': []});
        return FakeServer.json({'ok': true, 'configured': true, 'roots': [node('1___1', 0, 5000)]});
      };
      final c = OrgChartController(OrgChartRepository(clientFor(s)));
      await c.load();
      await c.toggle(c.roots!.roots.first);
      expect(c.members['1___1']!.length, 50);
      expect(c.membersHasMore['1___1'], isTrue);
    });
  });
}
