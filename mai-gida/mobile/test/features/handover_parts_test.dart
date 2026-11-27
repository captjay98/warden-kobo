import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/handover/presentation/handover_parts.dart';

void main() {
  test('NairaInputFormatter groups whole naira and drops other characters', () {
    const f = NairaInputFormatter();
    String run(String t) => f
        .formatEditUpdate(TextEditingValue.empty, TextEditingValue(text: t))
        .text;
    expect(run('1320000'), '₦1,320,000');
    expect(run('₦0'), '₦0');
    expect(run('007'), '₦7');
    expect(run('abc'), '');
  });

  test('monthSpan and reminderMonth read the tenancy dates', () {
    expect(monthSpan('2026-12-01', '2027-11-30'), 'Dec 2026–Nov 2027');
    expect(reminderMonth('2027-11-30'), 'Oct 2027');
    expect(reminderMonth('2027-01-15'), 'Dec 2026');
    expect(monthSpan(null, null, fallback: 'x'), 'x');
  });
}
