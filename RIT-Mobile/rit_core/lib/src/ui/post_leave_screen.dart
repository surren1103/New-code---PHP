import 'package:flutter/material.dart';

import '../models/post_leave_models.dart';
import '../state/controllers.dart';
import '../state/post_leave_controller.dart';
import 'common.dart';
import 'theme.dart';
import 'widgets.dart';

const _titles = {
  PostLeaveStep.entry: 'Choose an entry',
  PostLeaveStep.details: 'Type',
  PostLeaveStep.reason: 'Reason',
  PostLeaveStep.review: 'Review',
  PostLeaveStep.confirm: 'Confirm',
  PostLeaveStep.result: 'Done',
};

(Color, Color) _typeColors(String t) => switch (t) {
      'CL' => (const Color(0xFFFFF3DE), const Color(0xFF8A5300)),
      'EL' => (const Color(0xFFE3F4E7), const Color(0xFF1D6B34)),
      'OD' => (const Color(0xFFE3F0FB), const Color(0xFF1B5282)),
      'OFF' || 'la' || 'pe' => (const Color(0xFFEDEDED), const Color(0xFF555555)),
      _ => (RitColors.dangerBg, RitColors.danger), // LOP
    };

/// Native Post-Leave request. Six steps: Entry, Type, Reason, Review (calculated by the server), Confirm, Result.
/// The staff member never chooses a date, session or leave type: the server decides them (and decides again on submit).
class PostLeaveRequestScreen extends StatefulWidget {
  const PostLeaveRequestScreen({super.key, this.controller});
  final PostLeaveController? controller;
  @override
  State<PostLeaveRequestScreen> createState() => _PostLeaveRequestScreenState();
}

