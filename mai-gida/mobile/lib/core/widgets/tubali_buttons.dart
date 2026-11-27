import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The mock's two danger buttons, as styles on the shared [FilledButton] and [OutlinedButton].
abstract final class TubaliButtonStyles {
  /// `.cta` with `background:var(--stop)` (dispute): the primary button in the stop red.
  static final ButtonStyle danger = FilledButton.styleFrom(
    backgroundColor: TubaliTokens.stop,
    foregroundColor: Colors.white,
    shadowColor: const Color(0x3DB42318),
  );

  /// `.btn-soft` with `color:var(--stop);border-color:var(--stop-line)` (sign out).
  static final ButtonStyle dangerSoft = OutlinedButton.styleFrom(
    foregroundColor: TubaliTokens.stop,
    side: const BorderSide(color: TubaliTokens.stopLine),
  );
}
