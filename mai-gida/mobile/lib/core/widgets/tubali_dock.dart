import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_buttons.dart';

/// Ergonomic thumb-zone primary action dock pinned to the bottom of mobile screens.
class TubaliThumbDock extends StatelessWidget {
  const TubaliThumbDock({
    super.key,
    required this.primaryLabel,
    required this.onPrimaryPressed,
    this.primaryKey,
    this.secondaryLabel,
    this.onSecondaryPressed,
    this.secondaryKey,
    this.helperText,
    this.primaryDanger = false,
  });

  /// The mock's red `.cta` on the dispute screen (`background:var(--stop)`).
  final bool primaryDanger;

  final String primaryLabel;
  final VoidCallback? onPrimaryPressed;
  final Key? primaryKey;
  final String? secondaryLabel;
  final VoidCallback? onSecondaryPressed;
  final Key? secondaryKey;
  final String? helperText;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 18),
        decoration: const BoxDecoration(
          color: TubaliTokens.paper,
          border: Border(top: BorderSide(color: TubaliTokens.hair)),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (helperText != null) ...[
              Text(
                helperText!,
                style: Theme.of(context).textTheme.bodySmall,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: TubaliTokens.s2),
            ],
            FilledButton(
              key: primaryKey,
              style: primaryDanger ? TubaliButtonStyles.danger : null,
              onPressed: onPrimaryPressed == null
                  ? null
                  : () {
                      HapticFeedback.mediumImpact();
                      onPrimaryPressed!();
                    },
              child: Text(primaryLabel),
            ),
            if (secondaryLabel != null && onSecondaryPressed != null) ...[
              const SizedBox(height: TubaliTokens.s2),
              OutlinedButton(
                key: secondaryKey,
                onPressed: () {
                  HapticFeedback.selectionClick();
                  onSecondaryPressed!();
                },
                child: Text(secondaryLabel!),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
