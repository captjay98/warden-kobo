import 'package:maigida_mobile/core/layout/pane_scope.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/layout/layout.dart';
import 'package:maigida_mobile/features/lettings/presentation/agent_draft_screen.dart';
import 'package:maigida_mobile/features/web/presentation/live_rule_strip.dart';
import 'package:material_ui/material_ui.dart';

/// New letting at 600 dp and up (agent or caretaker): the form on the left, the server's live rule check on the right
/// (below it on a tablet). The check sends the draft to `POST /listings/check` and saves nothing.
class NewLettingWide extends ConsumerStatefulWidget {
  const NewLettingWide({super.key});

  @override
  ConsumerState<NewLettingWide> createState() => _NewLettingWideState();
}

class _NewLettingWideState extends ConsumerState<NewLettingWide> {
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
      child: PaneScope(
        child: AgentDraftScreen(onDraft: (b) => _draft.value = b),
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
