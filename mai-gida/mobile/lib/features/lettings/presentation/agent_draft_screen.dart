import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/day_first.dart';
import 'package:maigida_mobile/core/format/naira.dart';
import 'package:maigida_mobile/features/checkout/providers/checkout_providers.dart'
    show nowProvider;
import 'package:maigida_mobile/core/format/thousands_controller.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:maigida_mobile/features/handover/presentation/arrival_parts.dart' show HoldLengthLine;
import 'package:maigida_mobile/features/lettings/data/letting_models.dart';
import 'package:maigida_mobile/features/lettings/presentation/mock_parts.dart';
import 'package:maigida_mobile/features/lettings/providers/lettings_providers.dart';
import 'package:maigida_mobile/features/quotes/data/quote_models.dart';
import 'package:maigida_mobile/features/quotes/providers/quotes_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:maigida_mobile/features/states/states.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 07 — Agent New Letting with the inline rule strip (MG-R2/R5), mock `s07`.
///
/// The mock's three controls (state, annual rent, fee chips) are the listing's real fields. Send does
/// three things, in this order, each through the existing API: (1) `POST /quotes/check` with the
/// numbers as a one-line quote, so an over-cap fee is refused before anything is published; (2)
/// `POST /listings`; (3) `POST /lettings` for the tenant. The same check runs live under the chips.
/// The app applies no cap itself (MG-R9.1): every refusal is the server's own sentence.
class AgentDraftScreen extends ConsumerStatefulWidget {
  const AgentDraftScreen({super.key, this.onDraft});

  /// The wide page's live rule check listens here: the body for `POST /listings/check`, or null while incomplete.
  final ValueChanged<Map<String, Object>?>? onDraft;

  @override
  ConsumerState<AgentDraftScreen> createState() => _AgentDraftScreenState();
}

class _AgentDraftScreenState extends ConsumerState<AgentDraftScreen> {
  final _rent = TextEditingController();
  final _caution = ThousandsController();
  final _landlordPhone = TextEditingController();
  final _city = TextEditingController();
  final _street = TextEditingController();
  final _tenantPhone = TextEditingController();

  String _state = 'KD';
  int _pct = 10;
  bool _withCaution = false;

  /// The landlord this letting is for, picked only when the member is an agent for one landlord and a caretaker for
  /// another (the app knows landlords by name from `carrier_links`, not by the phone typed below).
  String? _landlord;
  DateTime? _start;

  Timer? _debounce;
  int _runs = 0;
  bool _checking = false;
  List<QuoteViolation> _violations = const [];

  /// The state pack's own status from the last check: "law" (red) or "platform_rule" (brass).
  String? _ruleStatus;

  bool _submitting = false;
  int? _listingId;
  Letting? _draft;
  ApiFailure? _refusal;
  String? _error;

