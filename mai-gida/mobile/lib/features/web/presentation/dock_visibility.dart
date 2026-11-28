import 'package:flutter/foundation.dart';
import 'package:flutter/rendering.dart';

/// When the wide screens' floating dock is shown. Scrolling down hides it, scrolling up, the pointer at the bottom
/// edge or keyboard focus on the dock bring it back, and a text field in use keeps it where it was.
class DockVisibility extends ChangeNotifier {
  bool _hidden = false;

  bool get hidden => _hidden;

  /// [direction] is the user's scroll direction: `reverse` is scrolling down the page.
  void onScroll(ScrollDirection direction, {bool typing = false}) {
    if (typing) {
      return;
    }
    switch (direction) {
      case ScrollDirection.reverse:
        _set(true);
      case ScrollDirection.forward:
        _set(false);
      case ScrollDirection.idle:
        break;
    }
  }

  void show() => _set(false);

  void _set(bool value) {
    if (_hidden == value) {
      return;
    }
    _hidden = value;
    notifyListeners();
  }
}
