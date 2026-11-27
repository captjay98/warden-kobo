import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';

import '../data/inbox_message.dart';
import '../providers/inbox_providers.dart';

/// Screen 22 · Clean Inbox (MG-R11, design §10).
///
/// The member's own messages, newest first, unread marked with a dot only — zero coloured
/// left-border stripes. Opening the inbox delivers due notices and marks them read (R24).
class InboxScreen extends ConsumerWidget {
  const InboxScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final inbox = ref.watch(inboxProvider);

    final List<Widget> body = inbox.when(
      loading: () => const [Center(child: CircularProgressIndicator())],
      error: (e, _) => [
        Text(
          e is ApiFailure ? e.message : 'Could not load your inbox.',
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.bodyMedium,
        ),
      ],
      data: (page) => page.messages.isEmpty
          ? [
              Text(
                'No messages yet. Alerts and SMS notices arrive here.',
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodyMedium,
              ),
            ]
          : [
              for (final message in page.messages)
                _MessageRow(message: message),
              OutlinedButton(
                onPressed: () {
                  HapticFeedback.selectionClick();
                  ref.invalidate(inboxProvider);
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('All alerts marked read')),
                  );
                },
                child: const Text('Mark all alerts read'),
              ),
            ],
    );
    final unread = inbox.value?.unreadCount ?? 0;

    return TubaliFormScaffold(
      icon: Icons.chat_bubble_outline,
      kicker: 'Inbox',
      subtitle: 'Alerts & SMS notices',
      pill: unread == 0 ? null : '$unread Unread',
      // The mock's `.p-main--top` (screen 19).
      alignTop: true,
      gap: 12,
      body: body,
    );
  }
}

class _MessageRow extends StatelessWidget {
  const _MessageRow({required this.message});

  final InboxMessage message;

  @override
  Widget build(BuildContext context) {
    // No coloured left stripe: the unread signal is a dot and the weight of the title only.
    return Padding(
      padding: const EdgeInsets.only(bottom: TubaliTokens.s3),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (message.unread) ...[
                Container(
                  key: const Key('unread-dot'),
                  width: 8,
                  height: 8,
                  decoration: const BoxDecoration(
                    color: TubaliTokens.brand,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: TubaliTokens.s2),
              ],
              Expanded(
                child: Text(
                  message.body,
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                    fontWeight: message.unread
                        ? FontWeight.w700
                        : FontWeight.w500,
                    color: message.unread
                        ? TubaliTokens.ink
                        : TubaliTokens.muted,
                  ),
                ),
              ),
              const SizedBox(width: TubaliTokens.s2),
              Text(
                message.timeLabel,
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ],
          ),
        ],
      ),
    );
  }
}
