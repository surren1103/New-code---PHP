/// Which of the two apps is running.
enum AppRole { staff, admin }

/// Runtime configuration. Production is the default; a different origin can only be
/// supplied at build/run time with `--dart-define=RIT_ORIGIN=...` for local testing.
/// The override is ignored in release (product) builds, which always use [productionOrigin].
class AppConfig {
  AppConfig({required this.role, String? origin})
      : origin = _normalise(origin ?? (_definedOrigin.isNotEmpty && !_isRelease ? _definedOrigin : productionOrigin));

  static const String productionOrigin = 'https://cis.ritchennai.edu.in';
  static const String _definedOrigin = String.fromEnvironment('RIT_ORIGIN');
  static const bool _isRelease = bool.fromEnvironment('dart.vm.product');

  final AppRole role;
  final String origin;

  static String _normalise(String o) => o.endsWith('/') ? o.substring(0, o.length - 1) : o;

  bool get isProduction => origin == productionOrigin;

  /// Web application root: staff portal under /staff/, admin at the site root.
  String get webBase => role == AppRole.staff ? '$origin/staff/' : '$origin/';

  /// Read-only JSON API shared by both apps.
  String get apiBase => '$origin/mobile_api/';

  String get appName => role == AppRole.staff ? 'RIT Staff' : 'RIT-Admin';
  /// Token sent in the User-Agent header (and so in server-side audit logs). Kept stable and space-free; not a display name.
  String get userAgentName => role == AppRole.staff ? 'RIT-Staff' : 'RIT-Admin';
}
