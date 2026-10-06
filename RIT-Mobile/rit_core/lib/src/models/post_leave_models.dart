import '../core/errors.dart';
import 'pre_leave_models.dart' show AffectedClass, Choice;

Map<String, dynamic> _map(Object? v, String what) {
  if (v is Map<String, dynamic>) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected an object for $what');
}

List<dynamic> _list(Object? v) => v is List ? v : const [];
String _s(Object? v) => v == null ? '' : v.toString();

/// One absence / late arrival / permission the server says may be regularised. [id] is an opaque pointer the server re-checks.
class PostLeaveEntry {
  const PostLeaveEntry({
    required this.id,
    required this.type,
    required this.typeLabel,
    required this.fromDate,
    required this.fromSession,
    required this.toDate,
    required this.toSession,
    required this.label,
    required this.state,
    required this.canRequest,
  });
  final String id, type, typeLabel, fromDate, fromSession, toDate, toSession, label, state;
  final bool canRequest;

  factory PostLeaveEntry.fromJson(Object? j) {
    final m = _map(j, 'entry');
    final id = _s(m['entry_id']);
    if (id.isEmpty) throw ApiException(ApiErrorKind.malformed, 'An entry has no id.');
    return PostLeaveEntry(
      id: id,
      type: _s(m['type']),
      typeLabel: _s(m['type_label']),
      fromDate: _s(m['from_date']),
      fromSession: _s(m['from_session']),
      toDate: _s(m['to_date']),
      toSession: _s(m['to_session']),
      label: _s(m['label']),
      state: _s(m['state']),
      canRequest: m['can_request'] == true,
    );
  }

  /// Absent entries are the only ones with a leave kind (Personal / OD / OFF).
  bool get isAbsent => type == 'a';
  bool get isWaiting => state == 'waiting';
}

/// What the staff member may choose (post_leave_options.php). The server re-checks everything on preview and submit.
class PostLeaveOptions {
  const PostLeaveOptions({required this.today, required this.windowDays, required this.entries, required this.applications, required this.kinds, required this.odTypes, required this.reasonMax});
  final String today;
  final int windowDays;
  final List<PostLeaveEntry> entries;
  final List<Choice> applications;
  final List<Choice> kinds;
  final List<String> odTypes;
  final int reasonMax;

  factory PostLeaveOptions.fromJson(Object? j) {
    final m = _map(j, 'post-leave options');
    final w = m['window'] is Map ? m['window'] as Map : const {};
    return PostLeaveOptions(
      today: _s(m['today']),
      windowDays: w['days'] is int ? w['days'] as int : 0,
      entries: _list(m['entries']).map(PostLeaveEntry.fromJson).toList(),
      applications: _list(m['applications']).map(Choice.fromJson).toList(),
      kinds: _list(m['kinds']).map(Choice.fromJson).toList(),
      odTypes: _list(m['od_types']).map(_s).toList(),
      reasonMax: m['reason_max_length'] is int ? m['reason_max_length'] as int : 500,
    );
  }

  List<PostLeaveEntry> get requestable => entries.where((e) => e.canRequest).toList();
}

/// The staff member's intent. It holds NO employee id, date, session, leave type, total, status or task row.
class PostLeaveIntent {
  const PostLeaveIntent({this.entryId = '', this.leaveApply = '', this.kind = '', this.odType = '', this.reason = ''});
  final String entryId;
  final String leaveApply; // Unauthorized | Others
  final String kind; // Personal | OD | OFF (Absent entries only)
  final String odType;
  final String reason;

  PostLeaveIntent copyWith({String? entryId, String? leaveApply, String? kind, String? odType, String? reason}) => PostLeaveIntent(
        entryId: entryId ?? this.entryId,
        leaveApply: leaveApply ?? this.leaveApply,
        kind: kind ?? this.kind,
        odType: odType ?? this.odType,
        reason: reason ?? this.reason,
      );

  /// [isAbsent] decides whether kind/od_type are sent at all (the server refuses them for Late/Permission entries).
  Map<String, Object?> toJson({required bool isAbsent}) => {
        'entry_id': entryId,
        'leave_apply': leaveApply,
        'kind': isAbsent ? kind : '',
        'od_type': isAbsent && kind == 'OD' ? odType : '',
        'reason': reason.trim(),
      };
}

