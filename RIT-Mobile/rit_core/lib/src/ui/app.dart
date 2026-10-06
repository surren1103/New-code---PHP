import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../core/app_info.dart';
import '../core/config.dart';
import '../data/api_client.dart';
import '../data/session_store.dart';
import '../models/modules_models.dart';
import '../state/controllers.dart';
import '../state/scope.dart';
import 'announcements_screen.dart';
import 'common.dart';
import 'home_screen.dart';
import 'login_screen.dart';
import 'modules_screen.dart';
import 'theme.dart';

/// Root widget shared by RIT Staff and RIT Admin. Dependencies can be injected for tests.
class RitApp extends StatefulWidget {
  const RitApp({super.key, required this.config, this.client, this.store, this.appInfo});
  final AppConfig config;
  final ApiClient? client;
  final SessionStore? store;

  /// Overrides how the installed version is read (tests). Default: the platform package metadata (pubspec.yaml `version:`).
  final Future<AppInfo>? appInfo;
  @override
  State<RitApp> createState() => _RitAppState();
}

class _RitAppState extends State<RitApp> {
  late final ApiClient api = widget.client ?? ApiClient(config: widget.config, store: widget.store ?? SecureSessionStore(widget.config.role.name));
  late final AuthController auth = AuthController(api);
  late final AppInfoHolder info = AppInfoHolder(widget.appInfo);
  final ScopeHolder holder = ScopeHolder();
  final GlobalKey<NavigatorState> _nav = GlobalKey<NavigatorState>();
  AuthStatus? _last;

  @override
  void initState() {
    super.initState();
    auth.addListener(_syncScope);
    info.addListener(_syncInfo);
    auth.restore();
  }

  void _syncInfo() => api.appVersion = info.value.version;

  // One fresh set of controllers per signed-in session; everything is dropped on sign-out.
  void _syncScope() {
    if (auth.status == _last) return;
    _last = auth.status;
    if (auth.status == AuthStatus.signedIn) {
      holder.open(AppScope(config: widget.config, api: api));
    } else if (auth.status == AuthStatus.signedOut) {
      holder.close();
      // Leave any module screen that is open (e.g. after the session expired) so the sign-in screen is what the user sees.
      WidgetsBinding.instance.addPostFrameCallback((_) => _nav.currentState?.popUntil((r) => r.isFirst));
    }
  }

  @override
  void dispose() {
    auth.removeListener(_syncScope);
    info.removeListener(_syncInfo);
    info.dispose();
    holder.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        Provider<AppConfig>.value(value: widget.config),
        Provider<ApiClient>.value(value: api),
        ChangeNotifierProvider<AuthController>.value(value: auth),
        ChangeNotifierProvider<AppInfoHolder>.value(value: info),
        ChangeNotifierProvider<ScopeHolder>.value(value: holder),
      ],
      child: MaterialApp(
        title: widget.config.appName,
        debugShowCheckedModeBanner: false,
        theme: buildTheme(),
        navigatorKey: _nav,
        home: const _Gate(),
      ),
    );
  }
}

class _Gate extends StatelessWidget {
  const _Gate();
  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthController>();
    context.watch<ScopeHolder>();
    switch (auth.status) {
      case AuthStatus.unknown:
        return const Scaffold(body: Center(child: CircularProgressIndicator(key: Key('boot'))));
      case AuthStatus.signedOut:
        return const LoginScreen();
      case AuthStatus.signedIn:
        return const HomeShell();
    }
  }
}

