import 'package:flutter/material.dart';

import '../models/modules_models.dart';
import '../state/controllers.dart';
import '../state/scope.dart';
import 'common.dart';
import 'modules_screen.dart' show openNativeModule;
import 'post_leave_screen.dart';
import 'theme.dart';
import 'widgets.dart';

Widget _card({required Widget child, EdgeInsets padding = const EdgeInsets.all(16)}) => Card(child: Padding(padding: padding, child: child));

Widget _kv(String k, String? v) => (v == null || v.isEmpty)
    ? const SizedBox.shrink()
    : Padding(
        padding: const EdgeInsets.symmetric(vertical: 5),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          SizedBox(width: 118, child: Text(k, style: const TextStyle(color: RitColors.muted))),
          Expanded(child: Text(v, style: const TextStyle(fontWeight: FontWeight.w600))),
        ]),
      );

// ---------------------------------------------------------------- profile
class ProfileModuleScreen extends StatelessWidget {
  const ProfileModuleScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(
      title: 'Profile',
      body: LoaderView<ProfileInfo>(
        loader: s.profile,
        builder: (context, p) => ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
          _card(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(p.name, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, color: RitColors.navy900)),
              const SizedBox(height: 4),
              Text('Staff ID ${p.staffId}', style: const TextStyle(color: RitColors.muted)),
              const SizedBox(height: 10),
              _kv('Category', p.category),
              _kv('Gender', p.gender),
              _kv('Date of birth', p.dateOfBirth == null ? null : friendlyDate(p.dateOfBirth!)),
              _kv('Joined', p.joined == null ? null : friendlyDate(p.joined!)),
              _kv('Email', p.email),
              _kv('Mobile', p.mobile),
            ]),
          ),
          if (p.assignments.isNotEmpty) ...[
            const SizedBox(height: 12),
            _card(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                const Text('Designation & department', style: TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 8),
                for (final a in p.assignments)
                  Padding(padding: const EdgeInsets.symmetric(vertical: 4), child: Text('${a.designation}${a.department.isEmpty ? '' : ' · ${a.department}'}${a.since == null ? '' : '  (since ${friendlyDate(a.since!)})'}')),
              ]),
            ),
          ],
          const SizedBox(height: 12),
          const Text('To change profile details, use the HRMS web portal. Change your PIN under Modules.', style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
        ]),
      ),
    );
  }
}

// ---------------------------------------------------------------- attendance
class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});
  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  late final AttendanceController c = scopeOf(context).attendance;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (c.status == LoadStatus.idle) c.load();
    });
  }

  Color _color(String s) => s.contains('A') ? RitColors.danger : (s.contains('L') ? RitColors.amber : (s.contains('H') ? RitColors.muted : RitColors.navy700));

  @override
  Widget build(BuildContext context) {
    return ModulePage(
      title: 'Attendance',
      body: ListenableBuilder(
        listenable: c,
        builder: (context, _) {
          switch (c.status) {
            case LoadStatus.idle:
            case LoadStatus.loading:
              return const Center(child: CircularProgressIndicator(key: Key('loading')));
            case LoadStatus.error:
              return RefreshIndicator(onRefresh: c.reload, child: ErrorView(error: c.error, onRetry: c.reload));
            case LoadStatus.empty:
              return RefreshIndicator(onRefresh: c.reload, child: const CenteredMessage(icon: Icons.event_busy, title: 'No attendance records', body: 'There are no days in this period.'));
            case LoadStatus.loaded:
              final r = c.report!;
              final t = r.totals;
              String n(String k) => (t[k] ?? 0) % 1 == 0 ? (t[k] ?? 0).toInt().toString() : (t[k] ?? 0).toString();
              return RefreshIndicator(
                onRefresh: c.reload,
                child: ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
                  Row(children: [
                    IconButton(key: const Key('att-prev'), tooltip: 'Previous period', onPressed: c.previous, icon: const Icon(Icons.chevron_left)),
                    Expanded(child: Text('${friendlyDate(r.from)} – ${friendlyDate(r.to)}', textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w700))),
                    IconButton(key: const Key('att-next'), tooltip: 'Next period', onPressed: c.canGoNext ? c.next : null, icon: const Icon(Icons.chevron_right)),
                  ]),
                  const SizedBox(height: 8),
                  _card(
                    child: Wrap(spacing: 10, runSpacing: 10, children: [
                      for (final e in [('Working days', n('working_days')), ('Present', n('present')), ('Leave', n('leave')), ('Absent', n('absent')), ('Late', n('late')), ('Permission', n('permission'))])
                        SizedBox(width: 96, child: Column(children: [Text(e.$2, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: RitColors.navy900)), Text(e.$1, style: const TextStyle(fontSize: 12, color: RitColors.muted))])),
                    ]),
                  ),
                  const SizedBox(height: 12),
                  for (final d in r.days)
                    if (d.applicable) _AttendanceDayCard(day: d, color: _color(d.status)),
                  const SizedBox(height: 8),
                  const Text('/ forenoon present · \\ afternoon present · A absent · L leave · H holiday', style: TextStyle(color: RitColors.muted, fontSize: 12)),
                ]),
              );
          }
        },
      ),
    );
  }
}

