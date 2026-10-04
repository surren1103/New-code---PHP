import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/api_client.dart';
import '../models/models.dart';
import '../state/controllers.dart';
import 'theme.dart';
import 'widgets.dart';

class OrgChartScreen extends StatefulWidget {
  const OrgChartScreen({super.key, required this.controller});
  final OrgChartController controller;
  @override
  State<OrgChartScreen> createState() => _OrgChartScreenState();
}

class _OrgChartScreenState extends State<OrgChartScreen> {
  final _search = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (widget.controller.status == LoadStatus.idle) widget.controller.load();
    });
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(listenable: widget.controller, builder: (context, _) => _content(context, widget.controller));
  }

  Widget _content(BuildContext context, OrgChartController c) {
    final searching = c.query.length >= 2;
    return Column(children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
        child: TextField(
          key: const Key('org-search'),
          controller: _search,
          onChanged: c.setQuery,
          textInputAction: TextInputAction.search,
          decoration: InputDecoration(
            hintText: 'Search name, department or role',
            prefixIcon: const Icon(Icons.search),
            suffixIcon: _search.text.isEmpty
                ? null
                : IconButton(tooltip: 'Clear search', icon: const Icon(Icons.close), onPressed: () { _search.clear(); c.setQuery(''); setState(() {}); }),
          ),
        ),
      ),
      Expanded(child: searching ? _SearchResults(c) : _Tree(c)),
    ]);
  }
}

class _Tree extends StatelessWidget {
  const _Tree(this.c);
  final OrgChartController c;

  @override
  Widget build(BuildContext context) {
    switch (c.status) {
      case LoadStatus.idle:
      case LoadStatus.loading:
        return const Center(child: CircularProgressIndicator(key: Key('loading')));
      case LoadStatus.error:
        return RefreshIndicator(onRefresh: c.load, child: ErrorView(error: c.error, onRetry: c.load));
      case LoadStatus.empty:
        return RefreshIndicator(onRefresh: c.load, child: const CenteredMessage(icon: Icons.account_tree_outlined, title: 'No organization chart yet', body: 'The organization structure has not been configured.'));
      case LoadStatus.loaded:
        final roots = c.roots!;
        return RefreshIndicator(
          onRefresh: c.load,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(12, 4, 12, 24),
            children: [
              if (roots.organization.isNotEmpty) Padding(padding: const EdgeInsets.fromLTRB(4, 4, 4, 10), child: Text(roots.organization, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: RitColors.navy900))),
              for (final r in roots.roots) _NodeTile(c: c, node: r, depth: 0),
            ],
          ),
        );
    }
  }
}

class _NodeTile extends StatelessWidget {
  const _NodeTile({required this.c, required this.node, required this.depth});
  final OrgChartController c;
  final OrgNode node;
  final int depth;

  @override
  Widget build(BuildContext context) {
    final open = c.expanded.contains(node.key);
    final expandable = node.childCount > 0 || node.memberCount > 0;
    final kids = c.children[node.key] ?? const <OrgNode>[];
    final mem = c.members[node.key] ?? const <OrgMember>[];
    return Padding(
      padding: EdgeInsets.only(left: depth == 0 ? 0 : 14, top: 6),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Card(
          child: InkWell(
            key: Key('node-${node.key}'),
            borderRadius: BorderRadius.circular(16),
            onTap: expandable ? () => c.toggle(node) : null,
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Row(children: [
                CircleAvatar(radius: 20, backgroundColor: RitColors.navy100, child: const Icon(Icons.account_tree_outlined, color: RitColors.navy800, size: 20)),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(node.designation, style: const TextStyle(fontWeight: FontWeight.w700)),
                    Text(node.department, style: const TextStyle(color: RitColors.muted, fontSize: 13)),
                    Text('${node.memberCount} ${node.memberCount == 1 ? 'person' : 'people'}${node.childCount > 0 ? '  ·  ${node.childCount} reporting ${node.childCount == 1 ? 'line' : 'lines'}' : ''}', style: const TextStyle(color: RitColors.muted, fontSize: 12)),
                  ]),
                ),
                if (expandable) Icon(open ? Icons.expand_less : Icons.expand_more, semanticLabel: open ? 'Collapse' : 'Expand'),
              ]),
            ),
          ),
        ),
        if (open && c.loadingKeys.contains(node.key)) const Padding(padding: EdgeInsets.all(12), child: Center(child: SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4)))),
        if (open && c.branchErrors[node.key] != null)
          Padding(padding: const EdgeInsets.all(8), child: Row(children: [Expanded(child: Text(c.branchErrors[node.key]!, style: const TextStyle(color: RitColors.danger, fontSize: 13))), TextButton(onPressed: () => c.retryBranch(node), child: const Text('Retry'))])),
        if (open) ...[
          for (final m in mem) _MemberTile(m),
          if (c.membersHasMore[node.key] == true)
            Padding(padding: const EdgeInsets.only(left: 14, top: 4), child: Align(alignment: Alignment.centerLeft, child: TextButton(onPressed: c.membersLoading.contains(node.key) ? null : () => c.loadMoreMembers(node.key), child: Text(c.membersLoading.contains(node.key) ? 'Loading…' : 'Load more people')))),
          for (final k in kids) _NodeTile(c: c, node: k, depth: depth + 1),
        ],
      ]),
    );
  }
}

