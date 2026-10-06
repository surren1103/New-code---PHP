import 'package:flutter/material.dart';

import '../models/pre_leave_models.dart';
import '../state/controllers.dart';
import '../state/pre_leave_controller.dart';
import 'common.dart';
import 'theme.dart';
import 'widgets.dart';

/// Opens a date picker limited to the dates the server allows. Replaceable in tests.
typedef PreLeaveDatePicker = Future<DateTime?> Function(BuildContext context, {required DateTime initial, required DateTime first, required DateTime last, required bool Function(DateTime) selectable, required String help});

Future<DateTime?> _defaultDatePicker(BuildContext context, {required DateTime initial, required DateTime first, required DateTime last, required bool Function(DateTime) selectable, required String help}) =>
    showDatePicker(context: context, initialDate: initial, firstDate: first, lastDate: last, selectableDayPredicate: selectable, helpText: help);

String _iso(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
DateTime? _parse(String s) => s.length >= 10 ? DateTime.tryParse(s.substring(0, 10)) : null;

const _titles = {
  PreLeaveStep.type: 'Type of leave',
  PreLeaveStep.when: 'When',
  PreLeaveStep.reason: 'Reason',
  PreLeaveStep.review: 'Review',
  PreLeaveStep.confirm: 'Confirm',
  PreLeaveStep.result: 'Done',
};

(Color, Color) _typeColors(String t) => switch (t) {
      'CL' => (const Color(0xFFFFF3DE), const Color(0xFF8A5300)),
      'EL' => (const Color(0xFFE3F4E7), const Color(0xFF1D6B34)),
      'OD' => (const Color(0xFFE3F0FB), const Color(0xFF1B5282)),
      'OFF' => (const Color(0xFFEDEDED), const Color(0xFF555555)),
      _ => (RitColors.dangerBg, RitColors.danger), // LOP
    };

Widget _typeChip(PreLeaveDay d) {
  final (bg, fg) = _typeColors(d.leaveType);
  return Container(
    key: Key('pl-type-${d.date}'),
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
    decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(99)),
    child: Text(d.leaveType, style: TextStyle(color: fg, fontWeight: FontWeight.w800, fontSize: 13)),
  );
}

/// Native Pre-Leave request. Six steps: Type, When, Reason, Review (calculated by the server), Confirm, Result.
/// The staff member never chooses the leave type of a date: the server decides it (and decides again on submit).
class PreLeaveScreen extends StatefulWidget {
  const PreLeaveScreen({super.key, this.controller, this.pickDate = _defaultDatePicker});
  final PreLeaveController? controller;
  final PreLeaveDatePicker pickDate;
  @override
  State<PreLeaveScreen> createState() => _PreLeaveScreenState();
}

