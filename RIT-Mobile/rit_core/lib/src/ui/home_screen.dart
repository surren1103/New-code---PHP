import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/modules_models.dart';
import '../state/controllers.dart';
import 'announcements_screen.dart';
import 'common.dart';
import 'modules_screen.dart';
import 'theme.dart';
import 'widgets.dart';

/// Home: greeting, (staff) leave balance or (admin) overview, latest announcements and shortcuts to the native modules the user may open.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.onOpenTab});
  final void Function(int tab) onOpenTab; // 1 = modules, 2 = announcements
  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final s = scopeOf(context);
      if (s.modules.status == LoadStatus.idle) s.modules.load();
      if (s.announcements.status == LoadStatus.idle) s.announcements.load();
    });
  }

  Future<void> _refresh() async {
    final s = scopeOf(context);
    await Future.wait([s.modules.load(), s.announcements.load()]);
    final cat = s.modules.value;
    if (cat != null && cat.has(NativeKey.leave)) await s.leave.load();
    if (cat != null && cat.has(NativeKey.overview)) await s.overview.load();
  }

  String _greeting() {
    final h = DateTime.now().hour;
    return h < 12 ? 'Good morning' : (h < 17 ? 'Good afternoon' : 'Good evening');
  }

  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    final user = context.watch<AuthController>().session!;
    return ListenableBuilder(
      listenable: Listenable.merge([s.modules, s.announcements]),
      builder: (context, _) {
        final cat = s.modules.value;
        if (s.modules.status == LoadStatus.error && cat == null) {
          return RefreshIndicator(onRefresh: _refresh, child: ErrorView(error: s.modules.error, onRetry: s.modules.load));
        }
        final shortcuts = (cat?.nativeModules ?? const <ModuleItem>[]).where((m) => m.native != NativeKey.home && m.native != NativeKey.announcements).toList();
        return RefreshIndicator(
          onRefresh: _refresh,
          child: ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(gradient: const LinearGradient(colors: [RitColors.navy800, RitColors.navy900]), borderRadius: BorderRadius.circular(20)),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(_greeting(), style: const TextStyle(color: Color(0xCCEAF1F8), fontSize: 13)),
                const SizedBox(height: 2),
                Text(user.name, style: const TextStyle(color: Colors.white, fontSize: 21, fontWeight: FontWeight.w700)),
                const SizedBox(height: 2),
                Text(user.role == 'staff' ? 'Staff ID ${user.staffId ?? ''}' : (user.isGlobal ? 'Global administrator' : 'Administrator'), style: const TextStyle(color: Color(0xCCEAF1F8), fontSize: 13)),
              ]),
            ),
            if (cat != null && cat.has(NativeKey.leave)) const _LeaveBalanceCard(),
            if (cat != null && cat.has(NativeKey.overview)) const _OverviewCard(),
            const SizedBox(height: 18),
            Row(children: [
              const Expanded(child: Text('Latest announcements', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: RitColors.navy900))),
              TextButton(onPressed: () => widget.onOpenTab(2), child: const Text('View all')),
            ]),
            const _AnnouncementsPreview(),
            if (shortcuts.isNotEmpty) ...[
              const SizedBox(height: 14),
              const Text('Quick access', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: RitColors.navy900)),
              const SizedBox(height: 8),
              LayoutBuilder(builder: (context, c) {
                final w = (c.maxWidth - 10) / 2;
                return Wrap(spacing: 10, runSpacing: 10, children: [
                  for (final m in shortcuts)
                    SizedBox(
                      width: w,
                      child: Card(
                        child: InkWell(
                          key: Key('shortcut-${m.native}'),
                          borderRadius: BorderRadius.circular(16),
                          onTap: () => openNativeModule(context, m.native!),
                          child: Padding(padding: const EdgeInsets.all(14), child: Row(children: [Icon(iconForModule(m.native), color: RitColors.navy700), const SizedBox(width: 10), Expanded(child: Text(nativeTitle(m.native!), style: const TextStyle(fontWeight: FontWeight.w600)))])),
                        ),
                      ),
                    ),
                ]);
              }),
            ],
            const SizedBox(height: 10),
            TextButton.icon(onPressed: () => widget.onOpenTab(1), icon: const Icon(Icons.apps_outlined), label: const Text('All modules')),
          ]),
        );
      },
    );
  }
}

