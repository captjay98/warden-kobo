import 'dart:math' as math;

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/listing_photo_view.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';

const _mono = 'IBM Plex Mono';
const _naira = ['Noto Sans Naira'];

/// Pieces of phones 09-11 that the mock draws and no shared widget covers yet: `.chip`, `.money-hero`,
/// the dark `.bank-card`, the `.prop-art` house picture, `.person-strip` and the green `.cta.is-done`.
/// They live in the lock feature because screens 09, 10 and 11 are the only users.
enum PayChipTone { ok, brass }

/// The mock's `.chip` (12/700, 3/9 padding, pill) in the green or brass tint.
class PayChip extends StatelessWidget {
  const PayChip(this.label, {super.key, this.tone = PayChipTone.ok});

  final String label;
  final PayChipTone tone;

  @override
  Widget build(BuildContext context) {
    final ok = tone == PayChipTone.ok;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: ok ? context.tubali.okSoft : context.tubali.brassSoft,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          height: 1.4,
          color: ok ? context.tubali.okInk : context.tubali.brassInk,
        ),
      ),
    );
  }
}

/// The mock's `.money-hero`: a muted 12/600 label over a 30 px mono amount, a chip on the right.
class PayMoneyHero extends StatelessWidget {
  const PayMoneyHero({
    super.key,
    required this.label,
    required this.amount,
    this.chip,
    this.amountKey,
  });

  final String label;
  final String amount;
  final Widget? chip;
  final Key? amountKey;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Flexible(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: context.tubali.muted,
                  height: 1.4,
                ),
              ),
              Text(
                amount,
                key: amountKey,
                maxLines: 1,
                style: TextStyle(
                  fontFamily: _mono,
                  fontFamilyFallback: _naira,
                  fontSize: 30,
                  fontWeight: FontWeight.w600,
                  letterSpacing: -0.6,
                  height: 1,
                  color: context.tubali.ink,
                ),
              ),
            ],
          ),
        ),
        if (chip != null) ...[const SizedBox(width: 8), chip!],
      ],
    );
  }
}

/// A paper `.card` with the mock's 18 px radius, hairline and soft shadow, [top] above the lattice
/// frieze (the picture on screen 10) and the `.card-pad` (14/16, 10 px gaps) below it.
class PayCard extends StatelessWidget {
  const PayCard({
    super.key,
    this.top,
    this.lattice = true,
    required this.children,
  });

  final Widget? top;

  /// Screen 11's card has no frieze in the mock; the others do.
  final bool lattice;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: context.tubali.paper,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: context.tubali.hair),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0D24160E),
            blurRadius: 14,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ?top,
          if (lattice)
            SizedBox(
              height: 10,
              child: CustomPaint(
                painter: TubaliBandLatticePainter(context.tubali),
              ),
            ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: children,
            ),
          ),
        ],
      ),
    );
  }
}

/// The mock's `.bank-card`: a dark brown gradient, 18 px radius, 16/18 padding, 12 px gaps.
/// [stamp] draws the green `.dagi-stamp` (tilted 4 degrees) in the top right corner.
class PayBankCard extends StatelessWidget {
  const PayBankCard({
    super.key,
    required this.left,
    this.right,
    required this.number,
    required this.footer,
    this.stamp = false,
    this.numberKey,
  });

  final String left;
  final String? right;
  final String number;
  final Widget footer;
  final bool stamp;
  final Key? numberKey;

