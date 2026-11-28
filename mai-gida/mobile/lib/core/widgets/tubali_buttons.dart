import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The mock's two danger buttons, as styles on the shared [FilledButton] and [OutlinedButton].
abstract final class TubaliButtonStyles {
  /// `.cta`: [fill] with the mock's exact `box-shadow:0 6px 16px` in [shadow]. Material's elevation shadow cannot
  /// take an offset or a blur, so the fill and the shadow are drawn by a [ButtonStyle.backgroundBuilder] and the
  /// Material itself is transparent with no elevation. Disabled buttons get the flat 12% ink fill, no shadow.
  static ButtonStyle cta({required Color fill, required Color shadow}) {
    return FilledButton.styleFrom(
      backgroundColor: Colors.transparent,
      disabledBackgroundColor: Colors.transparent,
      elevation: 0,
      shadowColor: Colors.transparent,
    ).copyWith(
      backgroundBuilder: (context, states, child) {
        final enabled = !states.contains(WidgetState.disabled);
        return DecoratedBox(
          decoration: BoxDecoration(
            color: enabled ? fill : context.tubali.ink.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(14),
            boxShadow: enabled
                ? [
                    BoxShadow(
                      color: shadow,
                      offset: const Offset(0, 6),
                      blurRadius: 16,
                    ),
                  ]
                : null,
          ),
          child: child,
        );
      },
    );
  }

  /// `.cta` with `background:var(--stop)` (dispute): the primary button in the stop red.
  static ButtonStyle danger(BuildContext context) => cta(
    fill: context.tubali.stop,
    shadow: const Color(0x3DB42318),
  ).merge(FilledButton.styleFrom(foregroundColor: Colors.white));

  /// `.btn-soft` with `color:var(--stop);border-color:var(--stop-line)` (sign out).
  static ButtonStyle dangerSoft(BuildContext context) =>
      OutlinedButton.styleFrom(
        foregroundColor: context.tubali.stopInk,
        side: BorderSide(color: context.tubali.stopLine),
      );
}
