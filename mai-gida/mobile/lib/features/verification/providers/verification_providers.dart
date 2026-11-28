import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/features/verification/data/verification_models.dart';
import 'package:maigida_mobile/features/verification/data/verification_repository.dart';

/// The verification repository, wired to the shared Dio client (Repository pattern, design §10).
final verificationRepositoryProvider = Provider<VerificationRepository>(
  (ref) => DioVerificationRepository(ref.watch(dioProvider)),
);

/// Whether the signed-in member's payout bank is name-matched (screen 05's "NIN + Bank Name Match" row).
final bankMatchedProvider = FutureProvider.autoDispose<bool>(
  (ref) => ref.watch(verificationRepositoryProvider).bankMatched(),
);

/// The bank list for the picker (R-01). Fetched once per sign-in; the picker shows a Try again on failure.
final banksProvider = FutureProvider<BankList>(
  (ref) => ref.watch(verificationRepositoryProvider).banks(),
);