  @override
  Widget build(BuildContext context) {
    const topStyle = TextStyle(
      fontSize: 11,
      letterSpacing: 0.44,
      color: Color(0xFFE5D2C0),
      height: 1.4,
    );
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        gradient: LinearGradient(
          begin: Alignment(-0.7, -1),
          end: Alignment(0.7, 1),
          colors: [
            context.tubali.bankA,
            context.tubali.bankB,
            context.tubali.bankC,
          ],
          stops: [0, 0.65, 1],
        ),
        boxShadow: const [
          BoxShadow(
            color: Color(0x3324160E),
            blurRadius: 24,
            offset: Offset(0, 12),
          ),
        ],
      ),
      child: Stack(
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Flexible(child: Text(left, style: topStyle)),
                    if (right != null) Text(right!, style: topStyle),
                  ],
                ),
                _CardNumber(number, key: numberKey),
                DefaultTextStyle.merge(
                  style: TextStyle(
                    fontSize: 13,
                    color: const Color(0xFFFBF8F2),
                    height: 1.4,
                  ),
                  child: footer,
                ),
              ],
            ),
          ),
          if (stamp)
            Positioned(
              top: 14,
              right: 14,
              child: Transform.rotate(
                angle: -4 * math.pi / 180,
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xF015623A),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: const Color(0xFF8CC7A6),
                      width: 2,
                    ),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    spacing: 4,
                    children: [
                      SizedBox(
                        width: 13,
                        height: 13,
                        child: CustomPaint(painter: _DiamondPainter()),
                      ),
                      Text(
                        'LOCKED',
                        style: TextStyle(
                          fontFamily: _mono,
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                          height: 1.2,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// The mono card number. The bundled mono font has no bullet glyph (the fallback draws it wide and
/// bold), so each masked digit is a 5 px dot in a cell as wide as a mono digit plus letter spacing.
class _CardNumber extends StatelessWidget {
  const _CardNumber(this.number, {super.key});

  final String number;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      fontFamily: _mono,
      fontSize: 21,
      fontWeight: FontWeight.w600,
      letterSpacing: 1.68,
      color: const Color(0xFFFBF8F2),
      height: 1.4,
    );
    if (!number.contains('•')) {
      return Text(number, style: style);
    }
    return Semantics(
      label: number,
      excludeSemantics: true,
      child: Row(
        children: [
          for (final c in number.characters)
            c == '•'
                ? SizedBox(
                    width: 14.28,
                    height: 29,
                    child: Center(
                      child: DecoratedBox(
                        decoration: BoxDecoration(
                          color: const Color(0xFFFBF8F2),
                          shape: BoxShape.circle,
                        ),
                        child: SizedBox(width: 5, height: 5),
                      ),
                    ),
                  )
                : Text(c, style: style),
        ],
      ),
    );
  }
}

/// The stamp's `M12 2 20 12 12 22 4 12Z` outline diamond (24 px grid).
class _DiamondPainter extends CustomPainter {
  const _DiamondPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final s = size.width / 24;
    final path = Path()
      ..moveTo(12 * s, 2 * s)
      ..lineTo(20 * s, 12 * s)
      ..lineTo(12 * s, 22 * s)
      ..lineTo(4 * s, 12 * s)
      ..close();
    canvas.drawPath(
      path,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.5 * s
        ..strokeJoin = StrokeJoin.round
        ..color = Colors.white,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// The mock's `.prop-art`: 118 px tall, a sand gradient, the red house drawn from the mock's SVG
/// (360 x 118, `xMidYMid slice`) and the dark-glass `.prop-tag` pill at the top left. Optional
/// [count] (top right) and [facts] (bottom strip, no money in it) are the glass mock's `.pcount`
/// and `.pfacts`; both sit on the picture, so they are dark glass over a photo of unknown brightness.
class PayPropArt extends StatefulWidget {
  const PayPropArt({
    super.key,
    required this.tag,
    this.count,
    this.facts,
    this.photoUrls = const [],
    this.onExpired,
  });

  final String tag;
  final String? count;
  final List<String>? facts;

  /// Real photo urls, cover first. With photos the art becomes a swipeable gallery with a glass `1 / N`
  /// counter; with none the drawn house stays (no stock picture).
  final List<String> photoUrls;

  /// Called when a signed url no longer loads (10 minutes), so the screen re-reads the listing.
  final VoidCallback? onExpired;

  @override
  State<PayPropArt> createState() => _PayPropArtState();
}

class _PayPropArtState extends State<PayPropArt> {
  int _page = 0;

  @override
  Widget build(BuildContext context) {
    final photos = widget.photoUrls;
    final house = DecoratedBox(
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
        const CustomPaint(painter: _HousePainter()),
      ),
    );
    final count = photos.isEmpty
        ? widget.count
        : '${_page + 1} / ${photos.length}';
    final facts = widget.facts;
    return SizedBox(
      height: photos.isEmpty ? 118 : 190,
      child: Stack(
        fit: StackFit.expand,
        children: [
          if (photos.isEmpty)
            house
          else
            PageView.builder(
              key: const Key('propArt.gallery'),
              itemCount: photos.length,
              onPageChanged: (i) => setState(() => _page = i),
              itemBuilder: (context, i) => ListingPhotoView(
                key: Key('propArt.photo.$i'),
                url: photos[i],
                fallback: house,
                onExpired: widget.onExpired,
              ),
            ),
          Positioned(top: 10, left: 12, child: TubaliPhotoTag(widget.tag)),
          if (count != null)
            Positioned(
              top: 10,
              right: 12,
              child: TubaliPhotoTag(count, mono: true),
            ),
          if (facts != null && facts.length > 1)
            Positioned(
              key: const Key('propArt.facts'),
              left: 10,
              right: 10,
              // shortcut: a 26 px strip so the door and windows stay visible on the 118 px picture; the mock's taller
              // picture (190 px) is not used, upgrade when the picture grows.
              bottom: 4,
              child: TubaliGlass(
                fill: const Color(0x9E24160E),
                solid: const Color(0xFF382419),
                radius: BorderRadius.circular(14),
                borderColor: const Color(0x42FFFFFF),
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 3,
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      for (final f in facts)
                        Text(
                          f,
                          style: const TextStyle(
                            fontSize: 12,
                            height: 1.25,
                            fontWeight: FontWeight.w600,
                            color: Colors.white,
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _HousePainter extends CustomPainter {
  const _HousePainter();

  @override
  void paint(Canvas canvas, Size size) {
    // viewBox 360x118 with preserveAspectRatio="xMidYMid slice".
    final scale = math.max(size.width / 360, size.height / 118);
    canvas
      ..translate(
        (size.width - 360 * scale) / 2,
        (size.height - 118 * scale) / 2,
      )
      ..scale(scale);
    Paint fill(Color c) => Paint()..color = c;

    canvas.drawCircle(const Offset(300, 28), 22, fill(const Color(0x8CE5C158)));
    final red = fill(
      const Color(0xFF8D3314),
    ); // the drawn house keeps its own colours in both themes
    canvas.drawRect(const Rect.fromLTRB(52, 48, 308, 118), red);
    for (final x in [52.0, 171.0, 290.0]) {
      canvas.drawPath(
        Path()
          ..moveTo(x, 48)
          ..relativeLineTo(9, -13)
          ..relativeLineTo(9, 13)
          ..close(),
        red,
      );
    }
    canvas.drawPath(
      Path()
        ..moveTo(156, 118)
        ..lineTo(156, 76)
        ..arcTo(
          Rect.fromCircle(center: const Offset(180, 76), radius: 24),
          math.pi,
          math.pi,
          false,
        )
        ..lineTo(204, 118)
        ..close(),
      fill(const Color(0xFF24160E)),
    );
    final window = fill(const Color(0xE0FBF8F2));
    for (final x in [82.0, 254.0]) {
      canvas.drawRRect(
        RRect.fromRectAndRadius(
          Rect.fromLTWH(x, 72, 24, 22),
          const Radius.circular(4),
        ),
        window,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// The mock's `.person-strip`: a 36 px green avatar, a bold name over a muted line, a chip at the end.
class PayPersonStrip extends StatelessWidget {
  const PayPersonStrip({
    super.key,
    required this.avatar,
    required this.title,
    required this.meta,
    this.monoMeta = false,
    this.chip,
  });

  final Widget avatar;
  final String title;
  final String meta;

  /// The mock sets the bank line in mono; plain sentences stay in the body font.
  final bool monoMeta;
  final Widget? chip;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
      decoration: BoxDecoration(
        color: context.tubali.paper,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: context.tubali.hair),
      ),
      child: Row(
        spacing: 10,
        children: [
          Container(
            width: 36,
            height: 36,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: context.tubali.okSoft,
              shape: BoxShape.circle,
              border: Border.all(color: const Color(0xFF8CC7A6)),
            ),
            child: avatar,
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              spacing: 1,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: context.tubali.ink,
                    height: 1.4,
                  ),
                ),
                Text(
                  meta,
                  style: TextStyle(
                    fontFamily: monoMeta ? _mono : null,
                    fontSize: 12,
                    color: context.tubali.muted,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
          ?chip,
        ],
      ),
    );
  }
}

/// The mock's `.cta.is-done`: the primary button in the green of `--ok`.
ButtonStyle payDoneButtonStyle(BuildContext context) => FilledButton.styleFrom(
  backgroundColor: context.tubali.ok,
  foregroundColor: Colors.white,
  disabledBackgroundColor: context.tubali.ok,
  disabledForegroundColor: Colors.white,
  shadowColor: context.tubali.ok.withValues(alpha: 0.24),
);

/// The mock's `.p-dock` for phones 09-11: a paper bar with one `.cta` (green once [done]) and an
/// optional `.btn-soft`. [TubaliThumbDock] cannot turn green, so this copy adds that and drops its
/// helper line, which the mock does not have.
class PayDock extends StatelessWidget {
  const PayDock({
    super.key,
    required this.label,
    required this.onPressed,
    this.done = false,
    this.primaryKey,
    this.secondaryLabel,
    this.onSecondary,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool done;
  final Key? primaryKey;
  final String? secondaryLabel;
  final VoidCallback? onSecondary;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 18),
        decoration: BoxDecoration(
          color: context.tubali.paper,
          border: Border(top: BorderSide(color: context.tubali.hair)),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            FilledButton(
              key: primaryKey,
              style: done ? payDoneButtonStyle(context) : null,
              onPressed: onPressed == null
                  ? null
                  : () {
                      HapticFeedback.mediumImpact();
                      onPressed!();
                    },
              child: done ? PayDoneLabel(label) : Text(label),
            ),
            if (secondaryLabel != null && onSecondary != null)
              OutlinedButton(
                onPressed: () {
                  HapticFeedback.selectionClick();
                  onSecondary!();
                },
                child: Text(secondaryLabel!),
              ),
          ],
        ),
      ),
    );
  }
}

/// The mock's `.rule-strip` inside a card. [first] drops the hairline and padding above it
/// (`border-top:0;padding-top:0`), as on the first strip of screen 11. [brass] swaps the green dot.
class PayRuleStrip extends StatelessWidget {
  const PayRuleStrip({
    super.key,
    required this.title,
    required this.detail,
    this.first = false,
    this.brass = false,
  });

  final String title;
  final String detail;
  final bool first;
  final bool brass;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.only(top: first ? 0 : 12),
      decoration: first
          ? null
          : BoxDecoration(
              border: Border(top: BorderSide(color: context.tubali.hair)),
            ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 10,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 5),
            width: 9,
            height: 9,
            decoration: BoxDecoration(
              color: brass ? context.tubali.brassDot : context.tubali.ok,
              shape: BoxShape.circle,
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    height: 1.25,
                    color: context.tubali.ink,
                  ),
                ),
                Text(
                  detail,
                  style: TextStyle(
                    fontSize: 12.5,
                    color: context.tubali.muted,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// The label of a done button: the text and a drawn check mark (a check-mark character is an empty box in the bundled fonts).
class PayDoneLabel extends StatelessWidget {
  const PayDoneLabel(this.label, {super.key});

  final String label;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisSize: MainAxisSize.min,
    spacing: 6,
    children: [
      Flexible(child: Text(label)),
      const TubaliGlyph(
        key: Key('doneCheck'),
        paths: TubaliGlyphs.check,
        color: Colors.white,
        size: 16,
      ),
    ],
  );
}
