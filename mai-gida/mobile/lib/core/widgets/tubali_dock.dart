import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_buttons.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';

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
    this.glass = false,
  });

  /// A glass dock (the mock's `.gdock`) for a screen whose content scrolls under it; pair it with
  /// `TubaliDockOverlay`. The button stays solid.
  final bool glass;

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
    return tubaliDockSurface(
      context: context,
      glass: glass,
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
            style: primaryDanger ? TubaliButtonStyles.danger(context) : null,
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
    );
  }
}

/// The surface of a bottom dock: the solid paper bar with its hairline, or the mock's `.gdock`
/// (86% paper over a blur, 24 px top corners) when [glass]. Used by every dock so they match.
Widget tubaliDockSurface({
  required BuildContext context,
  required bool glass,
  required Widget child,
}) {
  const pad = EdgeInsets.fromLTRB(16, 12, 16, 18);
  if (!glass) {
    return SafeArea(
      top: false,
      child: Container(
        padding: pad,
        decoration: BoxDecoration(
          color: context.tubali.paper,
          border: Border(top: BorderSide(color: context.tubali.hair)),
        ),
        child: child,
      ),
    );
  }
  return TubaliGlass(
    fill: context.tubali.glassFill,
    solid: context.tubali.glassSolid,
    radius: const BorderRadius.vertical(top: Radius.circular(24)),
    child: SafeArea(
      top: false,
      child: Padding(padding: pad.copyWith(bottom: 20), child: child),
    ),
  );
}