/// One attendance day: date, the server's status words, and the IN / OUT punches ("—" when there is none).
class _AttendanceDayCard extends StatelessWidget {
  const _AttendanceDayCard({required this.day, required this.color});
  final AttendanceDay day;
  final Color color;

  Widget _punch(String label, String? time, Key k) => Row(children: [
        SizedBox(width: 48, child: Text(label, style: const TextStyle(color: RitColors.muted, fontWeight: FontWeight.w600))),
        Text(time ?? '—', key: k, style: TextStyle(fontWeight: FontWeight.w700, color: time == null ? RitColors.muted : RitColors.navy900)),
      ]);

  @override
  Widget build(BuildContext context) {
    final d = day;
    if (d.statusLabel.isEmpty && !d.future) {
      // older server without the new fields: keep the previous presentation
      return Card(
        margin: const EdgeInsets.only(bottom: 6),
        child: ListTile(dense: true, title: Text(friendlyDate(d.date)), subtitle: d.note.isEmpty ? null : Text(d.note), trailing: Text(d.status, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: color))),
      );
    }
    final showPunches = !d.future && (!d.holiday || d.inTime != null || d.outTime != null);
    return Card(
      key: Key('att-day-${d.date}'),
      margin: const EdgeInsets.only(bottom: 8),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(child: Text(friendlyDate(d.date), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15))),
            if (d.statusLabel.isNotEmpty) Flexible(child: Text(d.statusLabel, key: Key('att-status-${d.date}'), textAlign: TextAlign.end, style: TextStyle(fontWeight: FontWeight.w700, color: color))),
          ]),
          if (d.note.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 2), child: Text(d.note, style: const TextStyle(color: RitColors.muted, fontSize: 12.5))),
          if (showPunches) ...[
            const SizedBox(height: 10),
            _punch('IN', d.inTime, Key('att-in-${d.date}')),
            const SizedBox(height: 4),
            _punch('OUT', d.outTime, Key('att-out-${d.date}')),
          ],
        ]),
      ),
    );
  }
}

// ---------------------------------------------------------------- leave
class LeaveScreen extends StatelessWidget {
  const LeaveScreen({super.key});

