import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 08 — the shareable invite as the guest sees it (`/l/{token}`, MG-R3.6/R8.3/R12.1), mock `s08`.
///
/// The picture, the flat and the amount come from the invite the app was given (an imported paste or
/// a listing). The mock also names the verifying landlord and the meter; no API returns those for an
/// invite, so they are not shown. No payment ever happens on this screen. The two small copy buttons
/// under the caption are not in the mock: they show only to a signed-in member (who made the invite and
/// needs them to send it), never to a guest.
class ShareableInviteScreen extends ConsumerStatefulWidget {
  const ShareableInviteScreen({super.key, required this.token, this.share});

  final String token;
  final InviteShare? share;

  @override
  ConsumerState<ShareableInviteScreen> createState() =>
      _ShareableInviteScreenState();
}

class _ShareableInviteScreenState extends ConsumerState<ShareableInviteScreen> {
  String? _copied;

  void _copy(String text, String confirmation) {
    // The confirmation shows first; the clipboard write is best-effort and never blocks the UI
    // (the platform channel is unavailable on a headless test runner).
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
    final verified = share?.verified;
    // The mock's headline names who verified the flat; without a verified landlord it is the listing's own title.
    final title = verified != null
        ? '${verified.landlordName} verified this house'
        : share?.title?.isNotEmpty == true
        ? share!.title!
        : 'A MaiGida-protected flat';
    final location = share?.location?.isNotEmpty == true
        ? share!.location!
        : null;
    final flat = share?.flat?.isNotEmpty == true
        ? share!.flat!
        : share?.title?.isNotEmpty == true
        ? share!.title!
        : 'A MaiGida-protected flat';
    final tag = location == null ? null : '$flat · $location';

    return TubaliFormScaffold(
      kicker: 'MaiGida Invite',
      subtitle: 'Opened from WhatsApp',
      icon: Icons.link,
      body: [
        Card(
          clipBehavior: Clip.antiAlias,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              InvitePropArt(tag: tag),
              SizedBox(
                height: 10,
                child: CustomPaint(
                  size: Size.infinite,
                  painter: TubaliBandLatticePainter(context.tubali),
                ),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 14,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: gap10([
                    Text(
                      title,
                      key: const Key('invite.title'),
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: context.type.heading.copyWith(fontSize: 19),
                    ),
                    if (share?.amountDisplay?.isNotEmpty == true)
                      MockKv(
                        left: Text(
                          share!.amountLabel,
                          style: context.mockKvStyle,
                        ),
                        right: Text(
                          share.amountDisplay!,
                          key: const Key('invite.amount'),
                          style: context.type.monoAmount.copyWith(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    TubaliRuleStrip(
                      key: const Key('invite.protected'),
                      title: 'Protected until you test the keys',
                      detail: verified != null
                          ? verified.detail
                          : share?.factLine?.isNotEmpty == true
                          ? share!.factLine!
                          : 'The hold is only placed when you pay in the app, never from this link.',
                    ),
                  ]),
                ),
              ),
            ],
          ),
        ),
      ],
      dock: MockDock(
        buttonKey: const Key('invite.claim'),
        label: 'Review & claim with your phone',
        onPressed: () => context.go(AppRoutes.signUp),
        caption: _copied ?? 'No payment happens on this screen',
        // A guest sees the mock's screen. The copy buttons are for the signed-in member who made the
        // invite and has to send it (the mock's guest view has no such row).
        extra: ref.watch(authSessionProvider) == null
            ? null
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  TextButton(
                    key: const Key('invite.copyMessage'),
                    onPressed: () => _copy(
                      message,
                      'Invite message copied — paste it in WhatsApp.',
                    ),
                    child: const Text('Copy WhatsApp message'),
                  ),
                  TextButton(
                    key: const Key('invite.copyLink'),
                    onPressed: () => _copy(link, 'Invite link copied.'),
                    child: const Text('Copy link'),
                  ),
                ],
              ),
      ),
    );
  }
}

/// The mock's `.prop-art`: a 118 px sunlit picture of a red house, with the flat's tag top left.
/// shortcut: one drawing for every flat (the app holds no photo of an invited flat); swap in the
/// listing's first photo once an invite carries one.
class InvitePropArt extends StatelessWidget {
  const InvitePropArt({super.key, this.tag});

  final String? tag;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 118,
      child: Stack(
        fit: StackFit.expand,
        children: [
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: const Alignment(-0.34, -0.94),
                end: const Alignment(0.34, 0.94),
                colors: [
                  context.tubali.art1,
                  context.tubali.art2,
                  context.tubali.art3,
                ],
                stops: const [0, 0.65, 1],
              ),
            ),
            child: tubaliArtDim(
              context,
              const CustomPaint(painter: _PropArtPainter()),
            ),
          ),
          if (tag != null)
            Positioned(
              top: 10,
              left: 12,
              child: Container(
                constraints: const BoxConstraints(maxWidth: 300),
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 4,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xDB24160E),
                  borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                ),
                child: Text(
                  tag!,
                  key: const Key('invite.tag'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: context.type.title.copyWith(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    height: 1.3,
                    color: const Color(0xFFFBF8F2),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _PropArtPainter extends CustomPainter {
  const _PropArtPainter();

  @override
  void paint(Canvas canvas, Size size) {
    // The sand gradient behind the drawing is a DecoratedBox (art tokens), so it follows the theme.
    // The SVG viewBox is 360x118 with `xMidYMid slice`: scale to cover, centre the overflow.
    final scale = size.width / 360 > size.height / 118
        ? size.width / 360
        : size.height / 118;
    canvas
      ..save()
      ..translate(
        (size.width - 360 * scale) / 2,
        (size.height - 118 * scale) / 2,
      )
      ..scale(scale);

    canvas.drawCircle(
      const Offset(300, 28),
      22,
      Paint()..color = const Color(0x8CE5C158),
    );
    final red = Paint()..color = const Color(0xFF8D3314);
    canvas.drawRect(const Rect.fromLTRB(52, 48, 308, 118), red);
    for (final x in const [52.0, 171.0, 290.0]) {
      canvas.drawPath(
        Path()
          ..moveTo(x, 48)
          ..lineTo(x + 9, 35)
          ..lineTo(x + 18, 48)
          ..close(),
        red,
      );
    }
    canvas.drawPath(
      Path()
        ..moveTo(156, 118)
        ..lineTo(156, 76)
        ..arcToPoint(const Offset(204, 76), radius: const Radius.circular(24))
        ..lineTo(204, 118)
        ..close(),
      Paint()..color = const Color(0xFF24160E),
    );
    canvas.restore();
  }

  @override
  bool shouldRepaint(_PropArtPainter oldDelegate) => false;
}
