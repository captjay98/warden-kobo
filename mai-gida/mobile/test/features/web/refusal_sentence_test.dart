import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/lettings/data/lettings_repository.dart';
import 'package:maigida_mobile/features/quotes/data/quotes_repository.dart';
import 'package:maigida_mobile/features/verification/data/verification_repository.dart';

/// A Dio that answers every call with [status] and [body], through the app's own interceptor.
Dio _refusing(int status, Map<String, dynamic> body) {
  final dio = Dio();
  dio.interceptors
    ..add(
      InterceptorsWrapper(
        onRequest: (o, h) => h.reject(
          DioException(
            requestOptions: o,
            response: Response(
              requestOptions: o,
              statusCode: status,
              data: body,
            ),
          ),
          true,
        ),
      ),
    )
    ..add(ApiErrorInterceptor());
  return dio;
}

Map<String, dynamic> _envelope(String code, String message) => {
  'ok': false,
  'error': {'code': code, 'message': message},
};

Matcher _failure(String message) =>
    throwsA(isA<ApiFailure>().having((f) => f.message, 'message', message));

void main() {
  bankTests();
  // Root cause of "That did not work ... Please try again" for a refusal with a reason: these three
  // repositories let the DioException through, so every screen's `on ApiFailure` missed it.
  const reason = 'A payout account must be saved first.';

  test('drafting a letting throws the server sentence as an ApiFailure', () {
    final repo = DioLettingsRepository(
      _refusing(403, _envelope('no_payout_account', reason)),
    );
    expect(
      repo.draft(
        listingId: 1,
        tenancyStartDate: '2026-12-01',
        tenancyEndDate: '2027-12-01',
      ),
      _failure(reason),
    );
  });

  test('publishing a listing throws the server sentence', () {
    final repo = DioExploreRepository(
      _refusing(422, _envelope('VALIDATION_ERROR', reason)),
    );
    expect(
      repo.publish(
        const PublishListingInput(
          title: '',
          state: 'KD',
          city: 'Kaduna',
          streetAddress: '1 Road',
          rentMinor: 1,
          agencyFeeMinor: 0,
          legalFeeMinor: 0,
          cautionMinor: 0,
        ),
      ),
      _failure(reason),
    );
  });

  test(
    'checking a quote and importing a listing throw the server sentence',
    () {
      final repo = DioQuotesRepository(
        _refusing(422, _envelope('VALIDATION_ERROR', reason)),
      );
      expect(repo.check('x'), _failure(reason));
      expect(repo.importListing('x'), _failure(reason));
    },
  );

  test('a refusal that is not our envelope still shows its own message', () {
    final repo = DioQuotesRepository(
      _refusing(403, {'message': 'This action is unauthorized.'}),
    );
    expect(repo.check('x'), _failure('This action is unauthorized.'));
  });
}

void bankTests() {
  test(
    'the interceptor keeps the server\'s reason and next_step sentences',
    () {
      final f = ApiErrorInterceptor.failureOf({
        'ok': false,
        'error': {
          'code': 'STATE_RULE_VIOLATION',
          'message': 'This account is not in your own name.',
          'fields': {
            'reason': 'name_mismatch',
            'next_step': 'Use your own account.',
          },
        },
      }, 422)!;
      expect(f.fields['next_step'], ['Use your own account.']);
      expect(f.fields['reason'], ['name_mismatch']);
    },
  );

  test('saving a payout bank sends no account_name', () async {
    Object? sent;
    final dio = Dio();
    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (o, h) {
          sent = o.data;
          h.resolve(
            Response(
              requestOptions: o,
              statusCode: 200,
              data: {
                'ok': true,
                'data': {
                  'id': 1,
                  'status': 'verified',
                  'bank': 'gtbank',
                  'account_number_masked': '••••4321',
                  'account_name': 'Musa Bello',
                  'provider': 'sandbox',
                  'verified_at': '2027-01-01T00:00:00Z',
                },
              },
            ),
          );
        },
      ),
    );
    await DioVerificationRepository(dio).verifyBank(
      bank: 'gtbank',
      accountNumber: '0123456789',
      nin: '12345678901',
    );
    expect(sent, {
      'bank': 'gtbank',
      'account_number': '0123456789',
      'nin': '12345678901',
    });
  });
}
