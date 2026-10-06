import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';
import 'package:rit_core/src/ui/common.dart' show iconForModule, nativeTitle;

import 'fixtures.dart';
import 'support.dart';
import 'widget_test.dart' show baseServer, pumpApp, openModule, tab, reveal;

Map<String, dynamic> helpJson({List<Map<String, dynamic>>? blocks, String title = 'Help'}) => {
      'ok': true,
      'title': title,
      'updated': null,
      'blocks': blocks ??
          [
            {'type': 'heading', 'runs': [{'t': 'Password Change', 'b': true, 'i': true}]},
            {'type': 'paragraph', 'runs': [{'t': 'The user can change the password from the option available in profile.'}]},
            {'type': 'heading', 'runs': [{'t': 'Mobile Support', 'b': true}]},
            {'type': 'paragraph', 'runs': [{'t': 'See the '}, {'t': 'user guide', 'href': 'https://rit.example/guide'}, {'t': ' or write to '}, {'t': 'support', 'href': 'mailto:it@rit.example'}, {'t': '.'}]},
            {'type': 'bullet', 'runs': [{'t': 'First point'}]},
            {'type': 'number', 'n': 1, 'runs': [{'t': 'Step one'}]},
            {'type': 'number', 'n': 2, 'runs': [{'t': 'Step two'}]},
          ],
    };

