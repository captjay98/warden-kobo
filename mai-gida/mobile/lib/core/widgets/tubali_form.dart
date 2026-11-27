import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';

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
  });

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
            Padding(
              padding: const EdgeInsets.fromLTRB(
                TubaliTokens.s4,
                TubaliTokens.s3,
                TubaliTokens.s4,
                TubaliTokens.s3,
              ),
              child: Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: const BoxDecoration(
                      color: TubaliTokens.brandSoft,
                      borderRadius: BorderRadius.all(
                        Radius.circular(TubaliTokens.rMd),
                      ),
                    ),
                    child: const Icon(
                      Icons.home_work_outlined,
                      color: TubaliTokens.brand,
                    ),
                  ),
                  const SizedBox(width: TubaliTokens.s3),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(kicker, style: AppTextStyles.heading),
                        Text(subtitle, style: AppTextStyles.caption),
                      ],
                    ),
                  ),
                  if (pill != null)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: TubaliTokens.s3,
                        vertical: TubaliTokens.s1,
                      ),
                      decoration: BoxDecoration(
                        color: TubaliTokens.brassSoft,
                        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
                        border: Border.all(color: TubaliTokens.brass),
                      ),
                      child: Text(pill!, style: AppTextStyles.caption),
                    ),
                ],
              ),
            ),
            const SizedBox(
              height: 10,
              child: CustomPaint(
                size: Size.infinite,
                painter: HausaLatticePainter(),
              ),
            ),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(
                  TubaliTokens.s4,
                  TubaliTokens.s4,
                  TubaliTokens.s4,
                  TubaliTokens.s5,
                ),
                children: body,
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
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(
            height: 12,
            child: CustomPaint(
              size: Size.infinite,
              painter: HausaLatticePainter(),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(TubaliTokens.s4),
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
      padding: const EdgeInsets.all(TubaliTokens.s3),
      decoration: BoxDecoration(
        color: TubaliTokens.paperWarm,
        borderRadius: BorderRadius.circular(TubaliTokens.rSm),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 4),
            width: 10,
            height: 10,
            decoration: BoxDecoration(color: _dot, shape: BoxShape.circle),
          ),
          const SizedBox(width: TubaliTokens.s3),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppTextStyles.title),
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
            Text(label, style: AppTextStyles.caption),
            const SizedBox(height: TubaliTokens.s1),
            TextField(
              controller: controller,
              keyboardType: keyboardType,
              maxLength: maxLength,
              obscureText: obscureText,
              onChanged: onChanged,
              decoration: InputDecoration(hintText: hintText, counterText: ''),
            ),
          ],
        ),
      ),
    );
  }
}

/// A Tubali selectable pill (role, bank, DisCo, proof path) — brass-tinted when selected.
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
      color: selected ? TubaliTokens.brassSoft : TubaliTokens.paper,
      borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      child: InkWell(
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
        onTap: onTap,
        child: Container(
          constraints: const BoxConstraints(minHeight: TubaliTokens.minTap),
          padding: const EdgeInsets.symmetric(horizontal: TubaliTokens.s4),
          alignment: Alignment.center,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(TubaliTokens.rPill),
            border: Border.all(
              color: selected ? TubaliTokens.brand : TubaliTokens.edge,
              width: selected ? 1.5 : 1,
            ),
          ),
          child: Text(
            label,
            style: AppTextStyles.title.copyWith(
              color: selected ? TubaliTokens.brandDeep : TubaliTokens.ink,
            ),
          ),
        ),
      ),
    );
  }
}
