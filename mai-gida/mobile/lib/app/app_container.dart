import 'package:flutter_riverpod/flutter_riverpod.dart';

/// The app's one [ProviderContainer].
///
/// Riverpod 3 retries a failed provider up to 10 times with a growing delay, and during that time
/// the value stays "loading". A refused or failed request therefore showed a spinner for minutes
/// instead of the error and a Try again button (My lettings, the deed screen). Retrying is left to
/// the member's own Try again tap.
ProviderContainer createAppContainer({List<Object> overrides = const []}) =>
    ProviderContainer(retry: (_, _) => null, overrides: overrides.cast());
