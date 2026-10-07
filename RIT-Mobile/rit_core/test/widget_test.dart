import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'fixtures.dart';
import 'support.dart';

Map<String, dynamic> ann(int id, String title, String prio, {String? link}) => {
      'id': id,
      'title': title,
      'message': 'Message for $title',
      'priority': prio,
      'link_url': link,
      'link_label': link == null ? null : 'Apply now',
      'has_attachment': false,
      'posted': '2026-10-03 09:00:00',
      'expires': '2026-10-15 18:00:00'
    };

Map<String, dynamic> node(String k, int kids, int people) => {'key': k, 'department': 'CHEMISTRY', 'designation': 'Professor $k', 'child_count': kids, 'member_count': people, 'level': 1};

FakeServer baseServer({AppRole role = AppRole.staff, bool signedIn = true, Map<String, dynamic>? modules}) {
  final s = FakeServer(role: role)..signedIn = signedIn;
  http.Response ok(Map<String, dynamic> j) => FakeServer.json(j);
  s.routes['GET modules.php'] = (_) => ok(modules ?? (role == AppRole.staff ? staffModulesJson() : adminModulesJson()));
  s.routes['GET announcements.php'] = (_) => ok({'ok': true, 'announcements': [ann(1, 'Server maintenance', 'urgent', link: 'https://example.org/x'), ann(2, 'Annual Leave Reminder', 'important'), ann(3, 'Library hours', 'normal')]});
  s.routes['GET orgchart.php'] = (r) {
    final q = r.url.queryParameters;
    if (q.containsKey('parent')) return ok({'ok': true, 'children': [node('1___2', 0, 1)]});
    if (q.containsKey('members')) {
      return ok({'ok': true, 'has_more': false, 'members': [{'pid': 5, 'name': 'Ms Ajeesha T L', 'designation': 'Professor', 'department': 'CHEMISTRY', 'has_photo': false, if (role == AppRole.admin) 'staff_id': '10252'}]});
    }
    if (q.containsKey('q')) return ok({'ok': true, 'nodes': [], 'members': [{'pid': 5, 'name': 'Ms Ajeesha T L', 'designation': 'Professor', 'department': 'CHEMISTRY', 'has_photo': false}]});
    return ok({'ok': true, 'organization': 'Rajalakshmi Institute of Technology', 'configured': true, 'roots': [node('1___1', 1, 1)]});
  };
  s.routes['GET pre_leave_options.php'] = (_) => ok({'ok': true, 'today': '2026-11-17', 'kinds': [{'value': 'Personal', 'label': 'Personal leave'}], 'od_types': [], 'modes': [{'value': 'single', 'label': 'One day'}], 'sessions': [{'value': 'fullday', 'label': 'Full day'}], 'window': {'single_first': '2026-11-17', 'single_last': '2027-11-17', 'multi_first': '2026-11-18', 'multi_last_start': '2027-11-16', 'multi_last_end': '2027-11-17'}, 'non_working_dates': [], 'forenoon_not_available_today': false, 'reason_max_length': 500});
  s.routes['GET staff_profile.php'] = (_) => ok(profileJson());
  s.routes['GET staff_attendance.php'] = (r) => ok(attendanceJson(from: r.url.queryParameters['m1'] ?? '2026-09-26', to: r.url.queryParameters['m2'] ?? '2026-09-30'));
  s.routes['GET staff_leave.php'] = (_) => ok(leaveJson());
  s.routes['GET staff_payslips.php'] = (_) => ok(payslipsJson());
  s.routes['GET staff_circulars.php'] = (_) => ok(circularsJson());
  s.routes['GET admin_overview.php'] = (_) => ok(overviewJson());
  s.routes['GET admin_staff.php'] = (r) => ok(staffListJson(page: int.parse(r.url.queryParameters['page'] ?? '0'), more: (r.url.queryParameters['page'] ?? '0') == '0'));
  s.routes['GET admin_attendance.php'] = (r) => ok(dailyJson(page: int.parse(r.url.queryParameters['page'] ?? '0')));
  return s;
}

Future<MemorySessionStore> pumpApp(WidgetTester t, FakeServer s, {Size size = const Size(390, 800), bool stored = true}) async {
  t.view.physicalSize = size * 2;
  t.view.devicePixelRatio = 2;
  addTearDown(t.view.reset);
  final store = MemorySessionStore();
  if (stored) await store.write('sess9');
  final cfg = AppConfig(role: s.role, origin: 'https://example.test');
  await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg, store: store, client: ApiClient(config: cfg, store: store, client: s.client, timeout: const Duration(seconds: 2)), appInfo: Future.value(const AppInfo(version: '1.0.0', build: '1'))));
  await t.pumpAndSettle();
  return store;
}

Finder navItem(String label) => find.descendant(of: find.byType(NavigationBar), matching: find.text(label));

Future<void> tab(WidgetTester t, String label) async {
  await t.tap(navItem(label));
  await t.pumpAndSettle();
}


/// ListView children are built lazily: jump to the top of the visible list, then scroll down until [f] is on screen.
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

/// Modules tab -> tap a module tile -> its screen.
Future<void> openModule(WidgetTester t, String nativeKey) async {
  await tab(t, 'Modules');
  final tile = find.byKey(Key('module-$nativeKey'));
  await reveal(t, tile);
  await t.tap(tile);
  await t.pumpAndSettle();
}

