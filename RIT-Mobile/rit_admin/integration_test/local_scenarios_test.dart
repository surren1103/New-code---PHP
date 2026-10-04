
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:rit_core/local_test_support.dart';
import 'package:rit_core/rit_core.dart';

// Runs against the LOCAL HRMS reached through the production hostname (https://cis.ritchennai.edu.in -> local DNS stub ->
// local TLS proxy -> local server). Credentials are supplied only on the command line:
//   --dart-define=LOCAL_CA_PEM_B64=<base64 of the local test CA> --dart-define=RIT_TEST_ID=... --dart-define=RIT_TEST_SECRET=...
const mode = String.fromEnvironment('MODE', defaultValue: 'data');
const testId = String.fromEnvironment('RIT_TEST_ID');
const testSecret = String.fromEnvironment('RIT_TEST_SECRET');

AppConfig cfg() => AppConfig(role: AppRole.admin);

Future<void> signIn(WidgetTester t, SessionStore store) async {
  await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: store));
  await t.pumpAndSettle(const Duration(seconds: 2));
  await t.enterText(find.byKey(const Key('login-id')), testId);
  await t.tap(find.byKey(const Key('login-secret')));
  await t.pump();
  await t.enterText(find.byKey(const Key('login-secret')), testSecret);
  await t.tap(find.byKey(const Key('login-submit')));
  await t.pumpAndSettle(const Duration(seconds: 6));
}

Finder navItem(String label) => find.descendant(of: find.byType(NavigationBar), matching: find.text(label));

Future<void> tab(WidgetTester t, String label) async {
  await t.tap(navItem(label));
  await t.pumpAndSettle(const Duration(seconds: 3));
}

Future<void> reveal(WidgetTester t, Finder f) async {
  if (f.evaluate().isNotEmpty && f.hitTestable().evaluate().isNotEmpty) return;
  final top = find.descendant(of: find.byType(ListView).first, matching: find.byType(Scrollable)).first;
  t.state<ScrollableState>(top).position.jumpTo(0);
  await t.pumpAndSettle();
  if (f.evaluate().isNotEmpty && f.hitTestable().evaluate().isNotEmpty) return;
  final scrollable = find.descendant(of: find.byType(ListView).first, matching: find.byType(Scrollable)).first;
  await t.scrollUntilVisible(f, 150, scrollable: scrollable, maxScrolls: 400);
  await t.pumpAndSettle();
}

Future<void> openModule(WidgetTester t, String key) async {
  await tab(t, 'Modules');
  final tile = find.byKey(Key('module-$key'));
  await reveal(t, tile);
  await t.tap(tile);
  await t.pumpAndSettle(const Duration(seconds: 4));
}

Future<void> back(WidgetTester t) async {
  await t.binding.handlePopRoute();
  await t.pumpAndSettle();
}

