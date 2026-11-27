import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/core/format/naira.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_form.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';
import 'package:maigida_mobile/features/explore/providers/explore_providers.dart';
import 'package:material_ui/material_ui.dart';

/// Screen 08 — Post a Flat in 20 seconds (MG-R3.2), wired to `POST /api/v1/listings`.
///
/// Zero upfront KYC wall: a direct listing saves as `pending_verification` and appears on Explore
/// immediately; the honest, all-in Year-1 total is computed by the server from integer kobo.
class PostFlatScreen extends ConsumerStatefulWidget {
  const PostFlatScreen({super.key});

  @override
  ConsumerState<PostFlatScreen> createState() => _PostFlatScreenState();
}

class _PostFlatScreenState extends ConsumerState<PostFlatScreen> {
  final _title = TextEditingController();
  final _city = TextEditingController();
  final _neighborhood = TextEditingController();
  final _street = TextEditingController();
  final _unit = TextEditingController();
  final _bedrooms = TextEditingController();
  final _rent = TextEditingController();
  final _agency = TextEditingController();
  final _legal = TextEditingController();
  final _caution = TextEditingController();

  String _state = 'KD';
  bool _submitting = false;
  Listing? _published;
  String? _error;

  @override
  void dispose() {
    for (final controller in [
      _title,
      _city,
      _neighborhood,
      _street,
      _unit,
      _bedrooms,
      _rent,
      _agency,
      _legal,
      _caution,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    final rentMinor = Naira.minorFromNairaInput(_rent.text);
    final agencyMinor = Naira.minorFromNairaInput(_agency.text);
    final legalMinor = Naira.minorFromNairaInput(_legal.text);
    final cautionMinor = Naira.minorFromNairaInput(_caution.text);

    if (_title.text.trim().isEmpty ||
        _city.text.trim().isEmpty ||
        _street.text.trim().isEmpty) {
      setState(() => _error = 'Add a title, city and street address.');
      return;
    }
    if (rentMinor == null ||
        agencyMinor == null ||
        legalMinor == null ||
        cautionMinor == null) {
      setState(() => _error = 'Enter each amount as a whole number of Naira.');
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final listing = await ref
          .read(exploreRepositoryProvider)
          .publish(
            PublishListingInput(
              title: _title.text.trim(),
              state: _state,
              city: _city.text.trim(),
              streetAddress: _street.text.trim(),
              rentMinor: rentMinor,
              agencyFeeMinor: agencyMinor,
              legalFeeMinor: legalMinor,
              cautionMinor: cautionMinor,
              neighborhood: _neighborhood.text.trim(),
              unitLabel: _unit.text.trim(),
              bedrooms: int.tryParse(_bedrooms.text.trim()),
            ),
          );
      if (!mounted) {
        return;
      }
      setState(() => _published = listing);
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'We could not post this flat. Please try again.');
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final published = _published;
    return TubaliFormScaffold(
      kicker: 'Post a Flat',
      subtitle: '20 seconds, no KYC wall',
      body: [
        TubaliCard(
          children: [
            const Text('One quick step', style: AppTextStyles.title),
            const SizedBox(height: TubaliTokens.s3),
            Wrap(
              spacing: TubaliTokens.s2,
              children: [
                for (final entry in const {
                  'KD': 'Kaduna',
                  'FC': 'Abuja',
                  'LA': 'Lagos',
                }.entries)
                  TubaliSelectPill(
                    key: Key('postFlat.state.${entry.key}'),
                    label: entry.value,
                    selected: _state == entry.key,
                    onTap: () => setState(() => _state = entry.key),
                  ),
              ],
            ),
            const SizedBox(height: TubaliTokens.s4),
            TubaliTextField(
              key: const Key('postFlat.title'),
              label: 'Listing title',
              controller: _title,
              hintText: '2-bed flat, Barnawa GRA',
            ),
            TubaliTextField(
              key: const Key('postFlat.city'),
              label: 'City',
              controller: _city,
              hintText: 'Kaduna',
            ),
            TubaliTextField(
              key: const Key('postFlat.neighborhood'),
              label: 'Neighbourhood (optional)',
              controller: _neighborhood,
              hintText: 'Barnawa GRA',
            ),
            TubaliTextField(
              key: const Key('postFlat.street'),
              label: 'Street address',
              controller: _street,
              hintText: '12 Kachia Road',
            ),
            TubaliTextField(
              key: const Key('postFlat.unit'),
              label: 'Unit (optional)',
              controller: _unit,
              hintText: 'Flat 2B',
            ),
            TubaliTextField(
              key: const Key('postFlat.bedrooms'),
              label: 'Bedrooms',
              controller: _bedrooms,
              hintText: '2',
              keyboardType: TextInputType.number,
            ),
          ],
        ),
        const SizedBox(height: TubaliTokens.s3),
        TubaliCard(
          children: [
            const Text('Honest amounts (Naira)', style: AppTextStyles.title),
            const SizedBox(height: TubaliTokens.s1),
            const Text(
              'Nothing is hidden — the all-in Year-1 total is shown on your card.',
              style: AppTextStyles.caption,
            ),
            const SizedBox(height: TubaliTokens.s3),
            TubaliTextField(
              key: const Key('postFlat.rent'),
              label: 'Annual rent',
              controller: _rent,
              hintText: '1,200,000',
              keyboardType: TextInputType.number,
            ),
            TubaliTextField(
              key: const Key('postFlat.agency'),
              label: 'Agency fee',
              controller: _agency,
              hintText: '120,000',
              keyboardType: TextInputType.number,
            ),
            TubaliTextField(
              key: const Key('postFlat.legal'),
              label: 'Legal fee',
              controller: _legal,
              hintText: '120,000',
              keyboardType: TextInputType.number,
            ),
            TubaliTextField(
              key: const Key('postFlat.caution'),
              label: 'Caution deposit',
              controller: _caution,
              hintText: '50,000',
              keyboardType: TextInputType.number,
            ),
          ],
        ),
        if (published != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('postFlat.published'),
            title: 'Posted · ${published.status.replaceAll('_', ' ')}',
            detail:
                'All-in Year 1 ${published.totalYearOneDisplay}. It is live on Explore now.',
          ),
        ],
        if (_error != null) ...[
          const SizedBox(height: TubaliTokens.s3),
          TubaliRuleStrip(
            key: const Key('postFlat.error'),
            title: 'That did not work',
            detail: _error!,
            tone: TubaliRuleTone.stop,
          ),
        ],
      ],
      dock: published != null
          ? TubaliThumbDock(
              primaryKey: const Key('postFlat.toExplore'),
              primaryLabel: 'Back to Explore',
              onPrimaryPressed: () => context.go(AppRoutes.explore),
            )
          : TubaliThumbDock(
              primaryKey: const Key('postFlat.submit'),
              primaryLabel: _submitting ? 'Posting…' : 'Post my flat',
              onPrimaryPressed: _submitting ? null : _submit,
              helperText: 'Live on Explore right away as pending verification.',
            ),
    );
  }
}
