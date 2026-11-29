import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/app.dart';
import 'package:maigida_mobile/app/app_container.dart';
import 'package:maigida_mobile/core/config/app_config.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  // A release build with an http:// API base stops here, with a plain message, before any request.
  AppConfig.apiBaseUrl;
  final container = createAppContainer();
  // A stored token (kept across a web reload) is checked before the first screen, so a signed-in
  // member lands on their lettings and a signed-out one is sent to sign-in by the router.
  await container.read(authSessionProvider.notifier).restore();
  runApp(
    UncontrolledProviderScope(container: container, child: const MaiGidaApp()),
  );
}
