import '../core/errors.dart';

Map<String, dynamic> _map(Object? v, String what) {
  if (v is Map<String, dynamic>) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected an object for $what');
}

List<dynamic> _list(Object? v, String what) {
  if (v == null) return const [];
  if (v is List) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected a list for $what');
}

String _s(Object? v) => v == null ? '' : v.toString();
String? _sn(Object? v) => (v == null || v.toString().isEmpty) ? null : v.toString();
int _i(Object? v) => v is int ? v : (v is num ? v.toInt() : int.tryParse(_s(v)) ?? 0);
double _d(Object? v) => v is num ? v.toDouble() : double.tryParse(_s(v)) ?? 0;
bool _b(Object? v) => v == true;

/// Native screen keys (must match mobile_api/module_catalog.json).
class NativeKey {
  static const home = 'home';
  static const profile = 'profile';
  static const attendance = 'attendance';
  static const leave = 'leave';
  static const payslip = 'payslip';
  static const circulars = 'circulars';
  static const pinChange = 'pin_change';
  static const preLeave = 'pre_leave';
  static const postLeave = 'post_leave';
  static const announcements = 'announcements';
  static const orgChart = 'org_chart';
  static const help = 'help';
  static const overview = 'overview';
  static const staffDirectory = 'staff_directory';
  static const dailyAttendance = 'daily_attendance';
}

class ModuleItem {
  const ModuleItem({required this.title, required this.native, required this.cls, this.page, this.reason, this.menuId});
  final String title;
  final String? page;
  final String? native;
  final String cls;
  final String? reason;
  final int? menuId;
  bool get isNative => native != null;

  factory ModuleItem.fromJson(Object? json) {
    final m = _map(json, 'module');
    return ModuleItem(title: _s(m['title']), page: _sn(m['page']), native: _sn(m['native']), cls: _s(m['class']), reason: _sn(m['reason']), menuId: m['menu_id'] == null ? null : _i(m['menu_id']));
  }
}

class ModuleCategory {
  const ModuleCategory({required this.name, required this.modules});
  final String name;
  final List<ModuleItem> modules;
  factory ModuleCategory.fromJson(Object? json) {
    final m = _map(json, 'category');
    return ModuleCategory(name: _s(m['name']), modules: _list(m['modules'], 'modules').map(ModuleItem.fromJson).toList());
  }
}

class ModuleCatalog {
  const ModuleCatalog({required this.categories, required this.total, required this.permitted});
  final List<ModuleCategory> categories;
  final int total;
  final int permitted;

  factory ModuleCatalog.fromJson(Object? json) {
    final m = _map(json, 'modules');
    return ModuleCatalog(categories: _list(m['categories'], 'categories').map(ModuleCategory.fromJson).toList(), total: _i(m['total_live_menu_rows']), permitted: _i(m['permitted_rows']));
  }

  Iterable<ModuleItem> get all sync* {
    for (final c in categories) {
      yield* c.modules;
    }
  }

  bool has(String nativeKey) => all.any((m) => m.native == nativeKey);

  /// Native screens the user may open, one entry per key.
  List<ModuleItem> get nativeModules {
    final seen = <String>{};
    return all.where((m) => m.native != null && seen.add(m.native!)).toList();
  }

  /// Case-insensitive search over title, category and page. Empty query returns everything.
  ModuleCatalog filter(String q) {
    final t = q.trim().toLowerCase();
    if (t.isEmpty) return this;
    final out = <ModuleCategory>[];
    for (final c in categories) {
      final hits = c.modules.where((m) => m.title.toLowerCase().contains(t) || c.name.toLowerCase().contains(t) || (m.page ?? '').toLowerCase().contains(t)).toList();
      if (hits.isNotEmpty) out.add(ModuleCategory(name: c.name, modules: hits));
    }
    return ModuleCatalog(categories: out, total: total, permitted: permitted);
  }
}

class ProfileInfo {
  const ProfileInfo({required this.staffId, required this.name, required this.assignments, this.gender, this.dateOfBirth, this.joined, this.email, this.mobile, this.category});
  final String staffId;
  final String name;
  final String? gender;
  final String? dateOfBirth;
  final String? joined;
  final String? email;
  final String? mobile;
  final String? category;
  final List<({String department, String designation, String? since})> assignments;

