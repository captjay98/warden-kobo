import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import 'handover_parts.dart';

/// "Sun 29 Nov, 8:19 pm" in Lagos time (UTC+1, no daylight saving), whatever zone the phone is set to.
String lagosTime(DateTime at) {
  final t = at.toUtc().add(const Duration(hours: 1));
  const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  const months = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
  ];
  final h = t.hour % 12 == 0 ? 12 : t.hour % 12;
  final m = t.minute.toString().padLeft(2, '0');
  final ampm = t.hour < 12 ? 'am' : 'pm';
  return '${days[t.weekday - 1]} ${t.day} ${months[t.month - 1]}, $h:$m $ampm';
}

/// "1 day 3 h left", "5 h 20 min left" or "Ended".
String timeLeft(Duration d) {
  if (d <= Duration.zero) {
    return 'Ended';
  }
  if (d.inDays >= 1) {
    return '${d.inDays} day${d.inDays == 1 ? '' : 's'} ${d.inHours % 24} h left';
  }
  if (d.inHours >= 1) {
    return '${d.inHours} h ${d.inMinutes % 60} min left';
  }
  return '${d.inMinutes} min left';
}

/// The running dispatch or pickup window of a letting (R-07): when it ends in Lagos time and how long is left. The
/// tenant, and only the tenant, can add 48 hours once while a pickup window runs; the button is gone after.
class WindowCard extends ConsumerStatefulWidget {
  const WindowCard({super.key, required this.lettingRef, required this.view});

  final String lettingRef;
  final LettingView view;

  @override
  ConsumerState<WindowCard> createState() => _WindowCardState();
}

class _WindowCardState extends ConsumerState<WindowCard> {
  bool _busy = false;
  String? _error;

  Future<void> _extend() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(lockRepositoryProvider).extend(widget.lettingRef);
      refreshLetting(ref, widget.lettingRef);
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
    final window = widget.view.window;
    final ends = window?.endsAt;
    if (window == null || ends == null) {
      return const SizedBox.shrink();
    }
    final me = ref.watch(meProvider).value;
    final isTenant = me != null && me.id == widget.view.tenantUserId;
    final left = ends.difference(ref.read(nowProvider)());

    return TubaliCard(
      key: const Key('window-card'),
      children: gap10([
        Row(
          children: [
            Expanded(
              child: Text(
                window.isPickup ? 'Pickup window' : 'Dispatch window',
                style: Theme.of(context).textTheme.titleSmall,
              ),
            ),
            if (window.extended)
              const HChip('Extended once', tone: HChipTone.brass),
          ],
        ),
        if ((window.labelEn ?? '').isNotEmpty)
          Text(
            window.labelEn!,
            key: const Key('window-label'),
            style: Theme.of(context).textTheme.bodyMedium,
          )
        else
          HKv('Ends', '${lagosTime(ends)} (Lagos time)'),
        HKv('Time left', timeLeft(left)),
        if (window.canExtend && !window.extended && isTenant)
          FilledButton(
            key: const Key('window-extend'),
            onPressed: _busy ? null : _extend,
            child: Text(_busy ? 'Adding time…' : 'Extend by 48 hours'),
          ),
        if (_error != null)
          Text(
            _error!,
            style: Theme.of(
              context,
            ).textTheme.bodySmall?.copyWith(color: context.tubali.stopInk),
          ),
      ]),
    );
  }
}
