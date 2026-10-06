import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'fixtures.dart';
import 'support.dart';

ApiClient clientFor(FakeServer s) => ApiClient(config: AppConfig(role: s.role, origin: 'https://example.test'), store: MemorySessionStore(), client: s.client, timeout: const Duration(seconds: 2));

void main() {
  group('module catalog', () {
    final catalog = ModuleCatalog.fromJson(staffModulesJson());

    test('parses categories, native keys, classes and reasons', () {
      expect(catalog.categories.first.name, 'Dashboard');
      expect(catalog.total, 42);
      expect(catalog.permitted, 9);
      final pin = catalog.all.firstWhere((m) => m.page == 'account_edit.php');
      expect(pin.isNative, isTrue);
      expect(pin.native, NativeKey.pinChange);
      expect(pin.cls, 'A');
      final web = catalog.all.firstWhere((m) => m.page == 'defaulter_request.php');
      expect(web.isNative, isFalse);
      expect(web.reason, isNotEmpty);
      expect(catalog.has(NativeKey.attendance), isTrue);
      expect(catalog.has(NativeKey.staffDirectory), isFalse);
    });
    test('LeaveRequest parses the post-leave reason and per-day detail; reason defaults to empty', () {
      final r = LeaveRequest.fromJson({
        'ref': 'PL3',
        'type': 'Absent - Personal',
        'from': '2026-09-01',
        'to': '2026-09-02',
        'status': 1,
        'status_label': 'Approved',
        'comments': 'ok',
        'reason': 'Unwell',
        'dates': [
          {'date': '2026-09-02', 'session': 'forenoon', 'requested': 'LOP', 'granted': null}
        ]
      });
      expect(r.reason, 'Unwell');
      expect(r.detail, ['2026-09-02 (forenoon): LOP']);
      expect(LeaveRequest.fromJson({'ref': 'LR1', 'type': 'x', 'from': 'a', 'to': 'b', 'status': 0, 'status_label': 'Pending'}).reason, '');
    });
    test('nativeModules returns one entry per key', () {
      final keys = catalog.nativeModules.map((m) => m.native).toList();
      expect(keys.toSet().length, keys.length);
      expect(keys, containsAll(['home', 'profile', 'attendance', 'leave', 'payslip', 'circulars', 'announcements', 'org_chart']));
    });
    test('filter is case-insensitive over title, category and page; empty query returns all', () {
      expect(catalog.filter('').categories.length, catalog.categories.length);
      expect(catalog.filter('ATTEND').all.map((m) => m.native), ['attendance']);
      expect(catalog.filter('leave requests').all.length, 3); // matched by category name (Pre-Leave, Post-Leave, Cancel)
      expect(catalog.filter('payslip.php').all.single.native, 'payslip');
      expect(catalog.filter('nothing-like-this').categories, isEmpty);
    });
    test('rejects malformed modules responses without crashing', () {
      expect(() => ModuleCatalog.fromJson([1, 2]), throwsA(isA<ApiException>()));
      expect(() => ModuleCatalog.fromJson({'categories': 'x'}), throwsA(isA<ApiException>()));
      expect(ModuleCatalog.fromJson({'categories': null}).categories, isEmpty);
    });
    test('admin catalog exposes admin native modules only when granted', () {
      final limited = ModuleCatalog.fromJson(adminModulesJson(orgChart: false, announcements: false));
      expect(limited.has(NativeKey.orgChart), isFalse);
      expect(limited.has(NativeKey.announcements), isFalse);
      expect(limited.has(NativeKey.staffDirectory), isTrue);
    });
  });

  group('module models', () {
    test('profile', () {
      final p = ProfileInfo.fromJson(profileJson());
      expect(p.staffId, '10024');
      expect(p.assignments.single.designation, 'Assistant Professor');
      expect(() => ProfileInfo.fromJson({'ok': true}), throwsA(isA<ApiException>()));
    });
    test('attendance report', () {
      final r = AttendanceReport.fromJson(attendanceJson());
      expect(r.days.length, 4);
      expect(r.days.last.applicable, isFalse);
      expect(r.totals['absent'], 1);
      expect(r.cycleFrom, '2026-09-26');
    });
    test('leave info and request detail strings', () {
      final l = LeaveInfo.fromJson(leaveJson());
      expect(l.balance.total, 11);
      expect(l.balance.casual, '6');
      expect(l.leave.single.statusLabel, 'Pending');
      expect(l.leave.single.detail.single, '2026-09-05: CL');
      expect(l.noRequests, isFalse);
      expect(LeaveInfo.fromJson(leaveJson(empty: true)).noRequests, isTrue);
    });
    test('leave balance keeps "Unlimited" as text', () {
      final b = LeaveBalance.fromJson({'casual': 'Unlimited', 'earned': 2, 'on_duty': 0, 'off': 0, 'total': 2});
      expect(b.casual, 'Unlimited');
    });
    test('payslips and circulars lists', () {
      expect(parsePayslips(payslipsJson()).map((p) => p.label), ['August 2026', 'July 2026']);
      expect(parsePayslips(payslipsJson(empty: true)), isEmpty);
      final c = parseCirculars(circularsJson());
      expect(c.first.read, isFalse);
      expect(c.first.hasAttachment, isTrue);
      expect(() => parseCirculars({'circulars': 5}), throwsA(isA<ApiException>()));
    });
    test('overview, staff page and daily attendance', () {
      final o = OverviewStats.fromJson(overviewJson());
      expect(o.activeStaff, 453);
      expect(o.pendingPermission, 4);
      expect(parseStaffPage(staffListJson(more: true)).hasMore, isTrue);
      expect(parseStaffPage(staffListJson()).items.first.staffId, '10000');
      expect(parseDailyAttendance(dailyJson()).items.single.inTime, '09:01');
    });
  });

  group('attendance period navigation (same rule as the web arrows)', () {
    FakeServer serverFor(List<Map<String, String>> log) {
      final s = FakeServer()..signedIn = true;
      s.routes['GET staff_attendance.php'] = (r) {
        log.add(Map.of(r.url.queryParameters));
        return FakeServer.json(attendanceJson(from: r.url.queryParameters['m1'] ?? '2026-09-26', to: r.url.queryParameters['m2'] ?? '2026-10-25'));
      };
      return s;
    }

    test('previous cycle: starts one month earlier and ends the day before the current start', () async {
      final log = <Map<String, String>>[];
      final c = AttendanceController(StaffRepository(clientFor(serverFor(log))));
      await c.load();
      await c.previous();
      expect(log.last, {'m1': '2026-08-26', 'm2': '2026-09-25'});
      await c.previous();
      expect(log.last, {'m1': '2026-07-26', 'm2': '2026-08-25'});
    });
    test('calendar-month cycles and month ends are handled (1st..last day, 31st start)', () async {
      final log = <Map<String, String>>[];
      final s = FakeServer()..signedIn = true;
      s.routes['GET staff_attendance.php'] = (r) {
        log.add(Map.of(r.url.queryParameters));
        final m1 = r.url.queryParameters['m1'] ?? '2026-10-01';
        return FakeServer.json({...attendanceJson(from: m1, to: r.url.queryParameters['m2'] ?? '2026-10-31'), 'current_cycle': {'from': '2026-10-01', 'to': '2026-10-31'}});
      };
      final c = AttendanceController(StaffRepository(clientFor(s)));
      await c.load();
      await c.previous();
      expect(log.last, {'m1': '2026-09-01', 'm2': '2026-09-30'});
      await c.previous();
      expect(log.last, {'m1': '2026-08-01', 'm2': '2026-08-31'});
    });
    test('next is blocked in the current cycle and works after going back', () async {
      final log = <Map<String, String>>[];
      final c = AttendanceController(StaffRepository(clientFor(serverFor(log))));
      await c.load();
      expect(c.canGoNext, isFalse);
      final n = log.length;
      await c.next();
      expect(log.length, n, reason: 'no request when next is not allowed');
      await c.previous();
      expect(c.canGoNext, isTrue);
      await c.next();
      expect(log.last, {'m1': '2026-09-26', 'm2': '2026-10-25'});
    });
    test('an error keeps the controller usable and reload retries the same period', () async {
      var fail = false;
      final s = FakeServer()..signedIn = true;
      s.routes['GET staff_attendance.php'] = (r) => fail ? http.Response('x', 500) : FakeServer.json(attendanceJson());
      final c = AttendanceController(StaffRepository(clientFor(s)));
      await c.load();
      fail = true;
      await c.previous();
      expect(c.status, LoadStatus.error);
      fail = false;
      await c.reload();
      expect(c.status, LoadStatus.loaded);
    });
  });

  group('Loader and PagedController', () {
    test('Loader: loading -> loaded / empty / error, and refresh', () async {
      var mode = 'ok';
      final l = Loader<List<int>>(() async {
        if (mode == 'err') throw ApiException(ApiErrorKind.server, 'x');
        return mode == 'empty' ? <int>[] : [1, 2];
      }, isEmpty: (v) => v.isEmpty);
      expect(l.status, LoadStatus.idle);
      await l.load();
      expect(l.status, LoadStatus.loaded);
      mode = 'empty';
      await l.load();
      expect(l.status, LoadStatus.empty);
      mode = 'err';
      await l.load();
      expect(l.status, LoadStatus.error);
      expect(l.error!.kind, ApiErrorKind.server);
      mode = 'ok';
      await l.load();
      expect(l.value, [1, 2]);
    });
    test('a late answer after dispose does not throw', () async {
      final gate = Completer<int>();
      final l = Loader<int>(() => gate.future);
      final f = l.load();
      l.dispose();
      gate.complete(5);
      await f;
      expect(l.isDisposed, isTrue);
    });
    test('PagedController: first page, load more appends, query restarts at page 0', () async {
      final calls = <String>[];
      final c = PagedController<int>((page, q) async {
        calls.add('$page|$q');
        return PagedResult(items: [page * 10 + 1, page * 10 + 2], hasMore: page < 1);
      });
      await c.load();
      expect(c.items, [1, 2]);
      expect(c.hasMore, isTrue);
      await c.loadMore();
      expect(c.items, [1, 2, 11, 12]);
      expect(c.hasMore, isFalse);
      await c.loadMore();
      expect(calls.length, 2, reason: 'no request when there is no more');
      await c.load(q: 'abc');
      expect(calls.last, '0|abc');
      expect(c.items, [1, 2]);
    });
    test('PagedController: stale answers are ignored and a load-more failure keeps the list', () async {
      final slow = Completer<PagedResult<int>>();
      var n = 0;
      var failMore = false;
      final c = PagedController<int>((page, q) {
        n++;
        if (n == 1) return slow.future;
        if (page > 0 && failMore) throw ApiException(ApiErrorKind.network, 'x');
        return Future.value(PagedResult(items: [7], hasMore: true));
      });
      final first = c.load();
      await c.load(q: 'new');
      slow.complete(const PagedResult(items: [99], hasMore: false));
      await first;
      expect(c.items, [7], reason: 'the older query must not overwrite the newer one');
      failMore = true;
      await c.loadMore();
      expect(c.items, [7]);
      expect(c.moreError, isNotNull);
      expect(c.status, LoadStatus.loaded);
    });
    test('PagedController: empty and error statuses; setQuery ignores 1-character queries', () async {
      var mode = 'empty';
      final calls = <String>[];
      final c = PagedController<int>((page, q) async {
        calls.add(q);
        if (mode == 'err') throw ApiException(ApiErrorKind.forbidden, 'x');
        return const PagedResult(items: [], hasMore: false);
      });
      await c.load();
      expect(c.status, LoadStatus.empty);
      mode = 'err';
      await c.load();
      expect(c.status, LoadStatus.error);
      expect(c.error!.kind, ApiErrorKind.forbidden);
      c.setQuery('a', debounce: Duration.zero);
      await Future<void>.delayed(const Duration(milliseconds: 20));
      expect(calls.length, 2);
      c.setQuery('ab', debounce: Duration.zero);
      await Future<void>.delayed(const Duration(milliseconds: 20));
      expect(calls.last, 'ab');
    });
    test('DailyAttendanceController sends the chosen date and type', () async {
      final seen = <Map<String, String>>[];
      final s = FakeServer(role: AppRole.admin)..signedIn = true;
      s.routes['GET admin_attendance.php'] = (r) {
        seen.add(Map.of(r.url.queryParameters));
        return FakeServer.json(dailyJson());
      };
      final c = DailyAttendanceController(AdminRepository(clientFor(s)), today: '2026-10-04');
      await c.load();
      await c.setType('All');
      await c.setDate('2026-10-01');
      expect(seen.last, {'date': '2026-10-01', 'type': 'All', 'page': '0'});
    });
  });

  group('repositories talk to the right endpoints', () {
    test('every repository call uses its documented endpoint', () async {
      final s = FakeServer()..signedIn = true;
      final paths = <String>[];
      for (final p in ['modules.php', 'staff_profile.php', 'staff_leave.php', 'staff_payslips.php', 'staff_circulars.php', 'admin_overview.php', 'admin_staff.php', 'admin_attendance.php']) {
        s.routes['GET $p'] = (r) {
          paths.add(r.url.path.split('/').last);
          return FakeServer.json(switch (p) {
            'modules.php' => staffModulesJson(),
            'staff_profile.php' => profileJson(),
            'staff_leave.php' => leaveJson(),
            'staff_payslips.php' => payslipsJson(),
            'staff_circulars.php' => circularsJson(),
            'admin_overview.php' => overviewJson(),
            'admin_staff.php' => staffListJson(),
            _ => dailyJson(),
          });
        };
      }
      final api = clientFor(s);
      await ModulesRepository(api).catalog();
      final st = StaffRepository(api);
      await st.profile();
      await st.leave();
      await st.payslips();
      await st.circulars();
      final ad = AdminRepository(api);
      await ad.overview();
      await ad.staff(q: 'x');
      await ad.dailyAttendance(date: '2026-10-03');
      expect(paths, ['modules.php', 'staff_profile.php', 'staff_leave.php', 'staff_payslips.php', 'staff_circulars.php', 'admin_overview.php', 'admin_staff.php', 'admin_attendance.php']);
    });
    test('a 403 from a module endpoint surfaces as a forbidden ApiException', () async {
      final s = FakeServer()..signedIn = true;
      s.routes['GET staff_leave.php'] = (_) => FakeServer.json({'ok': false}, 403);
      expect(() => StaffRepository(clientFor(s)).leave(), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.forbidden)));
    });
  });
}
