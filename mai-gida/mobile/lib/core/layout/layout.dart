import 'package:material_ui/material_ui.dart';

/// The three layouts of `web-mock-notes.md`. Under 600 dp is the phone, exactly as before.
enum LayoutClass {
  phone,

  /// 600 to 959 dp: one pane and the floating dock.
  tablet,

  /// 960 dp and up: the two-pane workspace.
  workspace;

  static const double tabletFrom = 600;
  static const double workspaceFrom = 960;

  static LayoutClass of(double width) => width < tabletFrom
      ? phone
      : width < workspaceFrom
      ? tablet
      : workspace;

  static LayoutClass ofContext(BuildContext context) =>
      of(MediaQuery.sizeOf(context).width);

  bool get isWide => this != phone;
}

/// The web mock's one spacing scale (4, 8, 12, 16, 24, 32, 48). Phone widgets keep `TubaliTokens`.
abstract final class Space {
  static const double s1 = 4;
  static const double s2 = 8;
  static const double s3 = 12;
  static const double s4 = 16;
  static const double s5 = 24;
  static const double s6 = 32;
  static const double s7 = 48;

  /// Widest a page grows (the mock's 1440 frame less its side padding).
  static const double maxContent = 1440;

  /// Height the floating dock needs kept clear under scrolling content (mock: 128 px safe padding).
  static const double dockSafe = 128;
}
