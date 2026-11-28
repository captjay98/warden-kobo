import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:maigida_mobile/features/handover/presentation/window_card.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';

import '../providers/lock_providers.dart';
import '../data/letting_view.dart';

/// Phone 12 · Landlord Marks Keys Ready (MG-R7.1, MG-R11, design §10).
///
/// The landlord confirms the flat and keys are ready for handover with `POST /lettings/{ref}/
/// flat-ready` (`funded` -> `dispatched`). The money stays in the hold until the tenant tests the keys.
class KeysReadyScreen extends ConsumerStatefulWidget {
  const KeysReadyScreen({super.key, required this.ref});

  final String ref;

  @override
  ConsumerState<KeysReadyScreen> createState() => _KeysReadyScreenState();
}

class _KeysReadyScreenState extends ConsumerState<KeysReadyScreen> {
  bool _busy = false;
  bool _done = false;
  String? _error;

  Future<void> _markReady() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(lockRepositoryProvider).markFlatReady(widget.ref);
      if (!mounted) {
        return;
      }
      HapticFeedback.mediumImpact();
      refreshLetting(ref, widget.ref);
      setState(() => _done = true);
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final letting = ref.watch(lettingProvider(widget.ref));
    final view = letting.value;
    final alreadyReady =
        _done || (view?.isDispatched ?? false) || (view?.isArrived ?? false);

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.key_outlined,
              title: 'Keys Ready',
              subtitle: view == null
                  ? 'Loading…'
                  : '${view.totalHoldDisplay} funded in hold',
              pill: 'Landlord',
            ),
            Expanded(
              child: letting.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => hLoadFailure(context, e),
                data: (data) => TubaliMain(
                  gap: 12,
                  children: [
                    if (_error != null)
                      HErrorCard(
                        title: 'Could not mark the keys ready',
                        detail: _error!,
                      ),
                    WindowCard(lettingRef: widget.ref, view: data),
                    _Terms(view: data, alreadyReady: alreadyReady),
                  ],
                ),
              ),
            ),
            if (view != null)
              HDock(
                children: [
                  FilledButton(
                    key: const Key('mark-keys-ready'),
                    onPressed: (alreadyReady || _busy) ? null : _markReady,
                    child: Text(
                      alreadyReady
                          ? 'Keys already marked ready'
                          : 'Mark keys ready for inspection',
                    ),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}

class _Terms extends StatelessWidget {
  const _Terms({required this.view, required this.alreadyReady});

  final LettingView view;
  final bool alreadyReady;

  @override
  Widget build(BuildContext context) {
    return TubaliCard(
      children: gap10([
        Text(
          'Confirm keys are ready for inspection',
          // The mock's heading inherits the 1.4 body line height (26.6 px lines at 19 px).
          style: context.type.heading.copyWith(fontSize: 19, height: 1.4),
        ),
        HKv('Tenant', view.tenantName ?? 'Your tenant'),
        HKv('Flat', view.flatTitle),
        HRuleStrip(
          dot: alreadyReady ? context.tubali.ok : context.tubali.brassDot,
          title: alreadyReady
              ? 'Keys marked ready'
              : "Issues tenant's single-use handover codes",
          detail: alreadyReady
              ? 'Your tenant is told the flat is ready. The ${view.totalHoldDisplay} stays in the hold until the tenant tests the keys.'
              : 'The tenant tests the keys and releases within the pickup window.',
        ),
      ]),
    );
  }
}
