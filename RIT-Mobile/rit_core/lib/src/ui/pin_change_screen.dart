import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../state/controllers.dart';
import 'common.dart';
import 'theme.dart';

/// Native "Change PIN" (web page: Pin Change). The server applies the same rules as the web portal; after a successful change the
/// user is signed out and signs in again with the new PIN (as the web portal does).
class PinChangeScreen extends StatefulWidget {
  const PinChangeScreen({super.key});
  @override
  State<PinChangeScreen> createState() => _PinChangeScreenState();
}

class _PinChangeScreenState extends State<PinChangeScreen> {
  final _old = TextEditingController();
  final _new = TextEditingController();
  final _confirm = TextEditingController();
  PinChangeController? _c;
  bool _show = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _c ??= PinChangeController(scopeOf(context).staffRepo);
  }

  @override
  void dispose() {
    _old.dispose();
    _new.dispose();
    _confirm.dispose();
    _c?.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final c = _c!;
    if (c.busy) return;
    FocusScope.of(context).unfocus();
    final ok = await c.submit(_old.text, _new.text, _confirm.text);
    // PIN values do not stay in the form once a request reached the server.
    if (ok) {
      _old.clear();
      _new.clear();
      _confirm.clear();
    } else if (c.fieldErrors.containsKey('old_pin') && !c.fieldErrors.containsKey('new_pin')) {
      _old.clear();
    }
  }

  Widget _pinField({required Key key, required String label, required TextEditingController ctl, required String errorKey, TextInputAction action = TextInputAction.next}) {
    return TextFormField(
      key: key,
      controller: ctl,
      enabled: !_c!.busy,
      obscureText: !_show,
      keyboardType: TextInputType.number,
      textInputAction: action,
      maxLength: 4,
      enableSuggestions: false,
      autocorrect: false,
      inputFormatters: [FilteringTextInputFormatter.digitsOnly],
      onFieldSubmitted: action == TextInputAction.done ? (_) => _submit() : null,
      decoration: InputDecoration(labelText: label, counterText: '', prefixIcon: const Icon(Icons.pin_outlined), errorText: _c!.fieldErrors[errorKey]),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ModulePage(
      title: 'Change PIN',
      body: ListenableBuilder(
        listenable: _c!,
        builder: (context, _) {
          final c = _c!;
          if (c.status == SubmitStatus.success) return _Success(message: c.message ?? 'PIN changed.');
          return ListView(keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag, padding: const EdgeInsets.all(16), children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  const Text('Use a 4-digit PIN. After it is changed you will be asked to sign in again with the new PIN.', style: TextStyle(color: RitColors.muted)),
                  const SizedBox(height: 14),
                  _pinField(key: const Key('pin-old'), label: 'Current PIN', ctl: _old, errorKey: 'old_pin'),
                  const SizedBox(height: 8),
                  _pinField(key: const Key('pin-new'), label: 'New PIN', ctl: _new, errorKey: 'new_pin'),
                  const SizedBox(height: 8),
                  _pinField(key: const Key('pin-confirm'), label: 'Confirm new PIN', ctl: _confirm, errorKey: 'confirm_pin', action: TextInputAction.done),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: TextButton.icon(
                      key: const Key('pin-toggle'),
                      onPressed: () => setState(() => _show = !_show),
                      icon: Icon(_show ? Icons.visibility_off_outlined : Icons.visibility_outlined, size: 18),
                      label: Text(_show ? 'Hide PIN' : 'Show PIN'),
                    ),
                  ),
                  if (c.message != null && c.status == SubmitStatus.error && c.fieldErrors.isEmpty)
                    Padding(padding: const EdgeInsets.only(bottom: 8), child: Text(c.message!, key: const Key('pin-message'), style: const TextStyle(color: RitColors.danger))),
                  if (c.error != null)
                    Padding(padding: const EdgeInsets.only(bottom: 8), child: Text(c.error!.userMessage, key: const Key('pin-error'), style: const TextStyle(color: RitColors.danger))),
                  FilledButton(
                    key: const Key('pin-submit'),
                    onPressed: c.busy ? null : _submit,
                    child: c.busy ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2.4, key: Key('pin-loading'))) : const Text('Change PIN'),
                  ),
                ]),
              ),
            ),
          ]);
        },
      ),
    );
  }
}

class _Success extends StatelessWidget {
  const _Success({required this.message});
  final String message;
  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.check_circle_outline, size: 64, color: RitColors.navy700),
            const SizedBox(height: 12),
            Text(message, key: const Key('pin-success'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
            const SizedBox(height: 20),
            FilledButton(
              key: const Key('pin-signin-again'),
              onPressed: () async {
                final nav = Navigator.of(context);
                await context.read<AuthController>().signOut();
                nav.popUntil((r) => r.isFirst);
              },
              child: const Text('Sign in again'),
            ),
          ]),
        ),
      );
}
