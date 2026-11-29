import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/core/widgets/tubali_shell.dart';
import 'package:maigida_mobile/features/checkout/presentation/nip_checkout_screen.dart';
import 'package:maigida_mobile/features/disputes/presentation/open_dispute_screen.dart';
import 'package:maigida_mobile/features/disputes/presentation/resolver_screen.dart';
import 'package:maigida_mobile/features/disputes/presentation/dispute_thread_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/agent_keypad_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/key_handover_screen.dart';
import 'package:maigida_mobile/features/handover/presentation/receipt_screen.dart';
import 'package:maigida_mobile/features/holds/presentation/my_holds_screen.dart';
import 'package:maigida_mobile/features/lock/presentation/keys_ready_screen.dart';
import 'package:maigida_mobile/features/lock/presentation/landlord_lock_screen.dart';
import 'package:maigida_mobile/features/lock/presentation/tenant_deed_review_screen.dart';
import 'package:maigida_mobile/features/settings/presentation/settings_screen.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/auth/presentation/sign_in_screen.dart';
import 'package:maigida_mobile/features/auth/presentation/sign_up_screen.dart';
import 'package:maigida_mobile/features/auth/presentation/verify_otp_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/explore_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/flat_detail_screen.dart';
import 'package:maigida_mobile/features/explore/presentation/post_flat_screen.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/lettings/presentation/shareable_invite_screen.dart';
import 'package:maigida_mobile/features/quotes/presentation/quote_checker_screen.dart';
import 'package:maigida_mobile/features/web/presentation/inbox_workspace.dart';
import 'package:maigida_mobile/features/web/presentation/lettings_workspace.dart';
import 'package:maigida_mobile/features/web/presentation/new_letting_wide.dart';
import 'package:maigida_mobile/features/web/presentation/post_flat_wide.dart';
import 'package:maigida_mobile/features/web/presentation/resolver_console.dart';
import 'package:maigida_mobile/features/web/presentation/today_board.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:maigida_mobile/features/verification/presentation/bank_kyc_screen.dart';
import 'package:maigida_mobile/features/verification/presentation/property_proof_screen.dart';

/// Named route paths for all 23 MaiGida screens (MG-R11).
abstract final class AppRoutes {
  static const String explore = '/explore';
  static const String holds = '/holds';
  static const String checkQuote = '/check';
  static const String inbox = '/inbox';

  // Onboarding & 3-Path Verification (01–05)
  static const String signUp = '/auth/sign-up';
  static const String signIn = '/auth/sign-in';
  static const String otp = '/auth/otp';
  static const String bankKyc = '/verify/bank';
  static const String propertyProof = '/verify/property';

  // Listings & Quote/Draft (07–11)
  static const String flatDetail = '/explore/:id';
  static const String postFlat = '/explore/post';
  static const String newLetting = '/lettings/new';
  static const String guestInvite = '/invite/:token';

  // Lock, Checkout, Handover, Dispute, Receipt & Settings (12–23)
  static const String landlordLock = '/lettings/:ref/lock';
  static const String deedReview = '/lettings/:ref/deed';
  static const String nipCheckout = '/lettings/:ref/checkout';
  static const String keysReady = '/lettings/:ref/keys-ready';
  static const String handoverCodes = '/lettings/:ref/codes';
  static const String agentKeypad = '/lettings/:ref/keypad';
  static const String openDispute = '/lettings/:ref/dispute';
  static const String resolver = '/lettings/:ref/resolve';
  static const String disputeThread = '/lettings/:ref/dispute/messages';
  static const String receipt = '/lettings/:ref/receipt';
  static const String settings = '/settings';
}

/// Screens a signed-out visitor may open: sign-up, sign-in and the guest invite link.
bool _isPublic(String path) =>
    path == AppRoutes.signUp ||
    path == AppRoutes.signIn ||
    path.startsWith('/invite/');

/// Screens drawn inside the shell (the dock's pages). Anything else is a screen of its own.
bool isShellPath(String p) {
  if (p == '/today' ||
      p == '/holds' ||
      p == '/explore' ||
      p == '/check' ||
      p == '/inbox' ||
      p == '/verify/bank' ||
      p == '/settings' ||
      p == '/resolver' ||
      p == '/post-flat' ||
      p.startsWith('/flat/') ||
      p == '/new-letting' ||
      p == '/lettings') {
    return true;
  }
  if (p.startsWith('/lettings/')) {
    final rest = p.substring('/lettings/'.length);
    return rest.isNotEmpty && !rest.contains('/') && rest != 'new';
  }
  return false;
}