class _MemberTile extends StatelessWidget {
  const _MemberTile(this.m);
  final OrgMember m;
  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(left: 14, top: 4),
      child: ListTile(
        dense: true,
        tileColor: RitColors.navy50,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        leading: MemberAvatar(m: m, radius: 18),
        title: Text(m.name, maxLines: 1, overflow: TextOverflow.ellipsis),
        subtitle: Text(m.designation, maxLines: 1, overflow: TextOverflow.ellipsis),
        onTap: () => showMemberSheet(context, m),
      ),
    );
  }
}

class MemberAvatar extends StatelessWidget {
  const MemberAvatar({super.key, required this.m, this.radius = 20});
  final OrgMember m;
  final double radius;
  @override
  Widget build(BuildContext context) {
    final initial = m.name.replaceFirst(RegExp(r'^(Mr|Ms|Mrs|Dr|Prof)\.?\s+'), '').trim();
    final fallback = CircleAvatar(radius: radius, backgroundColor: RitColors.navy100, child: Text(initial.isEmpty ? '?' : initial[0].toUpperCase(), style: const TextStyle(color: RitColors.navy800, fontWeight: FontWeight.w700)));
    if (!m.hasPhoto) return fallback;
    final api = context.read<ApiClient>();
    return ClipOval(
      child: SizedBox(
        width: radius * 2,
        height: radius * 2,
        child: Image.network(api.photoUrl(m.pid), headers: api.authHeaders, fit: BoxFit.cover, cacheWidth: (radius * 4).round(), errorBuilder: (_, _, _) => fallback),
      ),
    );
  }
}

void showMemberSheet(BuildContext context, OrgMember m) {
  showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (_) => SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(24, 4, 24, 24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          MemberAvatar(m: m, radius: 36),
          const SizedBox(height: 12),
          Text(m.name, textAlign: TextAlign.center, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
          const SizedBox(height: 4),
          Text(m.designation, style: const TextStyle(color: RitColors.muted)),
          Text(m.department, style: const TextStyle(color: RitColors.muted)),
          if (m.staffId != null) ...[const SizedBox(height: 10), Text('Staff ID ${m.staffId}', style: const TextStyle(fontWeight: FontWeight.w600))],
        ]),
      ),
    ),
  );
}

class _SearchResults extends StatelessWidget {
  const _SearchResults(this.c);
  final OrgChartController c;
  @override
  Widget build(BuildContext context) {
    switch (c.searchStatus) {
      case LoadStatus.idle:
      case LoadStatus.loading:
        return const Center(child: CircularProgressIndicator(key: Key('search-loading')));
      case LoadStatus.error:
        return ErrorView(error: c.searchError, onRetry: () => c.setQuery(c.query, debounce: Duration.zero));
      case LoadStatus.empty:
        return const CenteredMessage(icon: Icons.search_off, title: 'No matches', body: 'Try a different name, department or designation.');
      case LoadStatus.loaded:
        final r = c.searchResult!;
        return ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
          if (r.nodes.isNotEmpty) const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('Departments & designations', style: TextStyle(fontWeight: FontWeight.w700))),
          for (final n in r.nodes) Card(child: ListTile(title: Text(n.designation), subtitle: Text('${n.department} · ${n.memberCount} people'))),
          if (r.members.isNotEmpty) const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('People', style: TextStyle(fontWeight: FontWeight.w700))),
          for (final m in r.members)
            Card(child: ListTile(leading: MemberAvatar(m: m), title: Text(m.name), subtitle: Text('${m.designation} · ${m.department}'), onTap: () => showMemberSheet(context, m))),
        ]);
    }
  }
}
