import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_detail.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_repository.dart';
import 'package:maigida_mobile/features/disputes/data/resolve_allocation.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:maigida_mobile/features/web/presentation/resolver_console.dart';
import 'package:dio/dio.dart';
import 'package:material_ui/material_ui.dart';

import 'p2_harness.dart';

class FakeDisputes extends DisputeRepository {
  FakeDisputes() : super(Dio());

  final resolved = <ResolveAllocation>[];

  @override
  Future<DisputeDetail> detail(String ref) async => DisputeDetail.fromJson({
    'reasons': ['keys_do_not_open'],
    'evidence': [
      {'kind': 'photo'},
    ],
    'summary': ['Tenant says the keys do not open the flat.'],
    // Not the letting total (₦1,490,000): the hold has less left to give.
    'remaining_minor': 120000000,
    'remaining_display': '₦1,200,000',
  });

  @override
  Future<void> resolve(String ref, ResolveAllocation allocation) async {
    resolved.add(allocation);
  }
}

void main() {
  test('canSettle: exact sum only, never zero', () {
    ResolveAllocation a(int b, int s, int c) =>
        ResolveAllocation(buyer: b, seller: s, carrier: c, platform: 0);
    expect(canSettle(a(100, 50, 50), 200), isTrue);
    expect(canSettle(a(100, 50, 49), 200), isFalse);
    expect(canSettle(a(100, 50, 51), 200), isFalse);
    expect(canSettle(a(0, 0, 0), 0), isFalse);
  });

  Future<(P2, FakeDisputes)> open(
    WidgetTester tester,
    double w, {
    bool dark = false,
  }) async {
    final d = FakeDisputes();
    final ctx = await pumpAt(
      tester,
      width: w,
      path: '/resolver?ref=MG-KD-0001',
      dark: dark,
      extra: [disputeRepositoryProvider.overrideWithValue(d)],
    );
    return (ctx, d);
  }

  for (final w in widths.skip(1)) {
    testWidgets('${w.toInt()}: the case, the split form and the record', (
      tester,
    ) async {
      await open(tester, w);
      expect(find.text('Split the frozen ₦1,200,000'), findsOneWidget);
      expect(find.textContaining('keys do not open'), findsWidgets);
      expect(find.byKey(const Key('rc-audit')), findsOneWidget);
      expect(find.byKey(const Key('rc-settle')), findsOneWidget);
      if (w >= 960) {
        expect(
          find.byKey(const Key('resolver-queue-MG-KD-0002')),
          findsOneWidget,
        );
      }
    });
  }

  testWidgets('settle is disabled until the shares add up to what is left', (
    tester,
  ) async {
    final (_, d) = await open(tester, 1440);
    FilledButton button() =>
        tester.widget<FilledButton>(find.byKey(const Key('rc-settle')));
    expect(button().onPressed, isNull);
    expect(find.text('₦1,200,000.00 left to allocate'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('rc-alloc-buyer')), '700000');
    await tester.enterText(find.byKey(const Key('rc-alloc-seller')), '499999');
    await settle(tester);
    expect(find.text('₦1.00 left to allocate'), findsOneWidget);
    expect(button().onPressed, isNull);
    await tester.enterText(find.byKey(const Key('rc-alloc-carrier')), '1');
    await settle(tester);
    expect(find.text('Balanced. Ready to settle.'), findsOneWidget);
    expect(button().onPressed, isNotNull);
    await tester.ensureVisible(find.byKey(const Key('rc-settle')));
    await tester.tap(find.byKey(const Key('rc-settle')));
    await settle(tester);
    expect(d.resolved.single.toJson(), {
      'buyer': 70000000,
      'seller': 49999900,
      'carrier': 100,
      'platform': 0,
    });
    expect(find.text('Dispute settled'), findsWidgets);
  });

  testWidgets('over-allocating shows a negative amount and stays disabled', (
    tester,
  ) async {
    await open(tester, 1024);
    await tester.enterText(find.byKey(const Key('rc-alloc-buyer')), '1200001');
    await settle(tester);
    expect(find.text('-₦0.01'), findsNothing);
    expect(find.textContaining('-₦1.00 left'), findsOneWidget);
    expect(
      tester.widget<FilledButton>(find.byKey(const Key('rc-settle'))).onPressed,
      isNull,
    );
  });

  testWidgets('a wide window sent to the phone resolve route lands here', (
    tester,
  ) async {
    final (ctx, _) = await open(tester, 1440);
    ctx.router.go('/lettings/MG-KD-0001/resolve');
    await settle(tester);
    expect(ctx.location, '/resolver?ref=MG-KD-0001');
  });

  testWidgets('390 keeps the phone resolver screen', (tester) async {
    final (ctx, _) = await open(tester, 390);
    expect(ctx.location, '/lettings/MG-KD-0001/resolve');
    expect(find.byKey(const Key('rc-settle')), findsNothing);
  });

  testWidgets('1440 dark: card paper is the dark paper', (tester) async {
    await open(tester, 1440, dark: true);
    final box = tester.widget<Container>(
      find
          .ancestor(
            of: find.byKey(const Key('rc-audit')),
            matching: find.byType(Container),
          )
          .first,
    );
    expect((box.decoration! as BoxDecoration).color, TubaliColors.dark.paper);
  });
}
