/// One dedicated NIP virtual account issued for a letting (MG-R6, design §10).
///
/// `POST /api/v1/lettings/{ref}/checkout` returns the bank, the exact amount and its ready Naira
/// display string — the client never builds a Naira figure itself.
class VirtualAccount {
  const VirtualAccount({
    required this.bankName,
    required this.accountNumber,
    required this.accountName,
    required this.expectedMinor,
    required this.expectedDisplay,
    required this.status,
    this.remaining,
  });

  final String bankName;
  final String accountNumber;
  final String accountName;
  final int expectedMinor;
  final String expectedDisplay;

  /// `pending` until the transfer settles, then `funded`.
  final String status;

  /// Time left before the account expires (30 minutes after issue), worked out when the reply arrived;
  /// null from a server that sends no `expires_at`.
  final Duration? remaining;

  factory VirtualAccount.fromJson(Map<String, dynamic> json) {
    return VirtualAccount(
      bankName: (json['bank_name'] ?? 'Dedicated account').toString(),
      accountNumber: (json['account_number'] ?? '').toString(),
      accountName: (json['account_name'] ?? '').toString(),
      expectedMinor: json['expected_minor'] is int
          ? json['expected_minor'] as int
          : 0,
      expectedDisplay: (json['expected_display'] ?? '₦0').toString(),
      status: (json['status'] ?? 'pending').toString(),
    );
  }

  VirtualAccount withRemaining(Duration? left) => VirtualAccount(
    bankName: bankName,
    accountNumber: accountNumber,
    accountName: accountName,
    expectedMinor: expectedMinor,
    expectedDisplay: expectedDisplay,
    status: status,
    remaining: left,
  );

  bool get isFunded => status == 'funded';

  /// "9910 283 741" — a 10-digit NUBAN as the mock groups it: four digits, then threes.
  String get accountNumberSpaced {
    final digits = accountNumber.replaceAll(RegExp(r'\D'), '');
    if (digits.length <= 4) {
      return digits.isEmpty ? accountNumber : digits;
    }
    final buffer = StringBuffer(digits.substring(0, 4));
    for (var i = 4; i < digits.length; i += 3) {
      buffer
        ..write(' ')
        ..write(
          digits.substring(i, i + 3 > digits.length ? digits.length : i + 3),
        );
    }
    return buffer.toString();
  }
}
