import 'package:flutter/services.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:material_ui/material_ui.dart';

// Local pieces for screens 06-08, built from docs/ui/mocks/mai-gida.html.
// shortcut: they live here because lib/core/widgets belongs to another worker right now;
// promote `MockKv`, `MockChip`, `MockDock` and `MockTextArea` to lib/core/widgets once it is free.

/// The mock's `.card-pad` grid: children 10 px apart.
List<Widget> gap10(List<Widget> children) => [
  for (var i = 0; i < children.length; i++) ...[
    if (i > 0) const SizedBox(height: 10),
    children[i],
  ],
];

/// The mock's `.chip` tones.
enum MockChipTone { ok, brass, stop }

/// The mock's `.chip`: a small pill with a soft tone fill and bold 12 px text.
class MockChip extends StatelessWidget {
  const MockChip(
    this.label, {
    super.key,
    this.tone = MockChipTone.stop,
    this.maxWidth,
  });

  final String label;
  final MockChipTone tone;

  /// When set, a long label wraps to two lines inside this width instead of widening the chip.
  final double? maxWidth;

  @override
  Widget build(BuildContext context) {
    final (fill, ink) = switch (tone) {
      MockChipTone.ok => (context.tubali.okSoft, context.tubali.okInk),
      MockChipTone.brass => (context.tubali.brassSoft, context.tubali.brassInk),
      MockChipTone.stop => (context.tubali.stopSoft, context.tubali.stopInk),
    };
    final wrap = maxWidth != null;

    return Container(
      constraints: wrap ? BoxConstraints(maxWidth: maxWidth!) : null,
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: fill,
        borderRadius: BorderRadius.circular(wrap ? 12 : TubaliTokens.rPill),
      ),
      child: Text(
        label,
        maxLines: wrap ? 2 : null,
        overflow: wrap ? TextOverflow.ellipsis : null,
        textAlign: wrap ? TextAlign.center : null,
        style: context.type.title.copyWith(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          height: wrap ? 1.2 : 1.3,
          color: ink,
        ),
      ),
    );
  }
}

/// The mock's `.kv`: a label on the left and a value (text or chip) on the right, 13.5 px.
class MockKv extends StatelessWidget {
  const MockKv({super.key, required this.left, required this.right});

  final Widget left;
  final Widget right;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Expanded(child: left),
        const SizedBox(width: 8),
        right,
      ],
    );
  }
}

/// 13.5 px body text used by [MockKv].
extension MockKvContext on BuildContext {
  TextStyle get mockKvStyle => type.body.copyWith(fontSize: 13.5);
}

/// The mock's `.p-dock`: the red CTA with a centred 12 px muted caption under it.
class MockDock extends StatelessWidget {
  const MockDock({
    super.key,
    required this.label,
    required this.onPressed,
    required this.caption,
    this.buttonKey,
    this.extra,
  });

  final String label;
  final VoidCallback? onPressed;
  final String caption;
  final Key? buttonKey;

  /// Optional row under the caption (screen 08's copy buttons).
  final Widget? extra;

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
          children: [
            FilledButton(
              key: buttonKey,
              onPressed: onPressed,
              child: Text(label),
            ),
            const SizedBox(height: 8),
            Text(
              caption,
              textAlign: TextAlign.center,
              style: context.type.caption.copyWith(fontSize: 12, height: 1.4),
            ),
            ?extra,
          ],
        ),
      ),
    );
  }
}

/// The mock's `.field` with a `textarea`: 12 px bold label, min 84 px, 14 px, line-height 1.4.
class MockTextArea extends StatelessWidget {
  const MockTextArea({
    super.key,
    required this.label,
    required this.controller,
    this.hintText,
    this.onChanged,
  });

  final String label;
  final TextEditingController controller;
  final String? hintText;
  final ValueChanged<String>? onChanged;

  @override
  Widget build(BuildContext context) {
    return MergeSemantics(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: context.type.caption.copyWith(
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 4),
          TextField(
            controller: controller,
            onChanged: onChanged,
            minLines: 3,
            maxLines: 6,
            keyboardType: TextInputType.multiline,
            // letterSpacing 0: a TextField merges its style over the theme's, which tracks +0.5 px.
            style: context.type.body.copyWith(
              fontSize: 14,
              height: 1.4,
              letterSpacing: 0,
            ),
            // The mock's textarea: white fill, 14 px text, 13 px side padding, 10 px top and bottom.
            decoration: InputDecoration(
              hintText: hintText,
              filled: true,
              fillColor: context.tubali.raised,
              constraints: const BoxConstraints(minHeight: 84),
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 13,
                vertical: 10,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Groups a typed whole-Naira amount in threes as it is typed ("1200000" shows "1,200,000").
/// The value still parses through `Naira.minorFromNairaInput`, which drops the commas.
class ThousandsFormatter extends TextInputFormatter {
  const ThousandsFormatter();

  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    final digits = newValue.text.replaceAll(RegExp(r'\D'), '');
    final grouped = StringBuffer();
    for (var i = 0; i < digits.length; i++) {
      if (i > 0 && (digits.length - i) % 3 == 0) {
        grouped.write(',');
      }
      grouped.write(digits[i]);
    }
    final text = grouped.toString();

    return TextEditingValue(
      text: text,
      selection: TextSelection.collapsed(offset: text.length),
    );
  }
}
