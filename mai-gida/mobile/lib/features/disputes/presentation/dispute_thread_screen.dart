import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

import 'dispute_thread_view.dart';

/// Phone: the dispute thread on its own screen, reached from the dispute card. It wears the same
/// MaiGida header as the other phone screens (round 9 B3).
class DisputeThreadScreen extends StatelessWidget {
  const DisputeThreadScreen({super.key, required this.lettingRef});

  final String lettingRef;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: Icons.forum_outlined,
              title: 'Dispute messages',
              subtitle: 'Letting $lettingRef',
            ),
            Expanded(child: DisputeThreadView(lettingRef: lettingRef)),
          ],
        ),
      ),
    );
  }
}
