import '../core/errors.dart';

Map<String, dynamic> _map(Object? v, String what) {
  if (v is Map<String, dynamic>) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected an object for $what');
}

/// A piece of text inside a Help block, with the emphasis and (optional) link the administrator gave it.
class HelpRun {
  const HelpRun({required this.text, this.bold = false, this.italic = false, this.href});
  final String text;
  final bool bold, italic;
  final String? href;
  factory HelpRun.fromJson(Object? j) {
    final m = _map(j, 'run');
    final h = m['href'];
    return HelpRun(text: (m['t'] ?? '').toString(), bold: m['b'] == true, italic: m['i'] == true, href: h is String && h.isNotEmpty ? h : null);
  }
}

/// heading | paragraph | bullet | number (the server already converted the web Help HTML into these; the app never sees HTML).
class HelpBlock {
  const HelpBlock({required this.type, required this.runs, this.number = 0});
  final String type;
  final List<HelpRun> runs;
  final int number;
  factory HelpBlock.fromJson(Object? j) {
    final m = _map(j, 'block');
    final t = (m['type'] ?? 'paragraph').toString();
    final runs = m['runs'] is List ? (m['runs'] as List).map(HelpRun.fromJson).where((r) => r.text.isNotEmpty).toList() : <HelpRun>[];
    return HelpBlock(type: const {'heading', 'paragraph', 'bullet', 'number'}.contains(t) ? t : 'paragraph', runs: runs, number: m['n'] is int ? m['n'] as int : 0);
  }
  String get plain => runs.map((r) => r.text).join();
}

class HelpContent {
  const HelpContent({required this.title, required this.blocks, this.updated});
  final String title;
  final List<HelpBlock> blocks;
  final String? updated;
  factory HelpContent.fromJson(Object? j) {
    final m = _map(j, 'help');
    if (m['blocks'] is! List) throw ApiException(ApiErrorKind.malformed, 'The server did not return the Help content.');
    final blocks = (m['blocks'] as List).map(HelpBlock.fromJson).where((b) => b.runs.isNotEmpty).toList();
    final title = (m['title'] ?? '').toString().trim();
    return HelpContent(title: title.isEmpty ? 'Help' : title, blocks: blocks, updated: m['updated'] is String ? m['updated'] as String : null);
  }
}
