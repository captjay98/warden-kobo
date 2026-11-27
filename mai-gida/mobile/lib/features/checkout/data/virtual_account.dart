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
  });

  final String bankName;
  final String accountNumber;
  final String accountName;
  final int expectedMinor;
  final String expectedDisplay;

  /// `pending` until the transfer settles, then `funded`.
  final String status;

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

  bool get isFunded => status == 'funded';

  /// "9910 283 741" — a NIP account read out loud, grouped in threes.
  String get accountNumberSpaced {
    final digits = accountNumber.replaceAll(RegExp(r'\D'), '');
    if (digits.isEmpty) {
      return accountNumber;
    }
    final buffer = StringBuffer();
    for (var i = 0; i < digits.length; i++) {
      if (i > 0 && i % 3 == 0) {
        buffer.write(' ');
      }
      buffer.write(digits[i]);
    }
    return buffer.toString();
  }
}
