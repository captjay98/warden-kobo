import 'package:maigida_mobile/features/lock/data/letting_view.dart';

/// The neutral, no-fault three-bullet timeline the human resolver reads on Screen 19 (MG-R9.3d).
///
/// This mirrors the app's deterministic `TimelineDisputeSummarizer` fallback from the letting's own
/// facts. It names no fault, decides nothing and carries no amounts that are not already on the
/// letting — the resolver makes 100% of the allocation decision.
///
/// NOTE: `/api/v1` exposes no dispute-summary endpoint (the service `summary()`/`evidenceFor()` are
/// not bound to a route), so the bullets are composed client-side from `GET /lettings/{ref}` rather
/// than fabricated event timestamps.
abstract final class DisputeSummary {
  static const String _opening =
      'The tenant and the landlord agreed the terms and MaiGida took the rent into escrow.';

  static const String _decision =
      "How the money is shared is a person's decision: this timeline names no fault and decides nothing.";

  /// exactly three neutral bullets, in order.
  static List<String> forLetting(LettingView view) {
    final middle = switch (view.dealState) {
      'disputed_pending_resolution' =>
        'The tenant opened a dispute, so the hold is frozen and the clocks are stopped until a person decides.',
      'arrived' =>
        'The keys were confirmed on site at the flat, opening the 48-hour handover window.',
      'dispatched' =>
        'The landlord told MaiGida the flat and keys were ready for handover.',
      _ => 'The terms are agreed and the rent is held for this letting.',
    };

    return [_opening, middle, _decision];
  }
}
