import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'code_pair.dart';

/// The stored result of the release or reject the entered code applied (MG-R7.2/R7.3).
class CodeSubmitResult {
  const CodeSubmitResult({required this.event, required this.to});

  /// `release` or `reject_no_return`.
  final String event;

  /// The escrow state reached (`completed_released` / `completed_rejected_refunded`).
  final String to;

  bool get released => event == 'release';

  factory CodeSubmitResult.fromJson(Map<String, dynamic> json) =>
      CodeSubmitResult(
        event: (json['event'] ?? '').toString(),
        to: (json['to'] ?? '').toString(),
      );
}

/// Screens 16, 17 and 20 talk to `/api/v1/lettings/*` handover endpoints only through this
/// repository (design §10 — repository pattern; screens never call Dio directly).
class HandoverRepository {
  HandoverRepository(this._dio);

  final Dio _dio;

  /// `POST /api/v1/lettings/{ref}/keys-ready` — the agent confirms the keys on site at the flat (`dispatched` ->
  /// `arrived`). This opens the 48-hour handover window; only now can the tenant's codes be entered.
  ///
  /// [mediaKey] and [mediaPurpose] (`arrival_photo`) attach one optional photo uploaded first through `POST /media`.
  /// No location is ever sent: the server refuses `lat` and `lng` here.
  Future<void> keysReady(
    String ref, {
    String? mediaKey,
    String? mediaPurpose,
  }) => _guard(() async {
    await _dio.post<Map<String, dynamic>>(
      '/lettings/$ref/keys-ready',
      data: mediaKey == null
          ? null
          : {'media_key': mediaKey, 'media_purpose': mediaPurpose},
    );
  });

  /// `POST /api/v1/lettings/{ref}/keys-received`: the tenant says the keys were handed over. Idempotent.
  Future<void> keysReceived(String ref) => _guard(() async {
    await _dio.post<Map<String, dynamic>>('/lettings/$ref/keys-received');
  });

  /// `POST /api/v1/lettings/{ref}/codes/reveal` — the tenant's Release and Reject Codes.
  /// Opening them a second time makes a new pair and the old pair stops working, so the server refuses
  /// with `codes_already_revealed` unless the tenant has confirmed: [confirmReplace] sends `confirm_replace: true`.
  Future<CodePair> revealCodes(String ref, {bool confirmReplace = false}) =>
      _guard(() async {
        final res = await _dio.post<Map<String, dynamic>>(
          '/lettings/$ref/codes/reveal',
          data: confirmReplace ? {'confirm_replace': true} : null,
        );
        return CodePair.fromJson(_unwrap(res));
      });

  /// `POST /api/v1/lettings/{ref}/codes/submit` — the agent enters the tenant's code.
  /// `key` is the client's idempotency key: a retried submit replays instead of moving money twice.
  Future<CodeSubmitResult> submitCode(
    String ref, {
    required String kind,
    required String code,
    required String key,
  }) => _guard(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/lettings/$ref/codes/submit',
      data: {'kind': kind, 'code': code, 'key': key},
    );
    return CodeSubmitResult.fromJson(_unwrap(res));
  });

  /// `GET /api/v1/lettings/{ref}/receipt.pdf` — the stamped tenancy receipt bytes.
  Future<List<int>> receiptPdf(String ref) => _guard(() async {
    final res = await _dio.get<List<int>>(
      '/lettings/$ref/receipt.pdf',
      options: Options(responseType: ResponseType.bytes),
    );
    return res.data ?? const <int>[];
  });

  /// Turn a transport/HTTP failure into the typed [ApiFailure] the screens already render.
  Future<T> _guard<T>(Future<T> Function() body) async {
    try {
      return await body();
    } on ApiFailure {
      rethrow;
    } on DioException catch (e) {
      final failure = e.error;
      throw failure is ApiFailure
          ? failure
          : const ApiFailure(
              code: 'NETWORK_ERROR',
              message:
                  'Could not reach MaiGida. Check your connection and try again.',
            );
    }
  }

  Map<String, dynamic> _unwrap(Response<Map<String, dynamic>> res) {
    final data = res.data?['data'];
    if (data is Map<String, dynamic>) {
      return data;
    }
    throw DioException(
      requestOptions: res.requestOptions,
      error: const ApiFailure(
        code: 'BAD_ENVELOPE',
        message: 'MaiGida sent an unexpected response. Please try again.',
      ),
    );
  }
}
