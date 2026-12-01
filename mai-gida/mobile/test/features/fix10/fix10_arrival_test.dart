import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_detail.dart';
import 'package:maigida_mobile/features/disputes/presentation/resolver_screen.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:maigida_mobile/features/handover/presentation/agent_keypad_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../../support/media_fakes.dart';
import '../m3_5_handover_dispute_hub_screens_test.dart'
    show FakeDisputeRepository, FakeHandoverRepository, FakeLockRepository, host;

const _question = 'Did the keys get handed over? If not, report a problem now.';

LettingView _view({
  String deal = 'arrived',
  String role = 'tenant',
  String? confirmed,
  Map<String, dynamic>? evidence,
}) => LettingView.fromJson({
  'ref': 'MG-8F3K',
  'deal_state': deal,
  'my_role': role,
  'tenant_user_id': 2,
  'total_hold_display': '₦1,490,000',
  'arrival_confirmed_by_tenant': confirmed,
  'arrival': {'confirmed_by_tenant_at': confirmed, 'evidence': evidence},
});

void _big(WidgetTester t) {
  t.view.physicalSize = const Size(1200, 3200);
  t.view.devicePixelRatio = 1.0;
  addTearDown(t.view.reset);
}

Future<FakeHandoverRepository> _tenant(WidgetTester t, LettingView v) async {
  _big(t);
  final handover = FakeHandoverRepository();
  await t.pumpWidget(
    host(
      ProviderScope(
        overrides: [
          lockRepositoryProvider.overrideWithValue(FakeLockRepository(v)),
          handoverRepositoryProvider.overrideWithValue(handover),
        ],
        child: const KeyHandoverScreen(ref: 'MG-8F3K'),
      ),
    ),
  );
  await t.pumpAndSettle();
  return handover;
}

void main() {
  group('tenant arrival question', () {
    testWidgets('asks the question with Keys received and Report a problem', (t) async {
      await _tenant(t, _view());
      expect(find.text(_question), findsOneWidget);
      expect(find.byKey(const Key('arrival-keys-received')), findsOneWidget);
      expect(find.text('Report a problem'), findsOneWidget);
    });

    testWidgets('Keys received posts once', (t) async {
      final handover = await _tenant(t, _view());
      await t.tap(find.byKey(const Key('arrival-keys-received')));
      await t.pumpAndSettle();
      expect(handover.keysReceivedCalls, 1);
    });

    testWidgets('hidden once the tenant has confirmed', (t) async {
      await _tenant(t, _view(confirmed: '2026-12-01T10:05:00Z'));
      expect(find.text(_question), findsNothing);
      expect(find.byKey(const Key('arrival-keys-received')), findsNothing);
    });

    testWidgets('not shown to the landlord', (t) async {
      await _tenant(t, _view(role: 'landlord'));
      expect(find.text(_question), findsNothing);
    });

    testWidgets('shows the carrier evidence', (t) async {
      await _tenant(
        t,
        _view(
          evidence: {
            'kind': 'photo',
            'purpose': 'arrival_photo',
            'url': 'https://x.test/m/1',
            'at': '2026-12-01T10:00:00+01:00',
          },
        ),
      );
      expect(find.byKey(const Key('arrival-evidence')), findsOneWidget);
    });
  });

  group('carrier evidence picker', () {
    Future<(FakeHandoverRepository, FakeMediaRepository)> carrier(
      WidgetTester t,
      FakeMediaPicker picker,
    ) async {
      _big(t);
      final handover = FakeHandoverRepository();
      final media = FakeMediaRepository();
      await t.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(_view(deal: 'dispatched', role: 'agent')),
              ),
              handoverRepositoryProvider.overrideWithValue(handover),
              mediaRepositoryProvider.overrideWithValue(media),
              mediaPickerProvider.overrideWithValue(picker),
            ],
            child: const AgentKeypadScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await t.pumpAndSettle();
      return (handover, media);
    }

    testWidgets('a photo is uploaded as arrival_photo and its key is sent, no location', (t) async {
      final (handover, media) = await carrier(t, FakeMediaPicker(samplePhoto('door.jpg')));
      await t.tap(find.byKey(const Key('arrival-add-photo')));
      await t.pumpAndSettle();
      expect(find.textContaining('door.jpg'), findsOneWidget);
      await t.tap(find.byKey(const Key('keys-on-site')));
      await t.pumpAndSettle();

      expect(media.calls.single.purpose, 'arrival_photo');
      expect(media.calls.single.lat, isNull);
      expect(media.calls.single.captureSource, isNull);
      expect(handover.lastMediaKey, isNotNull);
      expect(handover.lastMediaPurpose, 'arrival_photo');
    });

    testWidgets('the photo is optional: no photo sends no media', (t) async {
      final (handover, media) = await carrier(t, FakeMediaPicker());
      await t.tap(find.byKey(const Key('keys-on-site')));
      await t.pumpAndSettle();
      expect(media.calls, isEmpty);
      expect(handover.keysReadyCalls, 1);
      expect(handover.lastMediaKey, isNull);
    });
  });

  group('resolver flag', () {
    Future<void> open(WidgetTester t, DisputeDetail d) async {
      _big(t);
      await t.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(_view(deal: 'disputed_pending_resolution', role: 'resolver')),
              ),
              disputeRepositoryProvider.overrideWithValue(FakeDisputeRepository()..dispute = d),
            ],
            child: const ResolverScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await t.pumpAndSettle();
    }

    testWidgets('shows Tenant had not confirmed the keys', (t) async {
      await open(
        t,
        const DisputeDetail(
          reasons: ['keys_do_not_open'],
          evidenceCount: 0,
          summary: ['a'],
          remainingMinor: 100,
          remainingDisplay: '₦1',
          arrivalUnconfirmed: true,
          arrivalEvidenceKind: 'photo',
        ),
      );
      expect(find.text('Tenant had not confirmed the keys'), findsOneWidget);
    });

    testWidgets('no flag when the tenant had confirmed', (t) async {
      await open(
        t,
        const DisputeDetail(
          reasons: ['keys_do_not_open'],
          evidenceCount: 0,
          summary: ['a'],
          remainingMinor: 100,
          remainingDisplay: '₦1',
        ),
      );
      expect(find.text('Tenant had not confirmed the keys'), findsNothing);
    });
  });
}
