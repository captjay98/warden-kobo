import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_detail.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/presentation/inbox_workspace.dart';

Map<String, dynamic> _base() => {
  'ref': 'MG-8F3K',
  'deal_state': 'arrived',
  'tenant_user_id': 2,
};

void main() {
  group('letting arrival fields', () {
    test('an old server sends none: unconfirmed, no evidence, no estimate', () {
      final v = LettingView.fromJson(_base());
      expect(v.arrivalConfirmedByTenant, isNull);
      expect(v.arrivalEvidence, isNull);
      expect(v.holdMonthsEstimate, isNull);
    });

    test('confirmed time, evidence url and kind are read', () {
      final v = LettingView.fromJson({
        ..._base(),
        'arrival_confirmed_by_tenant': '2026-12-01T10:05:00.000000Z',
        'tenant_keys_received_at': '2026-12-01T10:05:00.000000Z',
        'hold_months_estimate': 14,
        'arrival': {
          'confirmed_by_tenant_at': '2026-12-01T10:05:00.000000Z',
          'evidence': {
            'kind': 'photo',
            'purpose': 'arrival_photo',
            'url': 'https://x.test/api/v1/media/57?signature=abc',
            'at': '2026-12-01T10:00:00+01:00',
          },
        },
      });
      expect(v.arrivalConfirmedByTenant, isNotNull);
      expect(v.arrivalEvidence!.isPhoto, isTrue);
      expect(v.arrivalEvidence!.url, contains('/media/57'));
      expect(v.holdMonthsEstimate, 14);
    });

    test('arrival null before the keys are ready, evidence null when none', () {
      final a = LettingView.fromJson({..._base(), 'arrival': null});
      final b = LettingView.fromJson({
        ..._base(),
        'arrival': {'confirmed_by_tenant_at': null, 'evidence': null},
      });
      expect(a.arrivalEvidence, isNull);
      expect(b.arrivalEvidence, isNull);
    });

    test('the drafted letting carries the hold estimate', () {
      final l = Letting.fromJson({
        'ref': 'MG-1',
        'listing_id': 1,
        'hold_months_estimate': 3,
      });
      expect(l.holdMonthsEstimate, 3);
    });
  });

  test('dispute block carries the resolver flag and evidence kind', () {
    final d = DisputeDetail.fromJson({
      'reasons': ['keys_do_not_open'],
      'arrival_unconfirmed': true,
      'arrival_evidence_kind': 'photo',
    });
    expect(d.arrivalUnconfirmed, isTrue);
    expect(d.arrivalEvidenceKind, 'photo');
    final none = DisputeDetail.fromJson({'reasons': []});
    expect(none.arrivalUnconfirmed, isFalse);
    expect(none.arrivalEvidenceKind, isNull);
  });

  test('timeline rows keep the server label and name the three new events', () {
    TimelineEvent row(String key, [String label = '']) => TimelineEvent.fromJson({
      'event_key': key,
      'label': label,
      'actor_name': 'x',
      'actor_role': 'system',
      'at': '2026-12-01T10:00:00+01:00',
    });
    expect(row('keys_received', 'From the server').displayLabel, 'From the server');
    expect(
      row('window_auto_extended').displayLabel,
      'No response from the tenant: the window was extended once',
    );
    expect(
      row('keys_received').displayLabel,
      'Tenant confirmed the keys were handed over',
    );
    expect(row('arrival_evidence').displayLabel, 'Keys confirmed with a photo or video');
    expect(row('other').displayLabel, '');
  });

  test('inbox arrival_ask has its own title, label and icon flag', () {
    final m = InboxMessage.fromJson({
      'id': 1,
      'kind': 'arrival_ask',
      'body': 'x',
      'delivered_at': '',
      'unread': true,
    });
    expect(m.title, 'Did the keys get handed over?');
    expect(m.isArrivalAsk, isTrue);
    expect(kindLabel('arrival_ask'), 'Keys question');
  });
}