class _PreLeaveScreenState extends State<PreLeaveScreen> {
  PreLeaveController? _c;
  late final bool _ownsController = widget.controller == null;
  final _reason = TextEditingController();

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_c == null) {
      _c = widget.controller ?? PreLeaveController(scopeOf(context).staffRepo);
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

  Future<void> _pick({required bool isTo}) async {
    final c = _c!;
    final o = c.options!;
    final multi = c.intent.mode == 'multi';
    DateTime first, last;
    if (!multi) {
      first = _parse(o.singleFirst)!;
      last = _parse(o.singleLast)!;
    } else if (!isTo) {
      first = _parse(o.multiFirst)!;
      last = _parse(o.multiLastStart)!;
    } else {
      first = _parse(c.intent.fromDate) ?? _parse(o.multiFirst)!;
      last = _parse(o.multiLastEnd)!;
    }
    if (last.isBefore(first)) last = first;
    bool ok(DateTime d) => !o.nonWorkingDates.contains(_iso(d));
    var initial = _parse(isTo ? c.intent.toDate : c.intent.fromDate) ?? first;
    if (initial.isBefore(first) || initial.isAfter(last) || !ok(initial)) {
      initial = first;
      while (!ok(initial) && initial.isBefore(last)) {
        initial = initial.add(const Duration(days: 1));
      }
    }
    final d = await widget.pickDate(context, initial: initial, first: first, last: last, selectable: ok, help: isTo ? 'Last day of leave' : (multi ? 'First day of leave' : 'Date of leave'));
    if (d == null) return;
    isTo ? c.setToDate(_iso(d)) : c.setFromDate(_iso(d));
  }

  @override
  Widget build(BuildContext context) {
    final c = _c!;
    return ListenableBuilder(
      listenable: c,
      builder: (context, _) {
        final atRoot = c.step == PreLeaveStep.type || c.step == PreLeaveStep.result;
        return PopScope(
          canPop: atRoot && !c.busy,
          onPopInvokedWithResult: (didPop, _) {
            if (!didPop) c.back();
          },
          child: ModulePage(title: 'Pre-Leave request', body: _body(context, c)),
        );
      },
    );
  }

  Widget _body(BuildContext context, PreLeaveController c) {
    if (c.optionsStatus == LoadStatus.idle || c.optionsStatus == LoadStatus.loading) {
      return const Center(child: CircularProgressIndicator(key: Key('pl-loading')));
    }
    if (c.optionsStatus == LoadStatus.error || c.options == null) {
      return ErrorView(error: c.optionsError, onRetry: c.loadOptions);
    }
    return Column(children: [
      _Header(step: c.step),
      Expanded(
        child: ListView(
          key: const Key('pl-scroll'),
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
          children: [
            if (c.message != null) _Banner(key: const Key('pl-message'), text: c.message!),
            if (c.error != null) _Banner(key: const Key('pl-error'), text: c.error!.userMessage),
            switch (c.step) {
              PreLeaveStep.type => _typeStep(c),
              PreLeaveStep.when => _whenStep(c),
              PreLeaveStep.reason => _reasonStep(c),
              PreLeaveStep.review => _reviewStep(c),
              PreLeaveStep.confirm => _confirmStep(c),
              PreLeaveStep.result => _resultStep(context, c),
            },
          ],
        ),
      ),
      _ActionBar(controller: c),
    ]);
  }

  // ---------------------------------------------------------------- step 1
  Widget _typeStep(PreLeaveController c) {
    final o = c.options!;
    final err = c.fieldErrors;
    return _Card(children: [
      const Text('What kind of leave?', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      const SizedBox(height: 10),
      Wrap(spacing: 8, runSpacing: 8, children: [
        for (final k in o.kinds) ChoiceChip(key: Key('pl-kind-${k.value}'), label: Text(k.label), selected: c.intent.kind == k.value, onSelected: (_) => c.setKind(k.value)),
      ]),
      if (err['kind'] != null) _FieldError(text: err['kind']!, k: const Key('pl-error-kind')),
      if (c.intent.kind == 'OD' && o.odTypes.isNotEmpty) ...[
        const SizedBox(height: 16),
        const Text('OD for', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        Wrap(spacing: 8, runSpacing: 8, children: [
          for (final t in o.odTypes) ChoiceChip(key: Key('pl-od-$t'), label: Text(t), selected: c.intent.odType == t, onSelected: (_) => c.setOdType(t)),
        ]),
        if (err['od_type'] != null) _FieldError(text: err['od_type']!, k: const Key('pl-error-od_type')),
      ],
    ]);
  }

  // ---------------------------------------------------------------- step 2
  Widget _whenStep(PreLeaveController c) {
    final o = c.options!;
    final i = c.intent;
    final err = c.fieldErrors;
    final multi = i.mode == 'multi';
    Widget dateTile(String keyName, String label, String value, bool isTo, String? error, {bool enabled = true}) => Padding(
          padding: const EdgeInsets.only(top: 10),
          child: InkWell(
            key: Key(keyName),
            onTap: enabled ? () => _pick(isTo: isTo) : null,
            borderRadius: BorderRadius.circular(12),
            child: InputDecorator(
              decoration: InputDecoration(labelText: label, errorText: error, prefixIcon: const Icon(Icons.calendar_today_outlined), enabled: enabled),
              child: Text(value.isEmpty ? 'Choose a date' : '${friendlyDate(value)}  ·  ${_weekday(value)}', style: TextStyle(color: value.isEmpty ? RitColors.muted : RitColors.ink)),
            ),
          ),
        );
    final forenoonBlocked = o.forenoonNotAvailableToday && i.fromDate == o.today;
    return _Card(children: [
      const Text('How many days?', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      const SizedBox(height: 10),
      Wrap(spacing: 8, runSpacing: 8, children: [
        for (final m in o.modes) ChoiceChip(key: Key('pl-mode-${m.value}'), label: Text(m.label), selected: i.mode == m.value, onSelected: (_) => c.setMode(m.value)),
      ]),
      dateTile('pl-from', multi ? 'From' : 'Date', i.fromDate, false, err['from_date']),
      if (multi) dateTile('pl-to', 'To', i.toDate, true, err['to_date'], enabled: i.fromDate.isNotEmpty),
      if (!multi) ...[
        const SizedBox(height: 16),
        const Text('Session', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        Wrap(spacing: 8, runSpacing: 8, children: [
          for (final s in o.sessions)
            ChoiceChip(
              key: Key('pl-session-${s.value}'),
              label: Text(s.label),
              selected: i.session == s.value,
              onSelected: (s.value == 'forenoon' && forenoonBlocked) ? null : (_) => c.setSession(s.value),
            ),
        ]),
        if (forenoonBlocked) const Padding(padding: EdgeInsets.only(top: 6), child: Text('Forenoon is not available for today.', style: TextStyle(color: RitColors.muted, fontSize: 12.5))),
        if (err['session'] != null) _FieldError(text: err['session']!, k: const Key('pl-error-session')),
      ],
      const SizedBox(height: 12),
      const Text('Non-working days cannot be chosen as the first or last day.', style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
    ]);
  }

  // ---------------------------------------------------------------- step 3
  Widget _reasonStep(PreLeaveController c) {
    final o = c.options!;
    return _Card(children: [
      const Text('Reason for leave', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      const SizedBox(height: 10),
      TextField(
        key: const Key('pl-reason'),
        controller: _reason,
        maxLength: o.reasonMax,
        minLines: 3,
        maxLines: 6,
        textCapitalization: TextCapitalization.sentences,
        decoration: InputDecoration(hintText: 'Tell your approver why you need this leave', errorText: c.fieldErrors['reason']),
        onChanged: c.setReason,
      ),
    ]);
  }

  // ---------------------------------------------------------------- step 4
  Widget _reviewStep(PreLeaveController c) {
    if (c.reviewing) {
      return const Padding(padding: EdgeInsets.only(top: 60), child: Center(child: Column(children: [CircularProgressIndicator(key: Key('pl-review-loading')), SizedBox(height: 14), Text('Calculating your leave...')])));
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
          FilledButton(key: const Key('pl-review-again'), onPressed: c.requestReview, child: const Text('Review again')),
        ]),
      );
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Padding(
        padding: EdgeInsets.only(bottom: 8),
        child: Text('The leave type for each date is decided by the HRMS according to your leave rules and balances. It cannot be changed here.', key: Key('pl-server-note'), style: TextStyle(color: RitColors.muted, fontSize: 12.5)),
      ),
      _DayTable(plan: p.plan),
      const SizedBox(height: 12),
      _Totals(plan: p.plan),
    ]);
  }

  // ---------------------------------------------------------------- step 5
  Widget _confirmStep(PreLeaveController c) {
    final p = c.preview;
    final i = c.intent;
    if (p == null) return _reviewStep(c);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Padding(padding: EdgeInsets.only(bottom: 10), child: Text('You are about to submit this Pre-Leave Request.', key: Key('pl-confirm-title'), style: TextStyle(fontWeight: FontWeight.w700, fontSize: 17, color: RitColors.navy900))),
      _Card(children: [
        _kv('Leave', i.kind == 'OD' && i.odType.isNotEmpty ? 'OD · ${i.odType}' : (i.kind == 'OFF' ? 'Off' : (i.kind == 'OD' ? 'OD' : 'Personal leave'))),
        _kv('Reason', i.reason.trim().isEmpty ? '—' : i.reason.trim()),
      ]),
      const SizedBox(height: 10),
      _DayTable(plan: p.plan),
      const SizedBox(height: 12),
      _Totals(plan: p.plan),
    ]);
  }

  // ---------------------------------------------------------------- step 6
  Widget _resultStep(BuildContext context, PreLeaveController c) {
    final r = c.result!;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const SizedBox(height: 12),
      const Icon(Icons.check_circle_outline, size: 64, color: RitColors.navy700),
      const SizedBox(height: 10),
      Text(r.message.isEmpty ? 'Your Pre-Leave request has been submitted.' : r.message, key: const Key('pl-success'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
      const SizedBox(height: 14),
      _Card(children: [
        _kv('Request number', r.receiptId, key: const Key('pl-receipt')),
        _kv('Reference', r.reference),
        Row(children: [const SizedBox(width: 118, child: Text('Status', style: TextStyle(color: RitColors.muted))), statusChip(r.statusLabel.isEmpty ? 'Pending' : r.statusLabel)]),
      ]),
      const SizedBox(height: 10),
      _DayTable(plan: r.plan),
      if (r.classesCount > 0)
        const Padding(padding: EdgeInsets.only(top: 10), child: Text('Please arrange cover for the classes listed above and get them signed on the printed request, as before.', style: TextStyle(color: RitColors.muted, fontSize: 12.5))),
    ]);
  }

  static String _weekday(String iso) {
    final d = _parse(iso);
    if (d == null) return '';
    const n = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    return n[d.weekday - 1];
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
  final PreLeaveStep step;
  @override
  Widget build(BuildContext context) {
    final n = step.index + 1;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text('Step $n of 6 · ${_titles[step]}', key: const Key('pl-step-title'), style: const TextStyle(fontWeight: FontWeight.w700, color: RitColors.navy900)),
        const SizedBox(height: 6),
        ClipRRect(borderRadius: BorderRadius.circular(99), child: LinearProgressIndicator(key: const Key('pl-progress'), value: n / 6, minHeight: 6)),
      ]),
    );
  }
}

