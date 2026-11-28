import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';

import '../data/deed_highlights.dart';
import '../data/letting_view.dart';
import '../providers/lock_providers.dart';

/// The deed in plain words (MG-R9.3c): the En / Ha / Pcm toggle, the three highlights and the fee
/// lines that make up the held total. Opened from the row on screen 10 so the screen itself stays
/// as drawn in the mock.
Future<void> showDeedPlainWords(BuildContext context, LettingView view) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    backgroundColor: context.tubali.paper,
    builder: (_) => _PlainWordsSheet(view: view),
  );
}

class _PlainWordsSheet extends ConsumerWidget {
  const _PlainWordsSheet({required this.view});

  final LettingView view;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(deedLocaleProvider);
    final lines = DeedHighlights.forLocale(view, locale);
    final body = TextStyle(
      fontSize: 13,
      color: context.tubali.ink,
      height: 1.4,
    );

    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 12,
          children: [
            const Text(
              'In plain words',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            TubaliPillRow(
              perRow: 3,
              children: [
                for (final l in DeedLocale.values)
                  TubaliPillButton(
                    label: l.label,
                    selected: locale == l,
                    onTap: () {
                      HapticFeedback.selectionClick();
                      ref.read(deedLocaleProvider.notifier).set(l);
                    },
                  ),
              ],
            ),
            for (final line in lines)
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: 10,
                children: [
                  Container(
                    margin: const EdgeInsets.only(top: 6),
                    width: 9,
                    height: 9,
                    decoration: BoxDecoration(
                      color: context.tubali.ok,
                      shape: BoxShape.circle,
                    ),
                  ),
                  Expanded(
                    child: Text(
                      line,
                      key: Key('deed-highlight-${locale.code}'),
                      style: body,
                    ),
                  ),
                ],
              ),
            Divider(height: 1, color: context.tubali.hair),
            _Kv('Rent', view.rentDisplay),
            _Kv('Agent fee', view.agencyFeeDisplay),
            _Kv('Legal fee', view.legalFeeDisplay),
            _Kv('Caution', view.cautionDisplay),
            _Kv('Total in hold', view.totalHoldDisplay, strong: true),
          ],
        ),
      ),
    );
  }
}

class _Kv extends StatelessWidget {
  const _Kv(this.label, this.value, {this.strong = false});

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 13.5)),
        Text(
          value,
          style: TextStyle(
            fontFamily: 'IBM Plex Mono',
            fontFamilyFallback: const ['Noto Sans Naira'],
            fontSize: 13.5,
            fontWeight: strong ? FontWeight.w700 : FontWeight.w500,
          ),
        ),
      ],
    );
  }
}
