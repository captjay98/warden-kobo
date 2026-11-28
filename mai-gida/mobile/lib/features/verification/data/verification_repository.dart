import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';

/// Repository contract for `/api/v1/verifications/*` (MG-R4). Screens depend on this interface only.
abstract interface class VerificationRepository {
  /// Every bank the member can pick (`GET /banks`, public); popular ones flagged and first.
  Future<BankList> banks();

  /// The name behind a NUBAN (`POST /verifications/bank/resolve`); nothing is saved.
  Future<ResolvedAccount> resolveBank({
    required String bank,
    required String accountNumber,
  });

  Future<BankIdentity> verifyBank({
    required String bank,
    required String accountNumber,
    required String nin,
    required String accountName,
  });

  /// The holder, address and active-letting count behind a meter, before it is bound; nothing is saved.
  Future<MeterLookup> lookupMeter({
    required String disco,
    required String meterNumber,
    String? unitLabel,
  });

  /// [unitLabel] names the flat when several share a meter ("Flat B"); without it the proof claims the whole meter.
  Future<PropertyProof> verifyMeter({
    required String disco,
    required String meterNumber,
    String? unitLabel,
  });

  Future<PropertyProof> verifyBill({
    required String mediaKey,
    required String state,
    required String lga,
    required String streetAddress,
    String? unitLabel,
  });

  Future<PropertyProof> verifyLiveVideo({
    required String mediaKey,
    required String captureSource,
    required double lat,
    required double lng,
    required String state,
    required String lga,
    required String streetAddress,
    String? unitLabel,
  });

  /// True once the member's payout bank has passed the NUBAN + NIN name match (screen 05's
  /// "NIN + Bank Name Match" row). `GET /auth/me` carries `payout_label` only after that match saves it.
  Future<bool> bankMatched();
}

/// Dio-backed verification repository (the NUBAN+NIN check and the 3-path property proof).
class DioVerificationRepository implements VerificationRepository {
  DioVerificationRepository(this._dio);

  final Dio _dio;

  @override
  Future<BankList> banks() async {
    final res = await _guard(() => _dio.get<Map<String, dynamic>>('/banks'));
    return BankList.fromJson(_data(res));
  }

  @override
  Future<ResolvedAccount> resolveBank({
    required String bank,
    required String accountNumber,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/verifications/bank/resolve',
        data: {'bank': bank, 'account_number': accountNumber},
      ),
    );
    return ResolvedAccount.fromJson(_data(res));
  }

  @override
  Future<BankIdentity> verifyBank({
    required String bank,
    required String accountNumber,
    required String nin,
    required String accountName,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/verifications/bank',
        data: {
          'bank': bank,
          'account_number': accountNumber,
          'nin': nin,
          'account_name': accountName,
        },
      ),
    );
    return BankIdentity.fromJson(_data(res));
  }

  @override
  Future<MeterLookup> lookupMeter({
    required String disco,
    required String meterNumber,
    String? unitLabel,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/verifications/property/meter/lookup',
        data: {
          'disco': disco,
          'meter_number': meterNumber,
          'unit_label': ?unitLabel,
        },
      ),
    );
    return MeterLookup.fromJson(_data(res));
  }

  @override
  Future<PropertyProof> verifyMeter({
    required String disco,
    required String meterNumber,
    String? unitLabel,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/verifications/property/meter',
        data: {
          'disco': disco,
          'meter_number': meterNumber,
          'unit_label': ?unitLabel,
        },
      ),
    );
    return PropertyProof.fromJson(_data(res));
  }

  @override
  Future<PropertyProof> verifyBill({
    required String mediaKey,
    required String state,
    required String lga,
    required String streetAddress,
    String? unitLabel,
  }) async {
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/verifications/property/bill',
        data: {
          'media_key': mediaKey,
          'state': state,
          'lga': lga,
          'street_address': streetAddress,
          'unit_label': unitLabel,
        },
      ),
    );
    return PropertyProof.fromJson(_data(res));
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
    final res = await _guard(
      () => _dio.post<Map<String, dynamic>>(
        '/verifications/property/live-video',
        data: {
          'media_key': mediaKey,
          'capture_source': captureSource,
          'lat': lat,
          'lng': lng,
          'state': state,
          'lga': lga,
          'street_address': streetAddress,
          'unit_label': unitLabel,
        },
      ),
    );
    return PropertyProof.fromJson(_data(res));
  }

  @override
  Future<bool> bankMatched() async {
    final res = await _guard(() => _dio.get<Map<String, dynamic>>('/me'));
    final user = (res.data?['data'] as Map?)?['user'];
    return user is Map && (user['payout_label'] ?? '').toString().isNotEmpty;
  }

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) =>
      (res.data?['data'] as Map).cast<String, dynamic>();

  /// The shared Dio interceptor puts the server's `{error: {message}}` into `DioException.error` as an
  /// [ApiFailure]. Screens catch [ApiFailure], so unwrap it here or every refusal shows the generic line.
  Future<T> _guard<T>(Future<T> Function() body) async {
    try {
      return await body();
    } on DioException catch (e) {
      final failure = e.error;
      throw failure is ApiFailure ? failure : e;
    }
  }
}
