import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/presentation/widgets/browse_parts.dart';
import 'package:material_ui/material_ui.dart';

/// The mock's "Filter flats" sheet (E2): state, city, bedrooms, max all-in Year 1, Verified only.
///
/// Opens over a 52% ink scrim and returns the chosen [ExploreFilters] when the member taps
/// "Show N flats" (null when dismissed). [count] asks the server how many flats the draft shows, so
/// the button never guesses.
Future<ExploreFilters?> showExploreFilters(
  BuildContext context, {
  required ExploreFilters initial,
  required Future<int> Function(ExploreFilters) count,
}) {
  return showModalBottomSheet<ExploreFilters>(
    context: context,
    useRootNavigator: true,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    barrierColor: const Color(0x8524160E),
    builder: (_) => _FiltersSheet(initial: initial, count: count),
  );
}

/// The max all-in choices the mock offers, in kobo: Any, ₦1m, ₦1.5m, ₦2.5m, ₦4m.
const _budgets = <(String, int?)>[
  ('Any', null),
  ('₦1m', 100000000),
  ('₦1.5m', 150000000),
  ('₦2.5m', 250000000),
  ('₦4m', 400000000),
];

class _FiltersSheet extends StatefulWidget {
  const _FiltersSheet({required this.initial, required this.count});

  final ExploreFilters initial;
  final Future<int> Function(ExploreFilters) count;

  @override
  State<_FiltersSheet> createState() => _FiltersSheetState();
}

class _FiltersSheetState extends State<_FiltersSheet> {
  late ExploreFilters _draft = widget.initial;
  late final TextEditingController _city = TextEditingController(
    text: widget.initial.city ?? '',
  );
  int? _flats;
  int _ask = 0;

  @override
  void initState() {
    super.initState();
    _recount();
  }

  @override
  void dispose() {
    _city.dispose();
    super.dispose();
  }

  void _change(ExploreFilters next) {
    setState(() => _draft = next);
    _recount();
  }

  /// Only the newest answer counts, so a slow earlier reply never overwrites a later choice.
  Future<void> _recount() async {
    final ask = ++_ask;
    setState(() => _flats = null);
    try {
      final flats = await widget.count(_draft);
      if (mounted && ask == _ask) {
        setState(() => _flats = flats);
      }
    } catch (_) {
      // The button then reads "Show flats": the member can still apply the choices.
    }
  }

  void _clearAll() {
    _city.clear();
    _change(const ExploreFilters());
  }