  Widget _section(String title, List<LeaveRequest> items) {
    if (items.isEmpty) return const SizedBox.shrink();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Padding(padding: const EdgeInsets.fromLTRB(4, 14, 4, 8), child: Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: RitColors.navy900))),
      for (final r in items)
        Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [Expanded(child: Text('${r.ref}${r.type.isEmpty ? '' : ' · ${r.type}'}', style: const TextStyle(fontWeight: FontWeight.w700))), statusChip(r.statusLabel)]),
              const SizedBox(height: 4),
              Text(r.from.substring(0, r.from.length < 10 ? r.from.length : 10) == r.to.substring(0, r.to.length < 10 ? r.to.length : 10) ? friendlyDate(r.from) : '${friendlyDate(r.from)} – ${friendlyDate(r.to)}', style: const TextStyle(color: RitColors.muted)),
              for (final d in r.detail) Text(d, style: const TextStyle(fontSize: 12.5)),
              if (r.reason.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text('Reason: ${r.reason}', style: const TextStyle(fontSize: 12.5))),
              if (r.comments.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text(r.comments, style: const TextStyle(fontSize: 12.5, fontStyle: FontStyle.italic))),
            ]),
          ),
        ),
    ]);
  }

  Widget _bal(String label, String v) => Expanded(child: Column(children: [Text(v, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: RitColors.navy900)), Text(label, style: const TextStyle(fontSize: 12, color: RitColors.muted))]));

  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(
      title: 'Leave & requests',
      body: LoaderView<LeaveInfo>(
        loader: s.leave,
        builder: (context, info) => ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
          _card(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('Leave available · ${info.balance.total % 1 == 0 ? info.balance.total.toInt() : info.balance.total} days', style: const TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 10),
              Row(children: [_bal('Casual', info.balance.casual), _bal('Earned', info.balance.earned), _bal('On duty', info.balance.onDuty), _bal('Off', info.balance.off)]),
            ]),
          ),
          if (info.noRequests)
            const Padding(
              padding: EdgeInsets.fromLTRB(8, 28, 8, 8),
              child: Column(children: [
                Icon(Icons.inbox_outlined, size: 44, color: RitColors.navy700),
                SizedBox(height: 10),
                Text('No recent requests', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
                SizedBox(height: 6),
                Text('You have no leave, post-leave or permission requests in the last 60 days.', textAlign: TextAlign.center, style: TextStyle(color: RitColors.muted)),
              ]),
            ),
          _section('Leave requests', info.leave),
          _section('Post-leave requests', info.postLeave),
          _section('Permission requests', info.permission),
          const SizedBox(height: 14),
          if (s.modules.value?.has(NativeKey.preLeave) ?? false)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: FilledButton.icon(key: const Key('leave-new-prelave'), onPressed: () => openNativeModule(context, NativeKey.preLeave), icon: const Icon(Icons.add), label: const Text('New Pre-Leave request')),
            ),
          if (s.modules.value?.has(NativeKey.postLeave) ?? false)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: OutlinedButton.icon(key: const Key('leave-open-postleave'), onPressed: () => openNativeModule(context, NativeKey.postLeave), icon: const Icon(Icons.history_edu_outlined, size: 18), label: const Text('Post-Leave requests')),
            ),
          OutlinedButton.icon(onPressed: () => openWebPage(context, 'leave_request.php'), icon: const Icon(Icons.open_in_new, size: 18), label: const Text('Apply or cancel on the web portal')),
        ]),
      ),
    );
  }
}

