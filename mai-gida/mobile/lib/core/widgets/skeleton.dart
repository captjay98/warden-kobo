import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/layout/layout.dart';

/// Grey placeholder blocks that stand in for a screen while it loads. They are built in the same frame as
/// the screen, so something is on screen well inside 200 ms; the last data replaces them, and a refresh
/// keeps the last data instead of coming back to them.
class SkeletonBlock extends StatelessWidget {
  const SkeletonBlock({super.key, required this.height, this.width});

  final double height;
  final double? width;

  @override
  Widget build(BuildContext context) => Container(
    height: height,
    width: width,
    decoration: BoxDecoration(
      color: context.tubali.plasterDeep,
      borderRadius: BorderRadius.circular(TubaliTokens.rMd),
    ),
  );
}

/// The shape of a letting: a heading, a next-step card, two cards side by side.
class LettingSkeleton extends StatelessWidget {
  const LettingSkeleton({super.key});

  @override
  Widget build(BuildContext context) => Semantics(
    label: 'Loading this letting',
    child: const Padding(
      key: Key('letting-skeleton'),
      padding: EdgeInsets.all(Space.s5),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: Space.s4,
        children: [
          SkeletonBlock(height: 28, width: 280),
          SkeletonBlock(height: 96),
          Row(
            spacing: Space.s4,
            children: [
              Expanded(child: SkeletonBlock(height: 160)),
              Expanded(child: SkeletonBlock(height: 160)),
            ],
          ),
        ],
      ),
    ),
  );
}

/// Rows of a list.
class ListSkeleton extends StatelessWidget {
  const ListSkeleton({super.key});

  @override
  Widget build(BuildContext context) => Semantics(
    label: 'Loading the list',
    child: Padding(
      key: const Key('list-skeleton'),
      padding: const EdgeInsets.all(Space.s4),
      child: Column(
        spacing: Space.s3,
        children: [for (var i = 0; i < 5; i++) const SkeletonBlock(height: 64)],
      ),
    ),
  );
}
