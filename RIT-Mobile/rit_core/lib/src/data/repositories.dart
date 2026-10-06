import '../models/models.dart';
import '../models/modules_models.dart';
import '../models/help_models.dart';
import '../models/post_leave_models.dart';
import '../models/pre_leave_models.dart';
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
  Future<HelpContent> help() async => HelpContent.fromJson(await _api.getJson('staff_help.php'));

  /// Changes the signed-in staff member's PIN on the server (same rules as the web portal). Returns the server's message.
  Future<String> changePin({required String oldPin, required String newPin, required String confirmPin}) async {
    final j = await _api.postJson('pin_change.php', {'old_pin': oldPin, 'new_pin': newPin, 'confirm_pin': confirmPin});
    return j is Map && j['message'] is String ? j['message'] as String : 'PIN changed.';
  }

  // ---- Pre-Leave (the server decides every leave type; the app only sends the staff member's intent)
  Future<PreLeaveOptions> preLeaveOptions() async => PreLeaveOptions.fromJson(await _api.getJson('pre_leave_options.php'));
  Future<PreLeavePreview> preLeavePreview(PreLeaveIntent intent) async => PreLeavePreview.fromJson(await _api.postJson('pre_leave_preview.php', intent.toJson()));
  Future<PreLeaveResult> preLeaveSubmit(PreLeaveIntent intent, String previewToken) async =>
      PreLeaveResult.fromJson(await _api.postJson('pre_leave_submit.php', {...intent.toJson(), 'preview_token': previewToken}));

  // ---- Post-Leave (the server decides every date, session and leave type; the app only sends the staff member's intent)
  Future<PostLeaveOptions> postLeaveOptions() async => PostLeaveOptions.fromJson(await _api.getJson('post_leave_options.php'));
  Future<PostLeavePreview> postLeavePreview(PostLeaveIntent intent, {required bool isAbsent}) async =>
      PostLeavePreview.fromJson(await _api.postJson('post_leave_preview.php', intent.toJson(isAbsent: isAbsent)));
  Future<PostLeaveResult> postLeaveSubmit(PostLeaveIntent intent, String previewToken, {required bool isAbsent}) async =>
      PostLeaveResult.fromJson(await _api.postJson('post_leave_submit.php', {...intent.toJson(isAbsent: isAbsent), 'preview_token': previewToken}));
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
