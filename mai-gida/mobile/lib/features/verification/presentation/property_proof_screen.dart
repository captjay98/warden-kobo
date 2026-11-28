import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/media/media_providers.dart';
import 'package:flutter/services.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';
import 'package:maigida_mobile/features/verification/presentation/widgets/proof_parts.dart';
import 'package:maigida_mobile/features/verification/providers/verification_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 05 — Flexible 3-Path Property Proof (MG-R4.2), wired to
/// `POST /api/v1/verifications/property/{meter,bill,live-video}`.
///
/// Option A (prepaid meter), Option B (utility/estate bill) and Option C (10-second camera-only live
/// walkthrough with in-bounds GPS). All three write the same `property_fingerprint`, which is what
/// the anti-double-letting guard keys on.
class PropertyProofScreen extends ConsumerStatefulWidget {
  const PropertyProofScreen({super.key});

  @override
  ConsumerState<PropertyProofScreen> createState() =>
      _PropertyProofScreenState();
}

class _PropertyProofScreenState extends ConsumerState<PropertyProofScreen> {
  static const _discos = <String, String>{
    'kaduna-electric': 'KAEDCO',
    'abuja-electric': 'AEDC',
    'ikeja-electric': 'IKEDC',
    'eko-electric': 'EKEDC',
  };

  PropertyProofPath _path = PropertyProofPath.meter;
  String _disco = 'kaduna-electric';

  final _meterNumber = TextEditingController();

  // The bill photo, already uploaded: its server key and the file name shown to the member.
  String? _billKey;
  String? _billName;
  bool _uploading = false;
  final _billState = TextEditingController(text: 'KD');
  final _billLga = TextEditingController();
  final _billStreet = TextEditingController();
  final _billUnit = TextEditingController();
  final _meterUnit = TextEditingController();

  static String? _unit(TextEditingController c) =>
      c.text.trim().isEmpty ? null : c.text.trim();

