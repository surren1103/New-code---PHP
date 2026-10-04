import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/config.dart';
import '../models/models.dart';
import '../state/controllers.dart';
import 'theme.dart';
import 'widgets.dart';

class AnnouncementsScreen extends StatefulWidget {
  const AnnouncementsScreen({super.key, required this.controller});
  final AnnouncementsController controller;
  @override
  State<AnnouncementsScreen> createState() => _AnnouncementsScreenState();
}

class _AnnouncementsScreenState extends State<AnnouncementsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (widget.controller.status == LoadStatus.idle) widget.controller.load();
    });
  }

  @override
  Widget build(BuildContext context) {
    return StateView<Announcement>(
      controller: widget.controller,
      emptyTitle: 'No announcements',
      emptyBody: 'There are no active announcements right now.',
      emptyIcon: Icons.campaign_outlined,
      builder: (context, items) => ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        itemCount: items.length,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (_, i) => AnnouncementCard(item: items[i]),
      ),
    );
  }
}

String formatStamp(String s) {
  // "2026-10-15 18:00:00" -> "15 Oct 2026, 18:00"
  final m = RegExp(r'^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})').firstMatch(s);
  if (m == null) return s;
  const mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  final mi = int.parse(m.group(2)!);
  if (mi < 1 || mi > 12) return s;
  return '${m.group(3)} ${mon[mi - 1]} ${m.group(1)}, ${m.group(4)}:${m.group(5)}';
}

class AnnouncementCard extends StatelessWidget {
  const AnnouncementCard({super.key, required this.item});
  final Announcement item;

  Future<void> _open(BuildContext context) async {
    final cfg = context.read<AppConfig>();
    final link = item.linkUrl;
    if (link == null) return;
    // Relative links point at staff pages of the web portal; absolute links must be https.
    final uri = link.startsWith('https://') ? Uri.tryParse(link) : Uri.tryParse('${cfg.origin}/staff/$link');
    if (uri == null || uri.scheme != 'https' && cfg.isProduction) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    final color = RitColors.priority(item.priority);
    final label = switch (item.priority) { Priority.urgent => 'URGENT', Priority.important => 'IMPORTANT', Priority.normal => 'NORMAL' };
    return Semantics(
      container: true,
      label: '$label announcement: ${item.title}',
      child: Container(
        decoration: BoxDecoration(color: RitColors.priorityBg(item.priority), borderRadius: BorderRadius.circular(16), border: Border(left: BorderSide(color: color, width: 5))),
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Wrap(spacing: 8, runSpacing: 6, crossAxisAlignment: WrapCrossAlignment.center, children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
              decoration: BoxDecoration(color: item.priority == Priority.urgent ? RitColors.danger : Colors.white, borderRadius: BorderRadius.circular(99)),
              child: Text(label, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, letterSpacing: 1.1, color: item.priority == Priority.urgent ? Colors.white : color)),
            ),
            Text(item.title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: RitColors.navy900)),
          ]),
          const SizedBox(height: 8),
          Text(item.message, style: const TextStyle(height: 1.4)),
          const SizedBox(height: 8),
          Text('Posted ${formatStamp(item.posted)}  ·  Until ${formatStamp(item.expires)}', style: const TextStyle(fontSize: 12, color: RitColors.muted)),
          if (item.linkUrl != null || item.hasAttachment) const SizedBox(height: 10),
          if (item.linkUrl != null) FilledButton.tonalIcon(onPressed: () => _open(context), icon: const Icon(Icons.open_in_new, size: 18), label: Text(item.linkLabel?.isNotEmpty == true ? item.linkLabel! : 'Open'), style: FilledButton.styleFrom(minimumSize: const Size(0, 44))),
          if (item.hasAttachment) const Padding(padding: EdgeInsets.only(top: 6), child: Text('Has an attachment — open it from the web portal.', style: TextStyle(fontSize: 12, color: RitColors.muted))),
        ]),
      ),
    );
  }
}
