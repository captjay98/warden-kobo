/// The tenant's single-use handover codes (MG-R7.1, R22.11).
///
/// The plaintext digits exist only inside the response that issues them and are held only in the
/// tenant's handover screen state — never stored, logged or re-sent.
class CodePair {
  const CodePair({required this.release, required this.reject});

  /// Pays the landlord the rent and the agent the capped fee (Row 8).
  final String release;

  /// Full refund to the tenant, ₦0 to the agent (Row 18).
  final String reject;

  factory CodePair.fromJson(Map<String, dynamic> json) => CodePair(
        release: (json['release'] ?? '').toString(),
        reject: (json['reject'] ?? '').toString(),
      );
}