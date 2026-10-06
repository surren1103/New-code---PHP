enum ApiErrorKind {
  network, // no connectivity / DNS / refused
  timeout,
  unauthenticated, // 401
  forbidden, // 403
  notFound, // 404
  validation, // 400 / 409 / 422
  rateLimited, // 429
  server, // 5xx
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
      kind == ApiErrorKind.network || kind == ApiErrorKind.timeout || kind == ApiErrorKind.server || kind == ApiErrorKind.rateLimited;

  /// Message safe to show to a user (never contains response bodies, cookies or credentials).
  String get userMessage {
    switch (kind) {
      case ApiErrorKind.network:
        return 'No internet connection. Check your network and try again.';
      case ApiErrorKind.timeout:
        return 'The server took too long to respond. Please try again.';
      case ApiErrorKind.unauthenticated:
        return 'Your session has expired. Please sign in again.';
      case ApiErrorKind.forbidden:
        return 'You do not have permission to view this.';
      case ApiErrorKind.notFound:
        return 'The requested information was not found.';
      case ApiErrorKind.rateLimited:
        return message == 'Rate limited' ? 'Too many requests. Please wait a moment and try again.' : message;
      case ApiErrorKind.server:
        return 'The server is unavailable right now. Please try again later.';
      case ApiErrorKind.malformed:
        return 'The server sent an unexpected response.';
      default:
        return message;
    }
  }

  @override
  String toString() => 'ApiException($kind, $statusCode)';
}
