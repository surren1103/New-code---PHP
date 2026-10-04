// LOCAL TLS TEST ENTRYPOINT (not used for production builds; production uses lib/main.dart).
// Same app, same production hostname (https://cis.ritchennai.edu.in/); additionally trusts the local test CA.
import 'package:flutter/material.dart';
import 'package:rit_core/local_test_support.dart';
import 'package:rit_core/rit_core.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  installLocalTestCa();
  final config = AppConfig(role: AppRole.staff);
  assert(config.isProduction);
  runApp(RitApp(config: config));
}
