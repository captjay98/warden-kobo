import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

// Local pieces for phones 12-17 (keys ready, handover, keypad, dispute, resolver, receipt), built
// from docs/ui/mocks/mai-gida.html. shortcut: they live in the handover feature because lib/core
// belongs to other workers right now; promote to lib/core/widgets once it is free.

const _mono = 'IBM Plex Mono';
const _monoFallback = ['Noto Sans Naira', 'monospace'];

/// The mock's `.rule-dot--brass` (`#b47b09`), darker than the brass token.

/// The mock's `.card-pad` grid: children 10 px apart.
List<Widget> gap10(List<Widget> children) => [
  for (var i = 0; i < children.length; i++) ...[
    if (i > 0) const SizedBox(height: 10),
    children[i],
  ],
];

/// The mock's `.kv`: a label on the left and a value on the right, 13.5 px.
class HKv extends StatelessWidget {
  const HKv(this.label, this.value, {super.key, this.mono = false});

  final String label;
  final String value;
  final bool mono;

  @override
  Widget build(BuildContext context) {
    return HKvRow(
      label,
      Flexible(
        child: Text(
          value,
          textAlign: TextAlign.right,
          style: TextStyle(
            fontSize: 13.5,
            fontWeight: FontWeight.w700,
            height: 1.4,
            color: context.tubali.ink,
            fontFamily: mono ? _mono : null,
            fontFamilyFallback: mono ? _monoFallback : null,
          ),
        ),
      ),
    );
  }
}

/// `.kv` with any widget on the right (the resolver's editable amounts).
class HKvRow extends StatelessWidget {
  const HKvRow(this.label, this.right, {super.key});

  final String label;
  final Widget right;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 13.5,
            height: 1.4,
            color: context.tubali.ink,
          ),
        ),
        const SizedBox(width: 8),
        right,
      ],
    );
  }
}

/// The mock's `.rule-strip`: a dot, a bold line and a quiet line. [rule] draws the hairline above it
/// (the keypad's strip is the card's only child and has none).
class HRuleStrip extends StatelessWidget {
  const HRuleStrip({
    super.key,
    required this.dot,
    required this.title,
    required this.detail,
    this.rule = true,
  });

  final Color dot;
  final String title;
  final String detail;
  final bool rule;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.only(top: rule ? 12 : 0),
      decoration: rule
          ? BoxDecoration(
              border: Border(top: BorderSide(color: context.tubali.hair)),
            )
          : null,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 5),
            width: 9,
            height: 9,
            decoration: BoxDecoration(color: dot, shape: BoxShape.circle),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: context.type.title.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    height: 1.25,
                  ),
                ),
                Text(
                  detail,
                  style: context.type.caption.copyWith(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w400,
                    // The mock's detail is an inline span in a 15 px / 1.4 line: each line is 21 px tall.
                    height: 21 / 12.5,
                    // shortcut: -0.2 px tracking offsets CanvasKit's hinted 12.5 px advances (about 3% wider than
                    // the mock's browser text), so a detail that fits one line there fits here; revisit if the face changes.
                    letterSpacing: -0.2,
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

/// A refused or failed action, as the same strip on its own paper card above the form.
class HErrorCard extends StatelessWidget {
  const HErrorCard({
    super.key,
    required this.title,
    required this.detail,
    this.onRetry,
  });

  final String title;
  final String detail;

  /// When set, a "Try again" button sits under the sentence.
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 10,
          children: [
            HRuleStrip(
              dot: context.tubali.stop,
              title: title,
              detail: detail,
              rule: false,
            ),
            if (onRetry != null)
              OutlinedButton(
                key: const Key('codes-retry'),
                onPressed: onRetry,
                child: const Text('Try again'),
              ),
          ],
        ),
      ),
    );
  }
}

/// The mock's `.p-dock`: paper, a hairline above, 12/16/18 padding, children 8 px apart.
class HDock extends StatelessWidget {
  const HDock({super.key, required this.children});

  final List<Widget> children;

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
            for (var i = 0; i < children.length; i++) ...[
              if (i > 0) const SizedBox(height: 8),
              children[i],
            ],
          ],
        ),
      ),
    );
  }
}

/// The mock's `.check-tile`: a tick ring and a bold label; ticked is the green soft tile.
class HCheckTile extends StatelessWidget {
  const HCheckTile({
    super.key,
    required this.label,
    required this.ticked,
    required this.onTap,
  });