// ---------------------------------------------------------------- post-leave
/// Post-Leave ("defaulter") requests: the staff member regularises past absent / late / permission days.
/// This screen is the read side (history, status, the approver's comments). Raising a new post-leave request still happens on the
/// web portal: its rules are only implemented in that page, and the server must decide every day's leave type (as it does for
/// Pre-Leave) before the app can submit one safely.
class PostLeaveScreen extends StatelessWidget {
  const PostLeaveScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(
      title: 'Post-Leave requests',
      body: LoaderView<LeaveInfo>(
        loader: s.leave,
        builder: (context, info) {
          final items = info.postLeave;
          return ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
            if (items.isEmpty)
              const Padding(
                padding: EdgeInsets.fromLTRB(8, 28, 8, 8),
                child: Column(key: Key('postleave-empty'), children: [
                  Icon(Icons.history_edu_outlined, size: 44, color: RitColors.navy700),
                  SizedBox(height: 10),
                  Text('No post-leave requests', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
                  SizedBox(height: 6),
                  Text('You have no post-leave requests in the last 60 days.', textAlign: TextAlign.center, style: TextStyle(color: RitColors.muted)),
                ]),
              )
            else ...[
              for (final r in items)
                Card(
                  key: Key('postleave-${r.ref}'),
                  margin: const EdgeInsets.only(bottom: 8),
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Row(children: [Expanded(child: Text(r.ref, style: const TextStyle(fontWeight: FontWeight.w700))), statusChip(r.statusLabel)]),
                      if (r.type.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 2), child: Text(r.type, style: const TextStyle(fontWeight: FontWeight.w600, color: RitColors.navy700))),
                      const SizedBox(height: 4),
                      Text(r.from.startsWith(r.to.length < 10 ? r.to : r.to.substring(0, 10)) ? friendlyDate(r.from) : '${friendlyDate(r.from)} – ${friendlyDate(r.to)}', style: const TextStyle(color: RitColors.muted)),
                      if (r.detail.isNotEmpty) const SizedBox(height: 6),
                      for (final d in r.detail) Text(d, style: const TextStyle(fontSize: 12.5)),
                      if (r.reason.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text('Reason: ${r.reason}', style: const TextStyle(fontSize: 12.5))),
                      if (r.comments.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text(r.comments, style: const TextStyle(fontSize: 12.5, fontStyle: FontStyle.italic))),
                    ]),
                  ),
                ),
            ],
            const SizedBox(height: 6),
            FilledButton.icon(
              key: const Key('postleave-new'),
              onPressed: () async {
                await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => const PostLeaveRequestScreen()));
                s.leave.load();
              },
              icon: const Icon(Icons.add),
              label: const Text('New Post-Leave request'),
            ),
          ]);
        },
      ),
    );
  }
}

// ---------------------------------------------------------------- payslips
class PayslipsScreen extends StatelessWidget {
  const PayslipsScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(
      title: 'Payslips',
      body: LoaderView<List<PayslipMonth>>(
        loader: s.payslips,
        emptyTitle: 'No payslips yet',
        emptyBody: 'No completed salary months were found for you.',
        emptyIcon: Icons.receipt_long_outlined,
        builder: (context, list) => ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
          for (final p in list) Card(margin: const EdgeInsets.only(bottom: 8), child: ListTile(leading: const Icon(Icons.receipt_long_outlined, color: RitColors.navy700), title: Text(p.label), subtitle: const Text('Open on the web portal to view or download'), trailing: const Icon(Icons.open_in_new, size: 18), onTap: () => openWebPage(context, 'payslip.php'))),
          const SizedBox(height: 8),
          const Text('For security the app lists your payslip months only; pay details are shown on the web portal.', style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
        ]),
      ),
    );
  }
}

// ---------------------------------------------------------------- circulars
class CircularsScreen extends StatelessWidget {
  const CircularsScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(
      title: 'Circulars',
      body: LoaderView<List<Circular>>(
        loader: s.circulars,
        emptyTitle: 'No circulars',
        emptyBody: 'There are no current circulars for you.',
        emptyIcon: Icons.article_outlined,
        builder: (context, list) => ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
          for (final c in list)
            Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                title: Text(c.title, style: const TextStyle(fontWeight: FontWeight.w600)),
                subtitle: Text('${friendlyDate(c.from)} – ${friendlyDate(c.until)}${c.hasAttachment ? ' · attachment' : ''}'),
                trailing: c.read ? const Icon(Icons.check_circle_outline, color: Color(0xFF1D6B34)) : Container(padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3), decoration: BoxDecoration(color: RitColors.danger, borderRadius: BorderRadius.circular(99)), child: const Text('New', style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700))),
                onTap: () => openWebPage(context, 'circular.php'),
              ),
            ),
          const Text('Open a circular on the web portal to read it in full.', style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
        ]),
      ),
    );
  }
}

