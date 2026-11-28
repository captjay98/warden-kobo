import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:material_ui/material_ui.dart';

/// The mock's `.person-strip`: a green initials circle, a bold name, a mono sub-line and a status chip.
class TubaliPersonStrip extends StatelessWidget {
  const TubaliPersonStrip({
    super.key,
    required this.name,
    required this.detail,
    required this.chip,
    this.ok = true,
  });

  final String name;
  final String detail;
  final String chip;

  /// False for a name check that failed: the chip and the circle turn red.
  final bool ok;

  static const _titles = {
    'alhaji',
    'alhaja',
    'hajiya',
    'mallam',
    'mr',
    'mrs',
    'dr',
    'chief',
  };

  /// "Alhaji Musa Bello" -> "MB": first and last word, leaving out a leading title.
  static String initials(String name) {
    final words = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((w) => w.isNotEmpty)
        .toList();
    while (words.length > 2 &&
        _titles.contains(words.first.toLowerCase().replaceAll('.', ''))) {
      words.removeAt(0);
    }
    if (words.isEmpty) {
      return '';
    }
    final first = words.first[0];
    return (words.length == 1 ? first : first + words.last[0]).toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
      decoration: BoxDecoration(
        color: TubaliTokens.paper,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: TubaliTokens.hair),
      ),
      child: Row(
        spacing: 10,
        children: [
          Container(
            width: 36,
            height: 36,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: ok ? TubaliTokens.okSoft : TubaliTokens.stopSoft,
              shape: BoxShape.circle,
              border: Border.all(
                color: ok ? const Color(0xFF8CC7A6) : TubaliTokens.stop,
              ),
            ),
            child: Text(
              initials(name),
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: ok ? TubaliTokens.ok : TubaliTokens.stop,
              ),
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  // Mock `.person-meta strong`: 14 px bold.
                  style: AppTextStyles.title.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                // Mock `.person-meta span`: 12 px, one row; a wider chip shrinks it instead of wrapping.
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text(
                    detail,
                    maxLines: 1,
                    style: AppTextStyles.caption.copyWith(
                      fontSize: 12,
                      fontWeight: FontWeight.w400,
                      fontFamily: 'IBM Plex Mono',
                      fontFamilyFallback: const ['Noto Sans Naira', 'monospace'],
                    ),
                  ),
                ),
              ],
            ),
          ),
          TubaliStatusChip(label: chip, ok: ok),
        ],
      ),
    );
  }
}

/// The mock's `.chip`: a pill with a soft fill. [ok] is green, otherwise Tubali stop red.
class TubaliStatusChip extends StatelessWidget {
  const TubaliStatusChip({super.key, required this.label, this.ok = true});

  final String label;
  final bool ok;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: ok ? TubaliTokens.okSoft : TubaliTokens.stopSoft,
        borderRadius: BorderRadius.circular(TubaliTokens.rPill),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: ok ? TubaliTokens.ok : TubaliTokens.stop,
        ),
      ),
    );
  }
}

/// The mock's `.kv` row: a label on the left, a value or chip on the right.
class TubaliKvRow extends StatelessWidget {
  const TubaliKvRow({super.key, required this.label, required this.trailing});

  final String label;
  final Widget trailing;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.only(top: 10),
      decoration: const BoxDecoration(
        border: Border(top: BorderSide(color: TubaliTokens.hair)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Flexible(
            child: Text(
              label,
              style: AppTextStyles.body.copyWith(fontSize: 13.5),
            ),
          ),
          trailing,
        ],
      ),
    );
  }
}
