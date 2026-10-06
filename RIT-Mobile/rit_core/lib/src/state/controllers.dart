import 'dart:async';

import 'package:flutter/foundation.dart';

import '../core/errors.dart';
import '../data/api_client.dart';
import '../data/repositories.dart';
import '../models/models.dart';
import '../models/modules_models.dart';


/// A late network answer can arrive after the screen (or the whole session) is gone; never notify a disposed controller.
mixin SafeNotifier on ChangeNotifier {
  bool _gone = false;
  bool get isDisposed => _gone;

  @override
  void notifyListeners() {
    if (!_gone) super.notifyListeners();
  }

  @override
  void dispose() {
    _gone = true;
    super.dispose();
  }
}

enum AuthStatus { unknown, signedOut, signedIn }

class AuthController extends ChangeNotifier {
  AuthController(this.api) {
    api.onSessionExpired = _expired;
  }
  final ApiClient api;
  AuthStatus status = AuthStatus.unknown;
  UserSession? session;
  String? error;
  String? notice; // e.g. "session expired"
  bool busy = false;

  void _expired() {
    if (status == AuthStatus.signedIn) {
      session = null;
      status = AuthStatus.signedOut;
      notice = 'Your session has expired. Please sign in again.';
      notifyListeners();
    }
  }

  /// Called at app start: reuse a stored server session if it is still valid.
  Future<void> restore() async {
    await api.restore();
    if (!api.hasSession) {
      status = AuthStatus.signedOut;
      notifyListeners();
      return;
    }
    try {
      session = await api.me();
      status = AuthStatus.signedIn;
    } on ApiException catch (e) {
      status = AuthStatus.signedOut;
      if (e.isRetryable) notice = e.userMessage;
    }
    notifyListeners();
  }

  Future<bool> signIn(String id, String secret) async {
    id = id.trim();
    if (id.isEmpty || secret.isEmpty) {
      error = 'Enter your ID and password.';
      notifyListeners();
      return false;
    }
    busy = true;
    error = null;
    notice = null;
    notifyListeners();
    try {
      session = await api.signIn(id, secret);
      status = AuthStatus.signedIn;
      busy = false;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      error = e.userMessage;
      status = AuthStatus.signedOut;
    }
    busy = false;
    notifyListeners();
    return false;
  }

  Future<void> signOut() async {
    busy = true;
    notifyListeners();
    await api.signOut();
    session = null;
    status = AuthStatus.signedOut;
    busy = false;
    notice = null;
    error = null;
    notifyListeners();
  }
}

enum LoadStatus { idle, loading, loaded, empty, error }

/// Generic list-loading state used by the screens (loading / empty / error / data).
class ListController<T> extends ChangeNotifier with SafeNotifier {
  ListController(this._load);
  final Future<List<T>> Function() _load;
  LoadStatus status = LoadStatus.idle;
  List<T> items = const [];
  ApiException? error;

  Future<void> load() async {
    status = LoadStatus.loading;
    error = null;
    notifyListeners();
    try {
      items = await _load();
      status = items.isEmpty ? LoadStatus.empty : LoadStatus.loaded;
    } on ApiException catch (e) {
      error = e;
      status = LoadStatus.error;
    }
    notifyListeners();
  }
}

class AnnouncementsController extends ListController<Announcement> {
  AnnouncementsController(AnnouncementRepository repo) : super(repo.active);
}

/// Lazy organization tree: only expanded branches are ever fetched.
class OrgChartController extends ChangeNotifier with SafeNotifier {
  OrgChartController(this.repo);
  final OrgChartRepository repo;

  LoadStatus status = LoadStatus.idle;
  ApiException? error;
  OrgRoots? roots;

  final Map<String, List<OrgNode>> children = {};
  final Set<String> expanded = {};
  final Set<String> loadingKeys = {};
  final Map<String, String> branchErrors = {};

  final Map<String, List<OrgMember>> members = {};
  final Map<String, bool> membersHasMore = {};
  final Map<String, int> _memberPage = {};
  final Set<String> membersLoading = {};

  OrgSearchResult? searchResult;
  String query = '';
  LoadStatus searchStatus = LoadStatus.idle;
  ApiException? searchError;
  Timer? _debounce;