/// One date with what the SERVER decided (leave_type is CL/EL/OD/OFF/LOP for Absent, la/pe for Late/Permission).
class PostLeaveDay {
  const PostLeaveDay({required this.date, required this.weekday, required this.session, required this.leaveType, required this.label, required this.sessionTime, required this.classes});
  final String date, weekday, session, leaveType, label, sessionTime;
  final List<AffectedClass> classes;
  factory PostLeaveDay.fromJson(Object? j) {
    final m = _map(j, 'day');
    return PostLeaveDay(
      date: _s(m['date']),
      weekday: _s(m['weekday']),
      session: _s(m['session']),
      leaveType: _s(m['leave_type']),
      label: _s(m['label']),
      sessionTime: _s(m['session_time']),
      classes: _list(m['classes']).map(AffectedClass.fromJson).toList(),
    );
  }
  String get sessionLabel => switch (session) { 'forenoon' => 'Forenoon', 'afternoon' => 'Afternoon', _ => 'Full day' };

  /// Short text for the decision chip.
  String get chip => switch (leaveType) { 'la' => 'Late', 'pe' => 'Permission', _ => leaveType };
}

class PostLeavePlan {
  const PostLeavePlan({required this.days, required this.taken, required this.available});
  final List<PostLeaveDay> days;
  final Map<String, String> taken; // CL, EL, OD, OFF, LOP, LATE, PERMISSION, total
  final Map<String, String> available; // CL, EL, OD, OFF (may be "Unlimited")
  factory PostLeavePlan.fromJson(Object? j) {
    final m = _map(j, 'plan');
    Map<String, String> strs(Object? v) => v is Map ? v.map((k, x) => MapEntry('$k', _s(x))) : <String, String>{};
    return PostLeavePlan(days: _list(m['days']).map(PostLeaveDay.fromJson).toList(), taken: strs(m['taken']), available: strs(m['available']));
  }
  int get classCount => days.fold(0, (a, d) => a + d.classes.length);

  /// Late/Permission plans consume no leave balance, so the balance table is not shown for them.
  bool get isLeaveBased => days.any((d) => d.leaveType != 'la' && d.leaveType != 'pe');
}

class PostLeavePreview {
  const PostLeavePreview({required this.plan, required this.token, required this.expiresAt});
  final PostLeavePlan plan;
  final String token; // opaque, single-use, session-bound
  final DateTime expiresAt;
  factory PostLeavePreview.fromJson(Object? j, {DateTime? now}) {
    final m = _map(j, 'preview');
    final token = _s(m['preview_token']);
    if (token.isEmpty || m['can_submit'] != true) throw ApiException(ApiErrorKind.malformed, 'The server did not return a usable review.');
    final secs = m['expires_in'] is int ? m['expires_in'] as int : 0;
    return PostLeavePreview(plan: PostLeavePlan.fromJson(m['plan']), token: token, expiresAt: (now ?? DateTime.now()).add(Duration(seconds: secs)));
  }
  bool isExpired({DateTime? now}) => !(now ?? DateTime.now()).isBefore(expiresAt);
}

class PostLeaveResult {
  const PostLeaveResult({required this.message, required this.id, required this.receiptId, required this.reference, required this.statusLabel, required this.plan, required this.classesCount});
  final String message, receiptId, reference, statusLabel;
  final int id;
  final PostLeavePlan plan;
  final int classesCount;
  factory PostLeaveResult.fromJson(Object? j) {
    final m = _map(j, 'result');
    final r = _map(m['request'], 'request');
    if (_s(r['receipt_id']).isEmpty) throw ApiException(ApiErrorKind.malformed, 'The server did not return a receipt number.');
    return PostLeaveResult(
      message: _s(m['message']),
      id: r['id'] is int ? r['id'] as int : 0,
      receiptId: _s(r['receipt_id']),
      reference: _s(r['reference']),
      statusLabel: _s(r['status_label']),
      plan: PostLeavePlan.fromJson(m['plan']),
      classesCount: m['classes_count'] is int ? m['classes_count'] as int : 0,
    );
  }
}
