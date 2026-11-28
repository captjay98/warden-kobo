import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/web/providers/web_providers.dart';
import 'package:material_ui/material_ui.dart';

/// How long the strip waits after the last keystroke before it asks the server.
const liveCheckDelay = Duration(milliseconds: 400);

/// The server's sentence with its "when you opened this listing" tail dropped: the web form has no listing yet.
String stripText(QuoteViolation v) => (v.detail ?? v.message).replaceAll(
  RegExp(r'\s*The fee check ran when you opened this listing\.'),
  '',
);

/// The live rule check beside a form. It sends the draft to `POST /listings/check` 400 ms after the last change
/// and shows the server's own lines. It never saves anything, and it never works out a fee itself.
class LiveRuleStrip extends ConsumerStatefulWidget {
  const LiveRuleStrip({super.key, required this.draft});

  /// The draft body, or null while it is not complete enough to check.
  final ValueListenable<Map<String, Object>?> draft;

  @override
  ConsumerState<LiveRuleStrip> createState() => _LiveRuleStripState();
}

class _LiveRuleStripState extends ConsumerState<LiveRuleStrip> {
  Timer? _timer;
  int _run = 0;
  bool _checking = false;
  QuoteAudit? _audit;
  String? _error;

  @override
  void initState() {
    super.initState();
    widget.draft.addListener(_changed);
    _changed();
  }

  @override
  void dispose() {
    widget.draft.removeListener(_changed);
    _timer?.cancel();
    super.dispose();
  }

  void _changed() {
    _timer?.cancel();
    final body = widget.draft.value;
    final run = ++_run;
    if (body == null) {
      if (mounted && (_audit != null || _error != null || _checking)) {
        setState(() {
          _audit = null;
          _error = null;
          _checking = false;
        });
      }
      return;
    }
    _timer = Timer(liveCheckDelay, () => _check(body, run));
  }

  Future<void> _check(Map<String, Object> body, int run) async {
    if (!mounted) {
      return;
    }
    setState(() => _checking = true);
    try {
      final audit = await ref.read(phase2RepositoryProvider).checkListing(body);
      // A newer keystroke already started another check: this answer is out of date.
      if (mounted && run == _run) {
        setState(() {
          _audit = audit;
          _error = null;
          _checking = false;
        });
      }
    } on ApiFailure catch (e) {
      if (mounted && run == _run) {
        setState(() {
          _error = e.message;
          _checking = false;
        });
      }
    } catch (_) {
      if (mounted && run == _run) {
        setState(() {
          _error = 'Could not run the rule check.';
          _checking = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = context.tubali;
    final a = _audit;
    return Container(
      key: const Key('live-strip'),
      width: double.infinity,
      padding: const EdgeInsets.all(Space.s5),
      decoration: BoxDecoration(
        color: t.paper,
        border: Border.all(color: t.hair),
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            'Rule check',
            style: const TextStyle(fontFamily: 'Besley', fontSize: 20),
          ),
          const SizedBox(height: Space.s1),
          Text(
            'Checked by the server as you type. Nothing is saved.',
            style: TextStyle(fontSize: 12, color: t.muted),
          ),
          const SizedBox(height: Space.s3),
          Semantics(liveRegion: true, child: _body(context, a)),
        ],
      ),
    );
  }

  Widget _body(BuildContext context, QuoteAudit? a) {
    final t = context.tubali;
    if (_error != null) {
      return Text(
        _error!,
        key: const Key('live-error'),
        style: TextStyle(color: t.stopInk),
      );
    }
    if (a == null) {
      return Text(
        _checking
            ? 'Checking the numbers…'
            : 'Fill in the state and the rent and the check starts.',
        key: const Key('live-idle'),
        style: TextStyle(color: t.muted),
      );
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (a.violations.isEmpty)
          Text(
            'Within the rules',
            key: const Key('live-ok'),
            style: TextStyle(fontWeight: FontWeight.w700, color: t.okInk),
          ),
        for (final v in a.violations)
          Padding(
            padding: const EdgeInsets.only(bottom: Space.s3),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  v.label ?? v.message,
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    color: v.isLaw ? t.stopInk : t.brassInk,
                  ),
                ),
                Text(
                  stripText(v),
                  key: Key('live-detail-${v.code}'),
                  style: TextStyle(fontSize: 13, color: t.muted),
                ),
              ],
            ),
          ),
        if (a.lines.isNotEmpty) ...[
          const Divider(),
          for (final l in a.lines)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: Space.s1),
              child: Row(
                children: [
                  Expanded(child: Text(l.label)),
                  Text(
                    l.display,
                    style: TextStyle(
                      fontFamily: 'IBM Plex Mono',
                      decoration: l.status == 'ok'
                          ? null
                          : TextDecoration.lineThrough,
                    ),
                  ),
                ],
              ),
            ),
        ],
        if (a.legalTotalDisplay != null) ...[
          const Divider(),
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Legal total',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              Text(
                a.legalTotalDisplay!,
                key: const Key('live-legal-total'),
                style: const TextStyle(
                  fontFamily: 'IBM Plex Mono',
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
        ],
      ],
    );
  }
}
