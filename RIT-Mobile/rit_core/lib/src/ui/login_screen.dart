import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_info.dart';
import '../core/config.dart';
import '../state/controllers.dart';
import 'theme.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});
  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _id = TextEditingController();
  final _secret = TextEditingController();
  bool _show = false;

  @override
  void dispose() {
    _id.dispose();
    _secret.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    await context.read<AuthController>().signIn(_id.text, _secret.text);
  }

  @override
  Widget build(BuildContext context) {
    final cfg = context.read<AppConfig>();
    final auth = context.watch<AuthController>();
    final staff = cfg.role == AppRole.staff;
    final message = auth.error ?? auth.notice;
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: AutofillGroup(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Image.asset('assets/logo.png', package: 'rit_core', height: 48, semanticLabel: 'RIT logo'),
                  const SizedBox(height: 28),
                  Text(cfg.appName, style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w700, color: RitColors.navy900)),
                  const SizedBox(height: 4),
                  Text(staff ? 'Sign in with your Staff ID and PIN.' : 'Sign in with your administrator account.', style: const TextStyle(color: RitColors.muted)),
                  const SizedBox(height: 22),
                  if (message != null)
                    Container(
                      key: const Key('login-message'),
                      margin: const EdgeInsets.only(bottom: 16),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(color: RitColors.dangerBg, borderRadius: BorderRadius.circular(12)),
                      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        const Icon(Icons.error_outline, color: RitColors.danger, size: 20),
                        const SizedBox(width: 10),
                        Expanded(child: Text(message, style: const TextStyle(color: Color(0xFF6F1612)))),
                      ]),
                    ),
                  TextField(
                    key: const Key('login-id'),
                    controller: _id,
                    enabled: !auth.busy,
                    keyboardType: staff ? TextInputType.number : TextInputType.text,
                    textInputAction: TextInputAction.next,
                    autofillHints: const [AutofillHints.username],
                    autocorrect: false,
                    decoration: InputDecoration(labelText: staff ? 'Staff ID' : 'Username', prefixIcon: const Icon(Icons.person_outline)),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    key: const Key('login-secret'),
                    controller: _secret,
                    enabled: !auth.busy,
                    obscureText: !_show,
                    enableSuggestions: false,
                    autocorrect: false,
                    textInputAction: TextInputAction.done,
                    autofillHints: const [AutofillHints.password],
                    onSubmitted: (_) => _submit(),
                    decoration: InputDecoration(
                      labelText: staff ? 'PIN' : 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(
                        tooltip: _show ? 'Hide' : 'Show',
                        icon: Icon(_show ? Icons.visibility_off_outlined : Icons.visibility_outlined),
                        onPressed: () => setState(() => _show = !_show),
                      ),
                    ),
                  ),
                  const SizedBox(height: 22),
                  FilledButton(
                    key: const Key('login-submit'),
                    onPressed: auth.busy ? null : _submit,
                    child: auth.busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white)) : const Text('Sign in'),
                  ),
                  const SizedBox(height: 22),
                  Center(child: Text(() { final i = context.watch<AppInfoHolder>().value; return i.isKnown ? '${cfg.appName} v${i.display}' : cfg.appName; }(), style: const TextStyle(color: RitColors.muted, fontSize: 12))),
                ]),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
