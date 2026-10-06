import 'package:flutter/foundation.dart';

import '../core/errors.dart';
import '../data/repositories.dart';
import '../models/post_leave_models.dart';
import 'controllers.dart';

enum PostLeaveStep { entry, details, reason, review, confirm, result }

/// State of the native Post-Leave request flow. The app sends INTENT only (entry id, application, kind, OD type, reason, and the
/// preview token on submit). Dates, sessions, leave types, totals and timetable rows are decided by the server, in the review and
/// again, from scratch, when the request is submitted.
class PostLeaveController extends ChangeNotifier with SafeNotifier {
  PostLeaveController(this._repo, {DateTime Function()? clock}) : _clock = clock ?? DateTime.now;
  final StaffRepository _repo;
  final DateTime Function() _clock;

  LoadStatus optionsStatus = LoadStatus.idle;
  PostLeaveOptions? options;
  ApiException? optionsError;

  PostLeaveIntent intent = const PostLeaveIntent();
  PostLeaveStep step = PostLeaveStep.entry;
  Map<String, String> fieldErrors = {};
  String? message;
  ApiException? error;

  bool reviewing = false;
  PostLeavePreview? preview;
  bool submitting = false;
  PostLeaveResult? result;

  static const _stepOfField = {
    'entry_id': PostLeaveStep.entry,
    'leave_apply': PostLeaveStep.details,
    'kind': PostLeaveStep.details,
    'od_type': PostLeaveStep.details,
    'reason': PostLeaveStep.reason,
  };

  bool get busy => reviewing || submitting;

  bool _errorFromSubmit = false;

  /// User-facing text of [error]. A permission failure of the SUBMIT call says what was refused (other modules keep the generic text).
  String? get errorText {
    final e = error;
    if (e == null) return null;
    if (_errorFromSubmit && e.kind == ApiErrorKind.forbidden && e.code != 'csrf_failed') return 'You do not have permission to submit a Post-Leave request.';
    return e.userMessage;
  }

  PostLeaveEntry? get entry {
    for (final e in options?.entries ?? const <PostLeaveEntry>[]) {
      if (e.id == intent.entryId) return e;
    }
    return null;
  }

  Future<void> loadOptions() async {
    optionsStatus = LoadStatus.loading;
    optionsError = null;
    notifyListeners();
    try {
      options = await _repo.postLeaveOptions();
      optionsStatus = LoadStatus.loaded;
    } on ApiException catch (e) {
      optionsError = e;
      optionsStatus = LoadStatus.error;
    }
    notifyListeners();
  }

  void _changed(PostLeaveIntent next, {String? field}) {
    intent = next;
    preview = null; // the review described the old request
    message = null;
    error = null;
    if (field != null) fieldErrors = {...fieldErrors}..remove(field);
    notifyListeners();
  }

  void selectEntry(PostLeaveEntry e) {
    if (!e.canRequest) return;
    _changed(PostLeaveIntent(entryId: e.id, reason: intent.reason, leaveApply: intent.leaveApply), field: 'entry_id');
  }

  void setApply(String v) => _changed(intent.copyWith(leaveApply: v), field: 'leave_apply');
  void setKind(String kind) => _changed(intent.copyWith(kind: kind, odType: kind == 'OD' ? intent.odType : ''), field: 'kind');
  void setOdType(String v) => _changed(intent.copyWith(odType: v), field: 'od_type');
  void setReason(String r) => _changed(intent.copyWith(reason: r), field: 'reason');

