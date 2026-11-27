import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';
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

  final _billMediaKey = TextEditingController();
  final _billState = TextEditingController(text: 'KD');
  final _billLga = TextEditingController();
  final _billStreet = TextEditingController();
  final _billUnit = TextEditingController();

  final _liveMediaKey = TextEditingController();
  final _liveLat = TextEditingController();
  final _liveLng = TextEditingController();
  final _liveState = TextEditingController(text: 'KD');
  final _liveLga = TextEditingController();
  final _liveStreet = TextEditingController();

  PropertyProof? _proof;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _meterNumber.dispose();
    _billMediaKey.dispose();
    _billState.dispose();
    _billLga.dispose();
    _billStreet.dispose();
    _billUnit.dispose();
    _liveMediaKey.dispose();
    _liveLat.dispose();
    _liveLng.dispose();
    _liveState.dispose();
    _liveLga.dispose();
    _liveStreet.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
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
        ),
        PropertyProofPath.bill => await repo.verifyBill(
          mediaKey: _billMediaKey.text.trim(),
          state: _billState.text.trim(),
          lga: _billLga.text.trim(),
          streetAddress: _billStreet.text.trim(),
          unitLabel: _billUnit.text.trim().isEmpty
              ? null
              : _billUnit.text.trim(),
        ),
        PropertyProofPath.liveVideo => await repo.verifyLiveVideo(
          mediaKey: _liveMediaKey.text.trim(),
          captureSource: 'camera',
          lat: double.tryParse(_liveLat.text.trim()) ?? 0,
          lng: double.tryParse(_liveLng.text.trim()) ?? 0,
          state: _liveState.text.trim(),
          lga: _liveLga.text.trim(),
          streetAddress: _liveStreet.text.trim(),
        ),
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

  @override
  Widget build(BuildContext context) {
    final proof = _proof;
    return TubaliFormScaffold(
      kicker: 'Verify Flat',
      subtitle: 'Stops fake landlords & double letting',
      pill: _discoSuffix,
      body: [
        TubaliCard(
          children: [
            Wrap(
              spacing: TubaliTokens.s2,
              runSpacing: TubaliTokens.s2,
              children: [
                for (final path in PropertyProofPath.values)
                  TubaliSelectPill(
                    key: Key('proof.tab.${path.name}'),
                    label: path.label,
                    selected: _path == path,
                    onTap: () => setState(() {
                      _path = path;
                      _proof = null;
                      _error = null;
                    }),
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s4),
            ..._pathFields(),
            if (proof != null)
              Padding(
                key: const Key('proof.result'),
                padding: const EdgeInsets.only(top: TubaliTokens.s2),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    TubaliRuleStrip(
                      title: proof.verifiedOwnerName,
                      detail: proof.verifiedAddress,
                    ),
                    const SizedBox(height: TubaliTokens.s2),
                    Text(
                      'Fingerprint ${proof.propertyFingerprint}',
                      style: AppTextStyles.caption.copyWith(
                        fontFamily: 'IBM Plex Mono',
                      ),
                    ),
                  ],
                ),
              ),
            if (_error != null) ...[
              const SizedBox(height: TubaliTokens.s2),
              Text(
                _error!,
                style: AppTextStyles.body.copyWith(color: TubaliTokens.stop),
              ),
            ],
          ],
        ),
      ],
      dock: proof != null
          ? TubaliThumbDock(
              primaryKey: const Key('proof.continue'),
              primaryLabel: 'Continue to Explore',
              onPrimaryPressed: () => context.go(AppRoutes.explore),
            )
          : TubaliThumbDock(
              primaryKey: const Key('proof.submit'),
              primaryLabel: _submitting ? 'Verifying…' : _submitLabel,
              onPrimaryPressed: _submitting ? null : _submit,
              helperText: _path == PropertyProofPath.meter
                  ? 'Blocks any second tenant from paying on the same meter'
                  : null,
            ),
    );
  }

  String get _discoSuffix =>
      _path == PropertyProofPath.meter ? (_discos[_disco] ?? '') : _path.label;

  List<Widget> _pathFields() {
    switch (_path) {
      case PropertyProofPath.meter:
        return [
          Wrap(
            spacing: TubaliTokens.s2,
            runSpacing: TubaliTokens.s2,
            children: [
              for (final entry in _discos.entries)
                TubaliSelectPill(
                  key: Key('proof.disco.${entry.key}'),
                  label: entry.value,
                  selected: _disco == entry.key,
                  onTap: () => setState(() => _disco = entry.key),
                ),
            ],
          ),
          const SizedBox(height: TubaliTokens.s4),
          TubaliTextField(
            key: const Key('proof.meterNumber'),
            label: 'Prepaid electricity meter number',
            controller: _meterNumber,
            hintText: '4501-8829-310',
          ),
        ];
      case PropertyProofPath.bill:
        return [
          TubaliTextField(
            key: const Key('proof.bill.mediaKey'),
            label: 'Estate / utility bill (photo or PDF key)',
            controller: _billMediaKey,
            hintText: 'bills/estate-jan.pdf',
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
        return [
          TubaliTextField(
            key: const Key('proof.live.mediaKey'),
            label: 'Live walkthrough video key',
            controller: _liveMediaKey,
            hintText: 'video/walkthrough.mp4',
          ),
          Row(
            children: [
              Expanded(
                child: TubaliTextField(
                  key: const Key('proof.live.lat'),
                  label: 'GPS latitude',
                  controller: _liveLat,
                  hintText: '10.5222',
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                ),
              ),
              const SizedBox(width: TubaliTokens.s2),
              Expanded(
                child: TubaliTextField(
                  key: const Key('proof.live.lng'),
                  label: 'GPS longitude',
                  controller: _liveLng,
                  hintText: '7.4383',
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                ),
              ),
            ],
          ),
          TubaliTextField(
            key: const Key('proof.live.state'),
            label: 'State',
            controller: _liveState,
            hintText: 'KD',
          ),
          TubaliTextField(
            key: const Key('proof.live.lga'),
            label: 'LGA',
            controller: _liveLga,
            hintText: 'Kaduna North',
          ),
          TubaliTextField(
            key: const Key('proof.live.street'),
            label: 'Street address',
            controller: _liveStreet,
            hintText: '12 Kachia Road',
          ),
        ];
    }
  }
}