class _PostLeaveRequestScreenState extends State<PostLeaveRequestScreen> {
  PostLeaveController? _c;
  late final bool _ownsController = widget.controller == null;
  final _reason = TextEditingController();

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_c == null) {
      _c = widget.controller ?? PostLeaveController(scopeOf(context).staffRepo);
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && _c!.optionsStatus == LoadStatus.idle) _c!.loadOptions();
      });
    }
  }

  @override
  void dispose() {
    _reason.dispose();
    if (_ownsController) _c?.dispose();
    super.dispose();
  }

  Future<void> _confirmAndSubmit(PostLeaveController c) async {
    if (c.busy) return;
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        key: const Key('prl-dialog'),
        title: const Text('Submit Post-Leave request?'),
        content: const Text('Your request will be sent to your approver. You cannot change it after it is submitted.'),
        actions: [
          TextButton(key: const Key('prl-dialog-no'), onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Cancel')),
          FilledButton(key: const Key('prl-dialog-yes'), onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Submit')),
        ],
      ),
    );
    if (yes == true && mounted) await c.submit();
  }

  @override
  Widget build(BuildContext context) {
    final c = _c!;
    return ListenableBuilder(
      listenable: c,
      builder: (context, _) {
        final atRoot = c.step == PostLeaveStep.entry || c.step == PostLeaveStep.result;
        return PopScope(
          canPop: atRoot && !c.busy,
          onPopInvokedWithResult: (didPop, _) {
            if (!didPop) c.back();
          },
          child: ModulePage(title: 'New Post-Leave request', body: _body(context, c)),
        );
      },
    );
  }

  Widget _body(BuildContext context, PostLeaveController c) {
    if (c.optionsStatus == LoadStatus.idle || c.optionsStatus == LoadStatus.loading) {
      return const Center(child: CircularProgressIndicator(key: Key('prl-loading')));
    }
    if (c.optionsStatus == LoadStatus.error || c.options == null) {
      return ErrorView(error: c.optionsError, onRetry: c.loadOptions);
    }
    return Column(children: [
      _Header(step: c.step),
      Expanded(
        child: ListView(
          key: const Key('prl-scroll'),
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
          children: [
            if (c.message != null) _Banner(key: const Key('prl-message'), text: c.message!),
            if (c.error != null) _Banner(key: const Key('prl-error'), text: c.errorText!),
            switch (c.step) {
              PostLeaveStep.entry => _entryStep(c),
              PostLeaveStep.details => _detailsStep(c),
              PostLeaveStep.reason => _reasonStep(c),
              PostLeaveStep.review => _reviewStep(c),
              PostLeaveStep.confirm => _confirmStep(c),
              PostLeaveStep.result => _resultStep(context, c),
            },
          ],
        ),
      ),
      _ActionBar(controller: c, onSubmit: () => _confirmAndSubmit(c)),
    ]);
  }

  // ---------------------------------------------------------------- step 1
  Widget _entryStep(PostLeaveController c) {
    final o = c.options!;
    if (o.entries.isEmpty) {
      return const Padding(
        padding: EdgeInsets.fromLTRB(8, 28, 8, 8),
        child: Column(key: Key('prl-empty'), children: [
          Icon(Icons.task_alt_outlined, size: 44, color: RitColors.navy700),
          SizedBox(height: 10),
          Text('Nothing to regularise', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
          SizedBox(height: 6),
          Text('There are no absences, late arrivals or permissions that need a Post-Leave request right now.', textAlign: TextAlign.center, style: TextStyle(color: RitColors.muted)),
        ]),
      );
    }
    final err = c.fieldErrors['entry_id'];
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: Text('Entries from the last ${o.windowDays} days that can be regularised. Choose one.', style: const TextStyle(color: RitColors.muted, fontSize: 12.5)),
      ),
      for (final e in o.entries) _entryCard(c, e),
      if (err != null) _FieldError(text: err, k: const Key('prl-error-entry_id')),
    ]);
  }

  Widget _entryCard(PostLeaveController c, PostLeaveEntry e) {
    final selected = c.intent.entryId == e.id;
    return Card(
      key: Key('prl-entry-${e.id}'),
      margin: const EdgeInsets.only(bottom: 8),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: selected ? RitColors.navy700 : Colors.transparent, width: 2)),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: e.canRequest && !c.busy ? () => c.selectEntry(e) : null,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(children: [
            Icon(selected ? Icons.radio_button_checked : Icons.radio_button_unchecked, color: e.canRequest ? RitColors.navy700 : RitColors.muted),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(e.typeLabel.isEmpty ? e.type : e.typeLabel, style: const TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 2),
                Text(e.label, style: const TextStyle(color: RitColors.muted)),
                if (e.isWaiting) const Padding(padding: EdgeInsets.only(top: 4), child: Text('Waiting for approval', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600))),
              ]),
            ),
          ]),
        ),
      ),
    );
  }

  // ---------------------------------------------------------------- step 2
  Widget _detailsStep(PostLeaveController c) {
    final o = c.options!;
    final e = c.entry;
    final err = c.fieldErrors;
    return _Card(children: [
      if (e != null) Padding(padding: const EdgeInsets.only(bottom: 12), child: Text('${e.typeLabel}: ${e.label}', key: const Key('prl-entry-summary'), style: const TextStyle(fontWeight: FontWeight.w700))),
      const Text('Type', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      const SizedBox(height: 10),
      Wrap(spacing: 8, runSpacing: 8, children: [
        for (final a in o.applications) ChoiceChip(key: Key('prl-apply-${a.value}'), label: Text(a.label), selected: c.intent.leaveApply == a.value, onSelected: (_) => c.setApply(a.value)),
      ]),
      if (err['leave_apply'] != null) _FieldError(text: err['leave_apply']!, k: const Key('prl-error-leave_apply')),
      if (e != null && e.isAbsent) ...[
        const SizedBox(height: 18),
        const Text('Leave', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
        const SizedBox(height: 10),
        Wrap(spacing: 8, runSpacing: 8, children: [
          for (final k in o.kinds) ChoiceChip(key: Key('prl-kind-${k.value}'), label: Text(k.label), selected: c.intent.kind == k.value, onSelected: (_) => c.setKind(k.value)),
        ]),
        if (err['kind'] != null) _FieldError(text: err['kind']!, k: const Key('prl-error-kind')),
        if (c.intent.kind == 'OD') ...[
          const SizedBox(height: 16),
          const Text('OD for', style: TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final t in o.odTypes) ChoiceChip(key: Key('prl-od-$t'), label: Text(t), selected: c.intent.odType == t, onSelected: (_) => c.setOdType(t)),
          ]),
          if (err['od_type'] != null) _FieldError(text: err['od_type']!, k: const Key('prl-error-od_type')),
        ],
      ] else if (e != null)
        const Padding(padding: EdgeInsets.only(top: 14), child: Text('This is recorded as it happened. There is no leave type to choose; the server shows you the result in the review.', key: Key('prl-no-kind'), style: TextStyle(color: RitColors.muted, fontSize: 12.5))),
    ]);
  }

  // ---------------------------------------------------------------- step 3
  Widget _reasonStep(PostLeaveController c) {
    final o = c.options!;
    return _Card(children: [
      const Text('Reason', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      const SizedBox(height: 10),
      TextField(
        key: const Key('prl-reason'),
        controller: _reason,
        maxLength: o.reasonMax,
        minLines: 3,
        maxLines: 6,
        textCapitalization: TextCapitalization.sentences,
        decoration: InputDecoration(hintText: 'Tell your approver what happened (optional)', errorText: c.fieldErrors['reason']),
        onChanged: c.setReason,
      ),
    ]);
  }

  // ---------------------------------------------------------------- step 4
  Widget _reviewStep(PostLeaveController c) {
    if (c.reviewing) {
      return const Padding(padding: EdgeInsets.only(top: 60), child: Center(child: Column(children: [CircularProgressIndicator(key: Key('prl-review-loading')), SizedBox(height: 14), Text('Calculating your request...')])));
    }
    final p = c.preview;
    if (p == null) {
      return Padding(
        padding: const EdgeInsets.only(top: 24),
        child: Column(children: [
          const Icon(Icons.refresh, size: 40, color: RitColors.navy700),
          const SizedBox(height: 10),
          const Text('The request needs to be reviewed.', textAlign: TextAlign.center),
          const SizedBox(height: 12),
          FilledButton(key: const Key('prl-review-again'), onPressed: c.requestReview, child: const Text('Review again')),
        ]),
      );
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Padding(
        padding: EdgeInsets.only(bottom: 8),
        child: Text('The dates and the leave type for each date are decided by the HRMS according to your leave rules and balances. They cannot be changed here.', key: Key('prl-server-note'), style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
      ),
      _DayTable(plan: p.plan),
      const SizedBox(height: 12),
      _Totals(plan: p.plan),
    ]);
  }

  // ---------------------------------------------------------------- step 5
  Widget _confirmStep(PostLeaveController c) {
    final p = c.preview;
    final e = c.entry;
    final i = c.intent;
    if (p == null || e == null) return _reviewStep(c);
    final leave = !e.isAbsent ? e.typeLabel : (i.kind == 'OD' && i.odType.isNotEmpty ? 'OD · ${i.odType}' : (i.kind == 'OFF' ? 'Off' : (i.kind == 'OD' ? 'OD' : 'Personal leave')));
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Padding(padding: EdgeInsets.only(bottom: 10), child: Text('You are about to submit this Post-Leave request.', key: Key('prl-confirm-title'), style: TextStyle(fontWeight: FontWeight.w700, fontSize: 17, color: RitColors.navy900))),
      _Card(children: [
        _kv('Entry', '${e.typeLabel}: ${e.label}'),
        _kv('Type', i.leaveApply),
        _kv('Recorded as', leave),
        _kv('Reason', i.reason.trim().isEmpty ? '—' : i.reason.trim()),
      ]),
      const SizedBox(height: 10),
      _DayTable(plan: p.plan),
      const SizedBox(height: 12),
      _Totals(plan: p.plan),
    ]);
  }

  // ---------------------------------------------------------------- step 6
  Widget _resultStep(BuildContext context, PostLeaveController c) {
    final r = c.result!;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const SizedBox(height: 12),
      const Icon(Icons.check_circle_outline, size: 64, color: RitColors.navy700),
      const SizedBox(height: 10),
      Text(r.message.isEmpty ? 'Your Post-Leave request has been submitted.' : r.message, key: const Key('prl-success'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
      const SizedBox(height: 14),
      _Card(children: [
        _kv('Request number', r.receiptId, key: const Key('prl-receipt')),
        _kv('Reference', r.reference, key: const Key('prl-reference')),
        Row(children: [const SizedBox(width: 118, child: Text('Status', style: TextStyle(color: RitColors.muted))), statusChip(r.statusLabel.isEmpty ? 'Pending' : r.statusLabel)]),
      ]),
      const SizedBox(height: 10),
      _DayTable(plan: r.plan),
      if (r.classesCount > 0)
        const Padding(padding: EdgeInsets.only(top: 10), child: Text('Please arrange cover for the classes listed above and get them signed on the printed request, as before.', style: TextStyle(color: RitColors.muted, fontSize: 12.5))),
    ]);
  }
}

