import 'dart:async';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/lettings/providers/refresh_letting.dart';
import 'package:maigida_mobile/features/web/data/web_models.dart';
import 'package:maigida_mobile/features/web/presentation/letting_detail_pane.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import 'web_shell_test.dart' show FakeWeb, lettingJson;

/// A web repository whose letting moves on between reads, as it does when the other side acts.
class _Moving extends FakeWeb {
  int details = 0;
  int boards = 0;
  int todays = 0;
  String state = 'funded';

  @override
  Future<LettingDetail> detail(String ref) async {
    details++;
    return LettingDetail.fromJson({
      ...lettingJson(ref, 'Barnawa GRA'),
      'deal_state': state,
      'is_open': !state.startsWith('completed'),
      'timeline': <Object>[],
      'part_payments': <Object>[],
      'evidence': <Object>[],
    });
  }

  @override
  Future<LettingsBoard> board(BoardFilter f) {
    boards++;
    return super.board(f);
  }

  @override
  Future<TodayBoard> today() {
    todays++;
    return super.today();
  }
}

void main() {
  testWidgets(
    'the open pane re-reads every 20 s, keeps its content, and stops when the letting is done',
    (tester) async {
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = const Size(900, 900);
      addTearDown(tester.view.reset);
      final web = _Moving();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [webRepositoryProvider.overrideWithValue(web)],
          child: const MaterialApp(
            home: Scaffold(body: LettingDetailPane(lettingRef: 'MG-KD-0001')),
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 50));
      expect(web.details, 1);

      await tester.pump(const Duration(seconds: 19));
      expect(web.details, 1, reason: 'not before 20 s');
      await tester.pump(const Duration(seconds: 2));
      expect(web.details, 2, reason: 'a poll at 20 s');
      // The last data stays on screen while the re-read runs (no spinner).
      expect(find.byType(CircularProgressIndicator), findsNothing);

      web.state = 'completed_released';
      await tester.pump(const Duration(seconds: 20));
      expect(web.details, 3, reason: 'the poll that sees the end');
      await tester.pump(const Duration(seconds: 60));
      expect(web.details, 3, reason: 'finished letting: no more polls');
    },
  );

  testWidgets(
    'refreshLetting re-reads the detail, list, today and inbox providers',
    (tester) async {
      final web = _Moving();
      var unread = 0;
      late WidgetRef captured;
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            webRepositoryProvider.overrideWithValue(web),
            inboxUnreadProvider.overrideWith((ref) async => unread++),
          ],
          child: Consumer(
            builder: (context, ref, _) {
              captured = ref;
              ref.watch(lettingDetailProvider('MG-KD-0001'));
              ref.watch(boardProvider);
              ref.watch(todayProvider);
              ref.watch(inboxUnreadProvider);
              return const SizedBox();
            },
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 50));
      expect((web.details, web.boards, web.todays, unread), (1, 1, 1, 1));

      refreshLetting(captured, 'MG-KD-0001');
      await tester.pump(const Duration(milliseconds: 50));
      expect((web.details, web.boards, web.todays, unread), (2, 2, 2, 2));
    },
  );

  testWidgets(
    'a slow letting shows a skeleton on the first frame, not a spinner',
    (tester) async {
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = const Size(900, 900);
      addTearDown(tester.view.reset);
      final slow = _Slow();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            webRepositoryProvider.overrideWithValue(slow),
            meProvider.overrideWith((ref) => Completer<MemberProfile>().future),
          ],
          child: const MaterialApp(
            home: Scaffold(body: LettingDetailPane(lettingRef: 'MG-KD-0001')),
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 16));
      expect(find.byKey(const Key('letting-skeleton')), findsOneWidget);
      expect(find.byType(CircularProgressIndicator), findsNothing);
      slow.gate.complete();
      await tester.pump(const Duration(milliseconds: 50));
      expect(find.byKey(const Key('letting-skeleton')), findsNothing);
    },
  );
}

class _Slow extends _Moving {
  final gate = Completer<void>();

  @override
  Future<LettingDetail> detail(String ref) async {
    await gate.future;
    return super.detail(ref);
  }
}
