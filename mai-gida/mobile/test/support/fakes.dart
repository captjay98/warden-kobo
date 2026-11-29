import 'package:maigida_mobile/features/states/states.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/auth/data/auth_models.dart';
import 'package:maigida_mobile/features/auth/data/auth_repository.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/data/lettings_repository.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/data/quotes_repository.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';
import 'package:maigida_mobile/features/verification/data/verification_repository.dart';

/// Records every call the auth screens make; never touches the network.
class FakeAuthRepository implements AuthRepository {
  final List<Map<String, String>> registerCalls = [];
  final List<Map<String, String>> loginCalls = [];
  final List<String> otpCalls = [];

  ApiFailure? registerError;
  ApiFailure? loginError;
  ApiFailure? otpError;

  AuthUser user = const AuthUser(
    id: 7,
    name: 'Hajiya Amina Sani',
    phone: '08034421908',
    phoneVerified: false,
    kind: 'member',
    workspaceId: 1,
  );

  @override
  Future<AuthSession> register({
    required String name,
    required String phone,
    required String password,
  }) async {
    registerCalls.add({'name': name, 'phone': phone, 'password': password});
    if (registerError != null) {
      throw registerError!;
    }
    return AuthSession(token: '1|register-token', user: user);
  }

  @override
  Future<AuthSession> login({
    required String phone,
    required String password,
  }) async {
    loginCalls.add({'phone': phone, 'password': password});
    if (loginError != null) {
      throw loginError!;
    }
    return AuthSession(token: '1|login-token', user: user);
  }

  @override
  Future<AuthUser> verifyOtp({required String code}) async {
    otpCalls.add(code);
    if (otpError != null) {
      throw otpError!;
    }
    return AuthUser(
      id: user.id,
      name: user.name,
      phone: user.phone,
      phoneVerified: true,
      kind: user.kind,
      workspaceId: user.workspaceId,
    );
  }

  @override
  Future<AuthUser> me() async => user;

  @override
  Future<void> logout() async {}
}

/// Records every call the verification screens make; never touches the network.
class FakeVerificationRepository implements VerificationRepository {
  final List<Map<String, Object?>> bankCalls = [];
  final List<Map<String, String>> meterCalls = [];
  final List<Map<String, Object?>> billCalls = [];
  final List<Map<String, Object?>> liveCalls = [];

  ApiFailure? bankError;
  ApiFailure? meterError;
  bool bankIsMatched = false;

  @override
  Future<bool> bankMatched() async => bankIsMatched;

  /// The bank list the picker shows; 8 popular first, then the rest, like the server.
  BankList bankList = const BankList(
    banks: [
      Bank(code: '044', name: 'Access Bank', popular: true),
      Bank(code: '058', name: 'GTBank', popular: true),
      Bank(code: '057', name: 'Zenith Bank', popular: true),
      Bank(code: '999991', name: 'Opay', type: 'fintech', popular: true),
      Bank(code: '301', name: 'Jaiz Bank', type: 'non_interest'),
      Bank(code: '000026', name: 'TAJBank', type: 'non_interest'),
      Bank(code: '50211', name: 'Kuda', type: 'fintech'),
    ],
  );
  int bankListCalls = 0;
  String? resolvedNameMatch;
  String? resolvedNextStep;
  String? identityLabel;

  @override
  Future<BankList> banks() async {
    bankListCalls++;
    return bankList;
  }

  final List<Map<String, String>> resolveCalls = [];

  /// The name every NUBAN resolves to in tests, and whether it is the member's own.
  String resolvedName = 'Chinedu Eze';
  bool resolvedMatchesProfile = true;

  @override
  Future<ResolvedAccount> resolveBank({
    required String bank,
    required String accountNumber,
  }) async {
    resolveCalls.add({'bank': bank, 'account_number': accountNumber});
    if (bankError != null) {
      throw bankError!;
    }
    return ResolvedAccount(
      accountName: resolvedName,
      bank: bank,
      accountNumberMasked:
          '••••••${accountNumber.substring(accountNumber.length - 4)}',
      nameMatchesProfile: resolvedMatchesProfile,
      nameMatch: resolvedNameMatch,
      nextStep: resolvedNextStep,
    );
  }