// ---------------------------------------------------------------- admin overview
class OverviewScreen extends StatelessWidget {
  const OverviewScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(title: 'Overview', body: LoaderView<OverviewStats>(loader: s.overview, builder: (context, o) => OverviewBody(stats: o)));
  }
}

class OverviewBody extends StatelessWidget {
  const OverviewBody({super.key, required this.stats, this.scroll = true});
  final OverviewStats stats;
  final bool scroll;
  Widget _tile(String label, int v) => Expanded(child: Column(children: [Text('$v', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: RitColors.navy900)), Text(label, textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: RitColors.muted))]));
  @override
  Widget build(BuildContext context) {
    final children = <Widget>[
      _card(child: Row(children: [_tile('Active staff', stats.activeStaff), _tile('Active announcements', stats.activeAnnouncements)])),
      const SizedBox(height: 12),
      _card(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          const Text('Pending requests', style: TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 10),
          Row(children: [_tile('Leave', stats.pendingLeave), _tile('Post-leave', stats.pendingPostLeave), _tile('Permission', stats.pendingPermission)]),
          const SizedBox(height: 8),
          const Text('Approvals are handled in the web portal.', style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
        ]),
      ),
      if (stats.byCategory.isNotEmpty) ...[
        const SizedBox(height: 12),
        _card(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Text('Staff by category', style: TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            for (final c in stats.byCategory) Padding(padding: const EdgeInsets.symmetric(vertical: 3), child: Row(children: [Expanded(child: Text(c.name)), Text('${c.count}', style: const TextStyle(fontWeight: FontWeight.w700))])),
          ]),
        ),
      ],
    ];
    return scroll ? ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: children) : Column(children: children);
  }
}

// ---------------------------------------------------------------- admin: paged list helpers
class _PagedBody<T> extends StatelessWidget {
  const _PagedBody({required this.c, required this.itemBuilder, required this.emptyTitle, required this.emptyBody, required this.emptyIcon, this.header});
  final PagedController<T> c;
  final Widget Function(BuildContext, T) itemBuilder;
  final String emptyTitle;
  final String emptyBody;
  final IconData emptyIcon;
  final Widget? header;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: c,
      builder: (context, _) {
        Widget body;
        switch (c.status) {
          case LoadStatus.idle:
          case LoadStatus.loading:
            body = const Center(child: CircularProgressIndicator(key: Key('loading')));
          case LoadStatus.error:
            body = RefreshIndicator(onRefresh: c.load, child: ErrorView(error: c.error, onRetry: c.load));
          case LoadStatus.empty:
            body = RefreshIndicator(onRefresh: c.load, child: CenteredMessage(icon: emptyIcon, title: emptyTitle, body: emptyBody));
          case LoadStatus.loaded:
            body = RefreshIndicator(
              onRefresh: c.load,
              child: ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
                for (final i in c.items) itemBuilder(context, i),
                if (c.moreError != null) Padding(padding: const EdgeInsets.all(8), child: Text(c.moreError!, style: const TextStyle(color: RitColors.danger))),
                if (c.hasMore) Padding(padding: const EdgeInsets.only(top: 8), child: OutlinedButton(key: const Key('load-more'), onPressed: c.loadingMore ? null : c.loadMore, child: Text(c.loadingMore ? 'Loading…' : 'Load more'))),
              ]),
            );
        }
        return Column(children: [?header, Expanded(child: body)]);
      },
    );
  }
}

// ---------------------------------------------------------------- admin: staff directory
class StaffDirectoryScreen extends StatefulWidget {
  const StaffDirectoryScreen({super.key});
  @override
  State<StaffDirectoryScreen> createState() => _StaffDirectoryScreenState();
}

