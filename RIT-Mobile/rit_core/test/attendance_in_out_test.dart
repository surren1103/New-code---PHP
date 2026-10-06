import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

import 'fixtures.dart';
import 'support.dart';
import 'widget_test.dart' show baseServer, pumpApp, openModule;

/// The shared fixture plus three more days: IN only, OUT only (not produced by the server's rule, but the UI must cope), and a future day.
Map<String, dynamic> richJson() {
  final j = attendanceJson();
  j['days'] = [...(j['days'] as List), ...<Map<String, Object?>>[
    {'date': '2026-09-30', 'applicable': true, 'future': false, 'status': '/', 'forenoon': 'p', 'afternoon': 'a', 'holiday': false, 'note': '', 'status_label': 'Forenoon Present · Afternoon Absent', 'in': '09:02 am', 'out': null},
    {'date': '2026-10-01', 'applicable': true, 'future': false, 'status': 'A', 'forenoon': 'a', 'afternoon': 'a', 'holiday': false, 'note': '', 'status_label': 'Absent', 'in': null, 'out': '06:14 pm'},
    {'date': '2026-10-30', 'applicable': true, 'future': true, 'status': '', 'forenoon': null, 'afternoon': null, 'holiday': false, 'note': '', 'status_label': '', 'in': null, 'out': null},
  ]];
  return j;
}

void main() {
  group('Attendance IN/OUT: model', () {
    test('parses the status words and the punch times; display is upper case', () {
      final d = AttendanceDay.fromJson({'date': '2026-09-27', 'applicable': true, 'status': 'P', 'status_label': 'Present', 'in': '09:02 am', 'out': '06:14 pm'});
      expect(d.statusLabel, 'Present');
      expect(d.inTime, '09:02 AM');
      expect(d.outTime, '06:14 PM');
    });
    test('missing, null or blank punches are null; an old server response (no new fields) still parses', () {
      final a = AttendanceDay.fromJson({'date': 'd', 'applicable': true, 'status_label': 'Absent', 'in': null, 'out': '  '});
      expect([a.inTime, a.outTime], [null, null]);
      final old = AttendanceDay.fromJson({'date': 'd', 'applicable': true, 'status': 'A'});
      expect([old.statusLabel, old.inTime, old.outTime], ['', null, null]);
    });
    test('the report keeps every day of the response', () {
      final r = AttendanceReport.fromJson(richJson());
      expect(r.days.length, 7);
      expect(r.days[1].inTime, '09:02 AM');
    });
  });

  group('Attendance IN/OUT: screen', () {
    Finder byKey(String k) => find.byKey(Key(k));
    String text(WidgetTester t, String k) => t.widget<Text>(byKey(k)).data!;

    testWidgets('IN+OUT, IN only, OUT only, absent and holiday are shown from the server data', (t) async {
      final s = baseServer();
      s.routes['GET staff_attendance.php'] = (_) => FakeServer.json(richJson());
      await pumpApp(t, s, size: const Size(400, 3200));
      await openModule(t, 'attendance');
      expect(text(t, 'att-status-2026-09-27'), 'Present');
      expect(text(t, 'att-in-2026-09-27'), '09:02 AM');
      expect(text(t, 'att-out-2026-09-27'), '06:14 PM');
      expect(text(t, 'att-in-2026-09-30'), '09:02 AM');
      expect(text(t, 'att-out-2026-09-30'), '—');
      expect(text(t, 'att-status-2026-09-30'), 'Forenoon Present · Afternoon Absent');
      expect(text(t, 'att-in-2026-10-01'), '—');
      expect(text(t, 'att-out-2026-10-01'), '06:14 PM');
      expect(text(t, 'att-status-2026-09-26'), 'Absent');
      expect(text(t, 'att-in-2026-09-26'), '—');
      expect(text(t, 'att-out-2026-09-26'), '—');
      expect(text(t, 'att-status-2026-09-28'), 'Holiday');
      expect(byKey('att-in-2026-09-28'), findsNothing); // a holiday without punches shows no IN/OUT rows
      expect(byKey('att-in-2026-10-30'), findsNothing); // a future day shows none either
    });

    testWidgets('an older server without the new fields keeps the previous presentation', (t) async {
      final s = baseServer();
      s.routes['GET staff_attendance.php'] = (_) => FakeServer.json({
            'ok': true,
            'from': '2026-09-26',
            'to': '2026-09-30',
            'current_cycle': {'from': '2026-09-26', 'to': '2026-10-25'},
            'days': [
              {'date': '2026-09-26', 'applicable': true, 'future': false, 'status': 'A', 'forenoon': 'a', 'afternoon': 'a', 'holiday': false, 'note': 'Unauthorized: Ab'}
            ],
            'totals': {'working_days': 1, 'present': 0, 'leave': 0, 'absent': 1, 'late': 0, 'permission': 0},
          });
      await pumpApp(t, s);
      await openModule(t, 'attendance');
      expect(find.text('A'), findsOneWidget);
      expect(byKey('att-in-2026-09-26'), findsNothing);
    });

    testWidgets('API error with retry, then pull-to-refresh', (t) async {
      final s = baseServer();
      var fail = true;
      var calls = 0;
      s.routes['GET staff_attendance.php'] = (_) {
        calls++;
        return fail ? http.Response('x', 503) : FakeServer.json(attendanceJson());
      };
      await pumpApp(t, s);
      await openModule(t, 'attendance');
      expect(find.text('Try again'), findsOneWidget);
      fail = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(byKey('att-in-2026-09-27'), findsOneWidget);
      final before = calls;
      await t.fling(find.byType(ListView).last, const Offset(0, 400), 1000);
      await t.pumpAndSettle();
      expect(calls, greaterThan(before));
    });

    testWidgets('empty period', (t) async {
      final e = baseServer();
      e.routes['GET staff_attendance.php'] = (_) => FakeServer.json({
            'ok': true,
            'from': '2026-09-26',
            'to': '2026-09-30',
            'current_cycle': {'from': '2026-09-26', 'to': '2026-10-25'},
            'days': [],
            'totals': {}
          });
      await pumpApp(t, e);
      await openModule(t, 'attendance');
      expect(find.text('No attendance records'), findsOneWidget);
    });

    testWidgets('session expiry on the attendance screen sends the user to sign in', (t) async {
      final s = baseServer();
      s.routes['GET staff_attendance.php'] = (_) => FakeServer.json({'ok': false}, 401);
      await pumpApp(t, s);
      await openModule(t, 'attendance');
      expect(find.byKey(const Key('login-submit')), findsOneWidget);
    });

    for (final w in [320.0, 360.0, 412.0]) {
      testWidgets('no overflow at ${w.toInt()} dp with a long status text', (t) async {
        final s = baseServer();
        final j = richJson();
        (j['days'] as List)[4]['status_label'] = 'Forenoon Permission · Afternoon Late and a very long note';
        (j['days'] as List)[4]['note'] = 'A very long attendance note that has to wrap onto more than one line on a small phone screen';
        s.routes['GET staff_attendance.php'] = (_) => FakeServer.json(j);
        await pumpApp(t, s, size: Size(w, 640));
        await openModule(t, 'attendance');
        expect(t.takeException(), isNull);
      });
    }
  });
}
