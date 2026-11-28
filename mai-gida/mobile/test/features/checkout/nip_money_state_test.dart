import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/network/error_interceptor.dart';
import 'package:maigida_mobile/features/checkout/data/checkout_repository.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:material_ui/material_ui.dart';

/// F1 (compare round 5): checkout is refused (422 double letting) for a tenant who already sent money. The screen must
/// read the money from `GET /lettings/{ref}` `transfer` (the shape `VirtualAccountService::transferStatus` returns).
Map<String, dynamic> _transfer(String state, List<Map<String, dynamic>> refunds,
        {int pending = 0, int remaining = 132000000}) =>
    {
      'state': state,
      'expected_minor': 132000000,
      'pending_minor': pending,
      'pending_display': pending == 0 ? '₦0' : '₦528,000',
      'remaining_minor': remaining,
      'remaining_display': remaining == 132000000 ? '₦1,320,000' : '₦792,000',
      'account_status': 'closed',
      'expires_at': null,
      'refunds': refunds,
    };

const _refused = {
  'ok': false,
  'error': {
    'code': 'STATE_RULE_VIOLATION',
    'message':
        'This property already holds an active letting for an overlapping tenancy.',
    'fields': {
      'violations': [
        {
          'code': 'property_double_letting',
          'message':
              'This property already holds an active letting for an overlapping tenancy.',
        },
      ],
    },
  },
};

class _Adapter implements HttpClientAdapter {
  _Adapter(this.letting);
  final Map<String, dynamic> letting;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final post = options.method == 'POST';
    final body = post ? _refused : {'ok': true, 'data': letting};

    return ResponseBody.fromString(
      jsonEncode(body),
      post ? 422 : 200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

Future<void> _open(WidgetTester tester, Map<String, dynamic> transfer) async {
  final dio = Dio(BaseOptions(baseUrl: 'http://x/api/v1'))
    ..interceptors.add(ApiErrorInterceptor())
    ..httpClientAdapter = _Adapter({
      'ref': 'MG-KD-1',
      'total_hold_minor': 132000000,
      'total_hold_display': '₦1,320,000',
      'transfer': transfer,
    });
  tester.view.physicalSize = const Size(390, 1400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(
    UncontrolledProviderScope(
      container: createAppContainer(
        overrides: [checkoutRepositoryProvider.overrideWithValue(CheckoutRepository(dio))],
      ),
      child: MaterialApp(
        theme: AppTheme.light(),
        home: const NipCheckoutScreen(ref: 'MG-KD-1'),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('refused checkout, part paid: STILL TO SEND, no error wall', (
    tester,
  ) async {
    await _open(
      tester,
      _transfer('partial', [], pending: 52800000, remaining: 79200000),
    );

    expect(find.text('STILL TO SEND'), findsOneWidget);
    expect(find.text('₦792,000.00'), findsOneWidget);
    expect(find.text('Total ₦1,320,000.00'), findsOneWidget);
    expect(find.textContaining('overlapping tenancy'), findsNothing);
    expect(find.text('Try again'), findsNothing);
  });

  testWidgets('refused checkout, refund_due: money is coming back, in naira', (
    tester,
  ) async {
    await _open(tester, _transfer('refund_due', [
      {
        'reason': 'cannot_fund',
        'status': 'open',
        'amount_minor': 132000000,
        'amount_display': '₦1,320,000',
      },
    ]));

    expect(find.text('Your money is coming back'), findsOneWidget);
    expect(find.text('₦1,320,000.00'), findsOneWidget);
    expect(
      find.textContaining('another tenancy now holds the flat'),
      findsOneWidget,
    );
    expect(find.textContaining('overlapping tenancy'), findsNothing);
    expect(find.textContaining('I have sent'), findsNothing);
    expect(find.text('Refund on its way'), findsOneWidget);
  });

  testWidgets('refused checkout with nothing sent still shows the refusal', (
    tester,
  ) async {
    await _open(tester, _transfer('awaiting', []));

    expect(find.textContaining('overlapping tenancy'), findsOneWidget);
    expect(find.text('Try again'), findsOneWidget);
  });
}
