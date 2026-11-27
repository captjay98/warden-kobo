import 'package:flutter/widgets.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';

/// A text controller for a typed Naira amount: every change is grouped as "1,200,000", as the mock
/// shows it. `Naira.minorFromNairaInput` already strips the commas when the amount is read.
///
/// It formats in the controller because the shared `TubaliTextField` takes no input formatters.
class ThousandsController extends TextEditingController {
  ThousandsController({super.text});

  @override
  set value(TextEditingValue newValue) {
    super.value = const ThousandsFormatter().formatEditUpdate(
      super.value,
      newValue,
    );
  }
}