Future<void> signOut(WidgetTester t) async {
  await tab(t, 'Account');
  await t.tap(find.byKey(const Key('logout')));
  await t.pumpAndSettle();
  await t.tap(find.byKey(const Key('logout-confirm')));
  await t.pumpAndSettle(const Duration(seconds: 3));
}

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();
  installLocalTestCa();

  if (mode == 'flow') {
    testWidgets('ADMIN flow: launch -> bad login -> login -> home -> every native module -> logout', (t) async {
      expect(testId, isNotEmpty);
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: MemorySessionStore()));
      await t.pumpAndSettle(const Duration(seconds: 2));
      await t.enterText(find.byKey(const Key('login-id')), testId);
      await t.enterText(find.byKey(const Key('login-secret')), 'definitely-wrong');
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 4));
      expect(find.text('Incorrect username or password.'), findsOneWidget);
      await t.tap(find.byKey(const Key('login-secret')));
      await t.pump();
      await t.enterText(find.byKey(const Key('login-secret')), '');
      await t.enterText(find.byKey(const Key('login-secret')), testSecret);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 6));
      expect(find.byType(NavigationBar), findsOneWidget);
      expect(find.byKey(const Key('home-overview')), findsOneWidget);
      // overview
      await openModule(t, 'overview');
      expect(find.text('Pending requests'), findsOneWidget);
      await back(t);
      // staff directory with search
      await openModule(t, 'staff_directory');
      expect(find.byKey(const Key('staff-search')), findsOneWidget);
      await t.enterText(find.byKey(const Key('staff-search')), 'ajee');
      await t.pump(const Duration(milliseconds: 700));
      await t.pumpAndSettle(const Duration(seconds: 4));
      expect(find.textContaining('Ajeesha'), findsWidgets);
      await back(t);
      // daily attendance
      await openModule(t, 'daily_attendance');
      expect(find.byKey(const Key('att-date')), findsOneWidget);
      await t.tap(find.text('Non teaching'));
      await t.pumpAndSettle(const Duration(seconds: 6));
      await back(t);
      // org chart (admin sees staff ids) and announcements tab
      await openModule(t, 'org_chart');
      final node = find.byWidgetPredicate((w) => w.key is ValueKey<String> && (w.key as ValueKey<String>).value.startsWith('node-'));
      await t.tap(node.first);
      await t.pumpAndSettle(const Duration(seconds: 4));
      await t.tap(find.byType(ListTile).first);
      await t.pumpAndSettle();
      expect(find.textContaining('Staff ID'), findsOneWidget, reason: 'admin sees the staff id');
      await t.tapAt(const Offset(10, 10));
      await t.pumpAndSettle();
      await back(t);
      await tab(t, 'Announcements');
      expect(find.byType(NavigationBar), findsOneWidget);
      // web-only module shows its reason (payroll is intentionally excluded)
      await tab(t, 'Modules');
      final pay = find.byKey(const Key('module-payroll_close.php'));
      await reveal(t, pay);
      await t.tap(pay);
      await t.pumpAndSettle();
      expect(find.textContaining('Payroll: sensitive salary'), findsOneWidget);
      await t.tapAt(const Offset(10, 10));
      await t.pumpAndSettle();
      await signOut(t);
      expect(find.byKey(const Key('login-id')), findsOneWidget);
    });

    testWidgets('ADMIN: session survives a restart (real secure storage) and is gone after logout', (t) async {
      SecureSessionStore fresh() => SecureSessionStore('admin');
      await fresh().clear();
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: fresh()));
      await t.pumpAndSettle(const Duration(seconds: 2));
      await t.enterText(find.byKey(const Key('login-id')), testId);
      await t.tap(find.byKey(const Key('login-secret')));
      await t.pump();
      await t.enterText(find.byKey(const Key('login-secret')), testSecret);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 6));
      expect(find.byType(NavigationBar), findsOneWidget);
      expect(await fresh().read(), isNotEmpty);
      await t.pumpWidget(const SizedBox());
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: fresh()));
      await t.pumpAndSettle(const Duration(seconds: 5));
      expect(find.byKey(const Key('login-id')), findsNothing, reason: 'stored session should skip login');
      await signOut(t);
      expect(await fresh().read(), isNull);
    });
  }

  if (mode == 'data') {
    testWidgets('ADMIN data: announcements include the student-audience item (admins see all active published items)', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Announcements');
      expect(find.text('[MOBILE TEST] Urgent maintenance tonight'), findsOneWidget);
      expect(find.text('[MOBILE TEST] Admin-only audience check'), findsOneWidget);
      expect(find.text('[MOBILE TEST] Draft not published'), findsNothing);
      expect(find.text('[MOBILE TEST] Future announcement'), findsNothing);
      expect(find.text('[MOBILE TEST] Expired announcement'), findsNothing);
    });
    testWidgets('ADMIN data: org chart root -> children, expand/collapse, search', (t) async {
      await signIn(t, MemorySessionStore());
      await openModule(t, 'org_chart');
      final root = find.byKey(const Key('node-1___1'));
      await t.tap(root);
      await t.pumpAndSettle(const Duration(seconds: 3));
      expect(find.byKey(const Key('node-1___2')), findsOneWidget);
      expect(find.byKey(const Key('node-2___4')), findsOneWidget);
      expect(find.byKey(const Key('node-3___7')), findsOneWidget);
      await t.tap(root);
      await t.pumpAndSettle();
      expect(find.byKey(const Key('node-1___2')), findsNothing);
      await t.enterText(find.byKey(const Key('org-search')), 'zzzzqq');
      await t.pump(const Duration(milliseconds: 600));
      await t.pumpAndSettle(const Duration(seconds: 3));
      expect(find.text('No matches'), findsOneWidget);
    });
    testWidgets('ADMIN data: a rejected stored session (live 401) returns to the login screen', (t) async {
      final store = MemorySessionStore();
      await store.write('0123456789abcdef0123456789abcdef');
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: store));
      await t.pumpAndSettle(const Duration(seconds: 4));
      expect(find.byKey(const Key('login-id')), findsOneWidget);
      expect(await store.read(), isNull);
    });
  }

  if (mode == 'menu_global') {
    testWidgets('ADMIN menus (Global): every live web module is listed (native + web-only)', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Modules');
      expect(find.textContaining('136 of 136 web modules are enabled'), findsNothing); // footer is at the very end of the list
      await reveal(t, find.textContaining('136 of 136 web modules are enabled'));
      expect(find.textContaining('136 of 136 web modules are enabled'), findsOneWidget);
      for (final k in ['overview', 'staff_directory', 'daily_attendance', 'org_chart']) {
        await reveal(t, find.byKey(Key('module-$k')));
        expect(find.byKey(Key('module-$k')), findsOneWidget, reason: k);
      }
    });
  }

  if (mode == 'menu_limited') {
    // the limited admin holds rights for dashboard / staff report / daily attendance but NOT org chart or announcements
    testWidgets('ADMIN menus (limited rights): only authorised modules; no org chart, no announcements tab', (t) async {
      await signIn(t, MemorySessionStore());
      expect(find.byType(NavigationBar), findsOneWidget);
      expect(navItem('Announcements'), findsNothing);
      await tab(t, 'Modules');
      for (final k in ['overview', 'staff_directory', 'daily_attendance']) {
        await reveal(t, find.byKey(Key('module-$k')));
        expect(find.byKey(Key('module-$k')), findsOneWidget, reason: k);
      }
      expect(find.byKey(const Key('module-org_chart')), findsNothing);
      expect(find.textContaining('of 136 web modules are enabled'), findsNothing);
      await reveal(t, find.textContaining('of 136 web modules are enabled'));
      expect(find.textContaining('136 of 136'), findsNothing, reason: 'a limited admin must not see every module');
    });
  }

  if (mode == 'empty') {
    testWidgets('ADMIN empty: no announcements and no org chart show friendly empty states', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Announcements');
      expect(find.text('No announcements'), findsOneWidget);
      await openModule(t, 'org_chart');
      expect(find.text('No organization chart yet'), findsOneWidget);
    });
  }

  if (mode == 'down') {
    testWidgets('ADMIN server unavailable: sign-in shows a clear network error and the form stays usable', (t) async {
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: MemorySessionStore()));
      await t.pumpAndSettle(const Duration(seconds: 2));
      await t.enterText(find.byKey(const Key('login-id')), testId);
      await t.tap(find.byKey(const Key('login-secret')));
      await t.pump();
      await t.enterText(find.byKey(const Key('login-secret')), testSecret);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 25));
      expect(find.textContaining('No internet connection'), findsOneWidget);
    });
  }

  if (mode == 'shots') {
    testWidgets('ADMIN screenshots: hold each screen so adb can capture it', (t) async {
      Future<void> hold() => t.binding.delayed(const Duration(seconds: 6));
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: MemorySessionStore()));
      await t.pumpAndSettle(const Duration(seconds: 2));
      await hold();
      await t.enterText(find.byKey(const Key('login-id')), testId);
      await t.tap(find.byKey(const Key('login-secret')));
      await t.pump();
      await t.enterText(find.byKey(const Key('login-secret')), testSecret);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 6));
      await hold(); // home
      await tab(t, 'Modules');
      await hold(); // modules
      await openModule(t, 'staff_directory');
      await hold();
      await back(t);
      await openModule(t, 'daily_attendance');
      await hold();
      await back(t);
      await tab(t, 'Account');
      await hold();
    });
  }
}