Widget _kv(String label, String v, {Key? key}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        SizedBox(width: 118, child: Text(label, style: const TextStyle(color: RitColors.muted))),
        Expanded(child: Text(v, key: key, style: const TextStyle(fontWeight: FontWeight.w600))),
      ]),
    );

class _Card extends StatelessWidget {
  const _Card({required this.children});
  final List<Widget> children;
  @override
  Widget build(BuildContext context) => Card(margin: EdgeInsets.zero, child: Padding(padding: const EdgeInsets.all(16), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children)));
}

class _Banner extends StatelessWidget {
  const _Banner({super.key, required this.text});
  final String text;
  @override
  Widget build(BuildContext context) => Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: RitColors.dangerBg, borderRadius: BorderRadius.circular(12)),
        child: Text(text, style: const TextStyle(color: RitColors.danger)),
      );
}

class _FieldError extends StatelessWidget {
  const _FieldError({required this.text, required this.k});
  final String text;
  final Key k;
  @override
  Widget build(BuildContext context) => Padding(padding: const EdgeInsets.only(top: 6), child: Text(text, key: k, style: const TextStyle(color: RitColors.danger, fontSize: 12.5)));
}

class _Header extends StatelessWidget {
  const _Header({required this.step});
  final PostLeaveStep step;
  @override
  Widget build(BuildContext context) {
    final n = step.index + 1;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text('Step $n of 6 · ${_titles[step]}', key: const Key('prl-step-title'), style: const TextStyle(fontWeight: FontWeight.w700, color: RitColors.navy900)),
        const SizedBox(height: 6),
        ClipRRect(borderRadius: BorderRadius.circular(99), child: LinearProgressIndicator(key: const Key('prl-progress'), value: n / 6, minHeight: 6)),
      ]),
    );
  }
}

