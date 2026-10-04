import '../models/models.dart';
import '../models/modules_models.dart';
import 'api_client.dart';

class AnnouncementRepository {
  AnnouncementRepository(this._api);
  final ApiClient _api;
  Future<List<Announcement>> active() async => Announcement.listFrom(await _api.getJson('announcements.php'));
}

class OrgChartRepository {
  OrgChartRepository(this._api);
  final ApiClient _api;

  Future<OrgRoots> roots() async => OrgRoots.fromJson(await _api.getJson('orgchart.php'));

  Future<List<OrgNode>> children(String key) async {
    final j = await _api.getJson('orgchart.php', query: {'parent': key});
    final list = (j as Map<String, dynamic>)['children'];
    return (list as List? ?? const []).map(OrgNode.fromJson).toList();
  }

  Future<MemberPage> members(String key, {int page = 0}) async => MemberPage.fromJson(await _api.getJson('orgchart.php', query: {'members': key, 'page': '$page'}));

  Future<OrgSearchResult> search(String q) async => OrgSearchResult.fromJson(await _api.getJson('orgchart.php', query: {'q': q}));

  /// Administrators only; the server answers 403 for everyone else.
  Future<Map<String, dynamic>> issues() async => (await _api.getJson('orgchart.php', query: {'issues': '1'})) as Map<String, dynamic>;
}

class ModulesRepository {
  ModulesRepository(this._api);
  final ApiClient _api;
  Future<ModuleCatalog> catalog() async => ModuleCatalog.fromJson(await _api.getJson('modules.php'));
}

class StaffRepository {
  StaffRepository(this._api);
  final ApiClient _api;
  Future<ProfileInfo> profile() async => ProfileInfo.fromJson(await _api.getJson('staff_profile.php'));
  Future<AttendanceReport> attendance({String? from, String? to}) async =>
      AttendanceReport.fromJson(await _api.getJson('staff_attendance.php', query: from != null && to != null ? {'m1': from, 'm2': to} : null));
  Future<LeaveInfo> leave() async => LeaveInfo.fromJson(await _api.getJson('staff_leave.php'));
  Future<List<PayslipMonth>> payslips() async => parsePayslips(await _api.getJson('staff_payslips.php'));
  Future<List<Circular>> circulars() async => parseCirculars(await _api.getJson('staff_circulars.php'));
}

class AdminRepository {
  AdminRepository(this._api);
  final ApiClient _api;
  Future<OverviewStats> overview() async => OverviewStats.fromJson(await _api.getJson('admin_overview.php'));
  Future<PagedResult<StaffEntry>> staff({String q = '', int page = 0}) async =>
      parseStaffPage(await _api.getJson('admin_staff.php', query: {if (q.isNotEmpty) 'q': q, 'page': '$page'}));
  Future<PagedResult<DailyAttendanceEntry>> dailyAttendance({required String date, String type = 'Teaching', int page = 0}) async =>
      parseDailyAttendance(await _api.getJson('admin_attendance.php', query: {'date': date, 'type': type, 'page': '$page'}));
}
