import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/core/widgets/tubali_chip_picker.dart';
import 'package:material_ui/material_ui.dart';

/// One state from `GET /api/v1/states` (R-11): 36 states and the FCT, sorted by name.
class NgState {
  const NgState({
    required this.code,
    required this.name,
    this.legalStatus = 'platform_rule',
    this.defaultRule = true,
    this.agencyCapPct,
  });

  factory NgState.fromJson(Map<String, dynamic> json) => NgState(
    code: (json['code'] ?? '').toString(),
    name: (json['name'] ?? '').toString(),
    legalStatus: (json['legal_status'] ?? 'platform_rule').toString(),
    defaultRule: json['default_rule'] == true,
    agencyCapPct: (json['agency_cap_pct'] as num?)?.toInt(),
  );

  final String code;
  final String name;
  final String legalStatus;

  /// True when the state has no pack of its own: the MaiGida default rule applies, not state law.
  final bool defaultRule;
  final int? agencyCapPct;
}

/// The three states with their own pack, shown as chips before the full list loads (or when it cannot).
const kTopStates = <NgState>[
  NgState(code: 'KD', name: 'Kaduna', defaultRule: false),
  NgState(code: 'FC', name: 'Abuja', defaultRule: false),
  NgState(code: 'LA', name: 'Lagos', defaultRule: false, legalStatus: 'law'),
];

/// The state list, read once per sign-in. Screens fall back to [kTopStates] while it loads or if it fails.
final statesProvider = FutureProvider<List<NgState>>((ref) async {
  final res = await ref.watch(dioProvider).get<Map<String, dynamic>>('/states');
  final raw = (res.data?['data'] as Map?)?['states'];
  return [
    if (raw is List)
      for (final s in raw)
        if (s is Map<String, dynamic>) NgState.fromJson(s),
  ];
});

/// The text a state row carries in the picker sheet and next to a quote verdict.
const kDefaultRuleNote = 'MaiGida default rule, not state law';

/// State chips (Kaduna, Abuja, Lagos) plus a More states chip that opens all of them with search.
/// Keys: `<keyPrefix>.pill.<code>`, `<keyPrefix>.more`, `<keyPrefix>.search`, `<keyPrefix>.row.<code>`.
class StatePicker extends ConsumerWidget {
  const StatePicker({
    super.key,
    required this.keyPrefix,
    required this.selected,
    required this.onChanged,
  });

  final String keyPrefix;
  final String? selected;
  final ValueChanged<String> onChanged;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final all = ref.watch(statesProvider);
    final list = all.value;
    final options = [
      for (final s in list == null || list.isEmpty ? kTopStates : list)
        PickOption(
          code: s.code,
          label: s.name,
          hint: s.defaultRule ? kDefaultRuleNote : null,
        ),
    ];
    final top = [
      for (final t in kTopStates) PickOption(code: t.code, label: t.name),
    ];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TubaliChipPicker(
          keyPrefix: keyPrefix,
          options: options,
          top: top,
          selected: selected,
          onChanged: onChanged,
          moreLabel: 'More states',
          sheetTitle: 'Choose a state',
          searchHint: 'Search states',
        ),
        if (all.hasError)
          TextButton(
            key: Key('$keyPrefix.retry'),
            onPressed: () => ref.invalidate(statesProvider),
            child: Text(
              'Other states did not load. Try again',
              style: AppTextStyles.caption,
            ),
          ),
      ],
    );
  }
}

/// "Kano" for `KN`, from the loaded list or the three known packs; null when the code is unknown.
String? stateNameOf(WidgetRef ref, String? code) {
  if (code == null) {
    return null;
  }
  for (final s in [...?ref.watch(statesProvider).value, ...kTopStates]) {
    if (s.code == code) {
      return s.name;
    }
  }
  return null;
}