  factory ProfileInfo.fromJson(Object? json) {
    final p = _map(_map(json, 'profile response')['profile'], 'profile');
    return ProfileInfo(
      staffId: _s(p['staff_id']),
      name: _s(p['name']),
      gender: _sn(p['gender']),
      dateOfBirth: _sn(p['date_of_birth']),
      joined: _sn(p['joined']),
      email: _sn(p['email']),
      mobile: _sn(p['mobile']),
      category: _sn(p['category']),
      assignments: _list(p['assignments'], 'assignments').map((a) {
        final m = _map(a, 'assignment');
        return (department: _s(m['department']), designation: _s(m['designation']), since: _sn(m['since']));
      }).toList(),
    );
  }
}

class AttendanceDay {
  const AttendanceDay({required this.date, required this.applicable, this.future = false, this.status = '', this.forenoon, this.afternoon, this.holiday = false, this.note = '', this.statusLabel = '', this.inTime, this.outTime});
  final String date;
  final bool applicable;
  final bool future;
  final String status; // '/', '\\', 'A', 'L', 'H', '-' combinations as the web shows
  final String? forenoon;
  final String? afternoon;
  final bool holiday;
  final String note;

  /// Words for the day (Present, Absent, Leave...) and the IN / OUT punch times, all decided by the server. Null time = no punch.
  final String statusLabel;
  final String? inTime;
  final String? outTime;

  /// '09:02 am' -> '09:02 AM' (display only).
  static String? display(String? t) => (t == null || t.trim().isEmpty) ? null : t.trim().toUpperCase();

  factory AttendanceDay.fromJson(Object? json) {
    final m = _map(json, 'day');
    return AttendanceDay(date: _s(m['date']), applicable: m['applicable'] != false, future: _b(m['future']), status: _s(m['status']), forenoon: _sn(m['forenoon']), afternoon: _sn(m['afternoon']), holiday: _b(m['holiday']), note: _s(m['note']), statusLabel: _s(m['status_label']), inTime: display(_sn(m['in'])), outTime: display(_sn(m['out'])));
  }
}

class AttendanceReport {
  const AttendanceReport({required this.from, required this.to, required this.cycleFrom, required this.cycleTo, required this.days, required this.totals});
  final String from;
  final String to;
  final String cycleFrom;
  final String cycleTo;
  final List<AttendanceDay> days;
  final Map<String, double> totals;

  factory AttendanceReport.fromJson(Object? json) {
    final m = _map(json, 'attendance');
    final cyc = _map(m['current_cycle'], 'current_cycle');
    final t = <String, double>{};
    _map(m['totals'], 'totals').forEach((k, v) => t[k] = _d(v));
    return AttendanceReport(from: _s(m['from']), to: _s(m['to']), cycleFrom: _s(cyc['from']), cycleTo: _s(cyc['to']), days: _list(m['days'], 'days').map(AttendanceDay.fromJson).toList(), totals: t);
  }
}

class LeaveBalance {
  const LeaveBalance({required this.casual, required this.earned, required this.onDuty, required this.off, required this.total});
  final String casual;
  final String earned;
  final String onDuty;
  final String off;
  final double total;
  factory LeaveBalance.fromJson(Object? json) {
    final m = _map(json, 'balance');
    return LeaveBalance(casual: _s(m['casual']), earned: _s(m['earned']), onDuty: _s(m['on_duty']), off: _s(m['off']), total: _d(m['total']));
  }
}

class LeaveRequest {
  const LeaveRequest({required this.ref, required this.type, required this.from, required this.to, required this.status, required this.statusLabel, this.comments = '', this.reason = '', this.detail = const []});
  final String ref;
  final String type;
  final String from;
  final String to;
  final int status;
  final String statusLabel;
  final String comments;

  /// The staff member's own reason/comments as submitted (post-leave requests).
  final String reason;
  final List<String> detail;

  factory LeaveRequest.fromJson(Object? json) {
    final m = _map(json, 'request');
    final detail = <String>[];
    for (final d in _list(m['dates'], 'dates')) {
      final x = _map(d, 'date');
      final session = _s(x['session']).toLowerCase() == 'fullday' ? '' : ' (${_s(x['session'])})';
      detail.add('${_s(x['date'])}$session: ${_s(x['requested'])}${_sn(x['granted']) != null && x['granted'] != x['requested'] ? ' → ${_s(x['granted'])}' : ''}');
    }
    return LeaveRequest(ref: _s(m['ref']), type: _s(m['type']), from: _s(m['from']), to: _s(m['to']), status: _i(m['status']), statusLabel: _s(m['status_label']), comments: _s(m['comments']), reason: _s(m['reason']), detail: detail);
  }
}

class LeaveInfo {
  const LeaveInfo({required this.balance, required this.leave, required this.postLeave, required this.permission});
  final LeaveBalance balance;
  final List<LeaveRequest> leave;
  final List<LeaveRequest> postLeave;
  final List<LeaveRequest> permission;
  bool get noRequests => leave.isEmpty && postLeave.isEmpty && permission.isEmpty;

