/// The human resolver's exact-sum split over the frozen hold (MG-R7.4, MGP9).
///
/// Every field is integer kobo. The resolver screen sums them with plain integer arithmetic and the
/// submit stays disabled until they sum exactly to the remaining hold; the server refuses any total
/// off by even one kobo with zero ledger rows.
class ResolveAllocation {
  const ResolveAllocation({
    required this.buyer,
    required this.seller,
    required this.carrier,
    required this.platform,
  });

  /// Refund to the tenant (the payer).
  final int buyer;

  /// Payout to the landlord.
  final int seller;

  /// Payout to the agent (the carrier).
  final int carrier;

  /// Payout to the platform.
  final int platform;

  int get total => buyer + seller + carrier + platform;

  /// What is left of the frozen hold after this split (zero when it balances).
  int leftToAllocate(int holdMinor) => holdMinor - total;

  Map<String, int> toJson() => {
        'buyer': buyer,
        'seller': seller,
        'carrier': carrier,
        'platform': platform,
      };
}