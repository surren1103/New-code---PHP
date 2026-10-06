import 'package:flutter/foundation.dart';
import 'package:package_info_plus/package_info_plus.dart';

/// Version of the installed app, read from the platform package metadata at run time.
/// The single source of truth is `version:` in each app's pubspec.yaml (e.g. `1.0.0+1` = version 1.0.0, build 1).
/// Nothing in the Dart sources repeats the number.
@immutable
class AppInfo {
  const AppInfo({required this.version, required this.build});

  /// Used until (or if) the platform metadata can be read.
  static const unknown = AppInfo(version: '', build: '');

  final String version;
  final String build;

  bool get isKnown => version.isNotEmpty;

  /// `1.0.0 (build 1)` for screens, `1.0.0` for the User-Agent.
  String get display => !isKnown ? '' : (build.isEmpty ? version : '$version (build $build)');

  /// Reads package metadata. Never throws: a failure yields [unknown] so the app still starts.
  static Future<AppInfo> load() async {
    try {
      final p = await PackageInfo.fromPlatform();
      return AppInfo(version: p.version, build: p.buildNumber);
    } catch (_) {
      return unknown;
    }
  }
}

/// Holds the loaded [AppInfo] for the widget tree (UI re-renders when it arrives).
class AppInfoHolder extends ChangeNotifier {
  AppInfoHolder([Future<AppInfo>? loader]) {
    (loader ?? AppInfo.load()).then((v) {
      value = v;
      if (!_disposed) notifyListeners();
    });
  }

  AppInfo value = AppInfo.unknown;
  bool _disposed = false;

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}