class _LeaveBalanceCard extends StatefulWidget {
  const _LeaveBalanceCard();
  @override
  State<_LeaveBalanceCard> createState() => _LeaveBalanceCardState();
}

class _LeaveBalanceCardState extends State<_LeaveBalanceCard> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final l = scopeOf(context).leave;
      if (l.status == LoadStatus.idle) l.load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final l = scopeOf(context).leave;
    return ListenableBuilder(
      listenable: l,
      builder: (context, _) {
        if (l.status != LoadStatus.loaded && l.status != LoadStatus.empty) return const SizedBox.shrink();
        final b = l.value!.balance;
        Widget cell(String label, String v) => Expanded(child: Column(children: [Text(v, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: RitColors.navy900)), Text(label, style: const TextStyle(fontSize: 12, color: RitColors.muted))]));
        return Padding(
          padding: const EdgeInsets.only(top: 12),
          child: Card(
            child: InkWell(
              borderRadius: BorderRadius.circular(16),
              onTap: () => openNativeModule(context, NativeKey.leave),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('Leave available · ${b.total % 1 == 0 ? b.total.toInt() : b.total} days', key: const Key('home-leave'), style: const TextStyle(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 10),
                  Row(children: [cell('Casual', b.casual), cell('Earned', b.earned), cell('On duty', b.onDuty), cell('Off', b.off)]),
                ]),
              ),
            ),
          ),
        );
      },
    );
  }
}

class _OverviewCard extends StatefulWidget {
  const _OverviewCard();
  @override
  State<_OverviewCard> createState() => _OverviewCardState();
}

class _OverviewCardState extends State<_OverviewCard> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final o = scopeOf(context).overview;
      if (o.status == LoadStatus.idle) o.load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final o = scopeOf(context).overview;
    return ListenableBuilder(
      listenable: o,
      builder: (context, _) {
        if (o.status != LoadStatus.loaded) return const SizedBox.shrink();
        final v = o.value!;
        Widget cell(String label, int n) => Expanded(child: Column(children: [Text('$n', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: RitColors.navy900)), Text(label, textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: RitColors.muted))]));
        return Padding(
          padding: const EdgeInsets.only(top: 12),
          child: Card(
            child: InkWell(
              key: const Key('home-overview'),
              borderRadius: BorderRadius.circular(16),
              onTap: () => openNativeModule(context, NativeKey.overview),
              child: Padding(padding: const EdgeInsets.all(16), child: Row(children: [cell('Active staff', v.activeStaff), cell('Pending leave', v.pendingLeave), cell('Pending permission', v.pendingPermission)])),
            ),
          ),
        );
      },
    );
  }
}

class _AnnouncementsPreview extends StatelessWidget {
  const _AnnouncementsPreview();
  @override
  Widget build(BuildContext context) {
    final c = scopeOf(context).announcements;
    return ListenableBuilder(
      listenable: c,
      builder: (context, _) {
        switch (c.status) {
          case LoadStatus.idle:
          case LoadStatus.loading:
            return const Padding(padding: EdgeInsets.all(20), child: Center(child: CircularProgressIndicator(key: Key('home-loading'))));
          case LoadStatus.error:
            return Card(child: ListTile(leading: const Icon(Icons.error_outline), title: Text(friendlyError(c.error)), trailing: TextButton(onPressed: c.load, child: const Text('Retry'))));
          case LoadStatus.empty:
            return const Card(child: ListTile(leading: Icon(Icons.campaign_outlined), title: Text('No announcements right now')));
          case LoadStatus.loaded:
            return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [for (final a in c.items.take(3)) Padding(padding: const EdgeInsets.only(bottom: 10), child: AnnouncementCard(item: a))]);
        }
      },
    );
  }
}
