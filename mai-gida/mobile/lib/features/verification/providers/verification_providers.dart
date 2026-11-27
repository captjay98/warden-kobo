import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/features/verification/data/verification_repository.dart';

/// The verification repository, wired to the shared Dio client (Repository pattern, design §10).
final verificationRepositoryProvider = Provider<VerificationRepository>(
  (ref) => DioVerificationRepository(ref.watch(dioProvider)),
);
