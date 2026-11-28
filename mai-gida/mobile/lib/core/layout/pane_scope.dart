import 'package:material_ui/material_ui.dart';

/// Marks a phone screen that is shown inside a wide-screen pane or workspace. The screen keeps its data and
/// actions but drops the phone chrome: no title band (the pane has its own heading), content starting at
/// the top instead of sitting at the bottom of a tall box.
class PaneScope extends InheritedWidget {
  const PaneScope({super.key, required super.child});

  static bool of(BuildContext context) =>
      context.getInheritedWidgetOfExactType<PaneScope>() != null;

  @override
  bool updateShouldNotify(PaneScope oldWidget) => false;
}