  factory LeaveInfo.fromJson(Object? json) {
    final m = _map(json, 'leave');
    final r = _map(m['requests'], 'requests');
    List<LeaveRequest> l(String k) => _list(r[k], k).map(LeaveRequest.fromJson).toList();
    return LeaveInfo(balance: LeaveBalance.fromJson(m['balance']), leave: l('leave'), postLeave: l('post_leave'), permission: l('permission'));
  }
}

class PayslipMonth {
  const PayslipMonth({required this.month, required this.label});
  final String month;
  final String label;
}

List<PayslipMonth> parsePayslips(Object? json) =>
    _list(_map(json, 'payslips')['payslips'], 'payslips').map((p) {
      final m = _map(p, 'payslip');
      return PayslipMonth(month: _s(m['month']), label: _s(m['label']));
    }).toList();

class Circular {
  const Circular({required this.id, required this.title, required this.from, required this.until, required this.read, required this.hasAttachment});
  final int id;
  final String title;
  final String from;
  final String until;
  final bool read;
  final bool hasAttachment;
}

List<Circular> parseCirculars(Object? json) =>
    _list(_map(json, 'circulars')['circulars'], 'circulars').map((c) {
      final m = _map(c, 'circular');
      return Circular(id: _i(m['id']), title: _s(m['title']), from: _s(m['from']), until: _s(m['until']), read: _b(m['read']), hasAttachment: _b(m['has_attachment']));
    }).toList();

class OverviewStats {
  const OverviewStats({required this.activeStaff, required this.byCategory, required this.activeAnnouncements, required this.pendingLeave, required this.pendingPostLeave, required this.pendingPermission});
  final int activeStaff;
  final List<({String name, int count})> byCategory;
  final int activeAnnouncements;
  final int pendingLeave;
  final int pendingPostLeave;
  final int pendingPermission;

  factory OverviewStats.fromJson(Object? json) {
    final m = _map(json, 'overview');
    final p = _map(m['pending'], 'pending');
    return OverviewStats(
      activeStaff: _i(m['active_staff']),
      byCategory: _list(m['staff_by_category'], 'categories').map((c) {
        final x = _map(c, 'category');
        return (name: _s(x['name']), count: _i(x['count']));
      }).toList(),
      activeAnnouncements: _i(m['active_announcements']),
      pendingLeave: _i(p['leave_requests']),
      pendingPostLeave: _i(p['post_leave_requests']),
      pendingPermission: _i(p['permission_requests']),
    );
  }
}

class StaffEntry {
  const StaffEntry({required this.pid, required this.staffId, required this.name, required this.designation, required this.department, this.category, this.hasPhoto = false});
  final int pid;
  final String staffId;
  final String name;
  final String designation;
  final String department;
  final String? category;
  final bool hasPhoto;
  factory StaffEntry.fromJson(Object? json) {
    final m = _map(json, 'staff');
    return StaffEntry(pid: _i(m['pid']), staffId: _s(m['staff_id']), name: _s(m['name']), designation: _s(m['designation']), department: _s(m['department']), category: _sn(m['category']), hasPhoto: _b(m['has_photo']));
  }
}

class DailyAttendanceEntry {
  const DailyAttendanceEntry({required this.staffId, required this.name, required this.designation, required this.department, required this.status, this.inTime, this.outTime});
  final String staffId;
  final String name;
  final String designation;
  final String department;
  final String status;
  final String? inTime;
  final String? outTime;
  factory DailyAttendanceEntry.fromJson(Object? json) {
    final m = _map(json, 'attendance entry');
    return DailyAttendanceEntry(staffId: _s(m['staff_id']), name: _s(m['name']), designation: _s(m['designation']), department: _s(m['department']), status: _s(m['status']), inTime: _sn(m['in']), outTime: _sn(m['out']));
  }
}

class PagedResult<T> {
  const PagedResult({required this.items, required this.hasMore});
  final List<T> items;
  final bool hasMore;
}

PagedResult<StaffEntry> parseStaffPage(Object? json) {
  final m = _map(json, 'staff page');
  return PagedResult(items: _list(m['staff'], 'staff').map(StaffEntry.fromJson).toList(), hasMore: _b(m['has_more']));
}

PagedResult<DailyAttendanceEntry> parseDailyAttendance(Object? json) {
  final m = _map(json, 'daily attendance');
  return PagedResult(items: _list(m['staff'], 'staff').map(DailyAttendanceEntry.fromJson).toList(), hasMore: _b(m['has_more']));
}
