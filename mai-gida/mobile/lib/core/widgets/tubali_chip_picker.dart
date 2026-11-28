import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';
import 'package:maigida_mobile/core/widgets/tubali_rows.dart';
import 'package:material_ui/material_ui.dart';

/// One choice in a [TubaliChipPicker]: the value sent to the server, its name, an optional second line.
class PickOption {
  const PickOption({
    required this.code,
    required this.label,
    this.hint,
    this.group,
  });

  final String code;
  final String label;
  final String? hint;

  /// A small-caps label the sheet puts above the rows of this group (null: no label).
  final String? group;
}

/// The "top choices as chips plus a More chip that opens a searchable sheet" pattern (R-01 banks, R-11 states).
///
/// Keys are `<keyPrefix>.pill.<code>`, `<keyPrefix>.more`, `<keyPrefix>.search` and `<keyPrefix>.row.<code>`.
/// A pick made in the sheet that is not one of [top] shows as its own selected chip, so the choice stays visible.
class TubaliChipPicker extends StatelessWidget {
  const TubaliChipPicker({
    super.key,
    required this.keyPrefix,
    required this.options,
    required this.top,
    required this.selected,
    required this.onChanged,
    required this.moreLabel,
    required this.sheetTitle,
    required this.searchHint,
  });

  final String keyPrefix;
  final List<PickOption> options;
  final List<PickOption> top;
  final String? selected;
  final ValueChanged<String> onChanged;
  final String moreLabel;
  final String sheetTitle;
  final String searchHint;

  Future<void> _openSheet(BuildContext context) async {
    final picked = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: TubaliTokens.paper,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (_) => _SearchSheet(
        keyPrefix: keyPrefix,
        options: options,
        title: sheetTitle,
        hint: searchHint,
        selected: selected,
      ),
    );
    if (picked != null) {
      onChanged(picked);
    }
  }

  @override
  Widget build(BuildContext context) {
    final extra = selected != null && !top.any((o) => o.code == selected)
        ? options.where((o) => o.code == selected)
        : const Iterable<PickOption>.empty();
    return TubaliPillRow(
      perRow: 3,
      children: [
        for (final o in [...top, ...extra])
          TubaliPillButton(
            tubali: true,
            key: Key('$keyPrefix.pill.${o.code}'),
            label: o.label,
            selected: selected == o.code,
            onTap: () => onChanged(o.code),
          ),
        if (options.length > top.length)
          TubaliPillButton(
            tubali: true,
            key: Key('$keyPrefix.more'),
            label: moreLabel,
            selected: false,
            onTap: () => _openSheet(context),
          ),
      ],
    );
  }
}

class _SearchSheet extends StatefulWidget {
  const _SearchSheet({
    required this.keyPrefix,
    required this.options,
    required this.title,
    required this.hint,
    required this.selected,
  });

  final String keyPrefix;
  final List<PickOption> options;
  final String title;
  final String hint;
  final String? selected;

  @override
  State<_SearchSheet> createState() => _SearchSheetState();
}

class _SearchSheetState extends State<_SearchSheet> {
  String _q = '';

  @override
  Widget build(BuildContext context) {
    final q = _q.trim().toLowerCase();
    // Keep the server's order inside each group; groups appear in the order they first occur.
    final groups = <String?, List<PickOption>>{};
    for (final o in widget.options) {
      if (q.isEmpty || o.label.toLowerCase().contains(q)) {
        groups.putIfAbsent(o.group, () => []).add(o);
      }
    }
    final height = MediaQuery.sizeOf(context).height * .85;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: SizedBox(
        height: height,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // The browse mock's `.sheet__grab`.
            const SizedBox(height: 10),
            Center(
              child: Container(
                width: 44,
                height: 5,
                decoration: BoxDecoration(
                  color: TubaliTokens.hair,
                  borderRadius: BorderRadius.circular(99),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(
                TubaliTokens.s4,
                TubaliTokens.s3,
                TubaliTokens.s4,
                TubaliTokens.s2,
              ),
              // The mock's `.sheet__head h3`: serif, 19 px.
              child: Text(
                widget.title,
                style: AppTextStyles.heading.copyWith(fontSize: 19),
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: TubaliTokens.s4),
              child: TextField(
                key: Key('${widget.keyPrefix}.search'),
                autofocus: true,
                decoration: InputDecoration(
                  hintText: widget.hint,
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(
                      color: TubaliTokens.brand,
                      width: 1.5,
                    ),
                  ),
                ),
                onChanged: (v) => setState(() => _q = v),
              ),
            ),
            const SizedBox(height: TubaliTokens.s2),
            Expanded(
              child: groups.isEmpty
                  ? Padding(
                      padding: const EdgeInsets.all(TubaliTokens.s4),
                      child: Text(
                        'No match. Check the spelling.',
                        style: AppTextStyles.caption,
                      ),
                    )
                  : ListView(
                      padding: const EdgeInsets.fromLTRB(
                        TubaliTokens.s4,
                        0,
                        TubaliTokens.s4,
                        TubaliTokens.s4,
                      ),
                      children: [
                        for (final g in groups.entries) ...[
                          if (g.key != null)
                            Padding(
                              key: Key('${widget.keyPrefix}.group.${g.key}'),
                              padding: const EdgeInsets.only(
                                top: 10,
                                bottom: 6,
                              ),
                              child: Text(
                                g.key!.toUpperCase(),
                                style: AppTextStyles.caption.copyWith(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 0.9,
                                ),
                              ),
                            ),
                          for (final o in g.value)
                            Padding(
                              padding: const EdgeInsets.only(bottom: 8),
                              child: TubaliRowItem(
                                key: Key('${widget.keyPrefix}.row.${o.code}'),
                                title: o.label,
                                subtitle: o.hint,
                                trailing: widget.selected == o.code
                                    ? const TubaliGlyph(
                                        paths: TubaliGlyphs.check,
                                        color: TubaliTokens.ok,
                                        size: 18,
                                      )
                                    : null,
                                onTap: () => Navigator.of(context).pop(o.code),
                              ),
                            ),
                        ],
                      ],
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
