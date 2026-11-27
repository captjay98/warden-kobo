/// Outcomes of `/api/v1/verifications/*` (design §8: `VerificationResource`).
///
/// Only the honest status word and masked evidence — never a full NUBAN, NIN or hash (R7.4).
library;

/// The landlord's NUBAN + NIN bank identity check (MG-R4.1).
class BankIdentity {
  const BankIdentity({
    required this.id,
    required this.status,
    required this.bank,
    required this.accountNumberMasked,
    required this.accountName,
    required this.provider,
    this.verifiedAt,
  });

  factory BankIdentity.fromJson(Map<String, dynamic> json) => BankIdentity(
    id: (json['id'] as num?)?.toInt() ?? 0,
    status: (json['status'] ?? '').toString(),
    bank: (json['bank'] ?? '').toString(),
    accountNumberMasked: (json['account_number_masked'] ?? '').toString(),
    accountName: (json['account_name'] ?? '').toString(),
    provider: (json['provider'] ?? '').toString(),
    verifiedAt: json['verified_at']?.toString(),
  );

  final int id;
  final String status;
  final String bank;
  final String accountNumberMasked;
  final String accountName;
  final String provider;
  final String? verifiedAt;

  bool get isVerified => status == 'verified' || status == 'matched';
}

/// The name a NUBAN resolves to, before anything is saved (screen 04). The number only ever comes back masked.
class ResolvedAccount {
  const ResolvedAccount({
    required this.accountName,
    required this.bank,
    required this.accountNumberMasked,
    required this.nameMatchesProfile,
  });

  factory ResolvedAccount.fromJson(Map<String, dynamic> json) =>
      ResolvedAccount(
        accountName: (json['account_name'] ?? '').toString(),
        bank: (json['bank'] ?? '').toString(),
        accountNumberMasked: (json['account_number_masked'] ?? '').toString(),
        nameMatchesProfile: json['name_matches_profile'] == true,
      );

  final String accountName;
  final String bank;
  final String accountNumberMasked;

  /// True when the account name is the member's own registered name: the mock's "Matched" chip.
  final bool nameMatchesProfile;
}

/// A property proof — one of the three flexible paths (MG-R4.2).
class PropertyProof {
  const PropertyProof({
    required this.id,
    required this.status,
    required this.proofType,
    required this.propertyFingerprint,
    required this.verifiedOwnerName,
    required this.verifiedAddress,
    this.verifiedAt,
  });

  factory PropertyProof.fromJson(Map<String, dynamic> json) => PropertyProof(
    id: (json['id'] as num?)?.toInt() ?? 0,
    status: (json['status'] ?? '').toString(),
    proofType: (json['proof_type'] ?? '').toString(),
    propertyFingerprint: (json['property_fingerprint'] ?? '').toString(),
    verifiedOwnerName: (json['verified_owner_name'] ?? '').toString(),
    verifiedAddress: (json['verified_address'] ?? '').toString(),
    verifiedAt: json['verified_at']?.toString(),
  );

  final int id;
  final String status;
  final String proofType;
  final String propertyFingerprint;
  final String verifiedOwnerName;
  final String verifiedAddress;
  final String? verifiedAt;

  bool get isVerified => status == 'verified';
}

/// What a DisCo says about a meter before it is bound (`POST /verifications/property/meter/lookup`).
class MeterLookup {
  const MeterLookup({
    required this.disco,
    required this.meterMasked,
    required this.holderName,
    required this.address,
    required this.activeLettings,
  });

  factory MeterLookup.fromJson(Map<String, dynamic> json) => MeterLookup(
    disco: (json['disco'] ?? '').toString(),
    meterMasked: (json['meter_masked'] ?? '').toString(),
    holderName: (json['holder_name'] ?? '').toString(),
    address: (json['address'] ?? '').toString(),
    activeLettings: (json['active_lettings'] as num?)?.toInt() ?? 0,
  );

  final String disco;
  final String meterMasked;
  final String holderName;
  final String address;
  final int activeLettings;
}

/// The three property-proof paths the UI offers (Option A / B / C).
enum PropertyProofPath {
  meter('prepaid_meter', 'Prepaid meter'),
  bill('utility_bill', 'Utility bill'),
  liveVideo('live_video', 'Live video');

  const PropertyProofPath(this.apiValue, this.label);

  final String apiValue;
  final String label;
}