  @override
  Future<BankIdentity> verifyBank({
    required String bank,
    required String accountNumber,
    required String nin,
  }) async {
    bankCalls.add({'bank': bank, 'account_number': accountNumber, 'nin': nin});
    if (bankError != null) {
      throw bankError!;
    }
    return BankIdentity(
      id: 1,
      status: 'verified',
      bank: bank,
      accountNumberMasked:
          '••••••${accountNumber.substring(accountNumber.length - 4)}',
      accountName: resolvedName,
      provider: 'sandbox',
      verifiedAt: '2027-01-01T00:00:00Z',
      label: identityLabel,
    );
  }

  final List<Map<String, String>> lookupCalls = [];
  int lookupActiveLettings = 0;

  @override
  Future<MeterLookup> lookupMeter({
    required String disco,
    required String meterNumber,
    String? unitLabel,
  }) async {
    lookupCalls.add({
      'disco': disco,
      'meter_number': meterNumber,
      'unit_label': ?unitLabel,
    });
    return MeterLookup(
      disco: 'KAEDCO',
      meterMasked: '••••••••4455',
      holderName: 'Aisha Bello',
      address: '12 Barnawa GRA, Kaduna',
      activeLettings: lookupActiveLettings,
    );
  }

  @override
  Future<PropertyProof> verifyMeter({
    required String disco,
    required String meterNumber,
    String? unitLabel,
  }) async {
    meterCalls.add({
      'disco': disco,
      'meter_number': meterNumber,
      'unit_label': ?unitLabel,
    });
    if (meterError != null) {
      throw meterError!;
    }
    return _proof('prepaid_meter', 'Aisha Bello', '12 Barnawa GRA, Kaduna');
  }

  @override
  Future<PropertyProof> verifyBill({
    required String mediaKey,
    required String state,
    required String lga,
    required String streetAddress,
    String? unitLabel,
  }) async {
    billCalls.add({
      'media_key': mediaKey,
      'state': state,
      'lga': lga,
      'street_address': streetAddress,
      'unit_label': unitLabel,
    });
    return _proof('utility_bill', 'Aisha Bello', '$streetAddress, $lga');
  }

  @override
  Future<PropertyProof> verifyLiveVideo({
    required String mediaKey,
    required String captureSource,
    required double lat,
    required double lng,
    required String state,
    required String lga,
    required String streetAddress,
    String? unitLabel,
  }) async {
    liveCalls.add({
      'media_key': mediaKey,
      'capture_source': captureSource,
      'lat': lat,
      'lng': lng,
      'state': state,
      'lga': lga,
      'street_address': streetAddress,
      'unit_label': unitLabel,
    });
    return _proof('live_video', 'Aisha Bello', '$streetAddress, $lga');
  }

  PropertyProof _proof(String type, String owner, String address) =>
      PropertyProof(
        id: 9,
        status: 'verified',
        proofType: type,
        propertyFingerprint: 'FP-45018829',
        verifiedOwnerName: owner,
        verifiedAddress: address,
        verifiedAt: '2027-01-01T00:00:00Z',
      );
}

/// A verified Tier-1 direct listing fixture.
Listing sampleListing({
  int id = 12,
  String title = '2-bed flat, Barnawa GRA',
  String source = 'direct',
  String verificationStatus = 'verified',
  String status = 'available',
  VerifiedBy? verified,
  ListedBy? listedBy,
  ListingLandlord? landlord,
  List<ListingPhoto> photos = const [],
}) => Listing(
  id: id,
  title: title,
  source: source,
  verificationStatus: verificationStatus,
  status: status,
  state: 'KD',
  city: 'Kaduna',
  neighborhood: 'Barnawa GRA',
  streetAddress: '12 Kachia Road',
  unitLabel: 'Flat B',
  bedrooms: 2,
  rentMinor: 120000000,
  agencyFeeMinor: 12000000,
  legalFeeMinor: 12000000,
  cautionMinor: 5000000,
  totalYearOneMinor: 149000000,
  rentDisplay: '₦1,200,000',
  agencyFeeDisplay: '₦120,000',
  legalFeeDisplay: '₦120,000',
  cautionDisplay: '₦50,000',
  totalYearOneDisplay: '₦1,490,000',
  sourceName: '',
  sourceUrl: '',
  verified: verified,
  listedBy: listedBy,
  landlord: landlord,
  photos: photos,
);

