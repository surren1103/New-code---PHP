import '../core/errors.dart';

Map<String, dynamic> _map(Object? v, String what) {
  if (v is Map<String, dynamic>) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected an object for $what');
}

List<dynamic> _list(Object? v) => v is List ? v : const [];
String _s(Object? v) => v == null ? '' : v.toString();
bool _b(Object? v) => v == true;

class Choice {
  const Choice(this.value, this.label);
  final String value;
  final String label;
  factory Choice.fromJson(Object? j) {
    final m = _map(j, 'choice');
    return Choice(_s(m['value']), _s(m['label']));
  }
}

/// What the staff member may choose (from pre_leave_options.php). The server re-checks everything on preview and submit.
class PreLeaveOptions {
  const PreLeaveOptions({
    required this.today,
    required this.kinds,
    required this.odTypes,
    required this.modes,
    required this.sessions,
    required this.singleFirst,
    required this.singleLast,
    required this.multiFirst,
    required this.multiLastStart,
    required this.multiLastEnd,
    required this.nonWorkingDates,
    required this.forenoonNotAvailableToday,
    required this.reasonMax,
  });
  final String today;
  final List<Choice> kinds;
  final List<String> odTypes;
  final List<Choice> modes;
  final List<Choice> sessions;
  final String singleFirst, singleLast, multiFirst, multiLastStart, multiLastEnd;
  final Set<String> nonWorkingDates;
  final bool forenoonNotAvailableToday;
  final int reasonMax;

  factory PreLeaveOptions.fromJson(Object? j) {
    final m = _map(j, 'pre-leave options');
    final w = _map(m['window'], 'window');
    return PreLeaveOptions(
      today: _s(m['today']),
      kinds: _list(m['kinds']).map(Choice.fromJson).toList(),
      odTypes: _list(m['od_types']).map(_s).toList(),
      modes: _list(m['modes']).map(Choice.fromJson).toList(),
      sessions: _list(m['sessions']).map(Choice.fromJson).toList(),
      singleFirst: _s(w['single_first']),
      singleLast: _s(w['single_last']),
      multiFirst: _s(w['multi_first']),
      multiLastStart: _s(w['multi_last_start']),
      multiLastEnd: _s(w['multi_last_end']),
      nonWorkingDates: _list(m['non_working_dates']).map(_s).toSet(),
      forenoonNotAvailableToday: _b(m['forenoon_not_available_today']),
      reasonMax: m['reason_max_length'] is int ? m['reason_max_length'] as int : 500,
    );
  }
}

/// The staff member's intent. Deliberately has NO per-date leave type: the server decides those.
class PreLeaveIntent {
  const PreLeaveIntent({this.kind = '', this.odType = '', this.mode = 'single', this.fromDate = '', this.toDate = '', this.session = 'fullday', this.reason = ''});
  final String kind; // Personal | OD | OFF
  final String odType;
  final String mode; // single | multi
  final String fromDate; // yyyy-mm-dd
  final String toDate;
  final String session; // fullday | forenoon | afternoon (single day only)
  final String reason;

  PreLeaveIntent copyWith({String? kind, String? odType, String? mode, String? fromDate, String? toDate, String? session, String? reason}) => PreLeaveIntent(
        kind: kind ?? this.kind,
        odType: odType ?? this.odType,
        mode: mode ?? this.mode,
        fromDate: fromDate ?? this.fromDate,
        toDate: toDate ?? this.toDate,
        session: session ?? this.session,
        reason: reason ?? this.reason,
      );

  Map<String, Object?> toJson() => {
        'kind': kind,
        'od_type': kind == 'OD' ? odType : '',
        'mode': mode,
        'from_date': fromDate,
        'to_date': mode == 'multi' ? toDate : '',
        'session': mode == 'single' ? session : '',
        'reason': reason,
      };
}

