import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/member_profile.dart';
import '../data/settings_repository.dart';

/// Repository for the settings & security screen (Screen 23).
final settingsRepositoryProvider = Provider<SettingsRepository>(
  (ref) => SettingsRepository(ref.watch(dioProvider)),
);

/// The member's own account facts — fetched live from `GET /api/v1/me`.
final meProvider = FutureProvider<MemberProfile>(
  (ref) => ref.watch(settingsRepositoryProvider).me(),
);