/// A Tier-2 external, unverified listing fixture (external feed or pasted import).
Listing sampleExternalListing({int id = 44}) => Listing(
  id: id,
  title: '3-bed flat, Yaba (Jiji)',
  source: 'imported',
  verificationStatus: 'external_unverified',
  status: 'available',
  state: 'LA',
  city: 'Lagos',
  neighborhood: 'Yaba',
  streetAddress: '5 Herbert Macaulay Way',
  unitLabel: '',
  bedrooms: 3,
  rentMinor: 250000000,
  agencyFeeMinor: 37500000,
  legalFeeMinor: 25000000,
  cautionMinor: 20000000,
  totalYearOneMinor: 332500000,
  rentDisplay: '₦2,500,000',
  agencyFeeDisplay: '₦375,000',
  legalFeeDisplay: '₦250,000',
  cautionDisplay: '₦200,000',
  totalYearOneDisplay: '₦3,325,000',
  sourceName: 'Jiji (pasted)',
  sourceUrl: 'https://jiji.ng/yaba-flat',
);

/// A signed-in session for tests that need a viewer id (e.g. One-Tap Lock).
class FakeAuthSession extends AuthSessionController {
  FakeAuthSession({
    this.user = const AuthUser(
      id: 5,
      name: 'Tenant',
      phone: '08034421908',
      phoneVerified: true,
      kind: 'member',
      workspaceId: 1,
    ),
  });

  final AuthUser user;

  @override
  AuthUser? build() => user;
}

/// Records every call the Explore screens make; never touches the network.
class FakeExploreRepository implements ExploreRepository {
  final List<ExploreFilters> exploreCalls = [];
  final List<PublishListingInput> publishCalls = [];
  final List<int> findCalls = [];

  List<Listing> listings = [sampleListing()];
  Listing? found;
  Listing published = sampleListing(
    id: 99,
    verificationStatus: 'pending_verification',
  );

  ApiFailure? exploreError;
  ApiFailure? findError;
  ApiFailure? publishError;

  @override
  Future<List<Listing>> explore(ExploreFilters filters) async {
    exploreCalls.add(filters);
    if (exploreError != null) {
      throw exploreError!;
    }
    return listings;
  }

  @override
  Future<Listing> find(int id) async {
    findCalls.add(id);
    if (findError != null) {
      throw findError!;
    }
    return found ?? sampleListing(id: id);
  }

  @override
  Future<Listing> publish(PublishListingInput input) async {
    publishCalls.add(input);
    if (publishError != null) {
      throw publishError!;
    }
    return published;
  }

  final List<List<String>> attachCalls = [];
  ApiFailure? attachError;

  @override
  Future<List<ListingPhoto>> attachPhotos(int id, List<String> keys) async {
    attachCalls.add(keys);
    if (attachError != null) {
      throw attachError!;
    }
    return [
      for (var i = 0; i < keys.length; i++)
        ListingPhoto(id: 40 + i, url: 'https://x.test/p$i', w: 1600, h: 1200),
    ];
  }
}

/// Records every call the quote-check and importer screens make; never touches the network.
class FakeQuotesRepository implements QuotesRepository {
  final List<Map<String, String?>> checkCalls = [];
  final List<Map<String, String?>> importCalls = [];

  /// The server's real answer for the mock text on Lagos (`fix-3-server-rules.md` section 1).
  QuoteAudit audit = const QuoteAudit(
    id: 1,
    verdict: 'flagged',
    violations: [
      QuoteViolation(
        code: 'agency_over_cap',
        message: 'Agency fee of 15% exceeds the Lagos State cap of 10%.',
        label: 'Over 10% Lagos law',
        legalStatus: 'law',
      ),
      QuoteViolation(
        code: 'caution_deposit_refused',
        message: 'Caution deposits are banned in Lagos.',
        label: 'Banned in Lagos',
        legalStatus: 'law',
      ),
      QuoteViolation(
        code: 'inspection_fee_refused',
        message: 'Inspection fees are banned in Lagos.',
        label: 'Banned in Lagos',
        legalStatus: 'law',
      ),
    ],
    blockedFeesMinor: 59000000,
    lines: [
      QuoteLine(
        key: 'rent',
        label: 'Rent',
        display: '₦2,500,000',
        status: 'ok',
        amountMinor: 250000000,
        legalMinor: 250000000,
      ),
      QuoteLine(
        key: 'agency',
        label: 'Agency 15%',
        display: '₦375,000',
        status: 'over_cap',
        amountMinor: 37500000,
        legalMinor: 25000000,
      ),
      QuoteLine(
        key: 'legal',
        label: 'Legal 10%',
        display: '₦250,000',
        status: 'ok',
        amountMinor: 25000000,
        legalMinor: 25000000,
      ),
      QuoteLine(
        key: 'caution',
        label: 'Caution',
        display: '₦200,000',
        status: 'refused',
        amountMinor: 20000000,
      ),
      QuoteLine(
        key: 'inspection',
        label: 'Inspection',
        display: '₦15,000',
        status: 'refused',
        amountMinor: 1500000,
      ),
    ],
    legalTotalDisplay: '₦3,000,000',
    savingsDisplay: '₦340,000',
    savingsMinor: 34000000,
    ruleLegalStatus: 'law',
  );