class _DayTable extends StatelessWidget {
  const _DayTable({required this.plan});
  final PreLeavePlan plan;
  @override
  Widget build(BuildContext context) {
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(6, 0, 6, 6),
        child: Row(children: const [
          Expanded(flex: 5, child: Text('Date', style: TextStyle(color: RitColors.muted, fontSize: 12))),
          Expanded(flex: 3, child: Text('Session', style: TextStyle(color: RitColors.muted, fontSize: 12))),
          SizedBox(width: 74, child: Text('Server decision', textAlign: TextAlign.end, style: TextStyle(color: RitColors.muted, fontSize: 12))),
        ]),
      ),
      for (final d in plan.days)
        Card(
          key: Key('pl-day-${d.date}'),
          margin: const EdgeInsets.only(bottom: 8),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Expanded(flex: 5, child: Text('${friendlyDate(d.date)}\n${d.weekday}', style: const TextStyle(fontWeight: FontWeight.w600))),
                Expanded(flex: 3, child: Text(d.sessionLabel)),
                SizedBox(width: 74, child: Align(alignment: Alignment.centerRight, child: _typeChip(d))),
              ]),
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
  final PreLeavePlan plan;
  @override
  Widget build(BuildContext context) {
    Widget cell(String label, String? taken, String? avail) => Expanded(
          child: Column(children: [
            Text(taken ?? '0', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: RitColors.navy900)),
            Text(label, style: const TextStyle(fontSize: 12, color: RitColors.muted)),
            if (avail != null) Text('of $avail', style: const TextStyle(fontSize: 11, color: RitColors.muted)),
          ]),
        );
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('Total ${plan.taken['total'] ?? ''} ${(double.tryParse(plan.taken['total'] ?? '') ?? 0) == 1 ? 'day' : 'days'}', key: const Key('pl-total'), style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Row(children: [
            cell('CL', plan.taken['CL'], plan.available['CL']),
            cell('EL', plan.taken['EL'], plan.available['EL']),
            cell('OD', plan.taken['OD'], plan.available['OD']),
            cell('OFF', plan.taken['OFF'], plan.available['OFF']),
            cell('LOP', plan.taken['LOP'], null),
          ]),
        ]),
      ),
    );
  }
}

