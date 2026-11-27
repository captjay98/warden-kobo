import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/core/network/dio_client.dart';
import 'package:maigida_mobile/features/explore/data/explore_repository.dart';
import 'package:maigida_mobile/features/explore/data/listing_photo_picker.dart';

/// The Explore repository, wired to the shared Dio client (Repository pattern, design §10).
final exploreRepositoryProvider = Provider<ExploreRepository>(
  (ref) => DioExploreRepository(ref.watch(dioProvider)),
);

/// The photo chooser behind Post a flat's photo row.
final listingPhotoPickerProvider = Provider<ListingPhotoPicker>(
  (ref) => DeviceListingPhotoPicker(),
);
