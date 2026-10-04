// LOCAL TEST SUPPORT ONLY.
//
// Not exported by rit_core.dart and not imported by the production entrypoints (rit_staff/lib/main.dart,
// rit_admin/lib/main.dart), so it is not part of a normal/release build.
//
// Lets a test build trust ONE extra certificate authority (the throw-away CA that signs the local
// "cis.ritchennai.edu.in" test certificate). Certificate validation stays ON for every connection:
// nothing is bypassed, an extra trust anchor is only added. The CA is supplied at build time with
//   --dart-define=LOCAL_CA_PEM_B64=<base64 of the PEM file>
import 'dart:convert';
import 'dart:io';

const String _caPemB64 = String.fromEnvironment('LOCAL_CA_PEM_B64');

bool get localTestCaProvided => _caPemB64.isNotEmpty;

void installLocalTestCa() {
  if (_caPemB64.isEmpty) {
    throw StateError('LOCAL_CA_PEM_B64 was not provided; this entrypoint is for local TLS testing only.');
  }
  HttpOverrides.global = _LocalCaOverrides(base64.decode(_caPemB64));
}

class _LocalCaOverrides extends HttpOverrides {
  _LocalCaOverrides(this._pem);
  final List<int> _pem;

  @override
  HttpClient createHttpClient(SecurityContext? context) {
    final ctx = SecurityContext(withTrustedRoots: true)..setTrustedCertificatesBytes(_pem);
    return super.createHttpClient(ctx);
  }
}