class _StaffDirectoryScreenState extends State<StaffDirectoryScreen> {
  late final PagedController<StaffEntry> c = scopeOf(context).staffDirectory;
  final _q = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (c.status == LoadStatus.idle) c.load();
    });
  }

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ModulePage(
      title: 'Staff directory',
      body: _PagedBody<StaffEntry>(
        c: c,
        emptyTitle: 'No staff found',
        emptyBody: 'Try a different name or staff ID.',
        emptyIcon: Icons.person_search_outlined,
        header: Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: TextField(key: const Key('staff-search'), controller: _q, onChanged: c.setQuery, textInputAction: TextInputAction.search, decoration: const InputDecoration(hintText: 'Search name or staff ID', prefixIcon: Icon(Icons.search))),
        ),
        itemBuilder: (context, e) => Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: ListTile(
            leading: CircleAvatar(backgroundColor: RitColors.navy100, child: Text(e.name.replaceFirst(RegExp(r'^(Mr|Ms|Mrs|Dr|Prof)\.?\s+'), '').trim().isEmpty ? '?' : e.name.replaceFirst(RegExp(r'^(Mr|Ms|Mrs|Dr|Prof)\.?\s+'), '').trim()[0].toUpperCase(), style: const TextStyle(color: RitColors.navy800, fontWeight: FontWeight.w700))),
            title: Text(e.name, maxLines: 1, overflow: TextOverflow.ellipsis),
            subtitle: Text('${e.designation}${e.department.isEmpty ? '' : ' · ${e.department}'}\nID ${e.staffId}', maxLines: 2, overflow: TextOverflow.ellipsis),
            isThreeLine: true,
          ),
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------- admin: daily attendance
class DailyAttendanceScreen extends StatefulWidget {
  const DailyAttendanceScreen({super.key});
  @override
  State<DailyAttendanceScreen> createState() => _DailyAttendanceScreenState();
}

class _DailyAttendanceScreenState extends State<DailyAttendanceScreen> {
  late final DailyAttendanceController c = scopeOf(context).dailyAttendance;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (c.status == LoadStatus.idle) c.load();
    });
  }

  Future<void> _pick() async {
    final cur = DateTime.tryParse(c.date) ?? DateTime.now();
    final d = await showDatePicker(context: context, initialDate: cur, firstDate: DateTime(2015), lastDate: DateTime.now());
    if (d != null) {
      await c.setDate('${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}');
    }
  }

  @override
  Widget build(BuildContext context) {
    return ModulePage(
      title: 'Daily attendance',
      body: ListenableBuilder(
        listenable: c,
        builder: (context, _) => _PagedBody<DailyAttendanceEntry>(
          c: c,
          emptyTitle: 'No staff to show',
          emptyBody: 'No staff match this date and type.',
          emptyIcon: Icons.fact_check_outlined,
          header: Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: Wrap(spacing: 8, runSpacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
              OutlinedButton.icon(key: const Key('att-date'), onPressed: _pick, icon: const Icon(Icons.calendar_today_outlined, size: 18), label: Text(friendlyDate(c.date))),
              for (final t in const ['Teaching', 'NON Teaching', 'All']) ChoiceChip(label: Text(t == 'NON Teaching' ? 'Non teaching' : t), selected: c.type == t, onSelected: (_) => c.setType(t)),
            ]),
          ),
          itemBuilder: (context, e) => Card(
            margin: const EdgeInsets.only(bottom: 8),
            child: ListTile(
              title: Text(e.name, maxLines: 1, overflow: TextOverflow.ellipsis),
              subtitle: Text('${e.designation}${e.department.isEmpty ? '' : ' · ${e.department}'}\nIN ${e.inTime ?? '-'}   OUT ${e.outTime ?? '-'}', maxLines: 2, overflow: TextOverflow.ellipsis),
              isThreeLine: true,
              trailing: Text(e.status, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: RitColors.navy800)),
            ),
          ),
        ),
      ),
    );
  }
}
