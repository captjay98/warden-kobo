import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/naira.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 09 — WhatsApp Quote Checker & Link Importer (MG-R2/R3.5/R8), wired to
/// `POST /api/v1/quotes/check` and `POST /api/v1/listings/import`.
///
/// Paste a forwarded agent quote to see the exact blocked fees against the State Rule Pack, or paste
/// any Jiji / PropertyPro / WhatsApp listing to get a structured card plus a `/l/{token}` invite. The
/// app shows the server's deterministic verdict — no AI badge, no sparkle icon, no money math (MG-R9).
class QuoteCheckerScreen extends ConsumerStatefulWidget {
  const QuoteCheckerScreen({super.key});

  @override
  ConsumerState<QuoteCheckerScreen> createState() => _QuoteCheckerScreenState();
}

class _QuoteCheckerScreenState extends ConsumerState<QuoteCheckerScreen> {
  final _text = TextEditingController();
  String? _state = 'LA';

  bool _busy = false;
  String? _error;
  QuoteAudit? _audit;
  ImportResult? _import;

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  Future<void> _run(Future<void> Function() action) async {
    if (_text.text.trim().isEmpty) {
      setState(() => _error = 'Paste the agent quote or listing first.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await action();
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not complete that check. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  void _checkFees() => _run(() async {
    final audit = await ref
        .read(quotesRepositoryProvider)
        .check(_text.text.trim(), state: _state);
    setState(() {
      _audit = audit;
      _import = null;
    });
  });

  void _importListing() => _run(() async {
    final result = await ref
        .read(quotesRepositoryProvider)
        .importListing(_text.text.trim(), state: _state);
    setState(() {
      _import = result;
      _audit = result.audit;
    });
  });

  void _openInvite(ImportResult result) {
    context.push(
      AppRoutes.guestInvite.replaceFirst(':token', result.invite.token),
      extra: InviteShare(
        url: result.invite.url,
        token: result.invite.token,
        message: result.invite.message,
        title: result.card.title,
        factLine: result.card.locationLine,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final audit = _audit;
    final imported = _import;
    return TubaliFormScaffold(
      kicker: 'Check Quote',
      subtitle: 'Paste any agent quote or listing',
      body: [
        TubaliCard(
          children: [
            Wrap(
              spacing: TubaliTokens.s2,
              runSpacing: TubaliTokens.s2,
              children: [
                for (final entry in const {
                  'KD': 'Kaduna',
                  'FC': 'Abuja',
                  'LA': 'Lagos',
                }.entries)
                  TubaliSelectPill(
                    key: Key('quote.state.${entry.key}'),
                    label: entry.value,
                    selected: _state == entry.key,
                    onTap: () => setState(() => _state = entry.key),
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s4),
            TubaliTextField(
              key: const Key('quote.text'),
              label: 'Forwarded agent quote or listing link',
              controller: _text,
              hintText: '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% …',
            ),
          ],
        ),
        if (audit != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliCard(
            children: [
              Text(
                audit.isClean
                    ? 'This quote checks out'
                    : '${audit.violations.length} problem(s) found',
                style: AppTextStyles.title,
              ),
              const SizedBox(height: TubaliTokens.s2),
              for (final violation in audit.violations) ...[
                TubaliRuleStrip(
                  key: Key('quote.violation.${violation.code}'),
                  title: violation.message,
                  detail: 'Refuse this charge.',
                  tone: TubaliRuleTone.stop,
                ),
                const SizedBox(height: TubaliTokens.s2),
              ],
              if (audit.blockedFeesMinor > 0)
                TubaliRuleStrip(
                  key: const Key('quote.blocked'),
                  title:
                      'Saves you ${Naira.fromMinor(audit.blockedFeesMinor)} in blocked fees',
                  detail:
                      'The same audit runs through the MaiGida WhatsApp bot.',
                )
              else
                const TubaliRuleStrip(
                  key: Key('quote.clean'),
                  title: 'No illegal fees found',
                  detail: 'You can lock this safely on MaiGida.',
                ),
            ],
          ),
        ],
        if (imported != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliCard(
            children: [
              const Text('Imported listing', style: AppTextStyles.title),
              const SizedBox(height: TubaliTokens.s2),
              Text(imported.card.title, style: AppTextStyles.body),
              Text(
                '${imported.card.sourceName}${imported.card.locationLine.isEmpty ? '' : ' · ${imported.card.locationLine}'}',
                style: AppTextStyles.caption,
              ),
              if (imported.card.rentDisplay != null) ...[
                const SizedBox(height: TubaliTokens.s2),
                Text(
                  'Rent ${imported.card.rentDisplay}',
                  style: AppTextStyles.monoAmount,
                ),
              ],
              const SizedBox(height: TubaliTokens.s3),
              OutlinedButton(
                key: const Key('quote.openInvite'),
                onPressed: () => _openInvite(imported),
                child: const Text('Open the shareable invite'),
              ),
            ],
          ),
        ],
        if (_error != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('quote.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
        ],
      ],
      dock: TubaliThumbDock(
        primaryKey: const Key('quote.check'),
        primaryLabel: _busy ? 'Checking…' : 'Check this quote',
        onPrimaryPressed: _busy ? null : _checkFees,
        secondaryKey: const Key('quote.import'),
        secondaryLabel: 'Import a pasted listing',
        onSecondaryPressed: _busy ? null : _importListing,
      ),
    );
  }
}
