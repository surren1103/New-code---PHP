import 'package:flutter/foundation.dart';

import '../core/errors.dart';
import '../data/repositories.dart';
import '../models/pre_leave_models.dart';
import 'controllers.dart';

enum PreLeaveStep { type, when, reason, review, confirm, result }

/// State of the native Pre-Leave request flow. The app sends INTENT only (kind, dates, session, reason). The leave type of every
/// date is decided by the server in the review step and again, from scratch, when the request is submitted.
class PreLeaveController extends ChangeNotifier with SafeNotifier {
  PreLeaveController(this._repo, {DateTime Function()? clock}) : _clock = clock ?? DateTime.now;
  final StaffRepository _repo;
  final DateTime Function() _clock;

  LoadStatus optionsStatus = LoadStatus.idle;
  PreLeaveOptions? options;
  ApiException? optionsError;

  PreLeaveIntent intent = const PreLeaveIntent();
  PreLeaveStep step = PreLeaveStep.type;
  Map<String, String> fieldErrors = {};
  String? message; // server / validation message shown on the current step
  ApiException? error; // transport, permission or server failure of the last call

  bool reviewing = false;
  PreLeavePreview? preview; // null = not reviewed (or the review was used up / expired)
  bool submitting = false;
  PreLeaveResult? result;

  static const _stepOfField = {
    'kind': PreLeaveStep.type,
    'od_type': PreLeaveStep.type,
    'mode': PreLeaveStep.when,
    'from_date': PreLeaveStep.when,
    'to_date': PreLeaveStep.when,
    'session': PreLeaveStep.when,
    'reason': PreLeaveStep.reason,
  };

  bool get busy => reviewing || submitting;

  Future<void> loadOptions() async {
    optionsStatus = LoadStatus.loading;
    optionsError = null;
    notifyListeners();
    try {
      options = await _repo.preLeaveOptions();
      optionsStatus = LoadStatus.loaded;
    } on ApiException catch (e) {
      optionsError = e;
      optionsStatus = LoadStatus.error;
    }
    notifyListeners();
  }

  // ---- editing the intent: any change drops the review (it described the old request)
  void _changed(PreLeaveIntent next, {String? field}) {
    intent = next;
    preview = null;
    message = null;
    error = null;
    if (field != null) fieldErrors = {...fieldErrors}..remove(field);
    notifyListeners();
  }

  void setKind(String kind) => _changed(intent.copyWith(kind: kind, odType: kind == 'OD' ? intent.odType : ''), field: 'kind');
  void setOdType(String v) => _changed(intent.copyWith(odType: v), field: 'od_type');
  void setMode(String mode) => _changed(intent.copyWith(mode: mode, fromDate: '', toDate: '', session: 'fullday'), field: 'mode');
  void setFromDate(String d) {
    var to = intent.toDate;
    if (to.isNotEmpty && to.compareTo(d) < 0) to = '';
    var session = intent.session;
    if (session == 'forenoon' && (options?.forenoonNotAvailableToday ?? false) && d == options?.today) session = 'fullday';
    _changed(intent.copyWith(fromDate: d, toDate: to, session: session), field: 'from_date');
  }

  void setToDate(String d) => _changed(intent.copyWith(toDate: d), field: 'to_date');
  void setSession(String s) => _changed(intent.copyWith(session: s), field: 'session');
  void setReason(String r) => _changed(intent.copyWith(reason: r), field: 'reason');

  /// Convenience checks only (the server decides). Empty map = fine.
  Map<String, String> validate(PreLeaveStep s) {
    final f = <String, String>{};
    final o = options;
    if (s == PreLeaveStep.type) {
      if (intent.kind.isEmpty) f['kind'] = 'Choose the type of leave.';
      if (intent.kind == 'OD' && (o?.odTypes.isNotEmpty ?? false) && intent.odType.isEmpty) f['od_type'] = 'Choose what the OD is for.';
    }
    if (s == PreLeaveStep.when) {
      if (intent.fromDate.isEmpty) f['from_date'] = intent.mode == 'multi' ? 'Choose the first day.' : 'Choose the date.';
      if (intent.mode == 'multi' && intent.toDate.isEmpty) f['to_date'] = 'Choose the last day.';
      if (intent.mode == 'single' && intent.session.isEmpty) f['session'] = 'Choose full day, forenoon or afternoon.';
    }
    if (s == PreLeaveStep.reason) {
      final max = o?.reasonMax ?? 500;
      if (intent.reason.length > max) f['reason'] = 'The reason can have at most $max characters.';
    }
    return f;
  }