  @override
  void dispose() {
    _debounce?.cancel();
    for (final c in [
      _rent,
      _caution,
      _landlordPhone,
      _city,
      _street,
      _tenantPhone,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  int? get _rentMinor => Naira.minorFromNairaInput(_rent.text);

  int? get _cautionMinor =>
      _withCaution ? Naira.minorFromNairaInput(_caution.text) : 0;

  /// The fee the chip stands for. shortcut: display-and-request arithmetic only (whole Naira times
  /// the chosen percent, integer); the server is the only place a cap is applied (MG-R9.1).
  int? get _feeMinor {
    final rent = _rentMinor;

    return rent == null ? null : rent * _pct ~/ 100;
  }

  List<CarrierLink> get _links =>
      ref.read(meProvider).value?.carrierLinks ?? const [];

  /// A caretaker is never paid: no chips, fee 0 on the wire. Re-decided whenever the landlord changes.
  bool get _caretaker => _links.isCaretakerFor(_landlord);

  /// A member linked as agent for one landlord and caretaker for another does not know the fee rule until the
  /// landlord chip is picked: no fee chips and a ₦0 fee until then.
  bool get _noFee => _caretaker || (_links.isMixed && _landlord == null);

  String get _stateName => stateNameOf(ref, _state) ?? _state;

  /// The numbers as the one-line quote `/quotes/check` already understands.
  String get _quoteLine {
    final rent = _rentMinor! ~/ 100;
    final caution = (_cautionMinor ?? 0) ~/ 100;

    return 'Rent ₦$rent per year, agency fee ${_noFee ? 0 : _pct}%'
        '${_withCaution && caution > 0 ? ', caution ₦$caution' : ''}';
  }

  /// Any change to the deed's money invalidates a published listing and re-runs the live check.
  void _changed() {
    _debounce?.cancel();
    _runs++;
    setState(() {
      _listingId = null;
      _draft = null;
      _refusal = null;
      _error = null;
      _violations = const [];
      _checking = false;
    });
    final rent = _rentMinor;
    if (rent != null && rent > 0) {
      _debounce = Timer(const Duration(milliseconds: 600), _liveCheck);
    }
  }

  Future<void> _liveCheck() async {
    final run = ++_runs;
    setState(() => _checking = true);
    try {
      final audit = await ref
          .read(quotesRepositoryProvider)
          .check(_quoteLine, state: _state);
      if (mounted && run == _runs) {
        setState(() {
          _violations = audit.violations;
          _ruleStatus = audit.ruleLegalStatus;
        });
      }
    } catch (_) {
      // The live strip is advisory; Send runs the same check again and shows its error.
    } finally {
      if (mounted && run == _runs) {
        setState(() => _checking = false);
      }
    }
  }

  Future<void> _pickStart() async {
    final now = ref.read(nowProvider)();
    final last = now.add(const Duration(days: 1825));
    final picked = await showDatePicker(
      context: context,
      initialDate: _start ?? now.add(const Duration(days: 14)),
      firstDate: now,
      lastDate: last,
      // Day first, said out loud: a month-first entry gets a way forward, never a bare "Invalid format.".
      fieldLabelText: 'Date: day/month/year',
      fieldHintText: 'dd/mm/yyyy',
      errorFormatText: 'Write the day first, then the month and year, like 15/12/2030.',
      errorInvalidText:
          'Pick a date between today and ${dayFirst(last)} (the day first, like 15/12/2030).',
    );
    if (picked != null && mounted) {
      setState(() => _start = picked);
    }
  }

  static String _iso(DateTime d) =>
      '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

  static String _pretty(DateTime d) => dayFirst(d);

  /// An annual rent runs one year: the day before the same date next year.
  DateTime get _end =>
      DateTime(_start!.year + 1, _start!.month, _start!.day - 1);

  Future<void> _submit() async {
    final rent = _rentMinor;
    final fee = _noFee ? 0 : _feeMinor;
    final caution = _cautionMinor;
    if (_links.isMixed && _landlord == null) {
      setState(() {
        _refusal = null;
        _error = 'Pick the landlord you are acting for.';
      });
      return;
    }
    if (rent == null ||
        rent <= 0 ||
        fee == null ||
        caution == null ||
        _landlordPhone.text.trim().isEmpty ||
        _city.text.trim().isEmpty ||
        _street.text.trim().isEmpty ||
        _tenantPhone.text.trim().isEmpty ||
        _start == null) {
      setState(() {
        _refusal = null;
        _error =
            'Enter the annual rent, the landlord\'s and tenant\'s phones, the address and the start date.';
      });
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
      _refusal = null;
    });
    try {
      // 1. The server's own rule check, before anything is published.
      final audit = await ref
          .read(quotesRepositoryProvider)
          .check(_quoteLine, state: _state);
      if (audit.violations.isNotEmpty) {
        if (mounted) {
          setState(() {
            _violations = audit.violations;
            _ruleStatus = audit.ruleLegalStatus;
          });
        }
        return;
      }
      // 2. The listing and the letting in one request: a refused draft leaves no listing behind (server fix 8).
      final input = PublishListingInput(
        title: '',
        state: _state,
        city: _city.text.trim(),
        streetAddress: _street.text.trim(),
        rentMinor: rent,
        // The server works the fee out from the percent (the amount below is ignored when bps is sent).
        agencyFeeMinor: 0,
        agencyFeeBps: _noFee ? 0 : _pct * 100,
        landlordPhone: _landlordPhone.text.trim(),
        legalFeeMinor: 0,
        cautionMinor: caution,
      );
      final lettings = ref.read(lettingsRepositoryProvider);
      Letting letting;
      try {
        letting = await lettings.draft(
          listing: input.toJson(),
          tenantPhone: _tenantPhone.text.trim(),
          tenancyStartDate: _iso(_start!),
          tenancyEndDate: _iso(_end),
        );
      } on ApiFailure catch (e) {
        // shortcut: a server from before fix 8 asks for `listing_id` and says so; only then publish first and draft
        // after, the old two calls. Remove with the old server.
        if (e.code != 'VALIDATION_ERROR' ||
            !e.fields.containsKey('listing_id')) {
          rethrow;
        }
        _listingId ??=
            (await ref.read(exploreRepositoryProvider).publish(input)).id;
        letting = await lettings.draft(
          listingId: _listingId,
          tenantPhone: _tenantPhone.text.trim(),
          tenancyStartDate: _iso(_start!),
          tenancyEndDate: _iso(_end),
        );
      }
      if (!mounted) {
        return;
      }
      setState(() => _draft = letting);
      // Bring the "Draft ready" strip into view: after Send it must not sit under the page heading.
      WidgetsBinding.instance.addPostFrameCallback((_) {
        final ctx = _draftStripKey.currentContext;
        if (ctx != null) {
          Scrollable.ensureVisible(ctx, alignment: 0.1);
        }
      });
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _refusal = e);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'We could not draft this letting. Please try again.',
        );
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  final _draftStripKey = GlobalKey();

  Widget _strip() {
    final draft = _draft;
    final refusal = _refusal;
    if (draft != null) {
      return KeyedSubtree(
        key: _draftStripKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            TubaliRuleStrip(
              key: const Key('agentDraft.rule'),
              title: 'Draft ready — fees pass the state rule pack',
              detail:
                  'Deed ${draft.ref} · total hold ${draft.totalHoldDisplay}. Send it to the landlord to lock.',
            ),
            HoldLengthLine(months: draft.holdMonthsEstimate),
          ],
        ),
      );
    }
    if (refusal != null) {
      final strip = TubaliRuleStrip(
        key: const Key('agentDraft.rule'),
        title: refusal.violationMessage('caretaker_fee') != null
            ? 'A caretaker is not paid a fee'
            : refusal.code == 'STATE_RULE_VIOLATION'
            ? 'Refused by the state rule pack'
            : refusal.fields.containsKey('tenancy_start_date')
            ? 'That start date is not allowed'
            : 'Refused',
        detail: [
          refusal.fields['tenancy_start_date']?.firstOrNull ??
              refusal.violationMessage('caretaker_fee') ??
              refusal.sentence,
          ?refusal.fields['next_step']?.firstOrNull,
        ].join(' '),
        tone: TubaliRuleTone.stop,
      );
      // The next step for the one refusal the member can fix here: no payout bank saved yet.
      final noBank =
          refusal.code.toLowerCase() == 'no_payout_account' ||
          (refusal.fields['reason'] ?? const []).contains('no_payout_account');
      if (!noBank) {
        return strip;
      }
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          strip,
          OutlinedButton(
            key: const Key('agentDraft.addBank'),
            onPressed: () => context.go(AppRoutes.bankKyc),
            child: const Text('Add your payout bank'),
          ),
        ],
      );
    }
    if (_violations.isNotEmpty) {
      // Red when the cap is law, brass when it is only a MaiGida platform rule (the mock's two strips).
      final law = _violations.any((v) => v.isLaw);

      return TubaliRuleStrip(
        key: const Key('agentDraft.rule'),
        title: law
            ? 'Illegal under $_stateName law'
            : 'Over the $_stateName platform rule (not law)',
        detail: _violations.map((v) => v.message).join(' '),
        tone: law ? TubaliRuleTone.stop : TubaliRuleTone.brass,
      );
    }

    return TubaliRuleStrip(
      key: const Key('agentDraft.rule'),
      title:
          (_ruleStatus ?? (_state == 'LA' ? 'law' : 'platform_rule')) == 'law'
          ? 'Lagos · 10% cap (law)'
          : '$_stateName · 10% cap (platform rule, not law)',
      detail: _checking
          ? 'Checking the numbers…'
          : 'Paid atomically when tenant releases keys.',
    );
  }

  Object? _lastDraft;

  /// Whole naira in kobo for the check endpoint. A caretaker sends 0 basis points, never a fee.
  Map<String, Object>? get _draftBody {
    final rent = _rentMinor;
    if (rent == null || rent <= 0) {
      return null;
    }
    return {
      'state': _state,
      'rent_minor': rent,
      'agency_fee_bps': _noFee ? 0 : _pct * 100,
      'caution_minor': _cautionMinor ?? 0,
    };
  }

  void _emitDraft() {
    final body = _draftBody;
    if ('$body' == '$_lastDraft') {
      return;
    }
    _lastDraft = body;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        widget.onDraft?.call(body);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    ref.watch(meProvider); // the links arrive after the first frame
    if (widget.onDraft != null) {
      _emitDraft();
    }
    final caretaker = _caretaker;
    final fee = _noFee ? 0 : _feeMinor;
    final draft = _draft;
    return TubaliFormScaffold(
      kicker: 'New Letting',
      subtitle: 'Live state rule check',
      pill: caretaker ? 'Caretaker' : 'Agent',
      gap: 12,
      body: [
        StatePicker(
          keyPrefix: 'agentDraft.state',
          selected: _state,
          onChanged: (code) {
            _state = code;
            _changed();
          },
        ),
        TubaliCard(
          children: gap10([
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Annual rent',
                        style: context.type.caption.copyWith(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Row(
                        children: [
                          Text(
                            '₦',
                            style: context.type.monoAmount.copyWith(
                              fontSize: 27,
                            ),
                          ),
                          Expanded(
                            child: TextField(
                              key: const Key('agentDraft.rent'),
                              controller: _rent,
                              keyboardType: TextInputType.number,
                              inputFormatters: const [ThousandsFormatter()],
                              onChanged: (_) => _changed(),
                              style: context.type.monoAmount.copyWith(
                                fontSize: 27,
                              ),
                              decoration: const InputDecoration(
                                hintText: '1,200,000',
                                filled: false,
                                border: InputBorder.none,
                                enabledBorder: InputBorder.none,
                                focusedBorder: InputBorder.none,
                                contentPadding: EdgeInsets.zero,
                                isDense: true,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      'Your fee',
                      style: context.type.caption.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    Text(
                      fee == null ? '₦0' : Naira.fromMinor(fee),
                      key: const Key('agentDraft.fee'),
                      style: context.type.monoAmount.copyWith(
                        fontSize: 19,
                        fontWeight: FontWeight.w700,
                        color: context.tubali.brandInk,
                      ),
                    ),
                  ],
                ),
              ],
            ),
            if (_links.isMixed)
              TubaliPillRow(
                perRow: 2,
                children: [
                  for (final link in _links)
                    TubaliPillButton(
                      key: Key('agentDraft.landlord.${link.landlordName}'),
                      label: link.landlordName,
                      tubali: true,
                      selected: _landlord == link.landlordName,
                      onTap: () {
                        _landlord = link.landlordName;
                        _changed();
                      },
                    ),
                ],
              ),
            if (caretaker)
              Text(
                'Caretaker: no agency fee (₦0)',
                key: const Key('agentDraft.caretakerNote'),
                style: context.type.caption.copyWith(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            if (_noFee && !caretaker)
              Text(
                'Pick the landlord to see your fee.',
                key: const Key('agentDraft.pickLandlordNote'),
                style: context.type.caption.copyWith(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            TubaliPillRow(
              perRow: 3,
              children: [
                for (final pct in _noFee ? const <int>[] : const [10, 15])
                  TubaliPillButton(
                    key: Key('agentDraft.pct.$pct'),
                    label: '$pct%',
                    tubali: true,
                    selected: _pct == pct,
                    onTap: () {
                      _pct = pct;
                      _changed();
                    },
                  ),
                TubaliPillButton(
                  key: const Key('agentDraft.caution'),
                  label: '+ Caution',
                  tubali: true,
                  selected: _withCaution,
                  onTap: () {
                    _withCaution = !_withCaution;
                    _changed();
                  },
                ),
              ],
            ),
            if (_withCaution)
              TubaliTextField(
                key: const Key('agentDraft.cautionAmount'),
                label: 'Caution deposit (Naira)',
                controller: _caution,
                keyboardType: TextInputType.number,
                hintText: '50,000',
                onChanged: (_) => _changed(),
              ),
            _strip(),
          ]),
        ),
        TubaliCard(
          children: [
            TubaliTextField(
              key: const Key('agentDraft.landlordPhone'),
              label: "Landlord's phone number",
              controller: _landlordPhone,
              keyboardType: TextInputType.phone,
              hintText: '0803 123 4567',
            ),
            TubaliTextField(
              key: const Key('agentDraft.city'),
              label: 'City',
              controller: _city,
              hintText: 'Kaduna',
            ),
            TubaliTextField(
              key: const Key('agentDraft.street'),
              label: 'Street address',
              controller: _street,
              hintText: '12 Barnawa GRA',
            ),
            TubaliTextField(
              key: const Key('agentDraft.tenantPhone'),
              label: "Tenant's phone number",
              controller: _tenantPhone,
              keyboardType: TextInputType.phone,
              hintText: '0803 123 4567',
            ),
            Text(
              'Tenancy starts',
              style: context.type.caption.copyWith(
                fontSize: 12,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: TubaliTokens.s1),
            Semantics(
              button: true,
              label:
                  'Tenancy starts: ${_start == null ? 'not chosen' : _pretty(_start!)}',
              excludeSemantics: true,
              child: RingInkWell(
                key: const Key('agentDraft.start'),
                onTap: _pickStart,
                child: InputDecorator(
                  decoration: const InputDecoration(),
                  child: Text(
                    _start == null ? 'Pick the date' : _pretty(_start!),
                    style: context.type.body.copyWith(
                      fontSize: 14,
                      color: _start == null
                          ? context.tubali.muted
                          : context.tubali.ink,
                    ),
                  ),
                ),
              ),
            ),
            if (_start != null)
              Padding(
                padding: const EdgeInsets.only(top: TubaliTokens.s1),
                child: Text(
                  'Runs one year, to ${_pretty(_end)}.',
                  style: context.type.caption.copyWith(fontSize: 12),
                ),
              ),
          ],
        ),
        if (_error != null)
          TubaliRuleStrip(
            key: const Key('agentDraft.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
      ],
      dock: draft != null
          ? MockDock(
              buttonKey: const Key('agentDraft.viewHolds'),
              label: 'Go to My Lettings',
              onPressed: () => context.go(AppRoutes.holds),
              caption: 'The landlord locks the deed next.',
            )
          : MockDock(
              buttonKey: const Key('agentDraft.submit'),
              label: _submitting ? 'Sending…' : 'Send to landlord to lock',
              onPressed: _submitting ? null : _submit,
              caption: caretaker
                  ? 'You hand over the keys and enter the code. No agency fee.'
                  : 'Guarantees your $_pct% payout the second keys are accepted',
            ),
    );
  }
}
