import 'package:flutter/foundation.dart';

import '../core/config.dart';
import '../core/errors.dart';
import '../data/api_client.dart';
import '../data/repositories.dart';
import '../models/help_models.dart';
import '../models/modules_models.dart';
import 'controllers.dart';

/// Attendance period navigation (previous / next payroll cycle) around the server's own cycle calculation.
class AttendanceController extends ChangeNotifier with SafeNotifier {
  AttendanceController(this._repo);
  final StaffRepository _repo;
  LoadStatus status = LoadStatus.idle;
  AttendanceReport? report;
  ApiException? error;
  String? _from;
  String? _to;

  Future<void> load({String? from, String? to}) async {
    _from = from;
    _to = to;
    status = LoadStatus.loading;
    error = null;
    notifyListeners();
    try {
      report = await _repo.attendance(from: from, to: to);
      status = report!.days.isEmpty ? LoadStatus.empty : LoadStatus.loaded;
    } on ApiException catch (e) {
      error = e;
      status = LoadStatus.error;
    }
    notifyListeners();
  }

  Future<void> reload() => load(from: _from, to: _to);

  static DateTime? _p(String s) => DateTime.tryParse(s);
  static String _f(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
  static DateTime _addMonths(DateTime d, int m) {
    final total = d.month - 1 + m;
    final y = d.year + total ~/ 12;
    final mo = total % 12 + 1;
    final last = DateTime(y, mo + 1, 0).day;
    return DateTime(y, mo, d.day > last ? last : d.day);
  }

  /// Previous cycle: starts one month earlier and ends the day before the current one starts (same rule as the web arrows).
  Future<void> previous() async {
    final r = report;
    final f = r == null ? null : _p(r.from);
    if (f == null) return;
    final nf = _addMonths(f, -1);
    return load(from: _f(nf), to: _f(f.subtract(const Duration(days: 1))));
  }

  bool get canGoNext {
    final r = report;
    if (r == null) return false;
    return r.from.compareTo(r.cycleFrom) < 0;
  }

  Future<void> next() async {
    final r = report;
    final f = r == null ? null : _p(r.from);
    if (f == null || !canGoNext) return;
    final nf = _addMonths(f, 1);
    return load(from: _f(nf), to: _f(_addMonths(nf, 1).subtract(const Duration(days: 1))));
  }
}

class _DailyState {
  _DailyState(this.date);
  String date;
  String type = 'Teaching';
}

class DailyAttendanceController extends PagedController<DailyAttendanceEntry> {
  DailyAttendanceController._(this._state, AdminRepository repo) : super((page, q) => repo.dailyAttendance(date: _state.date, type: _state.type, page: page));
  factory DailyAttendanceController(AdminRepository repo, {String? today}) => DailyAttendanceController._(_DailyState(today ?? _today()), repo);
  final _DailyState _state;

  String get date => _state.date;
  String get type => _state.type;

  static String _today() {
    final d = DateTime.now();
    return '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
  }

  Future<void> setDate(String d) {
    _state.date = d;
    return load();
  }

  Future<void> setType(String t) {
    _state.type = t;
    return load();
  }
}

/// Everything a signed-in session needs: repositories and (lazily created) screen controllers.
/// Disposed on sign-out, so no data survives from one account to the next.
class AppScope {
  AppScope({required this.config, required this.api}) {
    _modulesRepo = ModulesRepository(api);
    staffRepo = StaffRepository(api);
    adminRepo = AdminRepository(api);
  }
  final AppConfig config;
  final ApiClient api;
  late final ModulesRepository _modulesRepo;
  late final StaffRepository staffRepo;
  late final AdminRepository adminRepo;

  late final Loader<ModuleCatalog> modules = Loader(_modulesRepo.catalog, isEmpty: (c) => c.categories.isEmpty);
  late final AnnouncementsController announcements = AnnouncementsController(AnnouncementRepository(api));
  late final OrgChartController org = OrgChartController(OrgChartRepository(api));
  late final Loader<ProfileInfo> profile = Loader(staffRepo.profile);
  late final AttendanceController attendance = AttendanceController(staffRepo);
  late final Loader<LeaveInfo> leave = Loader(staffRepo.leave);
  late final Loader<List<PayslipMonth>> payslips = Loader(staffRepo.payslips, isEmpty: (l) => l.isEmpty);
  late final Loader<List<Circular>> circulars = Loader(staffRepo.circulars, isEmpty: (l) => l.isEmpty);
  late final Loader<HelpContent> help = Loader(staffRepo.help, isEmpty: (c) => c.blocks.isEmpty);
  late final Loader<OverviewStats> overview = Loader(adminRepo.overview);
  late final PagedController<StaffEntry> staffDirectory = PagedController((page, q) => adminRepo.staff(q: q, page: page));
  late final DailyAttendanceController dailyAttendance = DailyAttendanceController(adminRepo);

  bool _disposed = false;
  void dispose() {
    if (_disposed) return;
    _disposed = true;
    modules.dispose();
    announcements.dispose();
    org.dispose();
    profile.dispose();
    attendance.dispose();
    leave.dispose();
    payslips.dispose();
    circulars.dispose();
    help.dispose();
    overview.dispose();
    staffDirectory.dispose();
    dailyAttendance.dispose();
  }
}

/// Holds the current [AppScope] (null while signed out). Provided above the Navigator so pushed routes can read it.
class ScopeHolder extends ChangeNotifier {
  AppScope? _scope;
  AppScope? get scope => _scope;

  void open(AppScope s) {
    _scope?.dispose();
    _scope = s;
    notifyListeners();
  }

  void close() {
    _scope?.dispose();
    _scope = null;
    notifyListeners();
  }
}
