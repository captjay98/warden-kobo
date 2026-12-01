import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/files/file_saver_provider.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_detail.dart';
import 'package:maigida_mobile/features/disputes/data/dispute_repository.dart';
import 'package:maigida_mobile/features/disputes/data/resolve_allocation.dart';
import 'package:maigida_mobile/features/disputes/presentation/open_dispute_screen.dart';
import 'package:maigida_mobile/features/disputes/presentation/resolver_screen.dart';
import 'package:maigida_mobile/features/disputes/providers/dispute_providers.dart';
import 'package:maigida_mobile/features/handover/data/code_pair.dart';
import 'package:maigida_mobile/features/handover/data/handover_repository.dart';
import 'package:maigida_mobile/features/handover/presentation/agent_keypad_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/receipt_screen.dart';
import 'package:maigida_mobile/features/handover/providers/handover_providers.dart';
import 'package:maigida_mobile/features/holds/data/holds_repository.dart';
import 'package:maigida_mobile/features/holds/presentation/my_holds_screen.dart';
import 'package:maigida_mobile/features/holds/providers/holds_providers.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_repository.dart';
import 'package:maigida_mobile/features/inbox/presentation/inbox_screen.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/lock/data/letting_view.dart';
import 'package:maigida_mobile/features/lock/data/lock_repository.dart';
import 'package:maigida_mobile/features/lock/providers/lock_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/data/settings_repository.dart';
import 'package:maigida_mobile/features/settings/presentation/settings_screen.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../support/media_fakes.dart';

/// A letting exactly as the API shapes it (the ApiV1ContractTest fixtures).
LettingView sampleLetting({
  String dealState = 'arrived',
  bool receiptReady = false,
}) => LettingView.fromJson(
  {
    'ref': 'MG-8F3K',
    'state': 'draft',
    'deal_state': dealState,
    'listing_id': 7,
    'tenant_user_id': 2,
    'landlord_user_id': 1,
    'agent_user_id': 3,
    'rent_minor': 120000000,
    'agency_fee_minor': 12000000,
    'legal_fee_minor': 12000000,
    'caution_minor': 5000000,
    'total_hold_minor': 149000000,
    'rent_display': '₦1,200,000',
    'agency_fee_display': '₦120,000',
    'legal_fee_display': '₦120,000',
    'caution_display': '₦50,000',
    'total_hold_display': '₦1,490,000',
    'tenancy_start_date': '2027-01-01',
    'tenancy_end_date': '2027-12-31',
    'receipt_ready': receiptReady,
  },
  listing: {
    'title': '2-bed flat, Barnawa GRA',
    'neighborhood': 'Barnawa GRA',
    'city': 'Kaduna',
  },
);

class FakeLockRepository extends LockRepository {
  FakeLockRepository(this.view) : super(Dio());
  LettingView view;
  @override
  Future<LettingView> show(String ref) async => view;
}

class FakeHandoverRepository extends HandoverRepository {
  FakeHandoverRepository() : super(Dio());
  int revealCalls = 0;
  bool? lastConfirmReplace;
  int submitCalls = 0;
  String? lastKind;
  String? lastCode;
  CodePair codes = const CodePair(release: '4829', reject: '7314');
  CodeSubmitResult result = const CodeSubmitResult(
    event: 'release',
    to: 'completed_released',
  );

  @override
  Future<CodePair> revealCodes(
    String ref, {
    bool confirmReplace = false,
  }) async {
    revealCalls++;
    lastConfirmReplace = confirmReplace;
    return codes;
  }

  @override
  Future<CodeSubmitResult> submitCode(
    String ref, {
    required String kind,
    required String code,
    required String key,
  }) async {
    submitCalls++;
    lastKind = kind;
    lastCode = code;
    return result;
  }

  @override
  Future<List<int>> receiptPdf(String ref) async => pdfBytes;

  List<int> pdfBytes = const [37, 80, 68, 70];

  int keysReadyCalls = 0;

  @override
  Future<void> keysReady(
    String ref, {
    String? mediaKey,
    String? mediaPurpose,
  }) async {
    keysReadyCalls++;
    lastMediaKey = mediaKey;
    lastMediaPurpose = mediaPurpose;
  }

