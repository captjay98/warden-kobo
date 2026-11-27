import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

/// Shared Tubali form chrome for the onboarding / verification screens (01–05).
///
/// A calm header under the Zankwaye silhouette, a scrollable body and a thumb-zone dock — used by
/// every screen in this feature slice so they match the `docs/ui/mocks/mai-gida.html` blueprint.
class TubaliFormScaffold extends StatelessWidget {
  const TubaliFormScaffold({
    super.key,
    required this.kicker,
    required this.subtitle,
    required this.body,
    required this.dock,
    this.pill,
    this.alignTop = false,
  });

  final bool alignTop;
  final String kicker;
  final String subtitle;
  final String? pill;
  final List<Widget> body;
  final Widget dock;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            const SizedBox(
              height: 12,
              child: CustomPaint(
                size: Size.infinite,
                painter: ZankwayeCrownPainter(),
              ),
            ),
            TubaliScreenHead(
              icon: Icons.home_work_outlined,
              title: kicker,
              subtitle: subtitle,
              pill: pill,
            ),
            // The mock's `.p-main`: content sits at the bottom (justify-content:flex-end) and
            // scrolls when taller than the space; `alignTop` is its `.p-main--top`.
            Expanded(
              child: LayoutBuilder(
                builder: (context, box) => SingleChildScrollView(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
                  child: ConstrainedBox(
                    constraints: BoxConstraints(minHeight: box.maxHeight - 26),
                    child: Column(
                      mainAxisAlignment: alignTop
                          ? MainAxisAlignment.start
                          : MainAxisAlignment.end,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: body,
                    ),
                  ),
                ),
              ),
            ),
            dock,
          ],
        ),
      ),
    );
  }
}

/// A Tubali paper card with the lattice frieze and the standard padding.
class TubaliCard extends StatelessWidget {
  const TubaliCard({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(
            height: 10,
            child: CustomPaint(
              size: Size.infinite,
              painter: TubaliBandLatticePainter(),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: children,
            ),
          ),
        ],
      ),
    );
  }
}

/// A native inline rule strip: a dot, a bold line and a quiet explanation (never an AI sparkle card).
///
/// State is never colour alone — the caller always supplies a [title] label.
class TubaliRuleStrip extends StatelessWidget {
  const TubaliRuleStrip({
    super.key,
    required this.title,
    required this.detail,
    this.tone = TubaliRuleTone.ok,
  });

  final String title;
  final String detail;
  final TubaliRuleTone tone;

  Color get _dot => switch (tone) {
    TubaliRuleTone.ok => TubaliTokens.ok,
    TubaliRuleTone.stop => TubaliTokens.stop,
    TubaliRuleTone.brass => TubaliTokens.brass,
  };

  @override
  Widget build(BuildContext context) {
    return Container(
      // Mock `.rule-strip`: no box, only a hairline above it.
      padding: const EdgeInsets.only(top: 12),
      decoration: const BoxDecoration(
        border: Border(top: BorderSide(color: TubaliTokens.hair)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 4),
            width: 9,
            height: 9,
            decoration: BoxDecoration(color: _dot, shape: BoxShape.circle),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppTextStyles.title.copyWith(fontSize: 14)),
                const SizedBox(height: 2),
                Text(detail, style: AppTextStyles.caption),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

enum TubaliRuleTone { ok, stop, brass }

/// A labelled Tubali input. The key on this widget resolves to the inner `TextField` for tests.
class TubaliTextField extends StatelessWidget {
  const TubaliTextField({
    super.key,
    required this.label,
    required this.controller,
    this.hintText,
    this.keyboardType,
    this.maxLength,
    this.obscureText = false,
    this.onChanged,
  });

  final String label;
  final TextEditingController controller;
  final String? hintText;
  final TextInputType? keyboardType;
  final int? maxLength;
  final bool obscureText;
  final ValueChanged<String>? onChanged;

  bool get _numeric =>
      keyboardType == TextInputType.phone ||
      keyboardType == TextInputType.number ||
      keyboardType == TextInputType.datetime;

  @override
  Widget build(BuildContext context) {
    // MergeSemantics joins the visible label to the input, so a screen reader announces "Phone number, text field"
    // instead of an unlabelled field after a separate line of text (WCAG 1.3.1, 4.1.2).
    return Padding(
      padding: const EdgeInsets.only(bottom: TubaliTokens.s3),
      child: MergeSemantics(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: AppTextStyles.caption.copyWith(
                fontSize: 12,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: TubaliTokens.s1),
            TextField(
              controller: controller,
              keyboardType: keyboardType,
              maxLength: maxLength,
              obscureText: obscureText,
              onChanged: onChanged,
              // Numbers (phone, amount, code) are set in IBM Plex Mono like the mock's figures.
              style: _numeric
                  ? AppTextStyles.body.copyWith(
                      fontFamily: 'IBM Plex Mono',
                      fontFamilyFallback: const ['monospace'],
                      fontSize: 14,
                    )
                  : AppTextStyles.body.copyWith(fontSize: 14),
              decoration: InputDecoration(hintText: hintText, counterText: ''),
            ),
          ],
        ),
      ),
    );
  }
}

/// A Tubali chip (the mock's `.fpill`): paper pill with a hairline, filled dark ink when chosen.
/// Place several in a `Wrap` for the mock's single wrapping chip row.
class TubaliSelectPill extends StatelessWidget {
  const TubaliSelectPill({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? TubaliTokens.ink : TubaliTokens.paper,
      shape: StadiumBorder(
        side: BorderSide(
          color: selected ? TubaliTokens.ink : TubaliTokens.hair,
        ),
      ),
      child: InkWell(
        customBorder: const StadiumBorder(),
        onTap: onTap,
        // Sized to its label (no alignment), so a Wrap of chips stays one wrapping row.
        child: Container(
          constraints: const BoxConstraints(minHeight: 40),
          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
          child: Text(
            label,
            style: AppTextStyles.title.copyWith(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: selected ? TubaliTokens.ground : TubaliTokens.ink,
            ),
          ),
        ),
      ),
    );
  }
}
