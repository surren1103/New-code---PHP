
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

AppConfig cfg() => AppConfig(role: AppRole.staff);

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
    testWidgets('STAFF flow: launch -> bad login -> login -> home -> every native module -> logout', (t) async {
      expect(testId, isNotEmpty);
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: MemorySessionStore()));
      await t.pumpAndSettle(const Duration(seconds: 2));
      expect(find.byKey(const Key('login-id')), findsOneWidget);
      await t.enterText(find.byKey(const Key('login-id')), testId);
      await t.enterText(find.byKey(const Key('login-secret')), 'definitely-wrong');
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 4));
      expect(find.text('Incorrect Staff ID or PIN.'), findsOneWidget);
      await t.tap(find.byKey(const Key('login-secret')));
      await t.pump();
      await t.enterText(find.byKey(const Key('login-secret')), '');
      await t.enterText(find.byKey(const Key('login-secret')), testSecret);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 6));
      // Home
      expect(find.byType(NavigationBar), findsOneWidget);
      expect(find.text('Latest announcements'), findsOneWidget);
      expect(find.byKey(const Key('home-leave')), findsOneWidget);
      // Modules: grouped by the web categories, search works
      await tab(t, 'Modules');
      expect(find.byKey(const Key('module-search')), findsOneWidget);
      await t.enterText(find.byKey(const Key('module-search')), 'attend');
      await t.pumpAndSettle();
      expect(find.byKey(const Key('module-attendance')), findsOneWidget);
      await t.enterText(find.byKey(const Key('module-search')), '');
      await t.pumpAndSettle();
      // Attendance
      await openModule(t, 'attendance');
      expect(find.text('Working days'), findsOneWidget);
      await t.tap(find.byKey(const Key('att-prev')));
      await t.pumpAndSettle(const Duration(seconds: 4));
      expect(find.text('Working days'), findsOneWidget);
      await back(t);
      // Leave
      await openModule(t, 'leave');
      expect(find.textContaining('Leave available'), findsWidgets);
      await back(t);
      // Payslips / circulars / profile
      await openModule(t, 'payslip');
      expect(find.text('Payslips'), findsOneWidget);
      await back(t);
      await openModule(t, 'circulars');
      expect(find.text('Circulars'), findsWidgets);
      await back(t);
      await openModule(t, 'profile');
      expect(find.text('Staff ID $testId'), findsWidgets);
      expect(find.textContaining('Salary'), findsNothing);
      await back(t);
      // Org chart: lazy expand; staff must not see other staff ids
      await openModule(t, 'org_chart');
      final node = find.byWidgetPredicate((w) => w.key is ValueKey<String> && (w.key as ValueKey<String>).value.startsWith('node-'));
      expect(node, findsWidgets);
      await t.tap(node.first);
      await t.pumpAndSettle(const Duration(seconds: 4));
      await t.tap(find.byType(ListTile).first);
      await t.pumpAndSettle();
      expect(find.textContaining('Staff ID'), findsNothing, reason: 'staff must not see other staff IDs');
      await t.tapAt(const Offset(10, 10));
      await t.pumpAndSettle();
      await back(t);
      await signOut(t);
      expect(find.byKey(const Key('login-id')), findsOneWidget);
    });

    testWidgets('STAFF: session survives a restart (real secure storage) and is gone after logout', (t) async {
      SecureSessionStore fresh() => SecureSessionStore('staff');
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
      expect(find.byType(NavigationBar), findsOneWidget);
      await signOut(t);
      expect(await fresh().read(), isNull);
      await t.pumpWidget(const SizedBox());
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: fresh()));
      await t.pumpAndSettle(const Duration(seconds: 3));
      expect(find.byKey(const Key('login-id')), findsOneWidget);
    });
  }

  if (mode == 'data') {
    testWidgets('STAFF data: announcements show only active published items, ordered by priority', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Announcements');
      expect(find.text('[MOBILE TEST] Urgent maintenance tonight'), findsOneWidget);
      expect(find.text('[MOBILE TEST] Annual leave reminder'), findsOneWidget);
      expect(find.text('[MOBILE TEST] Library hours updated'), findsOneWidget);
      expect(find.text('[MOBILE TEST] Draft not published'), findsNothing);
      expect(find.text('[MOBILE TEST] Future announcement'), findsNothing);
      expect(find.text('[MOBILE TEST] Expired announcement'), findsNothing);
      expect(find.text('[MOBILE TEST] Admin-only audience check'), findsNothing, reason: 'student-only item must not reach staff');
      final u = t.getTopLeft(find.text('[MOBILE TEST] Urgent maintenance tonight')).dy;
      final i = t.getTopLeft(find.text('[MOBILE TEST] Annual leave reminder')).dy;
      final n = t.getTopLeft(find.text('[MOBILE TEST] Library hours updated')).dy;
      expect(u < i && i < n, isTrue, reason: 'urgent, important, normal');
      expect(find.text('URGENT'), findsOneWidget);
      expect(find.text('IMPORTANT'), findsOneWidget);
    });

    testWidgets('STAFF data: org chart root -> children, expand/collapse, search', (t) async {
      await signIn(t, MemorySessionStore());
      await openModule(t, 'org_chart');
      final root = find.byKey(const Key('node-1___1'));
      expect(root, findsOneWidget);
      await t.tap(root);
      await t.pumpAndSettle(const Duration(seconds: 3));
      expect(find.byKey(const Key('node-1___2')), findsOneWidget);
      await t.tap(root);
      await t.pumpAndSettle();
      expect(find.byKey(const Key('node-1___2')), findsNothing);
      await t.enterText(find.byKey(const Key('org-search')), 'chem');
      await t.pump(const Duration(milliseconds: 600));
      await t.pumpAndSettle(const Duration(seconds: 3));
      expect(find.text('Departments & designations'), findsOneWidget);
      await t.enterText(find.byKey(const Key('org-search')), 'zzzzqq');
      await t.pump(const Duration(milliseconds: 600));
      await t.pumpAndSettle(const Duration(seconds: 3));
      expect(find.text('No matches'), findsOneWidget);
    });

    testWidgets('STAFF data: a rejected stored session (live 401) returns to the login screen', (t) async {
      final store = MemorySessionStore();
      await store.write('0123456789abcdef0123456789abcdef');
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: store));
      await t.pumpAndSettle(const Duration(seconds: 4));
      expect(find.byKey(const Key('login-id')), findsOneWidget);
      expect(await store.read(), isNull);
    });
  }

  if (mode == 'menu_more') {
    // an account with additional web rights (attendance, leave, payslip, circular, profile ...)
    testWidgets('STAFF menus (more rights): permitted modules appear, others do not', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Modules');
      for (final k in ['profile', 'attendance', 'leave', 'payslip', 'circulars', 'org_chart']) {
        await reveal(t, find.byKey(Key('module-$k')));
        expect(find.byKey(Key('module-$k')), findsOneWidget, reason: k);
      }
      expect(find.byKey(const Key('module-staff_directory')), findsNothing);
      expect(find.byKey(const Key('module-overview')), findsNothing);
      await reveal(t, find.byKey(const Key('module-leave_request.php')));
      expect(find.byKey(const Key('module-leave_request.php')), findsOneWidget, reason: 'web-only module still listed with its reason');
    });
  }

  if (mode == 'menu_limited') {
    // an account that only holds the open Dashboard right: nothing but Home, announcements and the org chart
    testWidgets('STAFF menus (limited rights): only the permitted modules appear', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Modules');
      expect(find.byKey(const Key('module-attendance')), findsNothing);
      expect(find.byKey(const Key('module-leave')), findsNothing);
      expect(find.byKey(const Key('module-payslip')), findsNothing);
      expect(find.byKey(const Key('module-circulars')), findsNothing);
      expect(find.byKey(const Key('module-profile')), findsNothing);
      expect(find.byKey(const Key('module-leave_request.php')), findsNothing);
      expect(find.byKey(const Key('home-leave')), findsNothing);
    });
  }

  if (mode == 'empty') {
    testWidgets('STAFF empty: no announcements and no org chart show friendly empty states', (t) async {
      await signIn(t, MemorySessionStore());
      await tab(t, 'Announcements');
      expect(find.text('No announcements'), findsOneWidget);
      await openModule(t, 'org_chart');
      expect(find.text('No organization chart yet'), findsOneWidget);
    });
  }

  if (mode == 'down') {
    testWidgets('STAFF server unavailable: sign-in shows a clear network error and the form stays usable', (t) async {
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg(), store: MemorySessionStore()));
      await t.pumpAndSettle(const Duration(seconds: 2));
      await t.enterText(find.byKey(const Key('login-id')), testId);
      await t.tap(find.byKey(const Key('login-secret')));
      await t.pump();
      await t.enterText(find.byKey(const Key('login-secret')), testSecret);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle(const Duration(seconds: 25));
      expect(find.byKey(const Key('login-message')), findsOneWidget);
      expect(find.textContaining('No internet connection'), findsOneWidget);
      expect(find.byKey(const Key('login-submit')), findsOneWidget);
    });
  }

  if (mode == 'shots') {
    testWidgets('STAFF screenshots: hold each screen so adb can capture it', (t) async {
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
      await openModule(t, 'attendance');
      await hold(); // attendance
      await back(t);
      await openModule(t, 'leave');
      await hold(); // leave
      await back(t);
      await tab(t, 'Announcements');
      await hold();
      await tab(t, 'Account');
      await hold();
    });
  }
}