FakeServer helpServer({Map<String, dynamic>? body}) {
  final s = baseServer(modules: staffModulesJson(help: true));
  s.routes['GET staff_help.php'] = (_) => FakeServer.json(body ?? helpJson());
  return s;
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('Help: models and repository', () {
    test('parses headings, paragraphs, lists, emphasis and links', () {
      final c = HelpContent.fromJson(helpJson());
      expect(c.title, 'Help');
      expect(c.blocks.map((b) => b.type), ['heading', 'paragraph', 'heading', 'paragraph', 'bullet', 'number', 'number']);
      expect(c.blocks.first.runs.single.bold, isTrue);
      expect(c.blocks.first.runs.single.italic, isTrue);
      expect(c.blocks[3].runs.where((r) => r.href != null).map((r) => r.href), ['https://rit.example/guide', 'mailto:it@rit.example']);
      expect(c.blocks[6].number, 2);
      expect(c.blocks[1].plain, startsWith('The user can change'));
    });
    test('unknown block types become paragraphs; empty runs and empty blocks are dropped; blank title becomes "Help"', () {
      final c = HelpContent.fromJson({
        'ok': true,
        'title': '  ',
        'blocks': [
          {'type': 'weird', 'runs': [{'t': 'x'}]},
          {'type': 'paragraph', 'runs': []},
          {'type': 'paragraph', 'runs': [{'t': ''}]},
        ]
      });
      expect(c.title, 'Help');
      expect(c.blocks.length, 1);
      expect(c.blocks.single.type, 'paragraph');
    });
    test('a response without a block list is malformed (not shown as an empty help)', () {
      expect(() => HelpContent.fromJson({'ok': true}), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.malformed)));
      expect(() => HelpContent.fromJson('x'), throwsA(isA<ApiException>()));
    });
    test('the repository reads staff_help.php (GET)', () async {
      final s = helpServer();
      final repo = StaffRepository(ApiClient(config: AppConfig(role: AppRole.staff, origin: 'https://example.test'), store: MemorySessionStore(), client: s.client, timeout: const Duration(seconds: 2)));
      final c = await repo.help();
      expect(c.blocks.length, 7);
      final r = s.requests.last;
      expect([r.method, r.url.path.split('/').last], ['GET', 'staff_help.php']);
    });
    test('native key and title', () {
      expect(NativeKey.help, 'help');
      expect(nativeTitle(NativeKey.help), 'Help');
      expect(iconForModule(NativeKey.help), Icons.help_outline);
    });
  });

  group('Help: screen', () {
    Finder byKey(String k) => find.byKey(Key(k));
    String plain(WidgetTester t, String k) => t.widget<Text>(byKey(k)).textSpan!.toPlainText();

    testWidgets('opens natively from Modules (no web-only sheet) and shows every section', (t) async {
      await pumpApp(t, helpServer());
      await openModule(t, 'help');
      expect(find.text('Available on the web portal only'), findsNothing);
      expect(find.text('Open in web portal'), findsNothing);
      expect(byKey('help-list'), findsOneWidget);
      expect(plain(t, 'help-block-0'), 'Password Change');
      expect(plain(t, 'help-block-1'), startsWith('The user can change the password'));
      expect(plain(t, 'help-block-2'), 'Mobile Support');
      expect(plain(t, 'help-block-3'), 'See the user guide or write to support.');
      expect(plain(t, 'help-block-4'), 'First point');
      expect(find.text('•'), findsOneWidget);
      expect(find.text('1.'), findsOneWidget);
      expect(find.text('2.'), findsOneWidget);
      expect(plain(t, 'help-block-6'), 'Step two');
    });

    testWidgets('no WebView is used and the request is a single GET of staff_help.php', (t) async {
      final s = helpServer();
      await pumpApp(t, s);
      await openModule(t, 'help');
      expect(s.requests.where((r) => r.url.path.endsWith('staff_help.php')).length, 1);
      expect(find.byWidgetPredicate((w) => w.runtimeType.toString().contains('WebView')), findsNothing);
    });

    testWidgets('tapping a link opens it in the browser; mailto works; an unsafe scheme never launches', (t) async {
      final launched = <String>[];
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger.setMockMethodCallHandler(const MethodChannel('plugins.flutter.io/url_launcher'), (call) async {
        if (call.method == 'canLaunch') return true;
        if (call.method == 'launch') {
          launched.add((call.arguments as Map)['url'] as String);
          return true;
        }
        return null;
      });
      addTearDown(() => TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger.setMockMethodCallHandler(const MethodChannel('plugins.flutter.io/url_launcher'), null));
      final s = helpServer(body: helpJson(blocks: [
        {'type': 'paragraph', 'runs': [{'t': 'guide', 'href': 'https://rit.example/guide'}, {'t': ' '}, {'t': 'mail', 'href': 'mailto:it@rit.example'}, {'t': ' '}, {'t': 'evil', 'href': 'javascript:alert(1)'}, {'t': ' '}, {'t': 'plain', 'href': 'http://insecure.example'}]},
      ]));
      await pumpApp(t, s);
      await openModule(t, 'help');
      Future<void> tapRun(String text) async {
        final rt = t.widget<Text>(byKey('help-block-0'));
        final span = rt.textSpan! as TextSpan;
        final run = span.children!.whereType<TextSpan>().firstWhere((x) => x.text == text);
        (run.recognizer! as dynamic).onTap();
        await t.pumpAndSettle();
      }

      await tapRun('guide');
      await tapRun('mail');
      expect(launched, ['https://rit.example/guide', 'mailto:it@rit.example']);
      await tapRun('evil');
      expect(launched.length, 2);
      expect(find.text('This link could not be opened.'), findsOneWidget);
    });

    testWidgets('empty help content -> friendly empty state', (t) async {
      await pumpApp(t, helpServer(body: helpJson(blocks: [])));
      await openModule(t, 'help');
      expect(find.text('No help content yet'), findsOneWidget);
    });

    testWidgets('loading state is shown while the request is pending', (t) async {
      final s = helpServer();
      s.routes['GET staff_help.php'] = (_) async {
        await Future<void>.delayed(const Duration(milliseconds: 400));
        return FakeServer.json(helpJson());
      };
      await pumpApp(t, s);
      await tab(t, 'Modules');
      await reveal(t, byKey('module-help'));
      await t.tap(byKey('module-help'));
      await t.pump();
      await t.pump(const Duration(milliseconds: 100));
      await t.pump(const Duration(milliseconds: 50));
      expect(byKey('loading'), findsOneWidget);
      await t.pumpAndSettle(const Duration(milliseconds: 600));
      expect(byKey('help-list'), findsOneWidget);
    });

    for (final c in [
      (http.Response('{"ok":false}', 404), 'not found'),
      (http.Response('boom', 500), 'server error'),
    ]) {
      testWidgets('error ${c.$1.statusCode}: ${c.$2} message with retry, then the content', (t) async {
        var fail = true;
        final s = helpServer();
        s.routes['GET staff_help.php'] = (_) => fail ? c.$1 : FakeServer.json(helpJson());
        await pumpApp(t, s);
        await openModule(t, 'help');
        expect(find.text('Try again'), findsOneWidget);
        expect(find.textContaining('No internet connection'), findsNothing); // a server answer is not a connectivity problem
        fail = false;
        await t.tap(find.text('Try again'));
        await t.pumpAndSettle();
        expect(byKey('help-block-0'), findsOneWidget);
      });
    }

    testWidgets('error 403: "Access denied" with the permission message (never a connectivity message) and no pointless retry', (t) async {
      final s = helpServer();
      s.routes['GET staff_help.php'] = (_) => FakeServer.json({'ok': false, 'error': {'code': 'forbidden', 'message': 'x'}}, 403);
      await pumpApp(t, s);
      await openModule(t, 'help');
      expect(find.text('Access denied'), findsOneWidget);
      expect(find.text('You do not have permission to view this.'), findsOneWidget);
      expect(find.textContaining('No internet connection'), findsNothing);
      expect(find.text('Try again'), findsNothing);
    });

    testWidgets('malformed answer (no block list) shows an error, not an empty help', (t) async {
      final s = helpServer();
      s.routes['GET staff_help.php'] = (_) => FakeServer.json({'ok': true});
      await pumpApp(t, s);
      await openModule(t, 'help');
      expect(find.text('Try again'), findsOneWidget);
      expect(find.text('No help content yet'), findsNothing);
    });

    testWidgets('network unreachable shows the connectivity message and retry works', (t) async {
      final s = helpServer();
      await pumpApp(t, s);
      s.offline = true;
      await openModule(t, 'help');
      expect(find.textContaining('internet'), findsOneWidget);
      s.offline = false;
      await t.tap(find.text('Try again'));
      await t.pumpAndSettle();
      expect(byKey('help-block-0'), findsOneWidget);
    });

    testWidgets('session expiry (401) sends the user to sign in', (t) async {
      final s = helpServer();
      s.routes['GET staff_help.php'] = (_) => FakeServer.json({'ok': false}, 401);
      await pumpApp(t, s);
      await openModule(t, 'help');
      expect(find.byKey(const Key('login-submit')), findsOneWidget);
    });

    testWidgets('pull-to-refresh reloads and back navigation returns to Modules', (t) async {
      var calls = 0;
      final s = helpServer();
      s.routes['GET staff_help.php'] = (_) {
        calls++;
        return FakeServer.json(helpJson());
      };
      await pumpApp(t, s);
      await openModule(t, 'help');
      final before = calls;
      await t.fling(byKey('help-list'), const Offset(0, 400), 1000);
      await t.pumpAndSettle();
      expect(calls, greaterThan(before));
      await t.pageBack();
      await t.pumpAndSettle();
      expect(byKey('module-help'), findsOneWidget);
    });

    for (final w in [320.0, 360.0, 375.0, 390.0, 414.0]) {
      testWidgets('no overflow at ${w.toInt()} dp with long text and a long link', (t) async {
        final long = 'A very long sentence about how to use the portal on a small phone screen ' * 6;
        final s = helpServer(body: helpJson(blocks: [
          {'type': 'heading', 'runs': [{'t': 'A rather long heading that has to wrap onto several lines on a narrow phone', 'b': true}]},
          {'type': 'paragraph', 'runs': [{'t': long}]},
          {'type': 'paragraph', 'runs': [{'t': 'https://rit.example/${'segment/' * 12}end', 'href': 'https://rit.example/x'}]},
          {'type': 'bullet', 'runs': [{'t': long}]},
          {'type': 'number', 'n': 10, 'runs': [{'t': long}]},
        ]));
        await pumpApp(t, s, size: Size(w, 640));
        await openModule(t, 'help');
        expect(t.takeException(), isNull);
        expect(byKey('help-block-0'), findsOneWidget);
      });
    }
  });
}
