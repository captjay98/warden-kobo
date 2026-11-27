import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/features/inbox/providers/inbox_providers.dart';

/// The sandbox's simulated SMS: the newest `otp` notice in the member's own inbox, as its 6-digit code.
///
/// The code only exists here because `SimulatedSmsGateway` writes it to the member's in-app inbox. With a
/// real SMS provider the inbox holds no `otp` notice, this resolves to null and the screen shows no code.
/// Reading the inbox marks that notice read, which is the intended effect for a code being used.
final otpSimulatedSmsProvider = FutureProvider.autoDispose<String?>((
  ref,
) async {
  try {
    final page = await ref.read(inboxRepositoryProvider).fetch();
    for (final m in page.messages) {
      if (m.kind == 'otp') {
        return RegExp(r'\b(\d{6})\b').firstMatch(m.body)?.group(1);
      }
    }
  } catch (_) {
    // No inbox, no code: the screen falls back to "type the code from your inbox".
  }
  return null;
});
