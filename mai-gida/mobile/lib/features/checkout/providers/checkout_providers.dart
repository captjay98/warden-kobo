import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';

import '../data/checkout_repository.dart';
import '../data/virtual_account.dart';

/// Repository for the NIP checkout screen (Screen 14).
final checkoutRepositoryProvider = Provider<CheckoutRepository>(
  (ref) => CheckoutRepository(ref.watch(dioProvider)),
);

/// The dedicated NIP account for one letting — issued live from `POST /lettings/{ref}/checkout`.
final virtualAccountProvider = FutureProvider.family<VirtualAccount, String>(
  (ref, lettingRef) => ref.watch(checkoutRepositoryProvider).issue(lettingRef),
);
