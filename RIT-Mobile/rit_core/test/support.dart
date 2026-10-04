import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:rit_core/rit_core.dart';

typedef Handler = FutureOr<http.Response> Function(http.Request r);

/// In-memory stand-in for the RIT server. Records every request it receives.
class FakeServer {
  FakeServer({this.role = AppRole.staff});
  final AppRole role;
  final List<http.Request> requests = [];
  final Map<String, Handler> routes = {}; // key: "GET path"
  bool signedIn = false;
  bool offline = false;

  String get meJson => role == AppRole.staff
      ? jsonEncode({'ok': true, 'role': 'staff', 'staff_id': '10024', 'name': 'Ms Test Person', 'modules': {'announcements': true, 'org_chart': true, 'profile': true}})
      : jsonEncode({'ok': true, 'role': 'admin', 'username': 'boss', 'name': 'Admin Boss', 'is_global': true, 'modules': {'announcements': true, 'org_chart': true}});

  static http.Response json(Object body, [int status = 200, Map<String, String>? headers]) =>
      http.Response(jsonEncode(body), status, headers: {'content-type': 'application/json', ...?headers});

  MockClient get client => MockClient((req) async {
        requests.add(req);
        if (offline) throw const SocketException('offline');
        final path = req.url.path.split('/').last;
        final key = '${req.method} $path';
        final h = routes[key];
        if (h != null) return h(req);
        switch (key) {
          case 'GET index.php':
            return http.Response('<form><input type="hidden" name="csrf_token" value="abc123"></form>', 200, headers: {'set-cookie': 'PHPSESSID=pre1; path=/; HttpOnly'});
          case 'POST index.php':
            final f = req.bodyFields;
            final ok = (f['username-input'] == '10024' && f['password-input'] == '1234') || (f['a_username'] == 'boss' && f['a_password'] == 'secret');
            if (!ok) return http.Response('<div>Incorrect Staff ID or PIN</div>', 200);
            signedIn = true;
            return http.Response('', 302, headers: {'location': 'dashboard', 'set-cookie': 'PHPSESSID=sess9; path=/; HttpOnly'});
          case 'GET me.php':
            return signedIn ? http.Response(meJson, 200) : json({'ok': false, 'error': {'code': 'unauthenticated'}}, 401);
          case 'GET logout.php':
            signedIn = false;
            return http.Response('', 302, headers: {'set-cookie': 'PHPSESSID=deleted; expires=Thu, 01 Jan 1970 00:00:01 GMT'});
        }
        return json({'ok': false}, 404);
      });
}
