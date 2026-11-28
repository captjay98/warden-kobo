/// A refund the server has queued for money it could not use: `underpaid`, `overpaid`, `paid_late` or `cannot_fund`.
class TransferRefund {
  const TransferRefund({required this.reason, required this.amountDisplay});

  final String reason;
  final String amountDisplay;
}

/// What has come in so far (`transfer` on the checkout reply and on `GET /lettings/{ref}`): part payments are held
/// as receipts and only the full total funds the hold.
class TransferView {
  const TransferView({
    this.state = 'awaiting',
    this.pendingDisplay,
    this.remainingDisplay,
    this.refunds = const [],
  });

  factory TransferView.fromJson(Map<String, dynamic> json) => TransferView(
    state: (json['state'] ?? 'awaiting').toString(),
    pendingDisplay: json['pending_display']?.toString(),
    remainingDisplay: json['remaining_display']?.toString(),
    refunds: [
      for (final r in (json['refunds'] as List? ?? const []))
        if (r is Map)
          TransferRefund(
            reason: (r['reason'] ?? '').toString(),
            amountDisplay: (r['amount_display'] ?? '').toString(),
          ),
    ],
  );

  /// `awaiting`, `partial`, `underpaid`, `refund_due` or `paid`.
  final String state;
  final String? pendingDisplay;
  final String? remainingDisplay;
  final List<TransferRefund> refunds;

  bool get isPartial => state == 'partial';

  /// The flat was taken before the money could fund it: the whole balance is queued to go back.
  bool get isRefundDue => state == 'refund_due';
}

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
    this.transfer = const TransferView(),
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

  /// What has been received so far, and any refund queued.
  final TransferView transfer;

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
      transfer: json['transfer'] is Map<String, dynamic>
          ? TransferView.fromJson(json['transfer'] as Map<String, dynamic>)
          : const TransferView(),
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
    transfer: transfer,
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
