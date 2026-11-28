import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';

/// Repository contract for the fee check and the paste-any-listing importer (MG-R2, MG-R3.5, MG-R8).
abstract interface class QuotesRepository {
  /// Audit a pasted agent quote against the State Rule Pack (`POST /api/v1/quotes/check`).
  Future<QuoteAudit> check(String text, {String? state});

  /// Import a pasted Jiji / PropertyPro / WhatsApp listing (`POST /api/v1/listings/import`):
  /// a structured card, the fee audit and a one-tap `/l/{token}` invite.
  Future<ImportResult> importListing(
    String rawText, {
    String? state,
    String? sourceUrl,
    int? listingId,
  });
}

/// Dio-backed quotes repository (thin wrapper over the shared `dioProvider`).
class DioQuotesRepository implements QuotesRepository {
  DioQuotesRepository(this._dio);

  final Dio _dio;

  @override
  Future<QuoteAudit> check(String text, {String? state}) => guardApi(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/quotes/check',
      data: {
        'text': text,
        if (state != null && state.isNotEmpty) 'state': state,
      },
    );

    return QuoteAudit.fromJson(_data(res));
  });

  @override
  Future<ImportResult> importListing(
    String rawText, {
    String? state,
    String? sourceUrl,
    int? listingId,
  }) => guardApi(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/listings/import',
      data: {
        'raw_text': rawText,
        if (state != null && state.isNotEmpty) 'state': state,
        if (sourceUrl != null && sourceUrl.isNotEmpty) 'source_url': sourceUrl,
        'listing_id': ?listingId,
      },
    );

    return ImportResult.fromJson(_data(res));
  });

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) =>
      (res.data?['data'] as Map).cast<String, dynamic>();
}