class _ActionBar extends StatelessWidget {
  const _ActionBar({required this.controller});
  final PreLeaveController controller;
  @override
  Widget build(BuildContext context) {
    final c = controller;
    if (c.step == PreLeaveStep.result) {
      return SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: SizedBox(
            width: double.infinity,
            child: FilledButton(
              key: const Key('pl-done'),
              onPressed: () {
                scopeOf(context).leave.load();
                Navigator.of(context).pop();
              },
              child: const Text('Back to modules'),
            ),
          ),
        ),
      );
    }
    final first = c.step == PreLeaveStep.type;
    final confirm = c.step == PreLeaveStep.confirm;
    final label = switch (c.step) { PreLeaveStep.reason => 'Review', PreLeaveStep.review => 'Continue', _ => 'Next' };
    final canNext = switch (c.step) { PreLeaveStep.review => c.preview != null && !c.busy, _ => !c.busy };
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
        child: Row(children: [
          if (!first) Expanded(child: OutlinedButton(key: const Key('pl-back'), onPressed: c.busy ? null : c.back, child: const Text('Back'))),
          if (!first) const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: confirm
                ? FilledButton(
                    key: const Key('pl-submit'),
                    onPressed: c.submitting ? null : c.submit,
                    child: c.submitting ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2.4, key: Key('pl-submitting'))) : const Text('Submit request'),
                  )
                : FilledButton(key: const Key('pl-next'), onPressed: canNext ? c.next : null, child: Text(label)),
          ),
        ]),
      ),
    );
  }
}