/// Where a member lands after signing in: Today on a window 600 dp or wider, My lettings on a phone.
String landingPath(WidgetRef ref) =>
    ref.read(wideScreenProvider).value ? '/today' : AppRoutes.holds;

final appRouterProvider = Provider<GoRouter>((ref) {
  // Re-runs `redirect` whenever the member signs in or out (sign-out, expired token).
  final session = ValueNotifier<bool>(ref.read(authSessionProvider) != null);
  ref.listen(
    authSessionProvider,
    (_, member) => session.value = member != null,
  );
  ref.onDispose(session.dispose);
  // Wide windows start on Today and use the lettings workspace; the phone keeps My holds.
  final wide = ref.read(wideScreenProvider);

  final router = GoRouter(
    initialLocation: AppRoutes.holds,
    refreshListenable: Listenable.merge([session, wide]),
    redirect: (context, state) {
      final signedIn = ref.read(authSessionProvider) != null;
      if (!signedIn && !_isPublic(state.uri.path)) {
        return AppRoutes.signIn;
      }
      final path = state.uri.path;
      if (wide.value && path == AppRoutes.holds) {
        return '/today';
      }
      // Wide windows settle a dispute in the resolver console, not on the phone screen.
      final resolve = RegExp(r'^/lettings/([^/]+)/resolve$').firstMatch(path);
      if (wide.value && resolve != null) {
        return '/resolver?ref=${resolve.group(1)}';
      }
      // Wide windows do a step beside the letting, not on a screen of its own.
      final step = RegExp(
        r'^/lettings/([^/]+)/(lock|checkout|codes|keypad|receipt)$',
      ).firstMatch(path);
      if (wide.value && step != null) {
        return '/lettings/${step.group(1)}?pane=${step.group(2)}';
      }
      final flat = RegExp(r'^/explore/(\d+)$').firstMatch(path);
      if (wide.value && flat != null) {
        return '/flat/${flat.group(1)}';
      }
      if (!wide.value && path.startsWith('/flat/')) {
        return '/explore/${path.substring(6)}';
      }
      if (wide.value && path == AppRoutes.newLetting) {
        return '/new-letting';
      }
      if (!wide.value && path == '/new-letting') {
        return AppRoutes.newLetting;
      }
      if (wide.value && path == AppRoutes.postFlat) {
        return '/post-flat';
      }
      if (!wide.value && path == '/post-flat') {
        return AppRoutes.postFlat;
      }
      if (!wide.value && path == '/resolver') {
        final ref = state.uri.queryParameters['ref'];
        return ref == null ? AppRoutes.holds : '/lettings/$ref/resolve';
      }
      if (!wide.value &&
          (path == '/today' ||
              path == '/lettings' ||
              (isShellPath(path) && path.startsWith('/lettings/')))) {
        return AppRoutes.holds;
      }
      return null;
    },
    routes: [
      // Declared before the shell so `/lettings/new` is never read as a letting called "new".
      GoRoute(
        path: AppRoutes.newLetting,
        builder: (context, state) => const AgentDraftScreen(),
      ),
      // The mock's four tabs: Lettings, Inbox, Bank, Settings. `/explore` and `/check` have no
      // tab in the mock, so they sit in the Lettings branch (reached from its "New letting or
      // check quote" button) and keep the Lettings tab lit.
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => TubaliAppShell(
          navigationShell: shell,
          showTabs: !TubaliAppShell.tabless(state.uri.path),
          location: state.uri.path,
        ),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: AppRoutes.holds,
                builder: (context, state) => const MyHoldsScreen(),
              ),
              GoRoute(
                path: '/today',
                builder: (context, state) => const TodayBoardView(),
              ),
              // One page key for the list and a selected letting, so the list keeps its place and scroll.
              GoRoute(
                path: '/lettings',
                pageBuilder: (context, state) => NoTransitionPage(
                  key: const ValueKey('lettings-workspace'),
                  child: const LettingsWorkspace(),
                ),
              ),
              GoRoute(
                path: '/lettings/:ref',
                pageBuilder: (context, state) => NoTransitionPage(
                  key: const ValueKey('lettings-workspace'),
                  child: LettingsWorkspace(
                    lettingRef: state.pathParameters['ref'],
                    pane: state.uri.queryParameters['pane'],
                  ),
                ),
              ),
              GoRoute(
                path: '/flat/:id',
                builder: (context, state) => FlatDetailScreen(
                  key: ValueKey('flat-${state.pathParameters['id']}'),
                  listingId:
                      int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
                ),
              ),
              GoRoute(
                path: '/new-letting',
                builder: (context, state) => const NewLettingWide(),
              ),
              GoRoute(
                path: '/post-flat',
                builder: (context, state) => PostFlatWide(
                  step:
                      (int.tryParse(state.uri.queryParameters['step'] ?? '') ??
                              0)
                          .clamp(0, 2),
                ),
              ),
              GoRoute(
                path: '/resolver',
                builder: (context, state) => ResolverConsole(
                  lettingRef: state.uri.queryParameters['ref'],
                ),
              ),
              GoRoute(
                path: AppRoutes.explore,
                builder: (context, state) =>
                    ExploreRoute(query: state.uri.queryParameters),
              ),
              GoRoute(
                path: AppRoutes.checkQuote,
                builder: (context, state) => const QuoteCheckerScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: AppRoutes.inbox,
                builder: (context, state) => const InboxRoute(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: AppRoutes.bankKyc,
                builder: (context, state) => const BankKycScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: AppRoutes.settings,
                builder: (context, state) => const SettingsScreen(),
              ),
            ],
          ),
        ],
      ),

      // Screens 16–20 (M3.5): key handover codes, agent keypad, dispute, resolver, receipt.
      GoRoute(
        path: AppRoutes.handoverCodes,
        builder: (context, state) =>
            KeyHandoverScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.agentKeypad,
        builder: (context, state) =>
            AgentKeypadScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.disputeThread,
        builder: (context, state) =>
            DisputeThreadScreen(lettingRef: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.openDispute,
        builder: (context, state) =>
            OpenDisputeScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.resolver,
        builder: (context, state) =>
            ResolverScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.receipt,
        builder: (context, state) =>
            ReceiptScreen(ref: state.pathParameters['ref']!),
      ),

      // Screens 12–15 (M3.4): landlord Dagi lock, tenant deed review, NIP checkout, keys ready.
      GoRoute(
        path: AppRoutes.landlordLock,
        builder: (context, state) =>
            LandlordLockScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.deedReview,
        builder: (context, state) =>
            TenantDeedReviewScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.nipCheckout,
        builder: (context, state) =>
            NipCheckoutScreen(ref: state.pathParameters['ref']!),
      ),
      GoRoute(
        path: AppRoutes.keysReady,
        builder: (context, state) =>
            KeysReadyScreen(ref: state.pathParameters['ref']!),
      ),
      // Onboarding & 3-path verification (screens 01–05, M3.2).
      GoRoute(
        path: AppRoutes.signUp,
        builder: (context, state) => const SignUpScreen(),
      ),
      GoRoute(
        path: AppRoutes.signIn,
        builder: (context, state) => const SignInScreen(),
      ),
      GoRoute(
        path: AppRoutes.otp,
        builder: (context, state) =>
            VerifyOtpScreen(phone: (state.extra as String?) ?? ''),
      ),
      GoRoute(
        path: AppRoutes.propertyProof,
        builder: (context, state) => const PropertyProofScreen(),
      ),
      // Explore, Flat Detail, Quote/Draft & Invite (screens 06–11, M3.3).
      // `/explore/post` is declared before `/explore/:id` so the literal wins the match.
      GoRoute(
        path: AppRoutes.postFlat,
        builder: (context, state) => const PostFlatScreen(),
      ),
      GoRoute(
        path: AppRoutes.flatDetail,
        builder: (context, state) => FlatDetailScreen(
          key: ValueKey('flat-${state.pathParameters['id']}'),
          listingId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
        ),
      ),
      GoRoute(
        path: AppRoutes.guestInvite,
        builder: (context, state) => ShareableInviteScreen(
          token: state.pathParameters['token'] ?? '',
          share: state.extra is InviteShare ? state.extra as InviteShare : null,
        ),
      ),
    ],
  );
  final path = ref.read(routePathProvider);
  void tell() => scheduleMicrotask(() {
    path.value = router.routerDelegate.currentConfiguration.uri.path;
  });
  router.routerDelegate.addListener(tell);
  ref.onDispose(() => router.routerDelegate.removeListener(tell));
  return router;
});
