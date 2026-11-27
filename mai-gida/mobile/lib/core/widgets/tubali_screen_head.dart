import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// The light Tubali screen head shared by the member screens (design §10): a zaure tile, the screen
/// name, a muted sub-line and one status pill. The app bar uses the ground colour, never a solid fill.
class TubaliScreenHead extends StatelessWidget {
  const TubaliScreenHead({
    super.key,
    required this.icon,
    required this.title,
    required this.subtitle,
    this.pill,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final String? pill;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        TubaliTokens.s4,
        TubaliTokens.s3,
        TubaliTokens.s4,
        TubaliTokens.s3,
      ),
      child: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: TubaliTokens.brandSoft,
              borderRadius: BorderRadius.circular(TubaliTokens.rSm),
            ),
            child: Icon(icon, size: 18, color: TubaliTokens.brand),
          ),
          const SizedBox(width: TubaliTokens.s3),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: Theme.of(context).textTheme.titleMedium,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  subtitle,
                  style: Theme.of(context).textTheme.bodySmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          if (pill != null && pill!.isNotEmpty)
            Container(
              padding: const EdgeInsets.symmetric(
                horizontal: TubaliTokens.s3,
                vertical: TubaliTokens.s1 + 2,
              ),
              decoration: BoxDecoration(
                color: TubaliTokens.brandSoft,
                borderRadius: BorderRadius.circular(TubaliTokens.rPill),
              ),
              child: Text(
                pill!,
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: TubaliTokens.brandDeep,
                ),
              ),
            ),
        ],
      ),
    );
  }
}
