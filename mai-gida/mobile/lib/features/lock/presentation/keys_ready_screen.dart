import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import '../providers/lock_providers.dart';

/// Screen 15 · Landlord Marks Flat & Keys Ready (MG-R7.1, MG-R11, design §10).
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
      ref.invalidate(lettingProvider(widget.ref));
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
            const SizedBox(
              height: 12,
              child: CustomPaint(
                size: Size(double.infinity, 12),
                painter: ZankwayeCrownPainter(),
              ),
            ),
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
                error: (e, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(TubaliTokens.s6),
                    child: Text(
                      e is ApiFailure
                          ? e.message
                          : 'Could not load this letting.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                ),
                data: (data) => ListView(
                  padding: const EdgeInsets.fromLTRB(
                    TubaliTokens.s4,
                    0,
                    TubaliTokens.s4,
                    TubaliTokens.s4,
                  ),
                  children: [
                    if (_error != null) ...[
                      _Rule(
                        color: TubaliTokens.stop,
                        heading: 'Could not mark the keys ready',
                        body: _error!,
                      ),
                      const SizedBox(height: TubaliTokens.s3),
                    ],
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(TubaliTokens.s4),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const SizedBox(
                              height: 14,
                              child: CustomPaint(
                                size: Size(double.infinity, 14),
                                painter: HausaLatticePainter(),
                              ),
                            ),
                            const SizedBox(height: TubaliTokens.s3),
                            Text(
                              'Confirm keys are ready for inspection',
                              style: Theme.of(context).textTheme.headlineSmall,
                            ),
                            const SizedBox(height: TubaliTokens.s3),
                            _Kv(label: 'Flat', value: data.propertyLabel),
                            _Kv(label: 'Held', value: data.totalHoldDisplay),
                            _Kv(label: 'Tenancy', value: data.tenancyLabel),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: TubaliTokens.s3),
                    _Rule(
                      color: alreadyReady
                          ? TubaliTokens.ok
                          : TubaliTokens.brass,
                      heading: alreadyReady
                          ? 'Keys marked ready'
                          : 'What happens when you confirm',
                      body: alreadyReady
                          ? 'Your tenant is told the flat is ready. The ${data.totalHoldDisplay} '
                                'stays in the hold until the tenant tests the keys.'
                          : 'The tenant is told the flat is ready. The ${data.totalHoldDisplay} '
                                'stays in the hold — nobody is paid until the tenant tests the keys.',
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: view == null
          ? null
          : TubaliThumbDock(
              primaryLabel: alreadyReady
                  ? 'Keys already marked ready'
                  : 'Mark keys ready for inspection',
              onPrimaryPressed: (alreadyReady || _busy) ? null : _markReady,
              helperText:
                  'The hold only releases when the tenant accepts the keys.',
            ),
    );
  }
}

class _Rule extends StatelessWidget {
  const _Rule({required this.color, required this.heading, required this.body});

  final Color color;
  final String heading;
  final String body;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(TubaliTokens.s3),
      decoration: BoxDecoration(
        color: TubaliTokens.paper,
        borderRadius: BorderRadius.circular(TubaliTokens.rMd),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 4),
            width: 10,
            height: 10,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: TubaliTokens.s3),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(heading, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: TubaliTokens.s1),
                Text(body, style: Theme.of(context).textTheme.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Kv extends StatelessWidget {
  const _Kv({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final style = Theme.of(context).textTheme.bodyMedium;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: TubaliTokens.s1),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 92,
            child: Text(
              label,
              style: style?.copyWith(color: TubaliTokens.muted),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: style?.copyWith(fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }
}
