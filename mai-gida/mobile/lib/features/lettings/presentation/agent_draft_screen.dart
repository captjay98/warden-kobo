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
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 10 — Agent New Letting with the inline State Rule Strip (MG-R2/R5), wired to
/// `POST /api/v1/lettings`.
///
/// The rule strip is server-driven: the draft is validated against the listing's State Rule Pack, so a
/// refusal comes back as a `STATE_RULE_VIOLATION` whose message names the cap, and it is rendered
/// inline here. The app never applies a fee cap itself (MG-R9.1) and never shows an "AI" shield box.
class AgentDraftScreen extends ConsumerStatefulWidget {
  const AgentDraftScreen({super.key});

  @override
  ConsumerState<AgentDraftScreen> createState() => _AgentDraftScreenState();
}

class _AgentDraftScreenState extends ConsumerState<AgentDraftScreen> {
  final _listingId = TextEditingController();
  final _tenantPhone = TextEditingController();
  final _start = TextEditingController();
  final _end = TextEditingController();
  final _inspection = TextEditingController();
  final _advance = TextEditingController();

  bool _submitting = false;
  Letting? _draft;
  ApiFailure? _refusal;
  String? _error;

  @override
  void dispose() {
    for (final controller in [
      _listingId,
      _tenantPhone,
      _start,
      _end,
      _inspection,
      _advance,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    final listingId = int.tryParse(_listingId.text.trim());
    final tenantPhone = _tenantPhone.text.trim();
    if (listingId == null ||
        tenantPhone.isEmpty ||
        _start.text.trim().isEmpty ||
        _end.text.trim().isEmpty) {
      setState(() {
        _refusal = null;
        _error = 'Enter the listing id, the tenant id and both tenancy dates.';
      });
      return;
    }
    final inspection = _inspection.text.trim().isEmpty
        ? null
        : Naira.minorFromNairaInput(_inspection.text);
    final advance = _advance.text.trim().isEmpty
        ? null
        : int.tryParse(_advance.text.trim());

    setState(() {
      _submitting = true;
      _error = null;
      _refusal = null;
      _draft = null;
    });
    try {
      final letting = await ref
          .read(lettingsRepositoryProvider)
          .draft(
            listingId: listingId,
            tenantPhone: tenantPhone,
            tenancyStartDate: _start.text.trim(),
            tenancyEndDate: _end.text.trim(),
            inspectionMinor: inspection,
            advanceRentMonths: advance,
          );
      if (!mounted) {
        return;
      }
      setState(() => _draft = letting);
    } on ApiFailure catch (e) {
      // A State Rule Pack refusal is the inline strip, not a generic error.
      setState(() => _refusal = e);
    } catch (_) {
      setState(
        () => _error = 'We could not draft this letting. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final draft = _draft;
    final refusal = _refusal;
    return TubaliFormScaffold(
      kicker: 'New Letting',
      subtitle: 'Live state rule check',
      pill: 'Agent',
      body: [
        TubaliCard(
          children: [
            const Text('Build the deed', style: AppTextStyles.title),
            const SizedBox(height: TubaliTokens.s3),
            TubaliTextField(
              key: const Key('agentDraft.listingId'),
              label: 'Listing id',
              controller: _listingId,
              hintText: '12',
              keyboardType: TextInputType.number,
            ),
            TubaliTextField(
              key: const Key('agentDraft.tenantPhone'),
              label: "Tenant's phone number",
              controller: _tenantPhone,
              keyboardType: TextInputType.phone,
              hintText: '0803 123 4567',
            ),
            TubaliTextField(
              key: const Key('agentDraft.start'),
              label: 'Tenancy start (YYYY-MM-DD)',
              controller: _start,
              hintText: '2027-01-01',
            ),
            TubaliTextField(
              key: const Key('agentDraft.end'),
              label: 'Tenancy end (YYYY-MM-DD)',
              controller: _end,
              hintText: '2027-12-31',
            ),
          ],
        ),
        const SizedBox(height: TubaliTokens.s3),
        TubaliCard(
          children: [
            const Text('Optional charges', style: AppTextStyles.title),
            const SizedBox(height: TubaliTokens.s3),
            TubaliTextField(
              key: const Key('agentDraft.inspection'),
              label: 'Inspection fee (Naira, if any)',
              controller: _inspection,
              hintText: '0',
              keyboardType: TextInputType.number,
            ),
            TubaliTextField(
              key: const Key('agentDraft.advance'),
              label: 'Advance rent months (if any)',
              controller: _advance,
              hintText: '12',
              keyboardType: TextInputType.number,
            ),
          ],
        ),
        const SizedBox(height: TubaliTokens.s3),
        if (draft != null)
          TubaliRuleStrip(
            key: const Key('agentDraft.rule'),
            title: 'Draft ready — fees pass the state rule pack',
            detail:
                'Deed ${draft.ref} · total hold ${draft.totalHoldDisplay}. Send it to the landlord to lock.',
          )
        else if (refusal != null)
          TubaliRuleStrip(
            key: const Key('agentDraft.rule'),
            title: refusal.code == 'STATE_RULE_VIOLATION'
                ? 'Refused by the state rule pack'
                : 'Refused',
            detail: refusal.message,
            tone: TubaliRuleTone.stop,
          )
        else
          const TubaliRuleStrip(
            key: Key('agentDraft.rule'),
            title: 'Rules are checked live on send',
            detail:
                'Kaduna and Abuja carry a MaiGida 10% platform cap; Lagos carries statutory caps.',
            tone: TubaliRuleTone.brass,
          ),
        if (_error != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('agentDraft.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
        ],
      ],
      dock: draft != null
          ? TubaliThumbDock(
              primaryKey: const Key('agentDraft.viewHolds'),
              primaryLabel: 'Go to My Holds',
              onPrimaryPressed: () => context.go(AppRoutes.holds),
            )
          : TubaliThumbDock(
              primaryKey: const Key('agentDraft.submit'),
              primaryLabel: _submitting
                  ? 'Sending…'
                  : 'Send to landlord to lock',
              onPrimaryPressed: _submitting ? null : _submit,
              helperText:
                  'Guarantees your fee the second the tenant accepts the keys.',
            ),
    );
  }
}
