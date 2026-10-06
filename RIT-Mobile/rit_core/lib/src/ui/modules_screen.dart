import 'package:flutter/material.dart';

import '../models/modules_models.dart';
import 'announcements_screen.dart';
import 'common.dart';
import 'help_screen.dart';
import 'module_screens.dart';
import 'org_chart_screen.dart';
import 'pin_change_screen.dart';
import 'pre_leave_screen.dart';
import 'theme.dart';
import 'widgets.dart';

/// Opens the native screen for a module key (pushes a route above the tab shell).
void openNativeModule(BuildContext context, String key) {
  final s = scopeOf(context);
  Widget page;
  switch (key) {
    case NativeKey.profile:
      page = const ProfileModuleScreen();
    case NativeKey.attendance:
      page = const AttendanceScreen();
    case NativeKey.leave:
      page = const LeaveScreen();
    case NativeKey.payslip:
      page = const PayslipsScreen();
    case NativeKey.circulars:
      page = const CircularsScreen();
    case NativeKey.pinChange:
      page = const PinChangeScreen();
    case NativeKey.preLeave:
      page = const PreLeaveScreen();
    case NativeKey.postLeave:
      page = const PostLeaveScreen();
    case NativeKey.help:
      page = const HelpScreen();
    case NativeKey.overview:
      page = const OverviewScreen();
    case NativeKey.staffDirectory:
      page = const StaffDirectoryScreen();
    case NativeKey.dailyAttendance:
      page = const DailyAttendanceScreen();
    case NativeKey.announcements:
      page = ModulePage(title: 'Announcements', body: AnnouncementsScreen(controller: s.announcements));
    case NativeKey.orgChart:
      page = ModulePage(title: 'Organization chart', body: OrgChartScreen(controller: s.org));
    default:
      return; // "home" and unknown keys have no separate page
  }
  Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));
}

void showWebOnlySheet(BuildContext context, ModuleItem m) {
  showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (sheetContext) => SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(24, 4, 24, 24),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(m.title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: RitColors.navy900)),
          const SizedBox(height: 6),
          const Text('Available on the web portal only', style: TextStyle(fontWeight: FontWeight.w600, color: RitColors.navy700)),
          const SizedBox(height: 10),
          Text(m.reason ?? 'This module has no mobile screen yet.', style: const TextStyle(color: RitColors.muted)),
          const SizedBox(height: 18),
          if (m.page != null)
            FilledButton.icon(
              onPressed: () async {
                Navigator.of(sheetContext).pop();
                await openWebPage(context, m.page!);
              },
              icon: const Icon(Icons.open_in_new, size: 18),
              label: const Text('Open in web portal'),
            ),
        ]),
      ),
    ),
  );
}

class ModulesScreen extends StatefulWidget {
  const ModulesScreen({super.key});
  @override
  State<ModulesScreen> createState() => _ModulesScreenState();
}

class _ModulesScreenState extends State<ModulesScreen> {
  final _q = TextEditingController();
  String _query = '';

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return Column(children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
        child: TextField(
          key: const Key('module-search'),
          controller: _q,
          onChanged: (v) => setState(() => _query = v),
          decoration: InputDecoration(
            hintText: 'Search modules…',
            prefixIcon: const Icon(Icons.search),
            suffixIcon: _query.isEmpty ? null : IconButton(tooltip: 'Clear search', icon: const Icon(Icons.close), onPressed: () { _q.clear(); setState(() => _query = ''); }),
          ),
        ),
      ),
      Expanded(
        child: LoaderView<ModuleCatalog>(
          loader: s.modules,
          emptyTitle: 'No modules available',
          emptyBody: 'Your account has no modules enabled. Contact your administrator.',
          emptyIcon: Icons.apps_outlined,
          builder: (context, catalog) {
            final shown = catalog.filter(_query);
            if (shown.categories.isEmpty) {
              return const CenteredMessage(icon: Icons.search_off, title: 'No matching modules', body: 'Try a different word.');
            }
            return ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
              for (final c in shown.categories) ...[
                Padding(padding: const EdgeInsets.fromLTRB(4, 14, 4, 8), child: Text(c.name, key: Key('cat-${c.name}'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15, color: RitColors.navy900))),
                for (final m in c.modules) _ModuleTile(m: m),
              ],
              Padding(padding: const EdgeInsets.only(top: 16), child: Text('${catalog.permitted} of ${catalog.total} web modules are enabled for your account. Modules marked "Web" open in the web portal.', style: const TextStyle(color: RitColors.muted, fontSize: 12))),
            ]);
          },
        ),
      ),
    ]);
  }
}

class _ModuleTile extends StatelessWidget {
  const _ModuleTile({required this.m});
  final ModuleItem m;
  @override
  Widget build(BuildContext context) {
    final native = m.isNative;
    return Card(
      margin: const EdgeInsets.only(bottom: 6),
      child: ListTile(
        key: Key('module-${m.native ?? m.page ?? m.title}'),
        minVerticalPadding: 10,
        leading: Icon(iconForModule(m.native), color: native ? RitColors.navy700 : RitColors.muted),
        title: Text(m.title, style: TextStyle(fontWeight: FontWeight.w600, color: native ? RitColors.ink : RitColors.muted)),
        subtitle: native ? null : const Text('Web portal', style: TextStyle(fontSize: 12)),
        trailing: Icon(native ? Icons.chevron_right : Icons.info_outline, size: 20),
        onTap: () => native ? openNativeModule(context, m.native!) : showWebOnlySheet(context, m),
      ),
    );
  }
}
