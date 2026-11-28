import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/naira.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:maigida_mobile/features/states/states.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 06 — WhatsApp Quote Checker (MG-R2/R3.5/R8), mock `s06`, wired to
/// `POST /api/v1/quotes/check` and `POST /api/v1/listings/import`.
///
/// Paste a forwarded agent quote and the server's deterministic audit appears under the box a moment
/// after the typing stops (the mock shows it live). The one button turns the paste into the
/// shareable `/l/{token}` invite. The app shows the server's verdict and never computes a fee (MG-R9).
class QuoteCheckerScreen extends ConsumerStatefulWidget {
  const QuoteCheckerScreen({super.key});

  @override
  ConsumerState<QuoteCheckerScreen> createState() => _QuoteCheckerScreenState();
}

class _QuoteCheckerScreenState extends ConsumerState<QuoteCheckerScreen> {
  final _text = TextEditingController();
  Timer? _debounce;
  int _runs = 0;

  bool _checking = false;
  bool _importing = false;
  String? _error;
  QuoteAudit? _audit;

  /// The state the member chose; null lets the server guess from the text and fall back to the default rule.
  String? _stateCode;

  @override
  void dispose() {
    _debounce?.cancel();
    _text.dispose();
    super.dispose();
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _runs++;
    setState(() {
      _error = null;
      if (value.trim().isEmpty) {
        _audit = null;
        _checking = false;
      }
    });
    if (value.trim().isNotEmpty) {
      _debounce = Timer(const Duration(milliseconds: 700), _check);
    }
  }

  Future<void> _check() async {
    final run = ++_runs;
    setState(() => _checking = true);
    try {
      final audit = await ref
          .read(quotesRepositoryProvider)
          .check(_text.text.trim(), state: _stateCode);
      if (mounted && run == _runs) {
        setState(() => _audit = audit);
      }
    } on ApiFailure catch (e) {
      if (mounted && run == _runs) {
        setState(() {
          _audit = null;
          _error = e.message;
        });
      }
    } catch (_) {
      if (mounted && run == _runs) {
        setState(() {
          _audit = null;
          _error = 'We could not complete that check. Please try again.';
        });
      }
    } finally {
      if (mounted && run == _runs) {
        setState(() => _checking = false);
      }
    }
  }