  Future<void> load() async {
    status = LoadStatus.loading;
    error = null;
    children.clear();
    expanded.clear();
    members.clear();
    membersHasMore.clear();
    _memberPage.clear();
    branchErrors.clear();
    notifyListeners();
    try {
      roots = await repo.roots();
      status = (roots!.configured && roots!.roots.isNotEmpty) ? LoadStatus.loaded : LoadStatus.empty;
    } on ApiException catch (e) {
      error = e;
      status = LoadStatus.error;
    }
    notifyListeners();
  }

  Future<void> toggle(OrgNode node) async {
    if (expanded.contains(node.key)) {
      expanded.remove(node.key);
      notifyListeners();
      return;
    }
    expanded.add(node.key);
    notifyListeners();
    await _ensureBranch(node);
  }

  Future<void> retryBranch(OrgNode node) => _ensureBranch(node, force: true);

  Future<void> _ensureBranch(OrgNode node, {bool force = false}) async {
    if (loadingKeys.contains(node.key)) return;
    final needKids = node.childCount > 0 && (force || !children.containsKey(node.key));
    final needMembers = node.memberCount > 0 && (force || !members.containsKey(node.key));
    if (!needKids && !needMembers) return;
    loadingKeys.add(node.key);
    branchErrors.remove(node.key);
    notifyListeners();
    try {
      if (needKids) children[node.key] = await repo.children(node.key);
      if (needMembers) {
        final p = await repo.members(node.key);
        members[node.key] = p.members;
        membersHasMore[node.key] = p.hasMore;
        _memberPage[node.key] = 0;
      }
    } on ApiException catch (e) {
      branchErrors[node.key] = e.userMessage;
    }
    loadingKeys.remove(node.key);
    notifyListeners();
  }

  Future<void> loadMoreMembers(String key) async {
    if (membersLoading.contains(key) || membersHasMore[key] != true) return;
    membersLoading.add(key);
    notifyListeners();
    try {
      final next = (_memberPage[key] ?? 0) + 1;
      final p = await repo.members(key, page: next);
      members[key] = [...?members[key], ...p.members];
      membersHasMore[key] = p.hasMore;
      _memberPage[key] = next;
    } on ApiException catch (e) {
      branchErrors[key] = e.userMessage;
    }
    membersLoading.remove(key);
    notifyListeners();
  }

  void setQuery(String q, {Duration debounce = const Duration(milliseconds: 350)}) {
    query = q.trim();
    _debounce?.cancel();
    if (query.length < 2) {
      searchResult = null;
      searchStatus = LoadStatus.idle;
      notifyListeners();
      return;
    }
    searchStatus = LoadStatus.loading;
    notifyListeners();
    _debounce = Timer(debounce, () => _runSearch(query));
  }

  Future<void> _runSearch(String q) async {
    try {
      final r = await repo.search(q);
      if (q != query) return; // a newer query superseded this one
      searchResult = r;
      searchError = null;
      searchStatus = r.isEmpty ? LoadStatus.empty : LoadStatus.loaded;
    } on ApiException catch (e) {
      if (q != query) return;
      searchError = e;
      searchStatus = LoadStatus.error;
    }
    notifyListeners();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }
}

/// Loads ONE value (profile, leave info, module list, ...) with loading / loaded / error states and refresh.
/// [isEmpty] lets a screen show a friendly empty state for a successful but empty answer.
class Loader<T> extends ChangeNotifier with SafeNotifier {
  // ignore: prefer_initializing_formals
  Loader(this._load, {bool Function(T value)? isEmpty}) : _isEmpty = isEmpty;
  final Future<T> Function() _load;
  final bool Function(T value)? _isEmpty;
  LoadStatus status = LoadStatus.idle;
  T? value;
  ApiException? error;

  Future<void> load() async {
    status = LoadStatus.loading;
    error = null;
    notifyListeners();
    try {
      final v = await _load();
      value = v;
      status = (_isEmpty != null && _isEmpty(v)) ? LoadStatus.empty : LoadStatus.loaded;
    } on ApiException catch (e) {
      error = e;
      status = LoadStatus.error;
    }
    notifyListeners();
  }
}