class _DayTable extends StatelessWidget {
  const _DayTable({required this.plan});
  final PostLeavePlan plan;
  @override
  Widget build(BuildContext context) {
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(6, 0, 6, 6),
        child: Row(children: const [
          Expanded(flex: 5, child: Text('Date', style: TextStyle(color: RitColors.muted, fontSize: 12))),
          Expanded(flex: 3, child: Text('Session', style: TextStyle(color: RitColors.muted, fontSize: 12))),
          SizedBox(width: 84, child: Text('Decision', textAlign: TextAlign.end, style: TextStyle(color: RitColors.muted, fontSize: 12))),
        ]),
      ),
      for (final d in plan.days)
        Card(
          key: Key('prl-day-${d.date}-${d.session}'),
          margin: const EdgeInsets.only(bottom: 8),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Expanded(flex: 5, child: Text('${friendlyDate(d.date)}\n${d.weekday}', style: const TextStyle(fontWeight: FontWeight.w600))),
                Expanded(flex: 3, child: Text(d.sessionLabel)),
                SizedBox(
                  width: 84,
                  child: Align(
                    alignment: Alignment.centerRight,
                    child: Container(
                      key: Key('prl-type-${d.date}-${d.session}'),
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(color: _typeColors(d.leaveType).$1, borderRadius: BorderRadius.circular(99)),
                      child: Text(d.chip, style: TextStyle(color: _typeColors(d.leaveType).$2, fontWeight: FontWeight.w800, fontSize: 13)),
                    ),
                  ),
                ),
              ]),
              if (d.sessionTime.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text(d.sessionTime, style: const TextStyle(fontSize: 12, color: RitColors.muted))),
              if (d.leaveType == 'LOP') const Padding(padding: EdgeInsets.only(top: 6), child: Text('Loss of pay: no leave balance or rule allows paid leave for this date.', style: TextStyle(fontSize: 12, color: RitColors.danger))),
              if (d.classes.isNotEmpty) ...[
                const Divider(height: 18),
                const Text('Classes affected', style: TextStyle(fontSize: 12, color: RitColors.muted, fontWeight: FontWeight.w700)),
                for (final cl in d.classes)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text('${cl.subject}${cl.detail.isEmpty ? '' : ' · ${cl.detail}'}${cl.time.isEmpty ? '' : '  (${cl.time})'}', style: const TextStyle(fontSize: 12.5)),
                  ),
              ],
            ]),
          ),
        ),
    ]);
  }
}