  Future<void> _turnIntoHold() async {
    _debounce?.cancel();
    setState(() {
      _importing = true;
      _error = null;
    });
    try {
      final result = await ref
          .read(quotesRepositoryProvider)
          .importListing(_text.text.trim(), state: _stateCode);
      if (!mounted) {
        return;
      }
      await context.push(
        AppRoutes.guestInvite.replaceFirst(':token', result.invite.token),
        extra: InviteShare(
          url: result.invite.url,
          token: result.invite.token,
          message: result.invite.message,
          title: result.card.title,
          flat: result.invite.flat,
          location: result.invite.location ?? result.card.locationLine,
          amountDisplay: result.card.rentDisplay,
          amountLabel: 'Annual rent',
          verified: result.invite.verified,
        ),
      );
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'We could not make an invite. Please try again.',
        );
      }
    } finally {
      if (mounted) {
        setState(() => _importing = false);
      }
    }
  }

  /// The line a violation is about: the server names the violation, and its parsed line says what it costs.
  static const _lineOf = {
    'agency_over_cap': 'agency',
    'legal_over_cap': 'legal',
    'caution_deposit_refused': 'caution',
    'inspection_fee_refused': 'inspection',
  };

  /// The mock draws caution and inspection as one row when the server refuses both.
  static const _grouped = {'caution', 'inspection'};

  /// Violations as rows: the refused caution and inspection lines fold into one "Caution + inspection" row at
  /// the place of the first of them, with the sum of their amounts and the server's chip text.
  List<Widget> _rows(QuoteAudit audit) {
    QuoteLine? lineFor(QuoteViolation v) =>
        audit.lines.where((l) => l.key == _lineOf[v.code]).firstOrNull;
    bool isGrouped(QuoteViolation v) {
      final line = lineFor(v);

      return line != null && line.isRefused && _grouped.contains(line.key);
    }

    final folded = audit.violations.where(isGrouped).toList(growable: false);
    final rows = <Widget>[];
    var foldedDone = false;
    for (final v in audit.violations) {
      if (folded.length > 1 && isGrouped(v)) {
        if (!foldedDone) {
          foldedDone = true;
          final total = folded.fold<int>(
            0,
            (sum, f) => sum + lineFor(f)!.amountMinor,
          );
          rows.add(
            _row(
              key: 'quote.violation.${v.code}',
              text: 'Caution + inspection (${Naira.fromMinor(total)})',
              v: v,
            ),
          );
        }
        continue;
      }
      final line = lineFor(v);
      rows.add(
        _row(
          key: 'quote.violation.${v.code}',
          text: line == null ? v.message : '${line.label} (${line.display})',
          v: v,
        ),
      );
    }

    return rows;
  }

  /// The mock's row: "Agency 15% (₦375,000)" and a chip. Red for a law, brass for a MaiGida platform rule.
  Widget _row({
    required String key,
    required String text,
    required QuoteViolation v,
  }) {
    return MockKv(
      key: Key(key),
      left: Text(text, style: context.mockKvStyle),
      right: MockChip(
        v.label ?? 'Refused here',
        tone: v.legalStatus == 'platform_rule'
            ? MockChipTone.brass
            : MockChipTone.stop,
      ),
    );
  }

  Widget? _results(QuoteAudit? audit) {
    if (_checking && audit == null) {
      return Text(
        'Checking the quote…',
        key: const Key('quote.checking'),
        style: context.type.caption,
      );
    }
    if (_error != null) {
      return TubaliRuleStrip(
        key: const Key('quote.error'),
        title: 'That did not work',
        detail: _error!,
        tone: TubaliRuleTone.stop,
      );
    }
    if (audit == null) {
      return null;
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 8,
      children: [
        for (final w in audit.warnings)
          TubaliRuleStrip(
            key: Key('quote.warning.${w.code}'),
            title: w.message,
            detail: '',
            tone: TubaliRuleTone.brass,
          ),
        if (audit.rentPeriod != null &&
            audit.rentPeriod != 'annual' &&
            audit.lines.any((l) => l.key == 'rent'))
          MockKv(
            key: const Key('quote.rentRead'),
            left: Text(
              audit.lines.firstWhere((l) => l.key == 'rent').label,
              style: context.mockKvStyle,
            ),
            right: Text(
              audit.lines.firstWhere((l) => l.key == 'rent').display,
              style: context.type.monoAmount.copyWith(fontSize: 13),
            ),
          ),
        if (audit.isUnclear)
          TubaliRuleStrip(
            key: const Key('quote.unclear'),
            title: 'Could not read this quote',
            detail: audit.message ?? '',
            tone: TubaliRuleTone.stop,
          ),
        if (audit.violations.isNotEmpty)
          Container(
            padding: const EdgeInsets.only(top: 10, bottom: 12),
            decoration: BoxDecoration(
              border: Border(top: BorderSide(color: context.tubali.hair)),
            ),
            child: Column(
              children: [
                for (final (i, row) in _rows(audit).indexed) ...[
                  if (i > 0) const SizedBox(height: 8),
                  row,
                ],
                if (audit.legalTotalDisplay != null) ...[
                  const SizedBox(height: 8),
                  MockKv(
                    key: const Key('quote.legalTotal'),
                    left: Text(
                      'Legal MaiGida total',
                      style: context.mockKvStyle.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    right: Text(
                      audit.legalTotalDisplay!,
                      style: context.type.monoAmount.copyWith(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: context.tubali.okInk,
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        if (audit.hasSavings)
          TubaliRuleStrip(
            key: const Key('quote.blocked'),
            // The server's savings figure; the blocked-fee total only for an older server that sends none.
            title:
                'Saves you ${audit.savingsDisplay ?? Naira.fromMinor(audit.blockedFeesMinor)} in blocked fees',
            detail: 'Same check runs via MaiGida WhatsApp Bot & MCP.',
          )
        else if (audit.isUnclear)
          const SizedBox.shrink()
        else if (audit.isClean)
          const TubaliRuleStrip(
            key: Key('quote.clean'),
            title: 'No illegal fees found',
            detail: 'Same check runs via MaiGida WhatsApp Bot & MCP.',
          )
        else
          const TubaliRuleStrip(
            key: Key('quote.flagged'),
            title: 'Refuse the charges above',
            detail: 'Same check runs via MaiGida WhatsApp Bot & MCP.',
            tone: TubaliRuleTone.stop,
          ),
      ],
    );
  }

  /// 600 dp and up: what you pasted on the left, the server's line-by-line reading on the right.
  Widget _wide(BuildContext context) {
    final t = context.tubali;
    final audit = _audit;
    final workspace = LayoutClass.ofContext(context) == LayoutClass.workspace;
    BoxDecoration card() => BoxDecoration(
      color: t.paper,
      border: Border.all(color: t.hair),
      borderRadius: BorderRadius.circular(TubaliTokens.rLg),
    );
    String result(QuoteLine l, QuoteViolation? v) {
      if (v?.label != null) {
        return v!.label!;
      }
      return switch (l.status) {
        'ok' => 'Allowed',
        'over_cap' => 'Over cap',
        'refused' => 'Not allowed',
        final s => s.replaceAll('_', ' '),
      };
    }

    final left = Container(
      padding: const EdgeInsets.all(Space.s5),
      decoration: card(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'What you were sent',
            style: TextStyle(fontFamily: 'Besley', fontSize: 20),
          ),
          const SizedBox(height: Space.s3),
          StatePicker(
            keyPrefix: 'quote.state',
            selected: _stateCode,
            onChanged: (code) {
              setState(() => _stateCode = _stateCode == code ? null : code);
              if (_text.text.trim().isNotEmpty) {
                _debounce?.cancel();
                _check();
              }
            },
          ),
          const SizedBox(height: Space.s3),
          MockTextArea(
            key: const Key('quote.text'),
            label: 'Forwarded agent quote',
            controller: _text,
            onChanged: _onChanged,
            hintText: '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% …',
          ),
          const SizedBox(height: Space.s3),
          Row(
            children: [
              Expanded(
                child: Text(
                  [
                    if (stateNameOf(ref, _stateCode) ?? _audit?.ruleName
                        case final s?)
                      'State: $s',
                    'The server reads the amounts, nothing is saved.',
                  ].join(' · '),
                  style: TextStyle(fontSize: 12, color: t.muted),
                ),
              ),
              SizedBox(
                width: 160,
                child: FilledButton(
                  key: const Key('quote.checkAgain'),
                  onPressed: _checking || _text.text.trim().isEmpty
                      ? null
                      : () {
                          _debounce?.cancel();
                          _check();
                        },
                  child: Text(_checking ? 'Checking…' : 'Check again'),
                ),
              ),
            ],
          ),
        ],
      ),
    );

    final right = Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          padding: const EdgeInsets.all(Space.s5),
          decoration: card(),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Line by line',
                style: TextStyle(fontFamily: 'Besley', fontSize: 20),
              ),
              const SizedBox(height: Space.s3),
              if (_error != null)
                TubaliRuleStrip(
                  key: const Key('quote.error'),
                  title: 'That did not work',
                  detail: _error!,
                  tone: TubaliRuleTone.stop,
                )
              else if (audit == null)
                Text(
                  _checking
                      ? 'Checking the quote…'
                      : 'Paste the message and the reading appears here.',
                  key: Key(_checking ? 'quote.checking' : 'quote.idle'),
                  style: TextStyle(color: t.muted),
                )
              else ...[
                for (final w in audit.warnings)
                  Padding(
                    padding: const EdgeInsets.only(bottom: Space.s2),
                    child: TubaliRuleStrip(
                      key: Key('quote.warning.${w.code}'),
                      title: w.message,
                      detail: '',
                      tone: TubaliRuleTone.brass,
                    ),
                  ),
                if (audit.isUnclear)
                  TubaliRuleStrip(
                    key: const Key('quote.unclear'),
                    title: 'Could not read this quote',
                    detail: audit.message ?? '',
                    tone: TubaliRuleTone.stop,
                  )
                else
                  for (final l in audit.lines)
                    Builder(
                      builder: (context) {
                        final v = audit.violations
                            .where((v) => _lineOf[v.code] == l.key)
                            .firstOrNull;
                        final bad = l.status != 'ok';
                        return Container(
                          key: Key('quote.line.${l.key}'),
                          padding: const EdgeInsets.symmetric(
                            vertical: Space.s3,
                          ),
                          decoration: BoxDecoration(
                            border: Border(top: BorderSide(color: t.hair)),
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                flex: 3,
                                child: Text(
                                  l.label,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                              Expanded(
                                flex: 2,
                                child: Text(
                                  l.display,
                                  textAlign: TextAlign.right,
                                  style: const TextStyle(
                                    fontFamily: 'IBM Plex Mono',
                                    fontFamilyFallback: [
                                      'Noto Sans Naira',
                                      'monospace',
                                    ],
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                              const SizedBox(width: Space.s4),
                              Expanded(
                                flex: 4,
                                child: FittedBox(
                                  alignment: Alignment.centerLeft,
                                  fit: BoxFit.scaleDown,
                                  child: MockChip(
                                    result(l, v),
                                    tone: !bad
                                        ? MockChipTone.ok
                                        : v?.legalStatus == 'platform_rule'
                                        ? MockChipTone.brass
                                        : MockChipTone.stop,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
                for (final v in audit.violations)
                  Padding(
                    padding: const EdgeInsets.only(top: Space.s2),
                    child: Text(
                      v.message,
                      key: Key('quote.reason.${v.code}'),
                      style: TextStyle(fontSize: 12.5, color: t.muted),
                    ),
                  ),
              ],
            ],
          ),
        ),
        if (audit != null && !audit.isUnclear && audit.lines.isNotEmpty) ...[
          const SizedBox(height: Space.s4),
          Row(
            children: [
              if (audit.legalTotalDisplay != null)
                Expanded(
                  child: _SumCard(
                    keyName: 'quote.legalTotal',
                    label: 'Legal total',
                    value: audit.legalTotalDisplay!,
                    fill: t.okSoft,
                    ink: t.okInk,
                  ),
                ),
              if (audit.legalTotalDisplay != null && audit.hasSavings)
                const SizedBox(width: Space.s3),
              if (audit.hasSavings)
                Expanded(
                  child: _SumCard(
                    keyName: 'quote.blocked',
                    label: 'You save',
                    value:
                        audit.savingsDisplay ??
                        Naira.fromMinor(audit.blockedFeesMinor),
                    fill: t.stopSoft,
                    ink: t.stopInk,
                  ),
                ),
            ],
          ),
          if (audit.isClean)
            const Padding(
              padding: EdgeInsets.only(top: Space.s3),
              child: TubaliRuleStrip(
                key: Key('quote.clean'),
                title: 'No illegal fees found',
                detail: 'Same check runs via MaiGida WhatsApp Bot & MCP.',
              ),
            ),
        ],
        const SizedBox(height: Space.s4),
        FilledButton(
          key: const Key('quote.makeHold'),
          onPressed: _importing || _text.text.trim().isEmpty
              ? null
              : _turnIntoHold,
          child: Text(
            _importing
                ? 'Working…'
                : 'Ask this agent to put it on a MaiGida Hold',
          ),
        ),
        const SizedBox(height: Space.s2),
        Text(
          'Powered by check_rent_quote · draft-only, never moves rent. The account in the text is not checked or verified by MaiGida.',
          style: TextStyle(fontSize: 12, color: t.muted),
        ),
      ],
    );

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(
        Space.s5,
        Space.s4,
        Space.s5,
        Space.dockSafe,
      ),
      child: workspace
          ? Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(flex: 5, child: left),
                const SizedBox(width: Space.s5),
                Expanded(flex: 7, child: right),
              ],
            )
          : Column(
              children: [
                left,
                const SizedBox(height: Space.s4),
                right,
              ],
            ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (LayoutClass.ofContext(context).isWide) {
      return _wide(context);
    }
    final results = _results(_audit);
    return TubaliFormScaffold(
      kicker: 'Check Quote',
      subtitle: 'Paste any agent WhatsApp message',
      pill: stateNameOf(ref, _stateCode) ?? _audit?.ruleName,
      icon: Icons.chat_bubble_outline,
      body: [
        TubaliCard(
          children: gap10([
            StatePicker(
              keyPrefix: 'quote.state',
              selected: _stateCode,
              onChanged: (code) {
                setState(() => _stateCode = _stateCode == code ? null : code);
                if (_text.text.trim().isNotEmpty) {
                  _debounce?.cancel();
                  _check();
                }
              },
            ),
            MockTextArea(
              key: const Key('quote.text'),
              label: 'Forwarded agent quote',
              controller: _text,
              onChanged: _onChanged,
              hintText: '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% …',
            ),
            ?results,
          ]),
        ),
      ],
      dock: MockDock(
        buttonKey: const Key('quote.makeHold'),
        label: _importing ? 'Working…' : 'Turn into safe MaiGida hold',
        onPressed: _importing || _text.text.trim().isEmpty
            ? null
            : _turnIntoHold,
        caption: 'Powered by check_rent_quote · draft-only, never moves rent',
      ),
    );
  }
}

/// A total on the wide Check quote page: the server's figure, never one we work out.
class _SumCard extends StatelessWidget {
  const _SumCard({
    required this.keyName,
    required this.label,
    required this.value,
    required this.fill,
    required this.ink,
  });

  final String keyName;
  final String label;
  final String value;
  final Color fill;
  final Color ink;

  @override
  Widget build(BuildContext context) {
    return Container(
      key: Key(keyName),
      padding: const EdgeInsets.all(Space.s4),
      decoration: BoxDecoration(
        color: fill,
        borderRadius: BorderRadius.circular(TubaliTokens.rLg),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label.toUpperCase(),
            style: TextStyle(fontSize: 11, letterSpacing: 0.6, color: ink),
          ),
          const SizedBox(height: Space.s2),
          Text(
            value,
            style: TextStyle(
              fontFamily: 'IBM Plex Mono',
              fontFamilyFallback: const ['Noto Sans Naira', 'monospace'],
              fontSize: 22,
              fontWeight: FontWeight.w700,
              color: ink,
            ),
          ),
        ],
      ),
    );
  }
}
