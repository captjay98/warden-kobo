import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/naira.dart';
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

  @override
  Widget build(BuildContext context) {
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
