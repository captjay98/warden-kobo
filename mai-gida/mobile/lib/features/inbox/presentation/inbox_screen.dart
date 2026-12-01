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
              // The mock's `.inbox-list`: one paper card, rows split by hairlines.
              Container(
                decoration: BoxDecoration(
                  color: context.tubali.paper,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: context.tubali.hair),
                ),
                clipBehavior: Clip.antiAlias,
                child: Column(
                  children: [
                    for (var i = 0; i < page.messages.length; i++)
                      _MessageRow(
                        message: page.messages[i],
                        last: i == page.messages.length - 1,
                      ),
                  ],
                ),
              ),
            ],
    );
    final unread = inbox.value?.unreadCount ?? 0;
    final hasMessages = (inbox.value?.messages.isNotEmpty ?? false);

    return TubaliFormScaffold(
      icon: Icons.chat_bubble_outline,
      kicker: 'Inbox',
      subtitle: 'Alerts & SMS notices',
      pill: unread == 0 ? null : '$unread Unread',
      // The mock's `.p-main--top` (screen 19).
      alignTop: true,
      gap: 12,
      body: body,
      footer: hasMessages
          ? OutlinedButton(
              onPressed: () {
                HapticFeedback.selectionClick();
                ref.invalidate(inboxProvider);
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('All alerts marked read')),
                );
              },
              child: const Text('Mark all alerts read'),
            )
          : null,
    );
  }
}

class _MessageRow extends StatelessWidget {
  const _MessageRow({required this.message, required this.last});

  final InboxMessage message;
  final bool last;

  @override
  Widget build(BuildContext context) {
    // The mock's `.inbox-row`. No coloured left stripe: unread is a dot and a bold title only.
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        border: last
            ? null
            : Border(bottom: BorderSide(color: context.tubali.hair)),
      ),
      child: Column(
        spacing: 4,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              if (message.unread) ...[
                Container(
                  key: const Key('unread-dot'),
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: context.tubali.brandInk,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 8),
              ],
              if (message.isArrivalAsk) ...[
                Icon(
                  Icons.key_outlined,
                  key: const Key('arrival-ask-icon'),
                  size: 16,
                  color: context.tubali.brandInk,
                ),
                const SizedBox(width: 6),
              ],
              Expanded(
                child: Text(
                  message.title,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: message.unread
                        ? FontWeight.w700
                        : FontWeight.w600,
                    color: message.unread
                        ? context.tubali.ink
                        : context.tubali.muted,
                    height: 1.4,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                message.timeLabel,
                style: TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontSize: 11,
                  color: context.tubali.muted,
                ),
              ),
            ],
          ),
          Text(
            message.body,
            style: TextStyle(
              fontSize: 13,
              color: context.tubali.muted,
              height: 1.4,
            ),
          ),
        ],
      ),
    );
  }
}
