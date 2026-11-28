import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/explore/presentation/post_flat_screen.dart';
import 'package:maigida_mobile/features/web/presentation/live_rule_strip.dart';
import 'package:material_ui/material_ui.dart';

/// Post a flat at 600 dp and up: the form on the left, the live rule check on the right (below it on a tablet).
class PostFlatWide extends ConsumerStatefulWidget {
  const PostFlatWide({super.key, this.step = 0});

  /// 0 place, 1 amounts, 2 review: from the `step` in the link, so Back and reload land on the same step.
  final int step;

  @override
  ConsumerState<PostFlatWide> createState() => _PostFlatWideState();
}

class _PostFlatWideState extends ConsumerState<PostFlatWide> {
  final _draft = ValueNotifier<Map<String, Object>?>(null);

  @override
  void dispose() {
    _draft.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final workspace = LayoutClass.ofContext(context) == LayoutClass.workspace;
    final form = Padding(
      // Clears the floating nav dock, which would otherwise sit over the form's own send button.
      padding: const EdgeInsets.only(bottom: 96),
      child: PostFlatScreen(
        step: widget.step,
        onStep: (n) => context.go('/post-flat?step=$n'),
        onDraft: (b) => _draft.value = b,
      ),
    );
    final strip = LiveRuleStrip(draft: _draft);
    if (workspace) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: Space.s5),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(child: form),
            const SizedBox(width: Space.s5),
            SizedBox(width: 400, child: SingleChildScrollView(child: strip)),
          ],
        ),
      );
    }
    return Column(
      children: [
        Expanded(child: form),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            Space.s5,
            Space.s2,
            Space.s5,
            Space.dockSafe,
          ),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 260),
            child: SingleChildScrollView(child: strip),
          ),
        ),
      ],
    );
  }
}