  PropertyProof? _proof;
  MeterLookup? _lookup;
  int _lookupRuns = 0;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _meterNumber.dispose();
    _billState.dispose();
    _billLga.dispose();
    _billStreet.dispose();
    _billUnit.dispose();
    _meterUnit.dispose();
    super.dispose();
  }

  /// The mock's "Meter matched" strip: asked of the server as soon as the number is long enough,
  /// before anything is bound. A failed lookup shows nothing; binding reports the real refusal.
  Future<void> _lookupMeter() async {
    final run = ++_lookupRuns;
    final number = _meterNumber.text.trim();
    setState(() {
      _lookup = null;
      _proof = null;
    });
    if (number.replaceAll(RegExp(r'[^0-9A-Za-z]'), '').length < 6) {
      return;
    }
    try {
      final found = await ref
          .read(verificationRepositoryProvider)
          .lookupMeter(
            disco: _disco,
            meterNumber: number,
            unitLabel: _unit(_meterUnit),
          );
      if (mounted && run == _lookupRuns) {
        setState(() => _lookup = found);
      }
    } catch (_) {
      // Left blank on purpose; see above.
    }
  }

  /// Picks the bill photo and uploads it now; the verify call then carries the key the server issued.
  Future<void> _pickBill() async {
    setState(() {
      _uploading = true;
      _error = null;
    });
    try {
      final picked = await ref.read(mediaPickerProvider).pickPhoto();
      if (picked == null) {
        return;
      }
      final uploaded = await ref
          .read(mediaRepositoryProvider)
          .upload(
            purpose: 'utility_bill',
            filename: picked.name,
            bytes: picked.bytes,
          );
      if (mounted) {
        setState(() {
          _billKey = uploaded.key;
          _billName = picked.name;
        });
      }
    } on ApiFailure catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _uploading = false);
      }
    }
  }

  Future<void> _submit() async {
    if (_path == PropertyProofPath.bill && _billKey == null) {
      setState(() => _error = 'Choose a photo of the bill first.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final repo = ref.read(verificationRepositoryProvider);
      final PropertyProof proof = switch (_path) {
        PropertyProofPath.meter => await repo.verifyMeter(
          disco: _disco,
          meterNumber: _meterNumber.text.trim(),
          unitLabel: _unit(_meterUnit),
        ),
        PropertyProofPath.bill => await repo.verifyBill(
          mediaKey: _billKey!,
          state: _billState.text.trim(),
          lga: _billLga.text.trim(),
          streetAddress: _billStreet.text.trim(),
          unitLabel: _billUnit.text.trim().isEmpty
              ? null
              : _billUnit.text.trim(),
        ),
        // Never reached: the live path has no submit (see _pathFields).
        PropertyProofPath.liveVideo => throw StateError('live video is off'),
      };
      setState(() => _proof = proof);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(
        () => _error = 'We could not verify this flat. Please try again.',
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  String get _submitLabel => switch (_path) {
    PropertyProofPath.meter => 'Bind meter to this flat',
    PropertyProofPath.bill => 'Verify bill & address',
    PropertyProofPath.liveVideo => 'Verify live walkthrough',
  };

  String get _resultTitle => switch (_path) {
    PropertyProofPath.meter => 'Meter matched',
    PropertyProofPath.bill => 'Bill matched',
    PropertyProofPath.liveVideo => 'Walkthrough matched',
  };

  @override
  Widget build(BuildContext context) {
    final proof = _proof;
    final bankMatched = ref.watch(bankMatchedProvider).asData?.value ?? false;
    return TubaliFormScaffold(
      icon: Icons.bolt_outlined,
      kicker: 'Verify Flat',
      subtitle: 'Stops fake landlords & double letting',
      pill: _discoSuffix,
      gap: 12,
      body: [
        TubaliCard(
          children: [
            if (_path == PropertyProofPath.meter) ...[
              TubaliPillRow(
                children: [
                  for (final entry in _discos.entries)
                    TubaliPillButton(
                      key: Key('proof.disco.${entry.key}'),
                      label: entry.value,
                      selected: _disco == entry.key,
                      onTap: () {
                        setState(() => _disco = entry.key);
                        _lookupMeter();
                      },
                    ),
                ],
              ),
              const SizedBox(height: TubaliTokens.s3),
            ],
            ..._pathFields(),
            if (proof != null || _lookup != null)
              Padding(
                key: const Key('proof.result'),
                padding: const EdgeInsets.only(bottom: TubaliTokens.s3),
                child: _resultStrip(proof),
              ),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(bottom: TubaliTokens.s2),
                child: Text(
                  _error!,
                  style: AppTextStyles.body.copyWith(color: TubaliTokens.stop),
                ),
              ),
            TubaliKvRow(
              label: 'NIN + Bank Name Match',
              trailing: TubaliStatusChip(
                label: bankMatched ? 'Verified' : 'Not done',
                ok: bankMatched,
              ),
            ),
          ],
        ),
        // MG-R4.2 asks for three paths. The mock draws only the meter, so the other two sit outside
        // the card as quiet alternatives and the meter card stays as drawn.
        Wrap(
          spacing: TubaliTokens.s2,
          runSpacing: TubaliTokens.s2,
          children: [
            for (final path in PropertyProofPath.values)
              if (path != _path)
                TubaliSelectPill(
                  key: Key('proof.tab.${path.name}'),
                  label: switch (path) {
                    PropertyProofPath.meter => 'Use a prepaid meter instead',
                    PropertyProofPath.bill => 'Use a utility bill instead',
                    PropertyProofPath.liveVideo => 'Use a live video instead',
                  },
                  selected: false,
                  onTap: () => setState(() {
                    _path = path;
                    _proof = null;
                    _lookup = null;
                    _error = null;
                  }),
                ),
          ],
        ),
      ],
      dock: _ProofDock(
        primaryKey: proof != null
            ? const Key('proof.continue')
            : const Key('proof.submit'),
        label: proof != null
            ? 'Continue to Explore'
            : (_submitting ? 'Verifying…' : _submitLabel),
        onPressed: proof != null
            ? () => context.go(AppRoutes.explore)
            : (_submitting || _path == PropertyProofPath.liveVideo
                  ? null
                  : _submit),
        helper: proof == null && _path == PropertyProofPath.meter
            ? 'Blocks any second tenant from paying on the same meter'
            : null,
      ),
    );
  }

  /// Before binding it reads the lookup; once bound it reads the saved proof (and keeps the lookup's count).
  Widget _resultStrip(PropertyProof? proof) {
    final lookup = _lookup;
    if (proof == null && lookup != null) {
      final n = lookup.activeLettings;
      return TubaliRuleStrip(
        title: 'Meter matched · ${lookup.address}',
        detail:
            'Registered to ${lookup.holderName} · $n active ${n == 1 ? 'letting' : 'lettings'} on this meter.',
      );
    }
    final n = lookup?.activeLettings;
    return TubaliRuleStrip(
      title: '$_resultTitle · ${proof!.verifiedAddress}',
      detail: n == null
          ? 'Registered to ${proof.verifiedOwnerName}.'
          : 'Registered to ${proof.verifiedOwnerName} · $n active ${n == 1 ? 'letting' : 'lettings'} on this meter.',
    );
  }

  String get _discoSuffix =>
      _path == PropertyProofPath.meter ? (_discos[_disco] ?? '') : _path.label;

  List<Widget> _pathFields() {
    switch (_path) {
      case PropertyProofPath.meter:
        return [
          TubaliTextField(
            key: const Key('proof.meterNumber'),
            label: 'Prepaid electricity meter number',
            controller: _meterNumber,
            hintText: '4501-8829-310',
            // Set in mono like the mock's `.mono` input; `datetime` is the digits-and-dash keypad.
            keyboardType: TextInputType.datetime,
            onChanged: (_) => _lookupMeter(),
          ),
          TubaliTextField(
            key: const Key('proof.meter.unit'),
            label: 'Unit (optional, for a block of flats)',
            controller: _meterUnit,
            hintText: 'Flat B',
            onChanged: (_) => _lookupMeter(),
          ),
        ];
      case PropertyProofPath.bill:
        return [
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: OutlinedButton(
              key: const Key('proof.bill.pick'),
              onPressed: _uploading ? null : _pickBill,
              child: Text(
                _uploading
                    ? 'Uploading…'
                    : (_billName ??
                          'Choose a photo of the estate / utility bill'),
              ),
            ),
          ),
          TubaliTextField(
            key: const Key('proof.bill.state'),
            label: 'State',
            controller: _billState,
            hintText: 'KD',
          ),
          TubaliTextField(
            key: const Key('proof.bill.lga'),
            label: 'LGA',
            controller: _billLga,
            hintText: 'Kaduna North',
          ),
          TubaliTextField(
            key: const Key('proof.bill.street'),
            label: 'Street address',
            controller: _billStreet,
            hintText: '12 Kachia Road',
          ),
          TubaliTextField(
            key: const Key('proof.bill.unit'),
            label: 'Unit (optional)',
            controller: _billUnit,
            hintText: 'Flat 2B',
          ),
        ];
      case PropertyProofPath.liveVideo:
        // shortcut: no camera-recording or GPS plugin is in the app yet, so a live walkthrough cannot be
        // captured honestly (the server takes `live_camera` and the GPS as the phone's claim). Typing a
        // key and coordinates would be a made-up claim, so this path says so and sends nothing.
        // Upgrade with `geolocator` plus the camera source of `image_picker`.
        return [
          Padding(
            key: const Key('proof.live.unavailable'),
            padding: const EdgeInsets.only(bottom: 10),
            child: Text(
              'A live walkthrough needs the phone camera and its GPS, which this version of MaiGida cannot use yet. Use a prepaid meter or a utility bill instead.',
              style: AppTextStyles.body,
            ),
          ),
        ];
    }
  }
}

/// The mock's `.p-dock` for screen 05: the button, then a muted helper line under it (the shared
/// [TubaliThumbDock] puts its helper above the button).
class _ProofDock extends StatelessWidget {
  const _ProofDock({
    required this.label,
    required this.onPressed,
    required this.primaryKey,
    this.helper,
  });

  final String label;
  final VoidCallback? onPressed;
  final Key primaryKey;
  final String? helper;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 18),
        decoration: const BoxDecoration(
          color: TubaliTokens.paper,
          border: Border(top: BorderSide(color: TubaliTokens.hair)),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            FilledButton(
              key: primaryKey,
              onPressed: onPressed == null
                  ? null
                  : () {
                      HapticFeedback.mediumImpact();
                      onPressed!();
                    },
              child: Text(label),
            ),
            if (helper != null) ...[
              const SizedBox(height: TubaliTokens.s2),
              Text(
                helper!,
                textAlign: TextAlign.center,
                style: AppTextStyles.caption.copyWith(
                  fontSize: 12,
                  height: 1.4,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
