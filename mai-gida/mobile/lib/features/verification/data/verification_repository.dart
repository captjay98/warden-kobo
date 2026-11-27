import 'package:dio/dio.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';

/// Repository contract for `/api/v1/verifications/*` (MG-R4). Screens depend on this interface only.
abstract interface class VerificationRepository {
  Future<BankIdentity> verifyBank({
    required String bank,
    required String accountNumber,
    required String nin,
    required String accountName,
  });

  Future<PropertyProof> verifyMeter({
    required String disco,
    required String meterNumber,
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
}

/// Dio-backed verification repository (the NUBAN+NIN check and the 3-path property proof).
class DioVerificationRepository implements VerificationRepository {
  DioVerificationRepository(this._dio);

  final Dio _dio;

  @override
  Future<BankIdentity> verifyBank({
    required String bank,
    required String accountNumber,
    required String nin,
    required String accountName,
  }) async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/verifications/bank',
      data: {
        'bank': bank,
        'account_number': accountNumber,
        'nin': nin,
        'account_name': accountName,
      },
    );
    return BankIdentity.fromJson(_data(res));
  }

  @override
  Future<PropertyProof> verifyMeter({
    required String disco,
    required String meterNumber,
  }) async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/verifications/property/meter',
      data: {'disco': disco, 'meter_number': meterNumber},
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
    final res = await _dio.post<Map<String, dynamic>>(
      '/verifications/property/bill',
      data: {
        'media_key': mediaKey,
        'state': state,
        'lga': lga,
        'street_address': streetAddress,
        'unit_label': unitLabel,
      },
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
    final res = await _dio.post<Map<String, dynamic>>(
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
    );
    return PropertyProof.fromJson(_data(res));
  }

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) =>
      (res.data?['data'] as Map).cast<String, dynamic>();
}