class _Totals extends StatelessWidget {
  const _Totals({required this.plan});
  final PostLeavePlan plan;
  @override
  Widget build(BuildContext context) {
    Widget cell(String label, String? taken, String? avail) => Expanded(
          child: Column(children: [
            Text(taken ?? '0', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: RitColors.navy900)),
            Text(label, style: const TextStyle(fontSize: 12, color: RitColors.muted)),
            if (avail != null) Text('of $avail', style: const TextStyle(fontSize: 11, color: RitColors.muted)),
          ]),
        );
    final t = plan.taken;
    final total = t['total'] ?? '';
    final unit = plan.isLeaveBased ? ((double.tryParse(total) ?? 0) == 1 ? 'day' : 'days') : ((double.tryParse(total) ?? 0) == 1 ? 'session' : 'sessions');
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('Total $total $unit', key: const Key('prl-total'), style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          if (plan.isLeaveBased)
            Row(children: [
              cell('CL', t['CL'], plan.available['CL']),
              cell('EL', t['EL'], plan.available['EL']),
              cell('OD', t['OD'], plan.available['OD']),
              cell('OFF', t['OFF'], plan.available['OFF']),
              cell('LOP', t['LOP'], null),
            ])
          else
            Row(children: [cell('Late', t['LATE'], null), cell('Permission', t['PERMISSION'], null)]),
        ]),
      ),
    );
  }
}

class _ActionBar extends StatelessWidget {
  const _ActionBar({required this.controller, required this.onSubmit});
  final PostLeaveController controller;
  final VoidCallback onSubmit;
  @override
  Widget build(BuildContext context) {
    final c = controller;
    if (c.step == PostLeaveStep.result) {
      return SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: SizedBox(
            width: double.infinity,
            child: FilledButton(
              key: const Key('prl-done'),
              onPressed: () {
                scopeOf(context).leave.load();
                Navigator.of(context).pop();
              },
              child: const Text('Back to Post-Leave'),
            ),
          ),
        ),
      );
    }
    if (c.options != null && c.options!.entries.isEmpty && c.step == PostLeaveStep.entry) return const SizedBox.shrink();
    final first = c.step == PostLeaveStep.entry;
    final confirm = c.step == PostLeaveStep.confirm;
    final label = switch (c.step) { PostLeaveStep.reason => 'Review', PostLeaveStep.review => 'Continue', _ => 'Next' };
    final canNext = switch (c.step) { PostLeaveStep.review => c.preview != null && !c.busy, _ => !c.busy };
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
        child: Row(children: [
          if (!first) Expanded(child: OutlinedButton(key: const Key('prl-back'), onPressed: c.busy ? null : c.back, child: const Text('Back'))),
          if (!first) const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: confirm
                ? FilledButton(
                    key: const Key('prl-submit'),
                    onPressed: c.submitting ? null : onSubmit,
                    child: c.submitting ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2.4, key: Key('prl-submitting'))) : const Text('Submit request'),
                  )
                : FilledButton(key: const Key('prl-next'), onPressed: canNext ? c.next : null, child: Text(label)),
          ),
        ]),
      ),
    );
  }
}