  final String label;
  final bool ticked;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      checked: ticked,
      child: Material(
        color: ticked ? context.tubali.okSoft : context.tubali.paper,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(
            color: ticked ? context.tubali.ok : context.tubali.hair,
            width: 1.5,
          ),
        ),
        child: RingInkWell(
          customBorder: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
          onTap: onTap,
          child: Padding(
            // 13 px, not the mock's 12: the mock's 1.5 px border lays out as 1 px (50 px tile); Flutter's does not
            // take layout space (48 px tile).
            padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 13),
            child: Row(
              children: [
                Container(
                  width: 24,
                  height: 24,
                  decoration: BoxDecoration(
                    color: ticked ? context.tubali.ok : context.tubali.raised,
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: ticked ? context.tubali.ok : context.tubali.hair,
                      width: 2,
                    ),
                  ),
                  child: Icon(
                    Icons.check,
                    size: 13,
                    color: ticked ? Colors.white : Colors.transparent,
                  ),
                ),
                const SizedBox(width: 11),
                Expanded(
                  child: Text(
                    label,
                    style: context.type.title.copyWith(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      height: 1.3,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// The mock's `.chip` tones.
enum HChipTone { ok, brass, stop }

/// The mock's `.chip`: a small pill with a soft tone fill and bold 12 px text.
class HChip extends StatelessWidget {
  const HChip(this.label, {super.key, this.tone = HChipTone.ok});

  final String label;
  final HChipTone tone;

  @override
  Widget build(BuildContext context) {
    final (fill, ink) = switch (tone) {
      HChipTone.ok => (context.tubali.okSoft, context.tubali.okInk),
      HChipTone.brass => (context.tubali.brassSoft, context.tubali.brassInk),
      HChipTone.stop => (context.tubali.stopSoft, context.tubali.stopInk),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: fill,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Text(
        label,
        style: context.type.title.copyWith(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          height: 1.4,
          color: ink,
        ),
      ),
    );
  }
}

/// The mock's `.btn-soft`: a quiet full-width button on plaster with a hairline.
class HSoftButton extends StatelessWidget {
  const HSoftButton({super.key, required this.label, required this.onPressed});

  final String label;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton(
      onPressed: onPressed,
      style: OutlinedButton.styleFrom(
        minimumSize: const Size.fromHeight(44),
        backgroundColor: context.tubali.ground,
        foregroundColor: context.tubali.ink,
        side: BorderSide(color: context.tubali.hair),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        textStyle: context.type.title.copyWith(
          fontSize: 14,
          fontWeight: FontWeight.w700,
        ),
      ),
      child: Text(label),
    );
  }
}

/// A loading or failed-to-load body for the screens that read `GET /lettings/{ref}`.
Widget hLoadFailure(
  BuildContext context,
  Object error, {
  String fallback = 'Could not load this letting.',
}) => Center(
  child: Padding(
    padding: const EdgeInsets.all(TubaliTokens.s6),
    child: Text(
      error is ApiFailure ? error.message : fallback,
      textAlign: TextAlign.center,
      style: context.type.body,
    ),
  ),
);

/// "Dec 2026–Nov 2027" from the letting's ISO start and end dates, or the fallback.
String monthSpan(String? start, String? end, {String fallback = ''}) {
  String? one(String? iso) {
    final d = iso == null ? null : DateTime.tryParse(iso);
    return d == null ? null : '${_months[d.month - 1]} ${d.year}';
  }

  final a = one(start);
  final b = one(end);
  if (a == null || b == null) {
    return fallback;
  }
  return '$a–$b';
}

/// "Oct 2027": the month before the tenancy ends, when the Year-2 renewal reminder goes out.
String? reminderMonth(String? end) {
  final d = end == null ? null : DateTime.tryParse(end);
  if (d == null) {
    return null;
  }
  final before = DateTime(d.year, d.month - 1);
  return '${_months[before.month - 1]} ${before.year}';
}

const _months = [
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

/// Whole Naira typed as "₦1,320,000": digits only, grouped, with the sign in front.
class NairaInputFormatter extends TextInputFormatter {
  const NairaInputFormatter();

  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    final digits = newValue.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) {
      return const TextEditingValue();
    }
    final trimmed = digits.replaceFirst(RegExp(r'^0+(?=\d)'), '');
    final out = StringBuffer('₦');
    for (var i = 0; i < trimmed.length; i++) {
      if (i > 0 && (trimmed.length - i) % 3 == 0) {
        out.write(',');
      }
      out.write(trimmed[i]);
    }
    final text = out.toString();
    return TextEditingValue(
      text: text,
      selection: TextSelection.collapsed(offset: text.length),
    );
  }
}