  @override
  Widget build(BuildContext context) {
    final flats = _flats;
    // The glass mock's `.sheet`: 90% paper over a blur, 26 px top corners, over the dimmed list.
    // The chips, the ₦ budget fields and the buttons inside stay solid.
    return TubaliGlass(
      fill: const Color(0xE6FBF8F2),
      solid: TubaliTokens.paper,
      radius: const BorderRadius.vertical(top: Radius.circular(26)),
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          16,
          10,
          16,
          18 + MediaQuery.viewInsetsOf(context).bottom,
        ),
        child: SafeArea(
          top: false,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                Center(
                  child: Container(
                    width: 44,
                    height: 5,
                    margin: const EdgeInsets.only(bottom: 2),
                    decoration: BoxDecoration(
                      color: TubaliTokens.hair,
                      borderRadius: BorderRadius.circular(99),
                    ),
                  ),
                ),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.baseline,
                  textBaseline: TextBaseline.alphabetic,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Filter flats',
                      style: TextStyle(
                        fontFamily: 'Besley',
                        fontFamilyFallback: ['Noto Sans Naira', 'Georgia'],
                        fontSize: 19,
                        fontWeight: FontWeight.w700,
                        color: TubaliTokens.ink,
                      ),
                    ),
                    GestureDetector(
                      key: const Key('filters.clearAll'),
                      onTap: _clearAll,
                      behavior: HitTestBehavior.opaque,
                      child: const Padding(
                        padding: EdgeInsets.symmetric(vertical: 8),
                        child: Text(
                          'Clear all',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: TubaliTokens.brand,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                _Group(
                  label: 'State',
                  child: TubaliPillRow(
                    perRow: 3,
                    children: [
                      for (final entry in exploreStates.entries)
                        TubaliPillButton(
                          key: Key('filters.state.${entry.key}'),
                          label: entry.value,
                          minHeight: 38,
                          selected: _draft.state == entry.key,
                          onTap: () => _change(
                            _draft.state == entry.key
                                ? _draft.copyWith(clearState: true)
                                : _draft.copyWith(state: entry.key),
                          ),
                        ),
                    ],
                  ),
                ),
                TubaliTextField(
                  key: const Key('filters.city'),
                  label: 'City or neighbourhood (optional)',
                  controller: _city,
                  hintText: 'Kaduna',
                  onChanged: (text) => _change(
                    text.trim().isEmpty
                        ? _draft.copyWith(clearCity: true)
                        : _draft.copyWith(city: text.trim()),
                  ),
                ),
                _Group(
                  label: 'Bedrooms',
                  child: TubaliPillRow(
                    perRow: 5,
                    children: [
                      TubaliPillButton(
                        key: const Key('filters.beds.any'),
                        label: 'Any',
                        minHeight: 38,
                        selected: _draft.bedrooms == null,
                        onTap: () =>
                            _change(_draft.copyWith(clearBedrooms: true)),
                      ),
                      for (final n in const [1, 2, 3, 4])
                        TubaliPillButton(
                          key: Key('filters.beds.$n'),
                          label: n == 4 ? '4+' : '$n',
                          minHeight: 38,
                          selected: _draft.bedrooms == n,
                          onTap: () => _change(_draft.copyWith(bedrooms: n)),
                        ),
                    ],
                  ),
                ),
                _Group(
                  label: 'Max all-in, Year 1',
                  child: TubaliPillRow(
                    perRow: 5,
                    children: [
                      for (final (label, minor) in _budgets)
                        TubaliPillButton(
                          key: Key('filters.budget.${minor ?? 'any'}'),
                          label: label,
                          minHeight: 38,
                          selected: _draft.maxTotalYearOneMinor == minor,
                          onTap: () => _change(
                            minor == null
                                ? _draft.copyWith(clearBudget: true)
                                : _draft.copyWith(maxTotalYearOneMinor: minor),
                          ),
                        ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 10,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: TubaliTokens.hair),
                  ),
                  child: Row(
                    spacing: 10,
                    children: [
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          spacing: 1,
                          children: [
                            Text(
                              'Verified only',
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                height: 1.4,
                                color: TubaliTokens.ink,
                              ),
                            ),
                            Text(
                              'Hide pending and external listings',
                              style: TextStyle(
                                fontSize: 12,
                                height: 1.4,
                                color: TubaliTokens.muted,
                              ),
                            ),
                          ],
                        ),
                      ),
                      BrowseSwitch(
                        key: const Key('filters.verified'),
                        on: _draft.verifiedOnly,
                        onChanged: (on) =>
                            _change(_draft.copyWith(verifiedOnly: on)),
                      ),
                    ],
                  ),
                ),
                FilledButton(
                  key: const Key('filters.apply'),
                  onPressed: () => Navigator.of(context).pop(_draft),
                  child: Text(
                    flats == null
                        ? 'Show flats'
                        : 'Show $flats flat${flats == 1 ? '' : 's'}',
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

/// A sheet label (`.sheet__lbl`: 12/700 muted, 5 px above) over its controls.
class _Group extends StatelessWidget {
  const _Group({required this.label, required this.child});

  final String label;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: 5),
          child: Text(
            label,
            style: const TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              height: 1.4,
              color: TubaliTokens.muted,
            ),
          ),
        ),
        child,
      ],
    );
  }
}
