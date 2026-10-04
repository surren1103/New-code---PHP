import 'package:flutter/material.dart';

import '../core/errors.dart';
import '../state/controllers.dart';
import 'theme.dart';

class CenteredMessage extends StatelessWidget {
  const CenteredMessage({super.key, required this.icon, required this.title, this.body, this.actionLabel, this.onAction});
  final IconData icon;
  final String title;
  final String? body;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, c) => SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: c.maxHeight),
          child: Padding(
            padding: const EdgeInsets.all(28),
            child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
              Icon(icon, size: 52, color: RitColors.navy700),
              const SizedBox(height: 14),
              Text(title, textAlign: TextAlign.center, style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
              if (body != null) ...[const SizedBox(height: 8), Text(body!, textAlign: TextAlign.center, style: const TextStyle(color: RitColors.muted))],
              if (onAction != null) ...[const SizedBox(height: 18), OutlinedButton(onPressed: onAction, child: Text(actionLabel ?? 'Try again'))],
            ]),
          ),
        ),
      ),
    );
  }
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, required this.onRetry});
  final ApiException? error;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) {
    final forbidden = error?.kind == ApiErrorKind.forbidden;
    return CenteredMessage(
      icon: forbidden ? Icons.lock_outline : (error?.kind == ApiErrorKind.network ? Icons.wifi_off : Icons.error_outline),
      title: forbidden ? 'Access denied' : 'Something went wrong',
      body: error?.userMessage ?? 'Please try again.',
      onAction: forbidden ? null : onRetry,
    );
  }
}

/// Standard loading / error / empty / data wrapper with pull-to-refresh.
class StateView<T> extends StatelessWidget {
  const StateView({super.key, required this.controller, required this.emptyTitle, required this.emptyBody, required this.builder, this.emptyIcon = Icons.inbox_outlined});
  final ListController<T> controller;
  final String emptyTitle;
  final String emptyBody;
  final IconData emptyIcon;
  final Widget Function(BuildContext, List<T>) builder;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: controller,
      builder: (context, _) {
        switch (controller.status) {
          case LoadStatus.idle:
          case LoadStatus.loading:
            return const Center(child: CircularProgressIndicator(key: Key('loading')));
          case LoadStatus.error:
            return RefreshIndicator(onRefresh: controller.load, child: ErrorView(error: controller.error, onRetry: controller.load));
          case LoadStatus.empty:
            return RefreshIndicator(onRefresh: controller.load, child: CenteredMessage(icon: emptyIcon, title: emptyTitle, body: emptyBody));
          case LoadStatus.loaded:
            return RefreshIndicator(onRefresh: controller.load, child: builder(context, controller.items));
        }
      },
    );
  }
}