class AffectedClass {
  const AffectedClass({required this.subject, required this.detail, required this.from, required this.to});
  final String subject, detail, from, to;
  factory AffectedClass.fromJson(Object? j) {
    final m = _map(j, 'class');
    return AffectedClass(subject: _s(m['subject']), detail: _s(m['detail']), from: _s(m['from']), to: _s(m['to']));
  }
  String get time => from.isEmpty ? '' : (to.isEmpty ? from : '$from – $to');
}

/// One date of the request with the leave type the SERVER decided.
class PreLeaveDay {
  const PreLeaveDay({required this.date, required this.weekday, required this.session, required this.leaveType, required this.label, required this.classes});
  final String date, weekday, session, leaveType, label;
  final List<AffectedClass> classes;
  factory PreLeaveDay.fromJson(Object? j) {
    final m = _map(j, 'day');
    return PreLeaveDay(
      date: _s(m['date']),
      weekday: _s(m['weekday']),
      session: _s(m['session']),
      leaveType: _s(m['leave_type']),
      label: _s(m['label']),
      classes: _list(m['classes']).map(AffectedClass.fromJson).toList(),
    );
  }
  String get sessionLabel => switch (session) { 'forenoon' => 'Forenoon', 'afternoon' => 'Afternoon', _ => 'Full day' };
}

class PreLeavePlan {
  const PreLeavePlan({required this.days, required this.taken, required this.available});
  final List<PreLeaveDay> days;
  final Map<String, String> taken; // CL, EL, OD, OFF, LOP, total
  final Map<String, String> available; // CL, EL, OD, OFF (may be "Unlimited")
  factory PreLeavePlan.fromJson(Object? j) {
    final m = _map(j, 'plan');
    Map<String, String> strs(Object? v) => v is Map ? v.map((k, x) => MapEntry('$k', _s(x))) : <String, String>{};
    return PreLeavePlan(days: _list(m['days']).map(PreLeaveDay.fromJson).toList(), taken: strs(m['taken']), available: strs(m['available']));
  }
  int get classCount => days.fold(0, (a, d) => a + d.classes.length);
}

class PreLeavePreview {
  const PreLeavePreview({required this.plan, required this.token, required this.expiresAt});
  final PreLeavePlan plan;
  final String token; // opaque, single-use, session-bound
  final DateTime expiresAt;
  factory PreLeavePreview.fromJson(Object? j, {DateTime? now}) {
    final m = _map(j, 'preview');
    final token = _s(m['preview_token']);
    if (token.isEmpty || m['can_submit'] != true) throw ApiException(ApiErrorKind.malformed, 'The server did not return a usable review.');
    final secs = m['expires_in'] is int ? m['expires_in'] as int : 0;
    return PreLeavePreview(plan: PreLeavePlan.fromJson(m['plan']), token: token, expiresAt: (now ?? DateTime.now()).add(Duration(seconds: secs)));
  }
  bool isExpired({DateTime? now}) => !(now ?? DateTime.now()).isBefore(expiresAt);
}

class PreLeaveResult {
  const PreLeaveResult({required this.message, required this.id, required this.receiptId, required this.reference, required this.statusLabel, required this.plan, required this.classesCount});
  final String message, receiptId, reference, statusLabel;
  final int id;
  final PreLeavePlan plan;
  final int classesCount;
  factory PreLeaveResult.fromJson(Object? j) {
    final m = _map(j, 'result');
    final r = _map(m['request'], 'request');
    if (_s(r['receipt_id']).isEmpty) throw ApiException(ApiErrorKind.malformed, 'The server did not return a receipt number.');
    return PreLeaveResult(
      message: _s(m['message']),
      id: r['id'] is int ? r['id'] as int : 0,
      receiptId: _s(r['receipt_id']),
      reference: _s(r['reference']),
      statusLabel: _s(r['status_label']),
      plan: PreLeavePlan.fromJson(m['plan']),
      classesCount: m['classes_count'] is int ? m['classes_count'] as int : 0,
    );
  }
}