  String? lastMediaKey;
  String? lastMediaPurpose;
  int keysReceivedCalls = 0;

  @override
  Future<void> keysReceived(String ref) async => keysReceivedCalls++;
}

class FakeDisputeRepository extends DisputeRepository {
  FakeDisputeRepository() : super(Dio());
  int openCalls = 0;
  int resolveCalls = 0;
  List<DisputeEvidence> lastEvidence = const [];
  List<String> lastReasons = const [];
  ResolveAllocation? lastAllocation;
  DisputeDetail dispute = const DisputeDetail(
    reasons: ['keys_do_not_open'],
    evidenceCount: 1,
    remainingMinor: 120000000,
    remainingDisplay: '₦1,200,000',
    summary: [
      'The tenant and the landlord agreed the terms.',
      'The tenant opened a dispute.',
      'How the money is shared is a person\'s decision.',
    ],
  );

  @override
  Future<DisputeDetail> detail(String ref) async => dispute;

  @override
  Future<void> open(
    String ref, {
    required List<DisputeEvidence> evidence,
    List<String> reasons = const [],
  }) async {
    openCalls++;
    lastEvidence = evidence;
    lastReasons = reasons;
  }

  @override
  Future<void> resolve(String ref, ResolveAllocation allocation) async {
    resolveCalls++;
    lastAllocation = allocation;
  }
}

class FakeHoldsRepository extends HoldsRepository {
  FakeHoldsRepository(this.lettings) : super(Dio());
  List<LettingView> lettings;
  @override
  Future<List<LettingView>> mine() async => lettings;
}

class FakeInboxRepository extends InboxRepository {
  FakeInboxRepository(this.page) : super(Dio());
  InboxPage page;
  int calls = 0;
  @override
  Future<InboxPage> fetch({int page = 1}) async {
    calls++;
    return this.page;
  }
}

class FakeSettingsRepository extends SettingsRepository {
  FakeSettingsRepository(this.profile) : super(Dio());
  MemberProfile profile;
  int patchCalls = 0;
  int logoutCalls = 0;
  final List<Map<String, bool>> toggleCalls = [];
  ApiFailure? toggleFailure;

  @override
  Future<MemberProfile> updateToggles({
    bool? renewalReminder,
    bool? haptics,
  }) async {
    toggleCalls.add({
      'renewal_reminder': ?renewalReminder,
      'haptics': ?haptics,
    });
    if (toggleFailure != null) {
      throw toggleFailure!;
    }

    return profile;
  }

  @override
  Future<MemberProfile> me() async => profile;

  @override
  Future<MemberProfile> update({required String name, String? email}) async {
    patchCalls++;
    profile = MemberProfile(
      id: profile.id,
      name: name,
      phone: profile.phone,
      phoneVerified: profile.phoneVerified,
      kind: profile.kind,
      workspaceId: profile.workspaceId,
    );
    return profile;
  }

  @override
  Future<void> logout() async {
    logoutCalls++;
  }
}

/// Host an already-scoped screen in a themed MaterialApp.
Widget host(ProviderScope scope) =>
    MaterialApp(theme: AppTheme.light(), home: scope);

/// A tall surface so list screens render their primary controls on-screen for taps.
void _big(WidgetTester tester) {
  tester.view.physicalSize = const Size(599, 3200);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
}

const MemberProfile _sampleProfile = MemberProfile(
  id: 2,
  name: 'Hajiya Amina Sani',
  phone: '+2348031234567',
  phoneVerified: true,
  kind: 'member',
  workspaceId: 1,
);

