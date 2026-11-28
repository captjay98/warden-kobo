import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';

/// Repository contract for drafting a letting (`POST /api/v1/lettings`, design §4 step 1).
///
/// The client sends only what the member typed (the tenant by their phone number, never an internal id); the server validates the deed's fees against the
/// listing's State Rule Pack and refuses an over-cap draft with a `STATE_RULE_VIOLATION`. No fee
/// cap is ever applied in the app (MG-R9.1).
abstract interface class LettingsRepository {
  Future<Letting> draft({
    int? listingId,
    Map<String, dynamic>? listing,
    String? tenantPhone,
    required String tenancyStartDate,
    required String tenancyEndDate,
    int? agentId,
    int? inspectionMinor,
    int? advanceRentMonths,
  });
}

/// Dio-backed lettings repository (thin wrapper over the shared `dioProvider`).
class DioLettingsRepository implements LettingsRepository {
  DioLettingsRepository(this._dio);

  final Dio _dio;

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
  }) => guardApi(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/lettings',
      data: {
        'listing_id': ?listingId,
        'listing': ?listing,
        'tenant_phone': ?tenantPhone,
        'tenancy_start_date': tenancyStartDate,
        'tenancy_end_date': tenancyEndDate,
        'agent_id': ?agentId,
        'inspection_minor': ?inspectionMinor,
        'advance_rent_months': ?advanceRentMonths,
      },
    );

    return Letting.fromJson(_data(res));
  });

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) =>
      (res.data?['data'] as Map).cast<String, dynamic>();
}
