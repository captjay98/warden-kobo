import 'dart:async';

import 'package:flutter/services.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 11 — Shareable Guest Invite (`/l/{token}`, MG-R3.6/R8.3/R12.1).
///
/// The screen the inviter shares from: the `/l/{token}` link and a one-tap message to send on
/// WhatsApp. The guest opens the `/l/{token}` preview (the M3.1 web surface) and reviews the hold
/// before claiming with their own phone — no payment ever happens on this screen.
class ShareableInviteScreen extends StatefulWidget {
  const ShareableInviteScreen({super.key, required this.token, this.share});

  final String token;
  final InviteShare? share;

  @override
  State<ShareableInviteScreen> createState() => _ShareableInviteScreenState();
}

class _ShareableInviteScreenState extends State<ShareableInviteScreen> {
  String? _copied;

  void _copy(String text, String confirmation) {
    // The confirmation is shown inline first; the clipboard write is best-effort and never blocks
    // the UI (the platform channel is unavailable on a headless test runner).
    setState(() => _copied = confirmation);
    unawaited(_writeClipboard(text));
  }

  Future<void> _writeClipboard(String text) async {
    try {
      await Clipboard.setData(ClipboardData(text: text));
    } catch (_) {
      // Clipboard can be unavailable on a headless test runner; the confirmation still shows.
    }
  }

  @override
  Widget build(BuildContext context) {
    final share = widget.share;
    final link = share?.url.isNotEmpty == true
        ? share!.url
        : '/l/${widget.token}';
    final message = share?.message.isNotEmpty == true
        ? share!.message
        : 'Complete a quick MaiGida check so I can lock this flat safely: $link';

    return TubaliFormScaffold(
      kicker: 'MaiGida Invite',
      subtitle: 'Opened from WhatsApp',
      body: [
        TubaliCard(
          children: [
            Text(
              share?.title?.isNotEmpty == true
                  ? share!.title!
                  : 'A MaiGida-protected flat',
              style: AppTextStyles.heading,
            ),
            if (share?.factLine?.isNotEmpty == true) ...[
              const SizedBox(height: TubaliTokens.s1),
              Text(share!.factLine!, style: AppTextStyles.caption),
            ],
            if (share?.amountDisplay?.isNotEmpty == true) ...[
              const SizedBox(height: TubaliTokens.s3),
              Row(
                children: [
                  const Expanded(
                    child: Text('All-in, Year 1', style: AppTextStyles.caption),
                  ),
                  Text(share!.amountDisplay!, style: AppTextStyles.monoAmount),
                ],
              ),
            ],
            const SizedBox(height: TubaliTokens.s3),
            Text('Invite link', style: AppTextStyles.caption),
            const SizedBox(height: TubaliTokens.s1),
            Text(
              link,
              key: const Key('invite.link'),
              style: AppTextStyles.monoCode.copyWith(
                fontSize: 16,
                letterSpacing: 1,
              ),
            ),
          ],
        ),
        const SizedBox(height: TubaliTokens.s3),
        const TubaliRuleStrip(
          key: Key('invite.protected'),
          title: 'Protected until you test the keys',
          detail:
              'No payment happens on this screen — the hold is only placed when the guest pays.',
        ),
        if (_copied != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('invite.copied'),
            title: _copied!,
            detail: 'The guest opens the /l/{token} preview before claiming.',
            tone: TubaliRuleTone.brass,
          ),
        ],
      ],
      dock: TubaliThumbDock(
        primaryKey: const Key('invite.copyMessage'),
        primaryLabel: 'Copy the WhatsApp message',
        onPrimaryPressed: () =>
            _copy(message, 'Invite message copied — paste it in WhatsApp.'),
        secondaryKey: const Key('invite.copyLink'),
        secondaryLabel: 'Copy just the link',
        onSecondaryPressed: () => _copy(link, 'Invite link copied.'),
      ),
    );
  }
}
