import 'package:material_ui/material_ui.dart';

import 'dispute_thread_view.dart';

/// Phone: the dispute thread on its own screen, reached from the dispute card.
class DisputeThreadScreen extends StatelessWidget {
  const DisputeThreadScreen({super.key, required this.lettingRef});

  final String lettingRef;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Dispute messages')),
      body: SafeArea(child: DisputeThreadView(lettingRef: lettingRef)),
    );
  }
}
