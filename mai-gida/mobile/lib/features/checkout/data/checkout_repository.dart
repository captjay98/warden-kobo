import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';

import 'virtual_account.dart';

/// Screen 14 issues the letting's dedicated NIP account through this repository only
/// (design §10 — repository pattern; screens never call Dio directly).
class CheckoutRepository {
  CheckoutRepository(this._dio);

  final Dio _dio;

  /// `POST /api/v1/lettings/{ref}/checkout` — issue (or re-read) the dedicated NIP account.
  Future<VirtualAccount> issue(String ref) => _guard(() async {
    try {
      return await _issue(ref);
    } on DioException catch (e) {
      // A tenant who already sent money must see it, never the refusal (the flat may now be taken).
      final failure = e.error;
      if (failure is ApiFailure && failure.statusCode == 422) {
        final held = await _moneyState(ref);
        if (held != null) {
          return held;
        }
      }
      rethrow;
    }
  });

  /// `GET /api/v1/lettings/{ref}`, read only when checkout is refused: the transfer if money is in or coming back.
  Future<VirtualAccount?> _moneyState(String ref) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/lettings/$ref');
      final data = res.data?['data'];
      if (data is! Map<String, dynamic>) {
        return null;
      }
      final view = VirtualAccount.fromLetting(data);

      return view.transfer.hasMoney ? view : null;
    } on DioException {
      return null; // the refusal is the better thing to say than a second failure
    }
  }

  Future<VirtualAccount> _issue(String ref) async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/lettings/$ref/checkout',
    );
    final data = res.data?['data'];
    if (data is Map<String, dynamic>) {
      return VirtualAccount.fromJson(data).withRemaining(
        remainingFrom(
          expiresAt: data['expires_at']?.toString(),
          serverDate: res.headers.value('date'),
        ),
      );
    }
    throw DioException(
      requestOptions: res.requestOptions,
      error: const ApiFailure(
        code: 'BAD_ENVELOPE',
        message: 'MaiGida sent an unexpected response. Please try again.',
      ),
    );
  }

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
}

/// How long an account has left, from the reply's `expires_at` and the server's own `Date` header, so a wrong
/// phone clock does not move the countdown. Clamped to the 24-hour window: a server clock that is not real time
/// (the Time Machine) can never show more than 24 hours or less than 0. Falls back to the phone clock when the
/// header is missing or unreadable. Null when there is no expiry. shortcut: the window length is hardcoded to the
/// server's 24 hours (`payments.account_hours`), upgrade when the server sends `ttl_seconds`.
Duration? remainingFrom({
  required String? expiresAt,
  required String? serverDate,
}) {
  final expires = expiresAt == null ? null : DateTime.tryParse(expiresAt);
  if (expires == null) {
    return null;
  }
  final left = expires.difference(_httpDate(serverDate) ?? DateTime.now());
  const window = Duration(hours: 24);
  if (left.isNegative) {
    return Duration.zero;
  }

  return left > window ? window : left;
}

const _months = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'May',
  'Jun',
  'Jul',
  'Aug',
  'Sep',
  'Oct',
  'Nov',
  'Dec',
];

/// "Fri, 27 Nov 2026 19:30:15 GMT" as a UTC time (dart:io's HttpDate is not available on web); null if unreadable.
DateTime? _httpDate(String? header) {
  final m = RegExp(
    r'(\d{1,2}) (\w{3}) (\d{4}) (\d{2}):(\d{2}):(\d{2})',
  ).firstMatch(header ?? '');
  final month = m == null ? -1 : _months.indexOf(m[2]!);
  if (m == null || month < 0) {
    return null;
  }

  return DateTime.utc(
    int.parse(m[3]!),
    month + 1,
    int.parse(m[1]!),
    int.parse(m[4]!),
    int.parse(m[5]!),
    int.parse(m[6]!),
  );
}
