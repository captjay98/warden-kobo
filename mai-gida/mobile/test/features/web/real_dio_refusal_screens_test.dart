import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/presentation/flat_detail_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/post_flat_screen.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/lettings/data/lettings_repository.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/data/quotes_repository.dart';
import 'package:maigida_mobile/features/quotes/presentation/quote_checker_screen.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/fakes.dart';
import '../../support/screen_harness.dart';

/// A Dio whose every call is refused by the server with [status] and [body], through the app's own error
/// interceptor. The repositories under test are the real Dio ones, so the screens see exactly what the app sees.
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

Map<String, dynamic> _envelope(
  String code,
  String message, {
  Map<String, dynamic> fields = const {},
}) => {
  'ok': false,
  'error': {'code': code, 'message': message, 'fields': fields},
};

const _generic = 'Please try again';
const _tall = Size(599, 2600);

void main() {
  testWidgets('New letting: the draft refusal reaches the screen', (
    tester,
  ) async {
    const words = 'A payout account must be saved first.';
    await pumpScreen(
      tester,
      const AgentDraftScreen(),
      overrides: [
        lettingsRepositoryProvider.overrideWithValue(
          DioLettingsRepository(
            _refusing(
              403,
              _envelope(
                'STATE_RULE_VIOLATION',
                words,
                fields: {
                  'reason': 'no_payout_account',
                  'next_step': 'Save a bank account in your own name first.',
                },
              ),
            ),
          ),
        ),
        exploreRepositoryProvider.overrideWithValue(FakeExploreRepository()),
        quotesRepositoryProvider.overrideWithValue(
          FakeQuotesRepository()
            ..audit = const QuoteAudit(
              id: 1,
              verdict: 'clean',
              violations: [],
              blockedFeesMinor: 0,
            ),
        ),
      ],
      size: _tall,
    );
    await tester.enterText(find.byKey(const Key('agentDraft.rent')), '1200000');
    await tester.enterText(
      find.byKey(const Key('agentDraft.landlordPhone')),
      '08039999999',
    );
    await tester.enterText(find.byKey(const Key('agentDraft.city')), 'Kaduna');
    await tester.enterText(find.byKey(const Key('agentDraft.street')), '12 A');
    await tester.enterText(
      find.byKey(const Key('agentDraft.tenantPhone')),
      '08031234567',
    );
    await tester.tap(find.byKey(const Key('agentDraft.start')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('agentDraft.submit')));
    await tester.pumpAndSettle();
    expect(find.textContaining(words), findsOneWidget);
    expect(
      find.textContaining('Save a bank account in your own name first.'),
      findsOneWidget,
    );
    expect(find.textContaining(_generic), findsNothing);
    expect(find.byKey(const Key('agentDraft.addBank')), findsOneWidget);
  });

  testWidgets(
    'Post a flat: an over-cap refusal shows the violation and its detail',
    (tester) async {
      await pumpScreen(
        tester,
        const PostFlatScreen(),
        overrides: [
          exploreRepositoryProvider.overrideWithValue(
            DioExploreRepository(
              _refusing(
                422,
                _envelope(
                  'STATE_RULE_VIOLATION',
                  'Agency fee of 20% exceeds the Kaduna cap of 10%.',
                  fields: {
                    'reason': 'fees_over_cap',
                    'violations': [
                      {
                        'code': 'agency_over_cap',
                        'message':
                            'Agency fee of 20% exceeds the Kaduna cap of 10%.',
                        'label': 'Over 10% platform rule',
                        'legal_status': 'platform_rule',
                        'detail': 'Kaduna is a platform rule, not state law.',
                      },
                    ],
                  },
                ),
              ),
            ),
          ),
        ],
        size: _tall,
      );
      for (final (k, v) in [
        ('postFlat.title', '2-bed flat'),
        ('postFlat.city', 'Kaduna'),
        ('postFlat.street', '12 Kachia Road'),
        ('postFlat.rent', '1200000'),
        ('postFlat.agency', '240000'),
        ('postFlat.legal', '0'),
        ('postFlat.caution', '0'),
      ]) {
        await tester.enterText(find.byKey(Key(k)), v);
      }
      await tester.pump();
      await tester.tap(find.byKey(const Key('postFlat.submit')));
      await tester.pumpAndSettle();
      expect(
        find.textContaining('exceeds the Kaduna cap of 10%.'),
        findsOneWidget,
      );
      expect(
        find.textContaining('Kaduna is a platform rule, not state law.'),
        findsOneWidget,
      );
      expect(find.textContaining(_generic), findsNothing);
    },
  );

  testWidgets('Flat detail: a refused lock shows the server sentence', (
    tester,
  ) async {
    const words =
        'This flat already has a paid letting from 1 Jan 2027 to 31 Dec 2027.';
    await pumpScreen(
      tester,
      const FlatDetailScreen(listingId: 12),
      overrides: [
        exploreRepositoryProvider.overrideWithValue(FakeExploreRepository()),
        lettingsRepositoryProvider.overrideWithValue(
          DioLettingsRepository(
            _refusing(422, _envelope('DOUBLE_LETTING', words)),
          ),
        ),
        quotesRepositoryProvider.overrideWithValue(FakeQuotesRepository()),
        authSessionProvider.overrideWith(FakeAuthSession.new),
      ],
      size: _tall,
    );
    await tester.tap(find.byKey(const Key('flatDetail.lock')));
    await tester.pumpAndSettle();
    expect(find.text(words), findsOneWidget);
    expect(find.textContaining(_generic), findsNothing);
  });

  testWidgets('Check quote: a refused check shows the server sentence', (
    tester,
  ) async {
    const words = 'Too many checks. Wait a minute and paste again.';
    await pumpScreen(
      tester,
      const QuoteCheckerScreen(),
      overrides: [
        quotesRepositoryProvider.overrideWithValue(
          DioQuotesRepository(_refusing(429, _envelope('RATE_LIMITED', words))),
        ),
      ],
      size: _tall,
    );
    await tester.enterText(find.byKey(const Key('quote.text')), 'Rent 2.5M');
    await tester.pump(const Duration(milliseconds: 800));
    await tester.pumpAndSettle();
    expect(find.text(words), findsOneWidget);
    expect(find.textContaining(_generic), findsNothing);
  });
}
