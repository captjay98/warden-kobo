import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/features/inbox/data/inbox_message.dart';
import 'package:maigida_mobile/features/web/data/phase2_repository.dart';
import 'package:material_ui/material_ui.dart';

import 'p2_harness.dart';

// The real shape of GET /inbox from web-api-fields.md section 6.
Map<String, dynamic> msg(
  int id,
  String kind,
  String title, {
  bool unread = true,
}) => {
  'id': id,
  'kind': kind,
  'body': 'Body of $title',
  'delivered_at': '2026-11-27T10:00:00+01:00',
  'unread': unread,
  'title': title,
};

InboxView view(List<Map<String, dynamic>> messages, int unread) => InboxView(
  page: InboxPage.fromJson({'messages': messages, 'has_more': false}),
  unreadCount: unread,
);

FakePhase2 phase2() => FakePhase2(
  inboxByKind: (kind) async {
    final all = [
      msg(1, 'transfer', 'Transfer received'),
      msg(2, 'arrival', 'Keys ready at Barnawa GRA'),
      msg(3, 'arrival', 'Keys ready at Nasarawa GRA', unread: false),
    ];
    final rows = kind == null
        ? all
        : all.where((m) => m['kind'] == kind).toList();
    return view(rows, 2);
  },
);

void main() {
  for (final w in [720.0, 1024.0, 1440.0]) {
    testWidgets('${w.toInt()}: list, unread count and a pick prompt', (
      tester,
    ) async {
      await pumpAt(tester, width: w, path: '/inbox', phase2: phase2());
      expect(find.text('2 unread'), findsOneWidget);
      expect(find.byKey(const Key('inbox-row-1')), findsOneWidget);
      expect(find.byKey(const Key('inbox-kind-arrival')), findsOneWidget);
      expect(find.byKey(const Key('inbox-kind-transfer')), findsOneWidget);
      if (w >= 960) {
        expect(find.byKey(const Key('inbox-pick')), findsOneWidget);
      }
    });
  }

  testWidgets('1440: opening a notice shows it on the right', (tester) async {
    await pumpAt(tester, width: 1440, path: '/inbox', phase2: phase2());
    await tester.tap(find.byKey(const Key('inbox-row-2')));
    await settle(tester);
    expect(find.byKey(const Key('inbox-detail')), findsOneWidget);
    expect(find.text('Body of Keys ready at Barnawa GRA'), findsWidgets);
    expect(find.textContaining('simulated SMS'), findsOneWidget);
  });

  testWidgets('720: one pane, a notice replaces the list and back returns', (
    tester,
  ) async {
    await pumpAt(tester, width: 720, path: '/inbox', phase2: phase2());
    await tester.tap(find.byKey(const Key('inbox-row-1')));
    await settle(tester);
    expect(find.byKey(const Key('inbox-detail')), findsOneWidget);
    expect(find.byKey(const Key('inbox-row-2')), findsNothing);
    await tester.tap(find.byKey(const Key('inbox-back')));
    await settle(tester);
    expect(find.byKey(const Key('inbox-row-2')), findsOneWidget);
  });

  testWidgets('a kind filter asks the server for that kind only', (
    tester,
  ) async {
    final p = phase2();
    await pumpAt(tester, width: 1440, path: '/inbox', phase2: p);
    expect(p.inboxCalls, [null]);
    await tester.tap(find.byKey(const Key('inbox-kind-arrival')));
    await settle(tester);
    expect(p.inboxCalls.last, 'arrival');
    expect(find.byKey(const Key('inbox-row-1')), findsNothing);
    expect(find.byKey(const Key('inbox-row-2')), findsOneWidget);
  });

  testWidgets('empty and error states', (tester) async {
    final empty = FakePhase2(inboxByKind: (_) async => view([], 0));
    await pumpAt(tester, width: 1440, path: '/inbox', phase2: empty);
    expect(find.byKey(const Key('inbox-empty')), findsOneWidget);
    expect(find.text('Nothing new'), findsOneWidget);
  });

  testWidgets('error shows a retry that reads again', (tester) async {
    var fail = true;
    final p = FakePhase2(
      inboxByKind: (_) async {
        if (fail) {
          throw Exception('down');
        }
        return view([msg(1, 'transfer', 'Transfer received')], 1);
      },
    );
    await pumpAt(tester, width: 1024, path: '/inbox', phase2: p);
    expect(find.byKey(const Key('inbox-error')), findsOneWidget);
    fail = false;
    await tester.tap(find.byKey(const Key('inbox-retry')));
    await settle(tester);
    expect(find.byKey(const Key('inbox-row-1')), findsOneWidget);
  });

  testWidgets('1440 dark: an unread dot uses the dark brand ink', (
    tester,
  ) async {
    await pumpAt(
      tester,
      width: 1440,
      path: '/inbox',
      phase2: phase2(),
      dark: true,
    );
    final dot = tester.widget<Container>(
      find.byKey(const Key('unread-dot')).first,
    );
    expect(
      (dot.decoration! as BoxDecoration).color,
      TubaliColors.dark.brandInk,
    );
  });

  testWidgets('390 is still the phone inbox', (tester) async {
    await pumpAt(tester, width: 390, path: '/inbox', phase2: phase2());
    expect(find.byKey(const Key('inbox-unread')), findsNothing);
  });
}
