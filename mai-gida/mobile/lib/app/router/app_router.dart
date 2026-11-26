import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_shell.dart';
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
  static const String invite = '/lettings/:ref/invite';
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
  static const String receipt = '/lettings/:ref/receipt';
  static const String settings = '/settings';
}

final appRouterProvider = Provider<GoRouter>((ref) {
  return GoRouter(
    initialLocation: AppRoutes.explore,
    routes: [
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => TubaliAppShell(navigationShell: shell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: AppRoutes.explore,
                builder: (context, state) => const ExploreScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: AppRoutes.holds,
                builder: (context, state) => const _ScaffoldTabScreen(
                  kicker: 'My Holds',
                  title: 'Your protected rent holds',
                  subtitle: 'Active deeds, key handover codes, and stamped receipts render here in Wave M3.',
                ),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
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
                builder: (context, state) => const _ScaffoldTabScreen(
                  kicker: 'Inbox',
                  title: 'Updates & handover notices',
                  subtitle: 'Clean unread-dot messages from your lettings render here in Wave M3.',
                ),
              ),
            ],
          ),
        ],
      ),
      GoRoute(
        path: AppRoutes.settings,
        builder: (context, state) => const _ScaffoldTabScreen(
          kicker: 'Account',
          title: 'Settings & security',
          subtitle: 'Bank verification, Year-2 renewal alerts, and security controls render here in Wave M3.',
        ),
      ),
      // Onboarding & 3-path verification (screens 01–05, M3.2).
      GoRoute(path: AppRoutes.signUp, builder: (context, state) => const SignUpScreen()),
      GoRoute(path: AppRoutes.signIn, builder: (context, state) => const SignInScreen()),
      GoRoute(
        path: AppRoutes.otp,
        builder: (context, state) => VerifyOtpScreen(phone: (state.extra as String?) ?? ''),
      ),
      GoRoute(path: AppRoutes.bankKyc, builder: (context, state) => const BankKycScreen()),
      GoRoute(path: AppRoutes.propertyProof, builder: (context, state) => const PropertyProofScreen()),
      // Explore, Flat Detail, Quote/Draft & Invite (screens 06–11, M3.3).
      // `/explore/post` is declared before `/explore/:id` so the literal wins the match.
      GoRoute(path: AppRoutes.postFlat, builder: (context, state) => const PostFlatScreen()),
      GoRoute(
        path: AppRoutes.flatDetail,
        builder: (context, state) =>
            FlatDetailScreen(listingId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0),
      ),
      GoRoute(path: AppRoutes.newLetting, builder: (context, state) => const AgentDraftScreen()),
      GoRoute(
        path: AppRoutes.guestInvite,
        builder: (context, state) => ShareableInviteScreen(
          token: state.pathParameters['token'] ?? '',
          share: state.extra is InviteShare ? state.extra as InviteShare : null,
        ),
      ),
    ],
  );
});

class _ScaffoldTabScreen extends StatelessWidget {
  const _ScaffoldTabScreen({
    required this.kicker,
    required this.title,
    required this.subtitle,
  });

  final String kicker;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            const SizedBox(
              width: 24,
              height: 18,
              child: CustomPaint(painter: ZankwayeCrownPainter()),
            ),
            const SizedBox(width: TubaliTokens.s2),
            Text(kicker, style: Theme.of(context).textTheme.titleMedium),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Settings',
            onPressed: () => context.push(AppRoutes.settings),
            icon: const Icon(Icons.person_outline),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(TubaliTokens.s4),
        children: [
          Text(title, style: Theme.of(context).textTheme.displaySmall),
          const SizedBox(height: TubaliTokens.s2),
          Text(subtitle, style: Theme.of(context).textTheme.bodyMedium),
          const SizedBox(height: TubaliTokens.s4),
          const SizedBox(
            height: 14,
            child: CustomPaint(painter: HausaLatticePainter()),
          ),
        ],
      ),
    );
  }
}