void main() {
  group('Screen 16 · Tenant key handover & codes', () {
    testWidgets(
      'reveals the single-use codes on open and shows the check tiles',
      (tester) async {
        _big(tester);
        final handover = FakeHandoverRepository();
        await tester.pumpWidget(
          host(
            ProviderScope(
              overrides: [
                lockRepositoryProvider.overrideWithValue(
                  FakeLockRepository(sampleLetting()),
                ),
                handoverRepositoryProvider.overrideWithValue(handover),
              ],
              child: const KeyHandoverScreen(ref: 'MG-8F3K'),
            ),
          ),
        );
        await tester.pumpAndSettle();

        expect(handover.revealCalls, 0, reason: 'never revealed on open');
        expect(find.text('4829'), findsNothing);
        await tester.tap(find.byKey(const Key('codes-open')));
        await tester.pumpAndSettle();
        expect(handover.revealCalls, 1);
        expect(handover.lastConfirmReplace, false);
        expect(find.text('Test the Keys'), findsOneWidget);
        expect(find.byKey(const Key('code-release')), findsOneWidget);
        expect(find.text('4829'), findsOneWidget);
        expect(find.byKey(const Key('code-reject')), findsOneWidget);
        expect(find.text('7314'), findsOneWidget);
        expect(find.text('Keys open every door'), findsOneWidget);
        expect(find.text('Flat matches listing & meter'), findsOneWidget);
        expect(find.text('Empty & ready to move in'), findsOneWidget);
      },
    );
  });

  group('Screen 17 · Agent code keypad', () {
    testWidgets(
      'while the flat is ready but the keys are not yet confirmed, the agent confirms them on site first',
      (tester) async {
        _big(tester);
        final handover = FakeHandoverRepository();
        final lock = FakeLockRepository(sampleLetting(dealState: 'dispatched'));
        await tester.pumpWidget(
          host(
            ProviderScope(
              overrides: [
                lockRepositoryProvider.overrideWithValue(lock),
                handoverRepositoryProvider.overrideWithValue(handover),
              ],
              child: const AgentKeypadScreen(ref: 'MG-8F3K'),
            ),
          ),
        );
        await tester.pumpAndSettle();

        expect(find.byKey(const Key('keys-on-site')), findsOneWidget);
        lock.view = sampleLetting();
        await tester.tap(find.byKey(const Key('keys-on-site')));
        await tester.pumpAndSettle();

        expect(handover.keysReadyCalls, 1);
        expect(find.byKey(const Key('keys-on-site')), findsNothing);
        expect(find.text('Ask the tenant for a code'), findsOneWidget);
      },
    );

    testWidgets('entering the release code submits kind=release', (
      tester,
    ) async {
      _big(tester);
      final handover = FakeHandoverRepository();
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(sampleLetting()),
              ),
              handoverRepositoryProvider.overrideWithValue(handover),
            ],
            child: const AgentKeypadScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      for (final digit in ['4', '8', '2', '9']) {
        await tester.tap(find.byKey(Key('key-$digit')));
        await tester.pumpAndSettle();
      }

      expect(handover.submitCalls, 1);
      expect(handover.lastKind, 'release');
      expect(handover.lastCode, '4829');
      expect(find.textContaining('Released'), findsOneWidget);
    });

    testWidgets('the reject toggle submits kind=reject', (tester) async {
      _big(tester);
      final handover = FakeHandoverRepository()
        ..result = const CodeSubmitResult(
          event: 'reject_no_return',
          to: 'completed_rejected_refunded',
        );
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(sampleLetting()),
              ),
              handoverRepositoryProvider.overrideWithValue(handover),
            ],
            child: const AgentKeypadScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('kind-reject')));
      await tester.pumpAndSettle();
      for (final digit in ['7', '3', '1', '4']) {
        await tester.tap(find.byKey(Key('key-$digit')));
        await tester.pumpAndSettle();
      }

      expect(handover.lastKind, 'reject');
      expect(handover.lastCode, '7314');
    });
  });

  group('Screen 18 · Open a dispute', () {
    testWidgets('freezes the hold with the attached evidence', (tester) async {
      _big(tester);
      final disputes = FakeDisputeRepository();
      final media = FakeMediaRepository();
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(sampleLetting()),
              ),
              disputeRepositoryProvider.overrideWithValue(disputes),
              mediaRepositoryProvider.overrideWithValue(media),
              mediaPickerProvider.overrideWithValue(
                FakeMediaPicker(samplePhoto()),
              ),
            ],
            child: const OpenDisputeScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.text('Keys do not open the flat'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('attach-evidence')));
      await tester.pumpAndSettle();
      expect(media.calls.single.purpose, 'dispute_evidence');
      expect(media.calls.single.filename, 'crack.jpg');
      expect(find.text('crack.jpg'), findsOneWidget);

      await tester.tap(find.text('Freeze ₦1,490,000 & open dispute'));
      await tester.pumpAndSettle();

      expect(disputes.openCalls, 1);
      expect(disputes.lastEvidence.length, 1);
      expect(disputes.lastEvidence.first.type, 'photo');
      expect(
        disputes.lastEvidence.first.key,
        'media/dispute_evidence/1/abc.jpg',
      );
      expect(disputes.lastReasons, [
        'another_tenant_inside',
        'keys_do_not_open',
      ]);
      expect(find.textContaining('frozen'), findsWidgets);
    });
  });

  group('Screen 15 · evidence upload honesty', () {
    Future<(FakeMediaRepository, FakeDisputeRepository)> pump(
      WidgetTester tester,
      FakeMediaPicker picker,
    ) async {
      _big(tester);
      final disputes = FakeDisputeRepository();
      final media = FakeMediaRepository();
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(sampleLetting()),
              ),
              disputeRepositoryProvider.overrideWithValue(disputes),
              mediaRepositoryProvider.overrideWithValue(media),
              mediaPickerProvider.overrideWithValue(picker),
            ],
            child: const OpenDisputeScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      return (media, disputes);
    }

    testWidgets('a cancelled picker uploads and attaches nothing', (
      tester,
    ) async {
      final (media, _) = await pump(tester, FakeMediaPicker());
      await tester.tap(find.byKey(const Key('attach-evidence')));
      await tester.pumpAndSettle();

      expect(media.calls, isEmpty);
      expect(find.text('No evidence attached'), findsOneWidget);
    });

    testWidgets('a refused upload shows the server message, no evidence', (
      tester,
    ) async {
      final (media, _) = await pump(tester, FakeMediaPicker(samplePhoto()));
      media.failure = const ApiFailure(
        code: 'VALIDATION',
        message: 'That photo is too large.',
      );
      await tester.tap(find.byKey(const Key('attach-evidence')));
      await tester.pumpAndSettle();

      expect(find.textContaining('That photo is too large.'), findsOneWidget);
      expect(find.text('No evidence attached'), findsOneWidget);
    });
  });

  group('Screen 19 · Human dispute resolver', () {
    testWidgets(
      'submit stays disabled until the split sums to the whole hold',
      (tester) async {
        _big(tester);
        final disputes = FakeDisputeRepository();
        await tester.pumpWidget(
          host(
            ProviderScope(
              overrides: [
                lockRepositoryProvider.overrideWithValue(
                  FakeLockRepository(
                    sampleLetting(dealState: 'disputed_pending_resolution'),
                  ),
                ),
                disputeRepositoryProvider.overrideWithValue(disputes),
              ],
              child: const ResolverScreen(ref: 'MG-8F3K'),
            ),
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Resolve Dispute'), findsOneWidget);
        // The neutral timeline sits in the card as one row that opens a sheet.
        expect(find.text('Dispute summary'), findsOneWidget);
        expect(find.text('The tenant opened a dispute.'), findsNothing);
        await tester.tap(find.byKey(const Key('dispute-summary')));
        await tester.pumpAndSettle();
        expect(
          find.textContaining('The tenant opened a dispute.'),
          findsOneWidget,
        );
        expect(find.text('Keys do not open the flat'), findsOneWidget);
        await tester.tapAt(const Offset(10, 10));
        await tester.pumpAndSettle();
        // Every share starts at ₦0: the app proposes no split.
        expect(find.text('₦1,200,000.00 left to allocate'), findsOneWidget);

        final submit = tester.widget<FilledButton>(
          find.byKey(const Key('resolve-submit')),
        );
        expect(submit.onPressed, isNull);

        await tester.enterText(find.byKey(const Key('alloc-buyer')), '1200000');
        await tester.pumpAndSettle();

        expect(find.text('₦0.00 left to allocate'), findsOneWidget);
        final enabled = tester.widget<FilledButton>(
          find.byKey(const Key('resolve-submit')),
        );
        expect(enabled.onPressed, isNotNull);

        await tester.tap(find.byKey(const Key('resolve-submit')));
        await tester.pumpAndSettle();

        expect(disputes.resolveCalls, 1);
        expect(disputes.lastAllocation!.buyer, 120000000);
        expect(disputes.lastAllocation!.leftToAllocate(120000000), 0);
      },
    );
  });

  group('Screen 20 · Stamped receipt & Year-2 renewal', () {
    Future<FakeFileSaver> pumpReceipt(
      WidgetTester tester, {
      FakeFileSaver? saver,
      FakeHandoverRepository? handover,
    }) async {
      _big(tester);
      final fileSaver = saver ?? FakeFileSaver();
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              lockRepositoryProvider.overrideWithValue(
                FakeLockRepository(
                  sampleLetting(
                    dealState: 'completed_released',
                    receiptReady: true,
                  ),
                ),
              ),
              handoverRepositoryProvider.overrideWithValue(
                handover ?? FakeHandoverRepository(),
              ),
              fileSaverProvider.overrideWithValue(fileSaver),
            ],
            child: const ReceiptScreen(ref: 'MG-8F3K'),
          ),
        ),
      );
      await tester.pumpAndSettle();

      return fileSaver;
    }

    testWidgets('derives the released outcome and saves the PDF bytes', (
      tester,
    ) async {
      final saver = await pumpReceipt(tester);

      expect(find.text('Rent Receipt'), findsOneWidget);
      expect(find.textContaining('Paid to the landlord'), findsOneWidget);
      expect(
        find.textContaining('Year-2 renewal: ₦0 agent fee'),
        findsOneWidget,
      );

      await tester.tap(find.text('Download stamped PDF receipt'));
      await tester.pumpAndSettle();

      expect(saver.saved, ['MG-8F3K-receipt.pdf']);
      expect(saver.lastMime, 'application/pdf');
      expect(saver.lastBytes, [37, 80, 68, 70]);
      expect(find.textContaining('PDF receipt saved'), findsOneWidget);
    });

    testWidgets('never says saved when the platform cannot save a file', (
      tester,
    ) async {
      final saver = await pumpReceipt(
        tester,
        saver: FakeFileSaver(supported: false),
      );
      await tester.tap(find.text('Download stamped PDF receipt'));
      await tester.pumpAndSettle();

      expect(saver.saved, isEmpty);
      expect(find.textContaining('saved'), findsNothing);
      expect(find.textContaining('downloaded'), findsNothing);
      expect(find.textContaining('only in the web app'), findsOneWidget);
    });

    testWidgets('refuses bytes that are not a PDF', (tester) async {
      final handover = FakeHandoverRepository()..pdfBytes = [1, 2, 3, 4];
      final saver = await pumpReceipt(tester, handover: handover);
      await tester.tap(find.text('Download stamped PDF receipt'));
      await tester.pumpAndSettle();

      expect(saver.saved, isEmpty);
      expect(find.textContaining('did not look like a PDF'), findsOneWidget);
    });
  });

  group('Screen 21 · My holds', () {
    testWidgets('lists the member\'s lettings with a protected total', (
      tester,
    ) async {
      _big(tester);
      final holds = FakeHoldsRepository([
        sampleLetting(dealState: 'arrived'),
        sampleLetting(dealState: 'completed_rejected_refunded'),
      ]);
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [
              holdsRepositoryProvider.overrideWithValue(holds),
              settingsRepositoryProvider.overrideWithValue(
                FakeSettingsRepository(_sampleProfile),
              ),
            ],
            child: const MyHoldsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('My Lettings'), findsOneWidget);
      expect(find.byKey(const Key('holds-total')), findsOneWidget);
      expect(find.textContaining('Barnawa GRA'), findsWidgets);
      expect(find.text('+ New letting or check quote'), findsOneWidget);
    });
  });

  group('Screen 22 · Clean inbox', () {
    testWidgets('shows unread dots and no left-border stripes', (tester) async {
      _big(tester);
      final inbox = FakeInboxRepository(
        const InboxPage(
          messages: [
            InboxMessage(
              id: 1,
              kind: 'arrival',
              body: 'Keys ready at Barnawa GRA',
              deliveredAt: '2026-11-27T14:05:00+01:00',
              unread: true,
            ),
            InboxMessage(
              id: 2,
              kind: 'notice',
              body: 'Landlord locked ••••8821',
              deliveredAt: '2026-11-26T09:00:00+01:00',
              unread: false,
            ),
          ],
          hasMore: false,
        ),
      );
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [inboxRepositoryProvider.overrideWithValue(inbox)],
            child: const InboxScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Inbox'), findsOneWidget);
      expect(find.byKey(const Key('unread-dot')), findsOneWidget);
      expect(find.text('Keys ready'), findsOneWidget);
      expect(find.text('Keys ready at Barnawa GRA'), findsOneWidget);
      expect(find.text('Mark all alerts read'), findsOneWidget);
      // Zero coloured left-border stripes on inbox cards.
      expect(find.byKey(const Key('inbox-stripe')), findsNothing);
    });
  });

  group('Screen 23 · Settings & security', () {
    testWidgets('shows the account facts and saves the display name', (
      tester,
    ) async {
      _big(tester);
      final settings = FakeSettingsRepository(_sampleProfile);
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [settingsRepositoryProvider.overrideWithValue(settings)],
            child: const SettingsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Settings'), findsOneWidget);
      expect(find.textContaining('Hajiya Amina Sani'), findsWidgets);
      expect(find.textContaining('Year-2 renewal alert'), findsOneWidget);
      expect(find.text('Payout bank'), findsOneWidget);
      expect(find.text('Verified meter'), findsOneWidget);
      expect(find.text('Sign out of MaiGida'), findsOneWidget);

      // Profile edit is not a row on the screen (the mock has none); it hangs off the letting-agent sheet.
      expect(find.byKey(const Key('settings-name')), findsNothing);
      expect(find.text('Your details'), findsNothing);
      await tester.tap(find.byKey(const Key('settings-agent-row')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('settings-details-row')));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('settings-name')),
        'Amina B.',
      );
      await tester.tap(find.text('Save changes'));
      await tester.pumpAndSettle();

      expect(settings.patchCalls, 1);
    });
  });

  group('Screen 23 · Settings toggles', () {
    Future<FakeSettingsRepository> pumpSettings(
      WidgetTester tester,
      MemberProfile profile,
    ) async {
      _big(tester);
      final settings = FakeSettingsRepository(profile);
      await tester.pumpWidget(
        host(
          ProviderScope(
            overrides: [settingsRepositoryProvider.overrideWithValue(settings)],
            child: const SettingsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      return settings;
    }

    bool isOn(WidgetTester tester, String key) =>
        tester
            .widget<AnimatedContainer>(
              find.descendant(
                of: find.byKey(Key(key)),
                matching: find.byType(AnimatedContainer),
              ),
            )
            .alignment ==
        Alignment.centerRight;

    testWidgets('reads both switches from the server', (tester) async {
      await pumpSettings(
        tester,
        const MemberProfile(
          id: 2,
          name: 'Hajiya Amina Sani',
          phone: '+2348031234567',
          phoneVerified: true,
          kind: 'member',
          workspaceId: 1,
          renewalReminder: false,
          haptics: true,
        ),
      );

      expect(isOn(tester, 'settings-renewal'), isFalse);
      expect(isOn(tester, 'settings-haptics'), isTrue);
    });

    testWidgets('saves a flip to the server', (tester) async {
      final settings = await pumpSettings(tester, _sampleProfile);
      await tester.tap(find.byKey(const Key('settings-renewal')));
      await tester.pumpAndSettle();

      expect(settings.toggleCalls, [
        {'renewal_reminder': false},
      ]);
      expect(isOn(tester, 'settings-renewal'), isFalse);

      await tester.tap(find.byKey(const Key('settings-haptics')));
      await tester.pumpAndSettle();
      expect(settings.toggleCalls.last, {'haptics': false});
    });

    testWidgets('rolls the switch back and says so when the save fails', (
      tester,
    ) async {
      final settings = await pumpSettings(tester, _sampleProfile);
      settings.toggleFailure = const ApiFailure(
        code: 'NETWORK_ERROR',
        message: 'Could not reach MaiGida.',
      );
      await tester.tap(find.byKey(const Key('settings-renewal')));
      await tester.pumpAndSettle();

      expect(isOn(tester, 'settings-renewal'), isTrue);
      expect(find.textContaining('Could not reach MaiGida.'), findsOneWidget);
    });
  });
}
