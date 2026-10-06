import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/config.dart';
import '../core/errors.dart';
import '../models/modules_models.dart';
import '../state/controllers.dart';
import '../state/scope.dart';
import 'theme.dart';
import 'widgets.dart';

AppScope scopeOf(BuildContext context) => context.read<ScopeHolder>().scope!;

/// Shows a [Loader]'s loading / error / empty / data states with pull-to-refresh and a retry button.
class LoaderView<T> extends StatefulWidget {
  const LoaderView({super.key, required this.loader, required this.builder, this.emptyTitle = 'Nothing to show', this.emptyBody = 'There is no data yet.', this.emptyIcon = Icons.inbox_outlined, this.autoLoad = true});
  final Loader<T> loader;
  final Widget Function(BuildContext context, T value) builder;
  final String emptyTitle;
  final String emptyBody;
  final IconData emptyIcon;
  final bool autoLoad;
  @override
  State<LoaderView<T>> createState() => _LoaderViewState<T>();
}

class _LoaderViewState<T> extends State<LoaderView<T>> {
  @override
  void initState() {
    super.initState();
    if (widget.autoLoad) {
      // re-check inside the callback: another view may already have started this load
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (widget.loader.status == LoadStatus.idle) widget.loader.load();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.loader,
      builder: (context, _) {
        final l = widget.loader;
        switch (l.status) {
          case LoadStatus.idle:
          case LoadStatus.loading:
            return const Center(child: CircularProgressIndicator(key: Key('loading')));
          case LoadStatus.error:
            return RefreshIndicator(onRefresh: l.load, child: ErrorView(error: l.error, onRetry: l.load));
          case LoadStatus.empty:
            return RefreshIndicator(onRefresh: l.load, child: CenteredMessage(icon: widget.emptyIcon, title: widget.emptyTitle, body: widget.emptyBody));
          case LoadStatus.loaded:
            return RefreshIndicator(onRefresh: l.load, child: widget.builder(context, l.value as T));
        }
      },
    );
  }
}

/// A pushed module page: app bar with a title and a body that gets the session scope.
class ModulePage extends StatelessWidget {
  const ModulePage({super.key, required this.title, required this.body, this.actions});
  final String title;
  final Widget body;
  final List<Widget>? actions;
  @override
  Widget build(BuildContext context) => Scaffold(appBar: AppBar(title: Text(title), actions: actions), body: SafeArea(top: false, child: body));
}

IconData iconForModule(String? key) => switch (key) {
      NativeKey.home => Icons.home_outlined,
      NativeKey.profile => Icons.person_outline,
      NativeKey.attendance => Icons.event_available_outlined,
      NativeKey.postLeave => Icons.history_edu_outlined,
      NativeKey.leave => Icons.beach_access_outlined,
      NativeKey.payslip => Icons.receipt_long_outlined,
      NativeKey.circulars => Icons.article_outlined,
      NativeKey.pinChange => Icons.pin_outlined,
      NativeKey.preLeave => Icons.event_busy_outlined,
      NativeKey.announcements => Icons.campaign_outlined,
      NativeKey.orgChart => Icons.account_tree_outlined,
      NativeKey.help => Icons.help_outline,
      NativeKey.overview => Icons.dashboard_outlined,
      NativeKey.staffDirectory => Icons.groups_outlined,
      NativeKey.dailyAttendance => Icons.fact_check_outlined,
      _ => Icons.open_in_browser_outlined,
    };

String nativeTitle(String key) => switch (key) {
      NativeKey.profile => 'Profile',
      NativeKey.attendance => 'Attendance',
      NativeKey.leave => 'Leave & requests',
      NativeKey.payslip => 'Payslips',
      NativeKey.circulars => 'Circulars',
      NativeKey.pinChange => 'Change PIN',
      NativeKey.preLeave => 'Pre-Leave request',
      NativeKey.announcements => 'Announcements',
      NativeKey.orgChart => 'Organization chart',
      NativeKey.help => 'Help',
      NativeKey.overview => 'Overview',
      NativeKey.staffDirectory => 'Staff directory',
      NativeKey.dailyAttendance => 'Daily attendance',
      _ => key,
    };

/// Opens a page of the HRMS web portal in the system browser (not an in-app web view). Only https links, except for a local test origin.
Future<bool> openWebPage(BuildContext context, String page) async {
  final cfg = context.read<AppConfig>();
  final uri = Uri.tryParse('${cfg.webBase}$page');
  if (uri == null || (uri.scheme != 'https' && cfg.isProduction)) return false;
  return launchUrl(uri, mode: LaunchMode.externalApplication);
}

/// Opens a link found in server content (Help text) in the system browser. Only https, mailto and tel; plain http only for a local test origin.
Future<bool> openExternalUrl(BuildContext context, String url) async {
  final cfg = context.read<AppConfig>();
  final uri = Uri.tryParse(url);
  if (uri == null || !uri.hasScheme) return false;
  final ok = uri.scheme == 'https' || uri.scheme == 'mailto' || uri.scheme == 'tel' || (uri.scheme == 'http' && !cfg.isProduction);
  if (!ok) return false;
  try {
    return await launchUrl(uri, mode: LaunchMode.externalApplication);
  } catch (_) {
    return false;
  }
}

String friendlyDate(String s) {
  final m = RegExp(r'^(\d{4})-(\d{2})-(\d{2})').firstMatch(s);
  if (m == null) return s;
  const mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  final mi = int.parse(m.group(2)!);
  if (mi < 1 || mi > 12) return s;
  return '${m.group(3)} ${mon[mi - 1]} ${m.group(1)}';
}

Widget statusChip(String label) {
  final (bg, fg) = switch (label.toLowerCase()) {
    'approved' => (const Color(0xFFE3F4E7), const Color(0xFF1D6B34)),
    'rejected' => (RitColors.dangerBg, RitColors.danger),
    'cancelled' => (const Color(0xFFEDEDED), const Color(0xFF555555)),
    _ => (RitColors.warnBg, RitColors.warn),
  };
  return Container(padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3), decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(99)), child: Text(label, style: TextStyle(color: fg, fontSize: 12, fontWeight: FontWeight.w700)));
}

String friendlyError(ApiException? e) => e?.userMessage ?? 'Something went wrong.';
