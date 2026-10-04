import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../core/config.dart';
import '../core/errors.dart';
import '../models/models.dart';
import 'session_store.dart';

/// Talks to the existing RIT HRMS.
///  * Sign-in goes through the real web login form (same fields, same server-side checks,
///    throttle and CSRF as the browser) and keeps only the PHP session cookie.
///  * Data comes from the read-only JSON endpoints under /mobile_api/.
/// The password / PIN is sent once over HTTPS and never stored or logged.
class ApiClient {
  ApiClient({required this.config, required this.store, http.Client? client, this.timeout = const Duration(seconds: 20)}) : _http = client ?? http.Client();

  final AppConfig config;
  final SessionStore store;
  final http.Client _http;
  final Duration timeout;
  String? _cookie;
  void Function()? onSessionExpired;

  static final _sessionRe = RegExp(r'PHPSESSID=([^;,\s]+)');

  /// For authenticated image requests (member photos).
  Map<String, String> get authHeaders => {'Cookie': ?(hasSession ? 'PHPSESSID=$_cookie' : null)};
  String photoUrl(int pid) => '${config.apiBase}photo.php?pid=$pid';

  Future<void> restore() async => _cookie = await store.read();
  bool get hasSession => _cookie != null && _cookie!.isNotEmpty;

  Map<String, String> _headers({bool form = false}) => {
        'Accept': 'application/json, text/html',
        'User-Agent': '${config.appName}/${AppConfig.version}',
        if (form) 'Content-Type': 'application/x-www-form-urlencoded',
        if (hasSession) 'Cookie': 'PHPSESSID=$_cookie',
      };

  Future<void> _captureCookie(http.BaseResponse r) async {
    final raw = r.headers['set-cookie'];
    if (raw == null) return;
    final m = _sessionRe.firstMatch(raw);
    if (m == null) return;
    final v = m.group(1)!;
    if (v == 'deleted') {
      _cookie = null;
      await store.clear();
    } else if (v != _cookie) {
      _cookie = v;
      await store.write(v);
    }
  }

  Future<http.Response> _send(String method, Uri uri, {Map<String, String>? form}) async {
    try {
      final req = http.Request(method, uri)
        ..followRedirects = false
        ..headers.addAll(_headers(form: form != null));
      if (form != null) req.bodyFields = form;
      final streamed = await _http.send(req).timeout(timeout);
      final res = await http.Response.fromStream(streamed).timeout(timeout);
      await _captureCookie(res);
      return res;
    } on TimeoutException {
      throw ApiException(ApiErrorKind.timeout, 'Request timed out');
    } on SocketException {
      throw ApiException(ApiErrorKind.network, 'No connection');
    } on HandshakeException {
      throw ApiException(ApiErrorKind.network, 'Secure connection failed');
    } on http.ClientException {
      throw ApiException(ApiErrorKind.network, 'No connection');
    }
  }

  ApiException _statusError(http.Response r) {
    final code = r.statusCode;
    if (code == 401) return ApiException(ApiErrorKind.unauthenticated, 'Unauthenticated', statusCode: code);
    if (code == 403) return ApiException(ApiErrorKind.forbidden, 'Forbidden', statusCode: code);
    if (code == 404) return ApiException(ApiErrorKind.notFound, 'Not found', statusCode: code);
    if (code == 429) return ApiException(ApiErrorKind.rateLimited, 'Rate limited', statusCode: code);
    if (code == 400 || code == 409 || code == 422) {
      var msg = 'The request was not accepted.';
      try {
        final j = jsonDecode(r.body);
        final e = j is Map ? j['error'] : null;
        if (e is Map && e['message'] is String) msg = e['message'] as String;
      } catch (_) {}
      return ApiException(ApiErrorKind.validation, msg, statusCode: code);
    }
    if (code >= 500) return ApiException(ApiErrorKind.server, 'Server error', statusCode: code);
    return ApiException(ApiErrorKind.unknown, 'Unexpected response', statusCode: code);
  }

  /// GET one JSON endpoint under /mobile_api/. [retries] only applies to transient failures.
  Future<Object?> getJson(String path, {Map<String, String>? query, int retries = 1}) async {
    final uri = Uri.parse('${config.apiBase}$path').replace(queryParameters: query);
    var attempt = 0;
    while (true) {
      try {
        final r = await _send('GET', uri);
        if (r.statusCode == 401) {
          await _dropSession();
          onSessionExpired?.call();
        }
        if (r.statusCode < 200 || r.statusCode >= 300) throw _statusError(r);
        try {
          return jsonDecode(r.body);
        } on FormatException {
          throw ApiException(ApiErrorKind.malformed, 'Invalid JSON', statusCode: r.statusCode);
        }
      } on ApiException catch (e) {
        if (e.isRetryable && attempt < retries) {
          attempt++;
          await Future<void>.delayed(Duration(milliseconds: 400 * attempt));
          continue;
        }
        rethrow;
      }
    }
  }

  Future<void> _dropSession() async {
    _cookie = null;
    await store.clear();
  }

  // ---------------------------------------------------------------- sign in / out

  Future<UserSession> signIn(String id, String secret) async {
    await _dropSession();
    final loginUri = Uri.parse('${config.webBase}index.php');
    final page = await _send('GET', loginUri);
    if (page.statusCode >= 500) throw ApiException(ApiErrorKind.server, 'Server error', statusCode: page.statusCode);
    final csrf = RegExp(r'name="csrf_token"\s+value="([0-9a-f]+)"').firstMatch(page.body)?.group(1);

    final isStaff = config.role == AppRole.staff;
    final form = <String, String>{
      'btnSubmit': 'Sign in',
      if (isStaff) 'username-input': id else 'a_username': id,
      if (isStaff) 'password-input': secret else 'a_password': secret,
      'csrf_token': ?csrf,
    };
    final res = await _send('POST', loginUri, form: form);

    if (res.statusCode == 302 || res.statusCode == 303) {
      final loc = res.headers['location'] ?? '';
      if (loc.contains('otp')) {
        await _dropSession();
        throw ApiException(ApiErrorKind.otpRequired, 'This account needs a one-time code, which this app does not support yet.');
      }
      return _verifyRole();
    }
    if (res.statusCode >= 500) throw ApiException(ApiErrorKind.server, 'Server error', statusCode: res.statusCode);
    final body = res.body.toLowerCase();
    await _dropSession();
    if (body.contains('temporarily disabled')) {
      throw ApiException(ApiErrorKind.accountLocked, 'Sign-in is temporarily disabled after too many failed attempts. Try again in 5 minutes.');
    }
    if (body.contains('form has expired')) {
      throw ApiException(ApiErrorKind.formExpired, 'The sign-in request expired. Please try again.');
    }
    throw ApiException(ApiErrorKind.invalidCredentials, isStaff ? 'Incorrect Staff ID or PIN.' : 'Incorrect username or password.');
  }

  /// A successful form login must yield an identity of the role this app is for.
  Future<UserSession> _verifyRole() async {
    final s = await me();
    final want = config.role == AppRole.staff ? 'staff' : 'admin';
    if (s.role != want) {
      await _dropSession();
      throw ApiException(ApiErrorKind.invalidCredentials, 'This account cannot be used in ${config.appName}.');
    }
    return s;
  }

  Future<UserSession> me() async => UserSession.fromJson(await getJson('me.php', retries: 0));

  /// Best-effort server logout, always clears the local session.
  Future<void> signOut() async {
    try {
      await _send('GET', Uri.parse('${config.webBase}logout.php'));
    } catch (_) {
      // offline: local session is still cleared below
    }
    await _dropSession();
  }

  void close() => _http.close();
}