  Future<void> next() async {
    if (busy) return;
    final errs = validate(step);
    if (errs.isNotEmpty) {
      fieldErrors = errs;
      message = null;
      notifyListeners();
      return;
    }
    fieldErrors = {};
    message = null;
    error = null;
    switch (step) {
      case PreLeaveStep.type:
        step = PreLeaveStep.when;
        notifyListeners();
      case PreLeaveStep.when:
        step = PreLeaveStep.reason;
        notifyListeners();
      case PreLeaveStep.reason:
        await requestReview();
      case PreLeaveStep.review:
        if (preview != null && !preview!.isExpired(now: _clock())) {
          step = PreLeaveStep.confirm;
          notifyListeners();
        } else {
          preview = null;
          message = 'This review has expired. Please review the request again.';
          notifyListeners();
        }
      case PreLeaveStep.confirm:
      case PreLeaveStep.result:
        break;
    }
  }

  void back() {
    if (busy) return;
    if (step == PreLeaveStep.result || step == PreLeaveStep.type) return;
    step = PreLeaveStep.values[step.index - 1];
    message = null;
    error = null;
    notifyListeners();
  }

  /// Asks the server to calculate the request (read only on the server). Moves to the review step.
  Future<void> requestReview() async {
    if (reviewing || submitting) return;
    reviewing = true;
    step = PreLeaveStep.review;
    preview = null;
    message = null;
    error = null;
    fieldErrors = {};
    notifyListeners();
    try {
      preview = await _repo.preLeavePreview(intent);
    } on ApiException catch (e) {
      _failed(e);
    }
    reviewing = false;
    notifyListeners();
  }

  /// Sends the request. The server recomputes the plan and compares it with the one the user confirmed. Duplicate taps are ignored.
  Future<void> submit() async {
    if (submitting || reviewing) return;
    final p = preview;
    if (p == null || p.isExpired(now: _clock())) {
      preview = null;
      step = PreLeaveStep.review;
      message = 'This review has expired. Please review the request again.';
      notifyListeners();
      return;
    }
    submitting = true;
    message = null;
    error = null;
    notifyListeners();
    try {
      result = await _repo.preLeaveSubmit(intent, p.token);
      step = PreLeaveStep.result;
      preview = null;
    } on ApiException catch (e) {
      preview = null; // the server burns the token on every attempt, so a retry must start with a fresh review
      _failed(e, fromSubmit: true);
    }
    submitting = false;
    notifyListeners();
  }

  void _failed(ApiException e, {bool fromSubmit = false}) {
    const redo = {'preview_expired', 'preview_used', 'preview_invalid', 'preview_mismatch', 'preview_stale', 'preview_required'};
    if (e.kind == ApiErrorKind.validation && e.fields.isNotEmpty) {
      fieldErrors = e.fields;
      message = e.message;
      step = _stepOfField[e.fields.keys.first] ?? PreLeaveStep.when;
    } else if (e.code == 'request_exists') {
      message = e.message;
      step = PreLeaveStep.when;
    } else if (e.code != null && redo.contains(e.code)) {
      message = e.code == 'preview_stale' ? 'The leave calculation changed since you reviewed it. Please review it again.' : 'Please review the request again before submitting.';
      step = PreLeaveStep.review;
    } else if (e.kind == ApiErrorKind.validation) {
      message = e.message;
      step = fromSubmit ? PreLeaveStep.review : PreLeaveStep.when;
    } else {
      error = e;
      step = PreLeaveStep.review;
    }
  }
}
