import 'package:flutter/rendering.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/misc.dart' show Override;
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/theme_mode.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';
import 'package:maigida_mobile/features/web/data/phase2_repository.dart';
import 'package:maigida_mobile/features/web/data/web_repository.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import '../../support/fakes.dart';
import 'web_shell_test.dart' show FakeWeb;

/// The widths of the brief: phone, tablet, small workspace, full workspace.
const widths = [390.0, 720.0, 1024.0, 1440.0];

class DarkMode extends ThemeModeController {
  @override
  ThemeMode build() => ThemeMode.dark;
}

class P2 {
  P2(this.container);

  final ProviderContainer container;
  GoRouter get router => container.read(appRouterProvider);
  String get location =>
      router.routerDelegate.currentConfiguration.uri.toString();
}

Future<void> settle(WidgetTester tester, [int n = 6]) async {
  for (var i = 0; i < n; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Opens the app signed in, at [width], on [path]. Everything the wide screens read is a fake with the real JSON shapes.
Future<P2> pumpAt(
  WidgetTester tester, {
  required double width,
  required String path,
  double height = 900,
  bool dark = false,
  ExploreRepository? explore,
  Phase2Repository? phase2,
  WebRepository? web,
  List<Override> extra = const [],
}) async {
  tester.view.devicePixelRatio = 1;
  tester.view.physicalSize = Size(width, height);
  addTearDown(tester.view.reset);
  tester.platformDispatcher.textScaleFactorTestValue = 0.55;
  addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
  final container = ProviderContainer(
    retry: (_, _) => null,
    overrides: [
      authSessionProvider.overrideWith(FakeAuthSession.new),
      webRepositoryProvider.overrideWithValue(web ?? FakeWeb()),
      exploreRepositoryProvider.overrideWithValue(
        explore ?? FakeExploreRepository(),
      ),
      if (phase2 != null) phase2RepositoryProvider.overrideWithValue(phase2),
      inboxUnreadProvider.overrideWith((ref) async => 0),
      nowProvider.overrideWithValue(
        () => DateTime.parse('2026-11-28T09:00:00+01:00'),
      ),
      if (dark) themeModeProvider.overrideWith(DarkMode.new),
      ...extra,
    ],
  );
  addTearDown(container.dispose);
  await tester.pumpWidget(
    UncontrolledProviderScope(container: container, child: const MaiGidaApp()),
  );
  await settle(tester);
  container.read(appRouterProvider).go(path);
  await settle(tester);
  return P2(container);
}

/// The phase 2 reads, with the shapes of web-api-fields.md.
class FakePhase2 implements Phase2Repository {
  FakePhase2({
    this.counts = const [
      StateCount(code: 'KD', name: 'Kaduna', count: 12),
      StateCount(code: 'LA', name: 'Lagos', count: 3),
      StateCount(code: 'FC', name: 'Abuja', count: 0),
    ],
    this.inboxByKind,
  });

  final List<StateCount> counts;
  final Future<InboxView> Function(String? kind)? inboxByKind;
  final checks = <Map<String, Object>>[];
  final inboxCalls = <String?>[];

  @override
  Future<List<StateCount>> stateCounts() async => counts;

  @override
  Future<InboxView> inbox({required String kind}) {
    inboxCalls.add(kind);
    return inboxByKind!(kind);
  }

  @override
  Future<InboxView> inboxAll() {
    inboxCalls.add(null);
    return inboxByKind!(null);
  }

  @override
  Future<QuoteAudit> checkListing(Map<String, Object> body) async {
    checks.add(body);
    return QuoteAudit.fromJson(liveCheckJson);
  }
}

final Map<String, dynamic> liveCheckJson = {
  'id': null,
  'verdict': 'flagged',
  'message': null,
  'violations': [
    {
      'code': 'agency_over_cap',
      'message': 'Agency fee of 20% exceeds the Kaduna cap of 10%.',
      'label': 'Over 10% platform rule',
      'legal_status': 'platform_rule',
      'detail':
          'Kaduna is a platform rule, not state law. The fee check ran when you opened this listing.',
    },
  ],
  'warnings': [],
  'rule': {'state': 'KD', 'name': 'Kaduna', 'legal_status': 'platform_rule'},
  'lines': [
    {
      'key': 'rent',
      'label': 'Rent',
      'amount_minor': 250000000,
      'display': '₦2,500,000',
      'status': 'ok',
      'legal_minor': 250000000,
    },
    {
      'key': 'agency',
      'label': 'Agency 20%',
      'amount_minor': 50000000,
      'display': '₦500,000',
      'status': 'over_cap',
      'legal_minor': 25000000,
    },
  ],
  'legal_total_minor': 275000000,
  'legal_total_display': '₦2,750,000',
  'savings_minor': 25000000,
  'savings_display': '₦250,000',
  'blocked_fees_minor': 25000000,
};