  /// Convenience checks only (the server decides). Empty map = fine.
  Map<String, String> validate(PostLeaveStep s) {
    final f = <String, String>{};
    final o = options;
    final e = entry;
    if (s == PostLeaveStep.entry) {
      if (e == null) f['entry_id'] = 'Choose the entry you want to regularise.';
    }
    if (s == PostLeaveStep.details) {
      if (intent.leaveApply.isEmpty) f['leave_apply'] = 'Choose Unauthorized or Others.';
      if (e != null && e.isAbsent) {
        if (intent.kind.isEmpty) f['kind'] = 'Choose Personal, OD or OFF.';
        if (intent.kind == 'OD' && intent.odType.isEmpty) f['od_type'] = 'Choose what the OD is for.';
      }
    }
    if (s == PostLeaveStep.reason) {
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
      case PostLeaveStep.entry:
        step = PostLeaveStep.details;
        notifyListeners();
      case PostLeaveStep.details:
        step = PostLeaveStep.reason;
        notifyListeners();
      case PostLeaveStep.reason:
        await requestReview();
      case PostLeaveStep.review:
        if (preview != null && !preview!.isExpired(now: _clock())) {
          step = PostLeaveStep.confirm;
          notifyListeners();
        } else {
          preview = null;
          message = 'This review has expired. Please review the request again.';
          notifyListeners();
        }
      case PostLeaveStep.confirm:
      case PostLeaveStep.result:
        break;
    }
  }

  void back() {
    if (busy) return;
    if (step == PostLeaveStep.result || step == PostLeaveStep.entry) return;
    step = PostLeaveStep.values[step.index - 1];
    message = null;
    error = null;
    notifyListeners();
  }

  /// Asks the server to calculate the request (read only on the server). Moves to the review step.
  Future<void> requestReview() async {
    if (reviewing || submitting) return;
    final e = entry;
    if (e == null) return;
    reviewing = true;
    step = PostLeaveStep.review;
    preview = null;
    message = null;
    error = null;
    fieldErrors = {};
    notifyListeners();
    try {
      preview = await _repo.postLeavePreview(intent, isAbsent: e.isAbsent);
    } on ApiException catch (ex) {
      _failed(ex);
    }
    reviewing = false;
    notifyListeners();
    await refreshIfNeeded();
  }

  /// Sends the request. Duplicate taps are ignored; the server recomputes the plan and compares it with the reviewed one.
  Future<void> submit() async {
    if (submitting || reviewing) return;
    final p = preview;
    final e = entry;
    if (e == null) return;
    if (p == null || p.isExpired(now: _clock())) {
      preview = null;
      step = PostLeaveStep.review;
      message = 'This review has expired. Please review the request again.';
      notifyListeners();
      return;
    }
    submitting = true;
    message = null;
    error = null;
    _errorFromSubmit = false;
    notifyListeners();
    try {
      result = await _repo.postLeaveSubmit(intent, p.token, isAbsent: e.isAbsent);
      step = PostLeaveStep.result;
      preview = null;
    } on ApiException catch (ex) {
      preview = null; // the server burns the token on every attempt, so a retry starts with a fresh review
      _failed(ex, fromSubmit: true);
      _errorFromSubmit = error != null;
    }
    submitting = false;
    notifyListeners();
    await refreshIfNeeded();
  }

  void _failed(ApiException e, {bool fromSubmit = false}) {
    const redo = {'preview_expired', 'preview_used', 'preview_invalid', 'preview_mismatch', 'preview_stale', 'preview_required'};
    if (e.code == 'request_exists') {
      message = e.message;
      step = PostLeaveStep.entry;
      _refreshEntriesLater = true;
    } else if (e.kind == ApiErrorKind.validation && e.fields.isNotEmpty) {
      fieldErrors = e.fields;
      message = e.message;
      step = _stepOfField[e.fields.keys.first] ?? PostLeaveStep.details;
      if (e.fields.containsKey('entry_id')) _refreshEntriesLater = true;
    } else if (e.code != null && redo.contains(e.code)) {
      message = e.code == 'preview_stale' ? 'The calculation changed since you reviewed it. Please review it again.' : 'Please review the request again before submitting.';
      step = PostLeaveStep.review;
    } else if (e.kind == ApiErrorKind.validation) {
      message = e.message;
      step = fromSubmit ? PostLeaveStep.review : PostLeaveStep.details;
    } else {
      error = e;
      step = PostLeaveStep.review;
    }
  }

  bool _refreshEntriesLater = false;

  /// After the server said the entry is no longer available (already requested, approved...), the list is reloaded so it is current.
  Future<void> refreshIfNeeded() async {
    if (!_refreshEntriesLater) return;
    _refreshEntriesLater = false;
    intent = intent.copyWith(entryId: '');
    await loadOptions();
  }
}
