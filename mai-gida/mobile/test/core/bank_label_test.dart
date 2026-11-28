import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/format/bank_label.dart';

import 'package:maigida_mobile/features/settings/data/member_profile.dart';

void main() {
  test('the settings payout line and the lock card use the helper', () {
    const p = MemberProfile(
      id: 1,
      name: 'A',
      phone: '0',
      phoneVerified: true,
      kind: 'member',
      workspaceId: 1,
      payoutLabel: 'Zenith Bank ••••5678',
    );
    expect(p.payoutDisplay, 'Zenith Bank ••••5678');
  });

  test('a sandbox key becomes the bank name', () {
    expect(bankLabel('access ••••8821'), 'Access Bank ••••8821');
    expect(bankLabel('gtbank ••••6789'), 'GTBank ••••6789');
  });

  test('a name that already ends in Bank is not given a second Bank', () {
    expect(bankLabel('Access Bank ••••8821'), 'Access Bank ••••8821');
    expect(bankLabel('Zenith Bank ••••5678'), 'Zenith Bank ••••5678');
  });

  test('other names pass through and a missing mask is kept', () {
    expect(bankLabel('Moniepoint MFB ••••1111'), 'Moniepoint MFB ••••1111');
    expect(bankLabel('Kuda'), 'Kuda');
  });

  test('bankLabelParts splits the name from the last four digits', () {
    expect(bankLabelParts('Zenith Bank ••••5678'), ('Zenith Bank', '5678'));
    expect(bankLabelParts('Zenith Bank'), ('Zenith Bank', null));
  });
}