  ImportResult importResult = ImportResult(
    card: const ImportedCard(
      title: '3-bed flat, Yaba (Jiji)',
      sourceName: 'Jiji (pasted)',
      sourceUrl: 'https://jiji.ng/yaba-flat',
      verdict: 'flagged',
      city: 'Lagos',
      neighborhood: 'Yaba',
      bedrooms: 3,
      rentDisplay: '₦2,500,000',
      agencyDisplay: '15%',
      legalDisplay: '10%',
      cautionDisplay: '₦200,000',
    ),
    audit: const QuoteAudit(
      id: 1,
      verdict: 'flagged',
      violations: [],
      blockedFeesMinor: 34000000,
    ),
    invite: const ImportedInvite(
      token: 'abcdef123456',
      url: 'https://maigida.app/l/abcdef123456',
      message:
          'Hi, I saw your 3-bed flat in Yaba. Complete a quick MaiGida check.',
    ),
  );

  ApiFailure? checkError;
  ApiFailure? importError;

  @override
  Future<QuoteAudit> check(String text, {String? state}) async {
    checkCalls.add({'text': text, 'state': state});
    if (checkError != null) {
      throw checkError!;
    }
    return audit;
  }

  @override
  Future<ImportResult> importListing(
    String rawText, {
    String? state,
    String? sourceUrl,
    int? listingId,
  }) async {
    importCalls.add({
      'raw_text': rawText,
      'state': state,
      'source_url': sourceUrl,
      'listing_id': listingId?.toString(),
    });
    if (importError != null) {
      throw importError!;
    }
    return importResult;
  }
}

/// Records every call the letting-draft screens make; never touches the network.
class FakeLettingsRepository implements LettingsRepository {
  final List<Map<String, Object?>> draftCalls = [];

  Letting letting = const Letting(
    ref: 'MG-KD-AB12CD',
    state: 'KD',
    dealState: null,
    listingId: 12,
    rentDisplay: '₦1,200,000',
    agencyFeeDisplay: '₦120,000',
    legalFeeDisplay: '₦120,000',
    cautionDisplay: '₦50,000',
    totalHoldDisplay: '₦1,490,000',
    tenancyStartDate: '2027-01-01',
    tenancyEndDate: '2027-12-31',
  );

  ApiFailure? draftError;

  @override
  Future<Letting> draft({
    int? listingId,
    Map<String, dynamic>? listing,
    String? tenantPhone,
    required String tenancyStartDate,
    required String tenancyEndDate,
    int? agentId,
    int? inspectionMinor,
    int? advanceRentMonths,
  }) async {
    draftCalls.add({
      'listing': listing,
      'listing_id': listingId,
      'tenant_phone': tenantPhone,
      'tenancy_start_date': tenancyStartDate,
      'tenancy_end_date': tenancyEndDate,
      'agent_id': agentId,
      'inspection_minor': inspectionMinor,
      'advance_rent_months': advanceRentMonths,
    });
    if (draftError != null) {
      throw draftError!;
    }
    return letting;
  }
}

/// A short, name-sorted slice of `GET /states`: three own packs and some default-rule states.
const testStates = <NgState>[
  NgState(code: 'AB', name: 'Abia'),
  NgState(code: 'FC', name: 'Abuja', defaultRule: false, agencyCapPct: 10),
  NgState(code: 'KD', name: 'Kaduna', defaultRule: false, agencyCapPct: 10),
  NgState(code: 'KN', name: 'Kano'),
  NgState(
    code: 'LA',
    name: 'Lagos',
    defaultRule: false,
    legalStatus: 'law',
    agencyCapPct: 10,
  ),
];