void main() {
  group('login', () {
    testWidgets('shows the login screen with branding and version when signed out', (t) async {
      await pumpApp(t, baseServer(signedIn: false), stored: false);
      expect(find.text('RIT Staff'), findsWidgets);
      expect(find.byKey(const Key('login-id')), findsOneWidget);
      expect(find.text('RIT Staff v1.0.0 (build 1)'), findsOneWidget);
    });
    testWidgets('empty fields show a validation message and send nothing', (t) async {
      final s = baseServer(signedIn: false);
      await pumpApp(t, s, stored: false);
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle();
      expect(find.text('Enter your ID and password.'), findsOneWidget);
      expect(s.requests.where((r) => r.method == 'POST'), isEmpty);
    });
    testWidgets('wrong PIN shows an error and stays on login', (t) async {
      await pumpApp(t, baseServer(signedIn: false), stored: false);
      await t.enterText(find.byKey(const Key('login-id')), '10024');
      await t.enterText(find.byKey(const Key('login-secret')), 'wrong');
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle();
      expect(find.text('Incorrect Staff ID or PIN.'), findsOneWidget);
      expect(find.byKey(const Key('login-id')), findsOneWidget);
    });
    testWidgets('PIN is hidden until the eye is pressed', (t) async {
      await pumpApp(t, baseServer(signedIn: false), stored: false);
      EditableText field() => t.widget<EditableText>(find.descendant(of: find.byKey(const Key('login-secret')), matching: find.byType(EditableText)));
      expect(field().obscureText, isTrue);
      await t.tap(find.byTooltip('Show'));
      await t.pump();
      expect(field().obscureText, isFalse);
    });
    testWidgets('correct credentials reach the home shell and the cookie is stored, not the PIN', (t) async {
      final s = baseServer(signedIn: false);
      final store = await pumpApp(t, s, stored: false);
      await t.enterText(find.byKey(const Key('login-id')), '10024');
      await t.enterText(find.byKey(const Key('login-secret')), '1234');
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle();
      expect(find.byType(NavigationBar), findsOneWidget);
      expect(await store.read(), 'sess9');
    });
    testWidgets('network failure during login shows a friendly message', (t) async {
      final s = baseServer(signedIn: false)..offline = true;
      await pumpApp(t, s, stored: false);
      await t.enterText(find.byKey(const Key('login-id')), '10024');
      await t.enterText(find.byKey(const Key('login-secret')), '1234');
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle();
      expect(find.textContaining('No internet connection'), findsOneWidget);
    });
    testWidgets('admin app shows admin wording', (t) async {
      await pumpApp(t, baseServer(role: AppRole.admin, signedIn: false), stored: false);
      expect(find.text('RIT-Admin'), findsWidgets);
      expect(find.text('Username'), findsOneWidget);
      expect(find.text('Password'), findsOneWidget);
    });
  });

  group('home and navigation', () {
    testWidgets('staff has Home, Modules, Announcements and Account tabs', (t) async {
      await pumpApp(t, baseServer());
      for (final l in ['Home', 'Modules', 'Announcements', 'Account']) {
        expect(navItem(l), findsOneWidget);
      }
    });
    testWidgets('staff home: greeting, leave balance, latest announcements, shortcuts to permitted modules only', (t) async {
      await pumpApp(t, baseServer());
      expect(find.text('Ms Test Person'), findsOneWidget);
      expect(find.byKey(const Key('home-leave')), findsOneWidget);
      expect(find.textContaining('Leave available · 11 days'), findsOneWidget);
      expect(find.text('Server maintenance'), findsOneWidget);
      await reveal(t, find.byKey(const Key('shortcut-org_chart')));
      for (final k in ['attendance', 'leave', 'profile', 'payslip', 'circulars', 'org_chart']) {
        expect(find.byKey(Key('shortcut-$k')), findsOneWidget, reason: k);
      }
      expect(find.byKey(const Key('shortcut-overview')), findsNothing);
    });
    testWidgets('a limited staff user only gets shortcuts for what the server granted', (t) async {
      final s = baseServer(modules: staffModulesJson(leave: false, payslip: false, circulars: false, orgChart: false, profile: false, web: false));
      await pumpApp(t, s);
      await reveal(t, find.byKey(const Key('shortcut-attendance')));
      expect(find.byKey(const Key('shortcut-attendance')), findsOneWidget);
      expect(find.byKey(const Key('shortcut-leave')), findsNothing);
      expect(find.byKey(const Key('shortcut-payslip')), findsNothing);
      expect(find.byKey(const Key('home-leave')), findsNothing);
      expect(s.requests.where((r) => r.url.path.endsWith('staff_leave.php')), isEmpty, reason: 'no leave request when the module is not granted');
    });
    testWidgets('admin home: overview card and admin shortcuts', (t) async {
      await pumpApp(t, baseServer(role: AppRole.admin));
      expect(find.byKey(const Key('home-overview')), findsOneWidget);
      expect(find.text('453'), findsOneWidget);
      await reveal(t, find.byKey(const Key('shortcut-org_chart')));
      for (final k in ['overview', 'staff_directory', 'daily_attendance', 'org_chart']) {
        expect(find.byKey(Key('shortcut-$k')), findsOneWidget, reason: k);
      }
    });
    testWidgets('the Announcements tab is hidden when the account may not read announcements', (t) async {
      await pumpApp(t, baseServer(role: AppRole.admin, modules: adminModulesJson(announcements: false)));
      expect(navItem('Announcements'), findsNothing);
      expect(navItem('Modules'), findsOneWidget);
    });
    testWidgets('an account with no modules at all still gets a working home, modules and account', (t) async {
      await pumpApp(t, baseServer(modules: {'ok': true, 'role': 'staff', 'categories': [], 'total_live_menu_rows': 0, 'permitted_rows': 0}));
      expect(find.text('Ms Test Person'), findsOneWidget);
      await tab(t, 'Modules');
      expect(find.text('No modules available'), findsOneWidget);
      await tab(t, 'Account');
      expect(find.byKey(const Key('logout')), findsOneWidget);
      expect(t.takeException(), isNull);
    });
    testWidgets('Android back from another tab returns to Home, not out of the app', (t) async {
      await pumpApp(t, baseServer());
      await tab(t, 'Account');
      expect(find.byKey(const Key('logout')), findsOneWidget);
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      expect(find.text('Latest announcements'), findsOneWidget);
    });
    testWidgets('Android back from a module page returns to the Modules tab', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'profile');
      expect(find.text('Staff ID 10024'), findsWidgets);
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      expect(find.byKey(const Key('module-search')), findsOneWidget);
    });
    testWidgets('app restart with a stored valid session skips login', (t) async {
      await pumpApp(t, baseServer());
      expect(find.byKey(const Key('login-id')), findsNothing);
      expect(find.byType(NavigationBar), findsOneWidget);
    });
    testWidgets('a stored session the server rejects shows login', (t) async {
      await pumpApp(t, baseServer(signedIn: false));
      expect(find.byKey(const Key('login-id')), findsOneWidget);
    });
    testWidgets('a failing modules call on Home shows an error with retry', (t) async {
      var fail = true;
      final s = baseServer();
      final good = s.routes['GET modules.php']!;
      s.routes['GET modules.php'] = (r) => fail ? http.Response('x', 500) : good(r);
      await pumpApp(t, s);
      expect(find.text('Something went wrong'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(find.text('Ms Test Person'), findsOneWidget);
    });
  });

  group('modules screen', () {
    testWidgets('lists the web categories and marks modules without a mobile screen as web portal items', (t) async {
      await pumpApp(t, baseServer());
      await tab(t, 'Modules');
      for (final c in ['Profile', 'Attendance', 'Payslip', 'Leave Requests', 'Organization']) {
        await reveal(t, find.byKey(Key('cat-$c')));
        expect(find.byKey(Key('cat-$c')), findsOneWidget, reason: c);
      }
      await reveal(t, find.textContaining('9 of 42 web modules are enabled'));
      expect(find.textContaining('9 of 42 web modules are enabled'), findsOneWidget);
      await reveal(t, find.text('Pin Change'));
      expect(find.text('Pin Change'), findsOneWidget);
      await reveal(t, find.text('Post-Leave Request'));
      expect(find.text('Web portal'), findsWidgets);
    });
    testWidgets('a web-only module opens an explanation sheet with the exact reason and an open-in-web button', (t) async {
      await pumpApp(t, baseServer());
      await tab(t, 'Modules');
      final tile = find.byKey(const Key('module-defaulter_request.php'));
      await reveal(t, tile);
      await t.tap(tile);
      await t.pumpAndSettle();
      expect(find.text('Available on the web portal only'), findsOneWidget);
      expect(find.textContaining('printed/PDF/Excel document layout'), findsOneWidget);
      expect(find.text('Open in web portal'), findsOneWidget);
    });
    testWidgets('search finds modules by title and category, hides the rest, and can be cleared', (t) async {
      await pumpApp(t, baseServer());
      await tab(t, 'Modules');
      await t.enterText(find.byKey(const Key('module-search')), 'attend');
      await t.pumpAndSettle();
      expect(find.byKey(const Key('module-attendance')), findsOneWidget);
      expect(find.byKey(const Key('module-payslip')), findsNothing);
      await t.enterText(find.byKey(const Key('module-search')), 'leave');
      await t.pumpAndSettle();
      expect(find.byKey(const Key('module-leave')), findsOneWidget);
      expect(find.byKey(const Key('module-pre_leave')), findsOneWidget);
      expect(find.byKey(const Key('module-attendance')), findsNothing);
      await t.enterText(find.byKey(const Key('module-search')), 'zzzz');
      await t.pumpAndSettle();
      expect(find.text('No matching modules'), findsOneWidget);
      await t.tap(find.byTooltip('Clear search'));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('module-attendance')), findsOneWidget);
    });
    testWidgets('different permissions give different module lists (limited vs richer staff)', (t) async {
      await pumpApp(t, baseServer(modules: staffModulesJson(leave: false, payslip: false, circulars: false, orgChart: false, web: false, preLeave: false)));
      await tab(t, 'Modules');
      expect(find.byKey(const Key('module-attendance')), findsOneWidget);
      expect(find.byKey(const Key('module-payslip')), findsNothing);
      expect(find.byKey(const Key('module-leave')), findsNothing);
      expect(find.byKey(const Key('module-pre_leave')), findsNothing);
    });
    testWidgets('admin modules: native admin screens plus web-only payroll with its reason', (t) async {
      await pumpApp(t, baseServer(role: AppRole.admin));
      await tab(t, 'Modules');
      await reveal(t, find.byKey(const Key('module-daily_attendance')));
      expect(find.byKey(const Key('module-staff_directory')), findsOneWidget);
      expect(find.byKey(const Key('module-daily_attendance')), findsOneWidget);
      final pay = find.byKey(const Key('module-payroll_close.php'));
      await reveal(t, pay);
      await t.tap(pay);
      await t.pumpAndSettle();
      expect(find.textContaining('Payroll: sensitive salary'), findsOneWidget);
    });
    testWidgets('modules failure is an error state with retry; loading shows a spinner', (t) async {
      final s = baseServer();
      final gate = Completer<http.Response>();
      s.routes['GET modules.php'] = (_) => gate.future;
      t.view.physicalSize = const Size(780, 1600);
      t.view.devicePixelRatio = 2;
      addTearDown(t.view.reset);
      final store = MemorySessionStore()..write('sess9');
      final cfg = AppConfig(role: AppRole.staff, origin: 'https://example.test');
      await t.pumpWidget(RitApp(key: UniqueKey(), config: cfg, store: store, client: ApiClient(config: cfg, store: store, client: s.client)));
      await t.pump();
      await t.pump(const Duration(milliseconds: 100));
      await t.tap(navItem('Modules'));
      await t.pump(const Duration(milliseconds: 100));
      expect(find.byKey(const Key('loading')), findsWidgets);
      gate.complete(http.Response('x', 503));
      await t.pumpAndSettle();
      expect(find.text('Something went wrong'), findsWidgets);
    });
  });

  group('profile module', () {
    testWidgets('shows the profile summary and no sensitive fields', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'profile');
      expect(find.text('Ms Test Person'), findsWidgets);
      expect(find.text('Assistant Professor · CCE  (since 28 Jan 2016)'), findsOneWidget);
      expect(find.text('test@example.org'), findsOneWidget);
      expect(find.textContaining('Salary'), findsNothing);
      expect(find.textContaining('Aadhaar'), findsNothing);
    });
    testWidgets('error then retry; 403 shows access denied without a retry button', (t) async {
      var fail = true;
      final s = baseServer();
      s.routes['GET staff_profile.php'] = (_) => fail ? http.Response('x', 500) : FakeServer.json(profileJson());
      await pumpApp(t, s);
      await openModule(t, 'profile');
      expect(find.text('Something went wrong'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(find.text('Email'), findsOneWidget);
      final s2 = baseServer()..routes['GET staff_profile.php'] = (_) => FakeServer.json({'ok': false}, 403);
      await pumpApp(t, s2);
      await openModule(t, 'profile');
      expect(find.text('Access denied'), findsOneWidget);
      expect(find.text('Try again'), findsNothing);
    });
  });

  group('attendance module', () {
    testWidgets('shows the period, totals and days with notes; non-applicable days are skipped', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'attendance');
      expect(find.text('26 Sep 2026 – 30 Sep 2026'), findsOneWidget);
      expect(find.text('Working days'), findsOneWidget);
      expect(find.text('Unauthorized: Ab'), findsOneWidget);
      expect(find.text('Weekly Off'), findsOneWidget);
      expect(find.text('29 Sep 2026'), findsNothing);
    });
    testWidgets('previous period asks the server for the previous cycle; next is disabled in the current cycle', (t) async {
      final s = baseServer();
      await pumpApp(t, s);
      await openModule(t, 'attendance');
      expect(t.widget<IconButton>(find.byKey(const Key('att-next'))).onPressed, isNull);
      await t.tap(find.byKey(const Key('att-prev')));
      await t.pumpAndSettle();
      final last = s.requests.lastWhere((r) => r.url.path.endsWith('staff_attendance.php'));
      expect(last.url.queryParameters, {'m1': '2026-08-26', 'm2': '2026-09-25'});
      expect(t.widget<IconButton>(find.byKey(const Key('att-next'))).onPressed, isNotNull);
    });
    testWidgets('empty period, error with retry, and 403', (t) async {
      final s = baseServer()..routes['GET staff_attendance.php'] = (_) => FakeServer.json({...attendanceJson(), 'days': []});
      await pumpApp(t, s);
      await openModule(t, 'attendance');
      expect(find.text('No attendance records'), findsOneWidget);
      final s2 = baseServer()..routes['GET staff_attendance.php'] = (_) => http.Response('x', 500);
      await pumpApp(t, s2);
      await openModule(t, 'attendance');
      expect(find.text('Something went wrong'), findsOneWidget);
      final s3 = baseServer()..routes['GET staff_attendance.php'] = (_) => FakeServer.json({'ok': false}, 403);
      await pumpApp(t, s3);
      await openModule(t, 'attendance');
      expect(find.text('Access denied'), findsOneWidget);
    });
  });

  group('leave module', () {
    testWidgets('balance and the three request lists with status chips', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'leave');
      expect(find.textContaining('Leave available · 11 days'), findsWidgets);
      expect(find.text('Pending'), findsOneWidget);
      expect(find.text('Approved'), findsOneWidget);
      expect(find.text('Rejected'), findsOneWidget);
      expect(find.text('LR6 · Personal'), findsOneWidget);
      expect(find.text('Leave requests'), findsOneWidget);
      expect(find.text('Post-leave requests'), findsOneWidget);
      expect(find.text('Permission requests'), findsOneWidget);
      expect(find.text('Apply or cancel on the web portal'), findsOneWidget);
    });
    testWidgets('no recent requests -> friendly empty text but the balance remains', (t) async {
      final s = baseServer()..routes['GET staff_leave.php'] = (_) => FakeServer.json(leaveJson(empty: true));
      await pumpApp(t, s);
      await openModule(t, 'leave');
      expect(find.text('No recent requests'), findsOneWidget);
      expect(find.textContaining('Leave available'), findsWidgets);
    });
    testWidgets('error with retry', (t) async {
      var fail = true;
      final s = baseServer();
      s.routes['GET staff_leave.php'] = (_) => fail ? http.Response('x', 503) : FakeServer.json(leaveJson());
      await pumpApp(t, s);
      await openModule(t, 'leave');
      expect(find.text('Something went wrong'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(find.text('LR6 · Personal'), findsOneWidget);
    });
  });

  group('post-leave module', () {
    FakeServer withPostLeave({bool postLeave = true}) {
      final s = baseServer(modules: staffModulesJson(postLeave: postLeave));
      s.routes['GET staff_leave.php'] = (_) => FakeServer.json(leaveJson(richPostLeave: true));
      return s;
    }

    testWidgets('opens from Modules and shows history, status, reason and per-day detail', (t) async {
      await pumpApp(t, withPostLeave());
      await openModule(t, 'post_leave');
      expect(find.text('Post-Leave requests'), findsWidgets);
      expect(find.byKey(const Key('postleave-PL3')), findsOneWidget);
      expect(find.byKey(const Key('postleave-PL4')), findsOneWidget);
      expect(find.text('Approved'), findsOneWidget);
      expect(find.text('Pending'), findsOneWidget);
      expect(find.text('Absent - Personal'), findsOneWidget);
      expect(find.text('Reason: Was unwell, forgot to apply'), findsOneWidget);
      expect(find.text('2026-09-02 (forenoon): LOP'), findsOneWidget);
      expect(find.text('ok'), findsOneWidget); // approver comment
      // the app has no submit form yet: nothing on this screen can create a request
      expect(find.byType(TextField), findsNothing);
      expect(find.byKey(const Key('postleave-new')), findsOneWidget);
    });

    testWidgets('empty state', (t) async {
      final s = withPostLeave()..routes['GET staff_leave.php'] = (_) => FakeServer.json(leaveJson(empty: true));
      await pumpApp(t, s);
      await openModule(t, 'post_leave');
      expect(find.byKey(const Key('postleave-empty')), findsOneWidget);
      expect(find.text('No post-leave requests'), findsOneWidget);
    });

    testWidgets('error with retry, then data', (t) async {
      var fail = true;
      final s = withPostLeave()..routes['GET staff_leave.php'] = (_) => fail ? http.Response('x', 503) : FakeServer.json(leaveJson());
      await pumpApp(t, s);
      await openModule(t, 'post_leave');
      expect(find.text('Try again'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('postleave-PL3')), findsOneWidget);
    });

    testWidgets('pull-to-refresh reloads the list', (t) async {
      var calls = 0;
      final s = withPostLeave()
        ..routes['GET staff_leave.php'] = (_) {
          calls++;
          return FakeServer.json(leaveJson());
        };
      await pumpApp(t, s);
      await openModule(t, 'post_leave');
      final before = calls;
      await t.fling(find.byType(ListView).last, const Offset(0, 400), 1000);
      await t.pumpAndSettle();
      expect(calls, greaterThan(before));
    });

    testWidgets('permission: without the right the module and the Leave shortcut are absent', (t) async {
      await pumpApp(t, withPostLeave(postLeave: false));
      await tab(t, 'Modules');
      expect(find.byKey(const Key('module-post_leave')), findsNothing);
      await openModule(t, 'leave');
      expect(find.byKey(const Key('leave-open-postleave')), findsNothing);
    });

    testWidgets('Leave screen links to Post-Leave next to Pre-Leave, and Pre-Leave is untouched', (t) async {
      await pumpApp(t, withPostLeave());
      await openModule(t, 'leave');
      await reveal(t, find.byKey(const Key('leave-open-postleave')));
      expect(find.byKey(const Key('leave-new-prelave')), findsOneWidget);
      await t.tap(find.byKey(const Key('leave-open-postleave')));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('postleave-PL3')), findsOneWidget);
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      await reveal(t, find.byKey(const Key('leave-new-prelave')));
      await t.tap(find.byKey(const Key('leave-new-prelave')));
      await t.pumpAndSettle();
      expect(find.byType(PreLeaveScreen), findsOneWidget);
    });

    testWidgets('session expiring while the screen is open sends the user back to login', (t) async {
      var expired = false;
      final s = withPostLeave()..routes['GET staff_leave.php'] = (_) => expired ? FakeServer.json({'ok': false}, 401) : FakeServer.json(leaveJson(richPostLeave: true));
      await pumpApp(t, s);
      await openModule(t, 'post_leave');
      expect(find.byKey(const Key('postleave-PL3')), findsOneWidget);
      expired = true;
      await t.fling(find.byType(ListView).last, const Offset(0, 400), 1000);
      await t.pumpAndSettle();
      expect(find.byKey(const Key('login-submit')), findsOneWidget);
      expect(find.textContaining('session has expired'), findsOneWidget);
    });

    for (final w in [320.0, 360.0, 412.0]) {
      testWidgets('no overflow at ${w.toInt()} dp with a long reason', (t) async {
        final s = withPostLeave();
        final j = leaveJson(richPostLeave: true);
        final pl = ((j['requests'] as Map)['post_leave'] as List).first as Map;
        pl['reason'] = 'A very long reason ' * 12;
        pl['comments'] = 'An equally long approver comment ' * 6;
        s.routes['GET staff_leave.php'] = (_) => FakeServer.json(j);
        await pumpApp(t, s, size: Size(w, 640));
        await openModule(t, 'post_leave');
        expect(t.takeException(), isNull);
      });
    }
  });

  group('payslips and circulars', () {
    testWidgets('payslip months are listed with no amounts', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'payslip');
      expect(find.text('August 2026'), findsOneWidget);
      expect(find.text('July 2026'), findsOneWidget);
      expect(find.textContaining('₹'), findsNothing);
    });
    testWidgets('payslips empty / error / 403', (t) async {
      final s = baseServer()..routes['GET staff_payslips.php'] = (_) => FakeServer.json(payslipsJson(empty: true));
      await pumpApp(t, s);
      await openModule(t, 'payslip');
      expect(find.text('No payslips yet'), findsOneWidget);
      final s2 = baseServer()..routes['GET staff_payslips.php'] = (_) => FakeServer.json({'ok': false}, 403);
      await pumpApp(t, s2);
      await openModule(t, 'payslip');
      expect(find.text('Access denied'), findsOneWidget);
      final s3 = baseServer()..routes['GET staff_payslips.php'] = (_) => http.Response('x', 500);
      await pumpApp(t, s3);
      await openModule(t, 'payslip');
      expect(find.text('Try again'), findsOneWidget);
    });
    testWidgets('circulars list with New badge and read tick; empty; error', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'circulars');
      expect(find.text('HR - Festival holidays'), findsOneWidget);
      expect(find.text('New'), findsOneWidget);
      expect(find.byIcon(Icons.check_circle_outline), findsOneWidget);
      final s = baseServer()..routes['GET staff_circulars.php'] = (_) => FakeServer.json(circularsJson(empty: true));
      await pumpApp(t, s);
      await openModule(t, 'circulars');
      expect(find.text('No circulars'), findsOneWidget);
      final s2 = baseServer()..routes['GET staff_circulars.php'] = (_) => http.Response('x', 500);
      await pumpApp(t, s2);
      await openModule(t, 'circulars');
      expect(find.text('Something went wrong'), findsOneWidget);
    });
  });

  group('admin modules', () {
    testWidgets('overview shows the counts and states', (t) async {
      await pumpApp(t, baseServer(role: AppRole.admin));
      await openModule(t, 'overview');
      expect(find.text('Pending requests'), findsOneWidget);
      expect(find.text('Staff by category'), findsOneWidget);
      expect(find.text('279'), findsOneWidget);
      final s = baseServer(role: AppRole.admin)..routes['GET admin_overview.php'] = (_) => FakeServer.json({'ok': false}, 403);
      await pumpApp(t, s);
      await openModule(t, 'overview');
      expect(find.text('Access denied'), findsOneWidget);
    });
    testWidgets('staff directory: list, search sends the query, load more appends, empty and error states', (t) async {
      final s = baseServer(role: AppRole.admin);
      await pumpApp(t, s);
      await openModule(t, 'staff_directory');
      expect(find.text('Ms Person 0_0'), findsOneWidget);
      await reveal(t, find.byKey(const Key('load-more')));
      await t.tap(find.byKey(const Key('load-more')));
      await t.pumpAndSettle();
      expect(find.text('Ms Person 1_0'), findsOneWidget);
      await t.enterText(find.byKey(const Key('staff-search')), 'ajee');
      await t.pump(const Duration(milliseconds: 600));
      await t.pumpAndSettle();
      expect(s.requests.last.url.queryParameters['q'], 'ajee');
      s.routes['GET admin_staff.php'] = (_) => FakeServer.json({'ok': true, 'page': 0, 'has_more': false, 'staff': []});
      await t.enterText(find.byKey(const Key('staff-search')), 'nobody');
      await t.pump(const Duration(milliseconds: 600));
      await t.pumpAndSettle();
      expect(find.text('No staff found'), findsOneWidget);
      s.routes['GET admin_staff.php'] = (_) => http.Response('x', 500);
      await t.enterText(find.byKey(const Key('staff-search')), 'broken');
      await t.pump(const Duration(milliseconds: 600));
      await t.pumpAndSettle();
      expect(find.text('Something went wrong'), findsOneWidget);
    });
    testWidgets('daily attendance: rows with IN/OUT, type chips re-query, empty state', (t) async {
      final s = baseServer(role: AppRole.admin);
      await pumpApp(t, s);
      await openModule(t, 'daily_attendance');
      expect(find.text('Mr Daily One'), findsOneWidget);
      expect(find.textContaining('IN 09:01'), findsOneWidget);
      await t.tap(find.text('Non teaching'));
      await t.pumpAndSettle();
      expect(s.requests.last.url.queryParameters['type'], 'NON Teaching');
      s.routes['GET admin_attendance.php'] = (_) => FakeServer.json({'ok': true, 'date': '2026-10-03', 'page': 0, 'has_more': false, 'staff': []});
      await t.tap(find.text('All'));
      await t.pumpAndSettle();
      expect(find.text('No staff to show'), findsOneWidget);
    });
  });

  group('announcements', () {
    testWidgets('lists announcements with priority labels in the Announcements tab', (t) async {
      await pumpApp(t, baseServer());
      await tab(t, 'Announcements');
      expect(find.text('Server maintenance'), findsWidgets);
      expect(find.text('URGENT'), findsWidgets);
      expect(find.text('IMPORTANT'), findsWidgets);
      expect(find.text('Apply now'), findsWidgets);
      expect(find.textContaining('Posted 03 Oct 2026, 09:00'), findsWidgets);
    });
    testWidgets('empty state, error with retry, malformed JSON does not crash', (t) async {
      final s = baseServer()..routes['GET announcements.php'] = (_) => FakeServer.json({'ok': true, 'announcements': []});
      await pumpApp(t, s);
      await tab(t, 'Announcements');
      expect(find.text('No announcements'), findsOneWidget);
      var fail = true;
      final s2 = baseServer();
      final good = s2.routes['GET announcements.php']!;
      s2.routes['GET announcements.php'] = (r) => fail ? http.Response('x', 500) : good(r);
      await pumpApp(t, s2);
      await tab(t, 'Announcements');
      expect(find.text('Something went wrong'), findsWidgets);
      fail = false;
      await t.tap(find.text('Try again').last);
      await t.pumpAndSettle();
      expect(find.text('Server maintenance'), findsWidgets);
      final s3 = baseServer()..routes['GET announcements.php'] = (_) => http.Response('<html>', 200);
      await pumpApp(t, s3);
      await tab(t, 'Announcements');
      expect(find.text('Something went wrong'), findsWidgets);
    });
    testWidgets('HTML in a title is shown as text, never interpreted', (t) async {
      final s = baseServer()..routes['GET announcements.php'] = (_) => FakeServer.json({'ok': true, 'announcements': [ann(9, '<script>alert(1)</script>', 'normal')]});
      await pumpApp(t, s);
      await tab(t, 'Announcements');
      expect(find.text('<script>alert(1)</script>'), findsWidgets);
    });
    testWidgets('401 while signed in sends the user back to login', (t) async {
      final s = baseServer();
      s.routes['GET announcements.php'] = (_) => FakeServer.json({'ok': false}, 401);
      await pumpApp(t, s);
      expect(find.byKey(const Key('login-id')), findsOneWidget);
      expect(find.textContaining('session has expired'), findsOneWidget);
    });
  });

  group('organization chart', () {
    testWidgets('shows the root, expands lazily, collapses', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'org_chart');
      expect(find.text('Rajalakshmi Institute of Technology'), findsOneWidget);
      expect(find.text('Professor 1___1'), findsOneWidget);
      expect(find.text('Ms Ajeesha T L'), findsNothing);
      await t.tap(find.byKey(const Key('node-1___1')));
      await t.pumpAndSettle();
      expect(find.text('Ms Ajeesha T L'), findsOneWidget);
      expect(find.text('Professor 1___2'), findsOneWidget);
      await t.tap(find.byKey(const Key('node-1___1')));
      await t.pumpAndSettle();
      expect(find.text('Ms Ajeesha T L'), findsNothing);
    });
    testWidgets('staff details sheet hides the staff id; admin sheet shows it', (t) async {
      await pumpApp(t, baseServer());
      await openModule(t, 'org_chart');
      await t.tap(find.byKey(const Key('node-1___1')));
      await t.pumpAndSettle();
      await t.tap(find.text('Ms Ajeesha T L'));
      await t.pumpAndSettle();
      expect(find.textContaining('Staff ID 1'), findsNothing);
      await pumpApp(t, baseServer(role: AppRole.admin));
      await openModule(t, 'org_chart');
      await t.tap(find.byKey(const Key('node-1___1')));
      await t.pumpAndSettle();
      await t.tap(find.text('Ms Ajeesha T L'));
      await t.pumpAndSettle();
      expect(find.text('Staff ID 10252'), findsOneWidget);
    });
    testWidgets('search shows people and handles no results', (t) async {
      final s = baseServer();
      await pumpApp(t, s);
      await openModule(t, 'org_chart');
      await t.enterText(find.byKey(const Key('org-search')), 'Ajee');
      await t.pump(const Duration(milliseconds: 500));
      await t.pumpAndSettle();
      expect(find.text('People'), findsOneWidget);
      s.routes['GET orgchart.php'] = (_) => FakeServer.json({'ok': true, 'nodes': [], 'members': []});
      await t.enterText(find.byKey(const Key('org-search')), 'nothing');
      await t.pump(const Duration(milliseconds: 500));
      await t.pumpAndSettle();
      expect(find.text('No matches'), findsOneWidget);
    });
    testWidgets('empty organization / forbidden / failure then retry', (t) async {
      final s = baseServer()..routes['GET orgchart.php'] = (_) => FakeServer.json({'ok': true, 'configured': false, 'roots': []});
      await pumpApp(t, s);
      await openModule(t, 'org_chart');
      expect(find.text('No organization chart yet'), findsOneWidget);
      final s2 = baseServer(role: AppRole.admin)..routes['GET orgchart.php'] = (_) => FakeServer.json({'ok': false}, 403);
      await pumpApp(t, s2);
      await openModule(t, 'org_chart');
      expect(find.text('Access denied'), findsOneWidget);
      expect(find.text('Try again'), findsNothing);
      var fail = true;
      final s3 = baseServer();
      final good = s3.routes['GET orgchart.php']!;
      s3.routes['GET orgchart.php'] = (r) => fail ? http.Response('x', 503) : good(r);
      await pumpApp(t, s3);
      await openModule(t, 'org_chart');
      expect(find.text('Something went wrong'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(find.text('Professor 1___1'), findsOneWidget);
    });
  });

  group('account and logout', () {
    testWidgets('account shows identity and the profile shortcut; sign out asks first, then returns to login and clears the session', (t) async {
      final s = baseServer();
      final store = await pumpApp(t, s);
      await tab(t, 'Account');
      expect(find.text('Ms Test Person'), findsOneWidget);
      expect(find.text('Staff ID 10024'), findsOneWidget);
      expect(find.byKey(const Key('open-profile')), findsOneWidget);
      await t.tap(find.byKey(const Key('logout')));
      await t.pumpAndSettle();
      expect(find.text('Sign out?'), findsOneWidget);
      await t.tap(find.text('Cancel'));
      await t.pumpAndSettle();
      expect(find.byType(NavigationBar), findsOneWidget);
      await t.tap(find.byKey(const Key('logout')));
      await t.pumpAndSettle();
      await t.tap(find.byKey(const Key('logout-confirm')));
      await t.pumpAndSettle();
      expect(find.byKey(const Key('login-id')), findsOneWidget);
      expect(await store.read(), isNull);
    });
    testWidgets('after sign out nothing from the previous account is kept (next login loads fresh data)', (t) async {
      final s = baseServer();
      await pumpApp(t, s);
      final before = s.requests.where((r) => r.url.path.endsWith('modules.php')).length;
      await tab(t, 'Account');
      await t.tap(find.byKey(const Key('logout')));
      await t.pumpAndSettle();
      await t.tap(find.byKey(const Key('logout-confirm')));
      await t.pumpAndSettle();
      await t.enterText(find.byKey(const Key('login-id')), '10024');
      await t.enterText(find.byKey(const Key('login-secret')), '1234');
      await t.tap(find.byKey(const Key('login-submit')));
      await t.pumpAndSettle();
      expect(s.requests.where((r) => r.url.path.endsWith('modules.php')).length, before + 1);
    });
  });

  group('small screens', () {
    for (final w in [320.0, 360.0, 375.0, 390.0, 412.0]) {
      testWidgets('no overflow at ${w.toInt()} dp: login', (t) async {
        await pumpApp(t, baseServer(signedIn: false), size: Size(w, 640), stored: false);
        expect(t.takeException(), isNull);
      });
      testWidgets('no overflow at ${w.toInt()} dp: staff tabs and every native module', (t) async {
        await pumpApp(t, baseServer(), size: Size(w, 640));
        expect(t.takeException(), isNull, reason: 'home');
        for (final tabName in ['Modules', 'Announcements', 'Account', 'Home']) {
          await tab(t, tabName);
          expect(t.takeException(), isNull, reason: tabName);
        }
        for (final k in ['profile', 'attendance', 'leave', 'payslip', 'circulars', 'org_chart']) {
          await openModule(t, k);
          if (k == 'org_chart') {
            await t.tap(find.byKey(const Key('node-1___1')));
            await t.pumpAndSettle();
          }
          expect(t.takeException(), isNull, reason: '$k at $w');
          await t.binding.handlePopRoute();
          await t.pumpAndSettle();
        }
      });
      testWidgets('no overflow at ${w.toInt()} dp: admin tabs and every native module', (t) async {
        await pumpApp(t, baseServer(role: AppRole.admin), size: Size(w, 640));
        expect(t.takeException(), isNull, reason: 'home');
        for (final k in ['overview', 'staff_directory', 'daily_attendance', 'org_chart']) {
          await openModule(t, k);
          expect(t.takeException(), isNull, reason: '$k at $w');
          await t.binding.handlePopRoute();
          await t.pumpAndSettle();
        }
      });
    }
    testWidgets('keyboard open on a short screen does not overflow the login form', (t) async {
      t.view.viewInsets = const FakeViewPadding(bottom: 600);
      addTearDown(t.view.resetViewInsets);
      await pumpApp(t, baseServer(signedIn: false), size: const Size(360, 640), stored: false);
      await t.enterText(find.byKey(const Key('login-secret')), '1');
      await t.pump();
      expect(t.takeException(), isNull);
    });
  });
}
