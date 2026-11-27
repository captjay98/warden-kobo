import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/features/lettings/data/lettings_repository.dart';

/// The lettings repository, wired to the shared Dio client (Repository pattern, design §10).
final lettingsRepositoryProvider = Provider<LettingsRepository>(
  (ref) => DioLettingsRepository(ref.watch(dioProvider)),
);
