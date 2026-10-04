import 'package:flutter/material.dart';
import 'package:rit_core/rit_core.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(RitApp(config: AppConfig(role: AppRole.admin)));
}