class _Tab {
  const _Tab(this.label, this.icon, this.page);
  final String label;
  final IconData icon;
  final Widget page;
}

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});
  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final s = scopeOf(context);
    // Tabs: Home, Modules, Announcements (only if the account may read them), Account.
    return ListenableBuilder(
      listenable: s.modules,
      builder: (context, _) {
        final cat = s.modules.value;
        final showAnnouncements = cat?.has(NativeKey.announcements) ?? false;
        final tabs = <_Tab>[
          _Tab('Home', Icons.home_outlined, HomeScreen(onOpenTab: (t) => setState(() => _index = _clamp(t, showAnnouncements)))),
          const _Tab('Modules', Icons.apps_outlined, ModulesScreen()),
          if (showAnnouncements) _Tab('Announcements', Icons.campaign_outlined, AnnouncementsScreen(controller: s.announcements)),
          const _Tab('Account', Icons.person_outline, AccountScreen()),
        ];
        if (_index >= tabs.length) _index = 0;
        return PopScope(
          // Android back: from any other tab go to Home; only then leave the app.
          canPop: _index == 0,
          onPopInvokedWithResult: (didPop, _) {
            if (!didPop) setState(() => _index = 0);
          },
          child: Scaffold(
            appBar: AppBar(title: Text(_index == 0 ? context.read<AppConfig>().appName : tabs[_index].label)),
            body: IndexedStack(index: _index, children: [for (final t in tabs) t.page]),
            bottomNavigationBar: NavigationBar(
              selectedIndex: _index,
              onDestinationSelected: (i) => setState(() => _index = i),
              destinations: [for (final t in tabs) NavigationDestination(icon: Icon(t.icon), label: t.label)],
            ),
          ),
        );
      },
    );
  }

  int _clamp(int tab, bool showAnnouncements) => tab == 2 && !showAnnouncements ? 1 : tab;
}

String _versionLine(AppConfig cfg, AppInfo info) => info.isKnown ? '${cfg.appName} v${info.display}' : cfg.appName;

/// Account: who is signed in, shortcut to the profile, app version, sign out.
class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthController>();
    final s = auth.session!;
    final cfg = context.read<AppConfig>();
    final scope = scopeOf(context);
    return ListView(padding: const EdgeInsets.all(16), children: [
      Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Row(children: [
            const CircleAvatar(radius: 28, backgroundColor: RitColors.navy100, child: Icon(Icons.person, color: RitColors.navy800, size: 30)),
            const SizedBox(width: 16),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(s.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                const SizedBox(height: 2),
                Text(s.role == 'staff' ? 'Staff ID ${s.staffId ?? ''}' : '${s.isGlobal ? 'Global administrator' : 'Administrator'} · ${s.username ?? ''}', style: const TextStyle(color: RitColors.muted)),
              ]),
            ),
          ]),
        ),
      ),
      ListenableBuilder(
        listenable: scope.modules,
        builder: (context, _) {
          final has = scope.modules.value?.has(NativeKey.profile) ?? false;
          if (!has) return const SizedBox.shrink();
          return Padding(padding: const EdgeInsets.only(top: 12), child: Card(child: ListTile(key: const Key('open-profile'), leading: const Icon(Icons.badge_outlined), title: const Text('My profile'), trailing: const Icon(Icons.chevron_right), onTap: () => openNativeModule(context, NativeKey.profile))));
        },
      ),
      const SizedBox(height: 12),
      Card(child: ListTile(key: const Key('about-version'), leading: const Icon(Icons.info_outline), title: Text(_versionLine(cfg, context.watch<AppInfoHolder>().value)), subtitle: Text(cfg.isProduction ? 'Connected to RIT HRMS' : 'Test server: ${cfg.origin}'))),
      const SizedBox(height: 16),
      FilledButton.icon(
        key: const Key('logout'),
        style: FilledButton.styleFrom(backgroundColor: RitColors.danger),
        onPressed: auth.busy
            ? null
            : () async {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (c) => AlertDialog(
                    title: const Text('Sign out?'),
                    content: const Text('You will need to sign in again.'),
                    actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Cancel')), TextButton(key: const Key('logout-confirm'), onPressed: () => Navigator.pop(c, true), child: const Text('Sign out'))],
                  ),
                );
                if (ok == true && context.mounted) {
                  await context.read<AuthController>().signOut();
                  SystemChannels.textInput.invokeMethod('TextInput.hide');
                }
              },
        icon: const Icon(Icons.logout),
        label: const Text('Sign out'),
      ),
    ]);
  }
}