/// A server-paged list with an optional search text (staff directory, daily attendance).
class PagedController<T> extends ChangeNotifier with SafeNotifier {
  PagedController(this._fetch);
  final Future<PagedResult<T>> Function(int page, String query) _fetch;
  LoadStatus status = LoadStatus.idle;
  List<T> items = [];
  bool hasMore = false;
  bool loadingMore = false;
  String query = '';
  ApiException? error;
  String? moreError;
  int _page = 0;
  int _token = 0; // ignores answers that belong to an older query
  Timer? _debounce;

  Future<void> load({String? q}) async {
    if (q != null) query = q;
    final token = ++_token;
    status = LoadStatus.loading;
    error = null;
    moreError = null;
    _page = 0;
    notifyListeners();
    try {
      final r = await _fetch(0, query);
      if (token != _token) return;
      items = [...r.items];
      hasMore = r.hasMore;
      status = items.isEmpty ? LoadStatus.empty : LoadStatus.loaded;
    } on ApiException catch (e) {
      if (token != _token) return;
      error = e;
      status = LoadStatus.error;
    }
    notifyListeners();
  }

  void setQuery(String q, {Duration debounce = const Duration(milliseconds: 400)}) {
    final t = q.trim();
    _debounce?.cancel();
    if (t == query) return;
    if (t.isNotEmpty && t.length < 2) return; // the server needs at least 2 characters
    _debounce = Timer(debounce, () => load(q: t));
  }

  Future<void> loadMore() async {
    if (loadingMore || !hasMore || status != LoadStatus.loaded) return;
    final token = _token;
    loadingMore = true;
    moreError = null;
    notifyListeners();
    try {
      final r = await _fetch(_page + 1, query);
      if (token == _token) {
        _page += 1;
        items = [...items, ...r.items];
        hasMore = r.hasMore;
      }
    } on ApiException catch (e) {
      moreError = e.userMessage;
    }
    loadingMore = false;
    notifyListeners();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }
}

enum SubmitStatus { idle, submitting, success, error }

/// Change-PIN form state. The PINs are passed straight through to the server call; they are never kept in this object or logged.
/// Client-side checks are only for convenience: the server validates and decides.
class PinChangeController extends ChangeNotifier with SafeNotifier {
  PinChangeController(this._repo);
  final StaffRepository _repo;

  SubmitStatus status = SubmitStatus.idle;
  String? message; // success text, or the server/validation message for a rejected request
  ApiException? error; // transport / permission / server failures
  Map<String, String> fieldErrors = {};

  bool get busy => status == SubmitStatus.submitting;

  static final _digits4 = RegExp(r'^[0-9]{4}$');

  /// Field messages for obvious mistakes (empty map = fine to send).
  static Map<String, String> validate(String oldPin, String newPin, String confirmPin) {
    final f = <String, String>{};
    if (!_digits4.hasMatch(oldPin)) f['old_pin'] = 'Enter your current 4-digit PIN.';
    if (!_digits4.hasMatch(newPin)) f['new_pin'] = 'The new PIN must be exactly 4 digits.';
    if (!_digits4.hasMatch(confirmPin)) {
      f['confirm_pin'] = 'Re-enter the new 4-digit PIN.';
    } else if (newPin != confirmPin) {
      f['confirm_pin'] = 'New PIN and confirmation do not match.';
    }
    return f;
  }

  /// Returns true when the PIN was changed. A second call while one is running is ignored (no duplicate submission).
  Future<bool> submit(String oldPin, String newPin, String confirmPin) async {
    if (busy) return false;
    final local = validate(oldPin, newPin, confirmPin);
    if (local.isNotEmpty) {
      fieldErrors = local;
      error = null;
      message = null;
      status = SubmitStatus.error;
      notifyListeners();
      return false;
    }
    status = SubmitStatus.submitting;
    fieldErrors = {};
    error = null;
    message = null;
    notifyListeners();
    try {
      message = await _repo.changePin(oldPin: oldPin, newPin: newPin, confirmPin: confirmPin);
      status = SubmitStatus.success;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      if (e.kind == ApiErrorKind.validation) {
        fieldErrors = e.fields;
        message = e.message;
      } else {
        error = e;
      }
      status = SubmitStatus.error;
      notifyListeners();
      return false;
    }
  }
}
