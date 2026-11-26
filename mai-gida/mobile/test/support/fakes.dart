import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/auth/data/auth_models.dart';
import 'package:maigida_mobile/features/auth/data/auth_repository.dart';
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

  @override
  Future<BankIdentity> verifyBank({
    required String bank,
    required String accountNumber,
    required String nin,
    required String accountName,
  }) async {
    bankCalls.add({
      'bank': bank,
      'account_number': accountNumber,
      'nin': nin,
      'account_name': accountName,
    });
    if (bankError != null) {
      throw bankError!;
    }
    return BankIdentity(
      id: 1,
      status: 'verified',
      bank: bank,
      accountNumberMasked: '••••••${accountNumber.substring(accountNumber.length - 4)}',
      accountName: accountName,
      provider: 'sandbox',
      verifiedAt: '2027-01-01T00:00:00Z',
    );
  }

  @override
  Future<PropertyProof> verifyMeter({
    required String disco,
    required String meterNumber,
  }) async {
    meterCalls.add({'disco': disco, 'meter_number': meterNumber});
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

  PropertyProof _proof(String type, String owner, String address) => PropertyProof(
        id: 9,
        status: 'verified',
        proofType: type,
        propertyFingerprint: 'FP-45018829',
        verifiedOwnerName: owner,
        verifiedAddress: address,
        verifiedAt: '2027-01-01T00:00:00Z',
      );
}