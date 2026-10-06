import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';

import '../models/help_models.dart';
import 'common.dart';
import 'theme.dart';

/// Native Help: the same text the web Help page shows (saved by the administrator), as read-only text. Links open in the browser.
class HelpScreen extends StatelessWidget {
  const HelpScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    return ModulePage(
      title: 'Help',
      body: LoaderView<HelpContent>(
        loader: s.help,
        emptyTitle: 'No help content yet',
        emptyBody: 'There is no help text for staff at the moment.',
        emptyIcon: Icons.help_outline,
        builder: (context, c) => _HelpBody(content: c),
      ),
    );
  }
}

class _HelpBody extends StatefulWidget {
  const _HelpBody({required this.content});
  final HelpContent content;
  @override
  State<_HelpBody> createState() => _HelpBodyState();
}

class _HelpBodyState extends State<_HelpBody> {
  final List<TapGestureRecognizer> _taps = [];

  @override
  void dispose() {
    for (final t in _taps) {
      t.dispose();
    }
    super.dispose();
  }

  TextSpan _span(HelpBlock b) {
    final base = b.type == 'heading'
        ? const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: RitColors.navy900, height: 1.35)
        : const TextStyle(fontSize: 14.5, color: RitColors.ink, height: 1.5);
    return TextSpan(style: base, children: [
      for (final r in b.runs)
        TextSpan(
          text: r.text,
          style: TextStyle(
            fontWeight: r.bold ? FontWeight.w700 : null,
            fontStyle: r.italic ? FontStyle.italic : null,
            color: r.href != null ? RitColors.navy700 : null,
            decoration: r.href != null ? TextDecoration.underline : null,
          ),
          recognizer: r.href == null
              ? null
              : (TapGestureRecognizer()
                ..onTap = () async {
                  final ok = await openExternalUrl(context, r.href!);
                  if (!ok && mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('This link could not be opened.')));
                }),
        ),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    for (final t in _taps) {
      t.dispose();
    }
    _taps.clear();
    final blocks = widget.content.blocks;
    final widgets = <Widget>[];
    for (var i = 0; i < blocks.length; i++) {
      final b = blocks[i];
      final span = _span(b);
      // the recognizers created by _span are owned by this state
      for (final c in span.children ?? const <InlineSpan>[]) {
        if (c is TextSpan && c.recognizer is TapGestureRecognizer) _taps.add(c.recognizer! as TapGestureRecognizer);
      }
      final text = Text.rich(span, key: Key('help-block-$i'));
      Widget w = text;
      if (b.type == 'bullet' || b.type == 'number') {
        w = Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          SizedBox(width: 26, child: Text(b.type == 'bullet' ? '•' : '${b.number}.', style: const TextStyle(fontSize: 14.5, color: RitColors.ink, height: 1.5))),
          Expanded(child: text),
        ]);
      }
      widgets.add(Padding(padding: EdgeInsets.only(top: b.type == 'heading' && i > 0 ? 18 : (i == 0 ? 0 : 8), bottom: b.type == 'heading' ? 2 : 0), child: w));
    }
    return ListView(key: const Key('help-list'), physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.all(16), children: [
      Card(margin: EdgeInsets.zero, child: Padding(padding: const EdgeInsets.all(18), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: widgets))),
    ]);
  }
}
