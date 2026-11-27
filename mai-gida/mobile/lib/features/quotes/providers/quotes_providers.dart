import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/features/quotes/data/quotes_repository.dart';

/// The quotes repository, wired to the shared Dio client (Repository pattern, design §10).
final quotesRepositoryProvider = Provider<QuotesRepository>(
  (ref) => DioQuotesRepository(ref.watch(dioProvider)),
);
