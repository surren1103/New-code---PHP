enum ApiErrorKind {
  network, // no connectivity (no route / network unreachable) or an interrupted connection
  dns, // the server name could not be resolved (also what Android reports with no data connection)
  tls, // secure connection / certificate failure
  unreachable, // connection refused or timed out at connect
  timeout,
  unauthenticated, // 401
  forbidden, // 403
  notFound, // 404
  validation, // 400 / 409 / 422
  rateLimited, // 429
  server, // 5xx
  serverUnavailable, // 502 / 503 / 504
  malformed, // body is not the expected JSON
  invalidCredentials,
  accountLocked,
  formExpired,
  otpRequired,
  unknown,
}

class ApiException implements Exception {
  ApiException(this.kind, this.message, {this.statusCode, this.code, this.fields = const {}});
  final ApiErrorKind kind;
  final String message;
  final int? statusCode;

  /// Server error code (e.g. `incorrect_pin`, `validation_error`) and per-field messages from a rejected write.
  final String? code;
  final Map<String, String> fields;

  bool get isAuthFailure => kind == ApiErrorKind.unauthenticated;
  bool get isRetryable =>
      kind == ApiErrorKind.network ||
      kind == ApiErrorKind.dns ||
      kind == ApiErrorKind.unreachable ||
      kind == ApiErrorKind.timeout ||
      kind == ApiErrorKind.server ||
      kind == ApiErrorKind.serverUnavailable ||
      kind == ApiErrorKind.rateLimited;

  /// Message safe to show to a user (never contains response bodies, cookies or credentials).
  String get userMessage {
    switch (kind) {
      case ApiErrorKind.network:
        return 'No internet connection. Check your network and try again.';
      case ApiErrorKind.dns:
        return 'Could not find the RIT server. Check that your phone has internet access, then try again.';
      case ApiErrorKind.tls:
        return 'A secure connection to the RIT server could not be made. Check the date and time on your phone, or try a different network.';
      case ApiErrorKind.unreachable:
        return 'The RIT server could not be reached. Please try again in a moment.';
      case ApiErrorKind.timeout:
        return 'The server took too long to respond. Please try again.';
      case ApiErrorKind.unauthenticated:
        return 'Your session has expired. Please sign in again.';
      case ApiErrorKind.forbidden:
        return code == 'csrf_failed' ? 'The security check failed. Please try again.' : 'You do not have permission to view this.';
      case ApiErrorKind.notFound:
        return 'The requested information was not found.';
      case ApiErrorKind.rateLimited:
        return message == 'Rate limited' ? 'Too many requests. Please wait a moment and try again.' : message;
      case ApiErrorKind.server:
        return 'The server had a problem. Please try again later.';
      case ApiErrorKind.serverUnavailable:
        return 'The server is temporarily unavailable. Please try again in a few minutes.';
      case ApiErrorKind.malformed:
        return 'The server sent an unexpected response.';
      default:
        return message;
    }
  }

  @override
  String toString() => 'ApiException($kind, $statusCode)';
}
