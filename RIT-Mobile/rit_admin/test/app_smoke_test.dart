import 'package:flutter_test/flutter_test.dart';
import 'package:rit_core/rit_core.dart';

void main() {
  testWidgets('RIT-Admin launches to its login screen with production configuration', (t) async {
    final cfg = AppConfig(role: AppRole.admin);
    expect(cfg.isProduction, isTrue);
    expect(cfg.appName, 'RIT-Admin');
    await t.pumpWidget(RitApp(config: cfg, store: MemorySessionStore()));
    await t.pumpAndSettle();
    expect(find.text('RIT-Admin'), findsWidgets);
    expect(find.text('Sign in'), findsOneWidget);
  });
}
