import 'package:dio/dio.dart';
import 'package:maigida_mobile/core/errors/api_failure.dart';
import 'package:maigida_mobile/features/explore/data/listing_models.dart';

/// Repository contract for `/api/v1/listings` (MG-R3). Screens depend on this interface only;
/// the Dio-backed implementation wraps the shared `dioProvider`.
abstract interface class ExploreRepository {
  /// The two-tier Explore feed (`GET /api/v1/listings`), ranked server-side (verified first).
  Future<List<Listing>> explore(ExploreFilters filters);

  /// One flat by id (`GET /api/v1/listings/{id}`).
  Future<Listing> find(int id);

  /// The 20-second direct publish (`POST /api/v1/listings`) — saves as `pending_verification`.
  Future<Listing> publish(PublishListingInput input);

  /// `POST /listings/{id}/photos`: attaches uploaded `listing_photo` keys after the current photos, in order.
  Future<List<ListingPhoto>> attachPhotos(int id, List<String> keys);
}

/// The fields the 20-sec Post Flat screen sends (design §3B). Money is integer kobo only (R4.1).
class PublishListingInput {
  const PublishListingInput({
    required this.title,
    required this.state,
    required this.city,
    required this.streetAddress,
    required this.rentMinor,
    required this.agencyFeeMinor,
    required this.legalFeeMinor,
    required this.cautionMinor,
    this.neighborhood,
    this.unitLabel,
    this.bedrooms,
    this.agentUserId,
    this.agencyFeeBps,
    this.landlordPhone,
  });

  final String title;
  final String state;
  final String city;
  final String streetAddress;
  final int rentMinor;
  final int agencyFeeMinor;
  final int legalFeeMinor;
  final int cautionMinor;
  final String? neighborhood;
  final String? unitLabel;
  final int? bedrooms;
  final int? agentUserId;

  /// The fee as a percent of the rent in basis points (1000 = 10%); the server works out the amount and wins over
  /// [agencyFeeMinor] when both are sent.
  final int? agencyFeeBps;

  /// An agent names the landlord who linked them; the landlord then owns the listing and signs the deed.
  final String? landlordPhone;


  Map<String, dynamic> toJson() => {
    if (title.isNotEmpty) 'title': title,
    'state': state,
    'city': city,
    'street_address': streetAddress,
    'rent_minor': rentMinor,
    'agency_fee_minor': agencyFeeMinor,
    'legal_fee_minor': legalFeeMinor,
    'caution_minor': cautionMinor,
    if (neighborhood != null && neighborhood!.isNotEmpty)
      'neighborhood': neighborhood,
    if (unitLabel != null && unitLabel!.isNotEmpty) 'unit_label': unitLabel,
    if (bedrooms != null) 'bedrooms': bedrooms,
    if (agentUserId != null) 'agent_user_id': agentUserId,
    if (agencyFeeBps != null) 'agency_fee_bps': agencyFeeBps,
    if (landlordPhone != null && landlordPhone!.isNotEmpty)
      'landlord_phone': landlordPhone,
  };
}

/// Dio-backed Explore repository (thin wrapper — no business logic, no money math).
class DioExploreRepository implements ExploreRepository {
  DioExploreRepository(this._dio);

  final Dio _dio;

  @override
  Future<List<Listing>> explore(ExploreFilters filters) => guardApi(() async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/listings',
      queryParameters: filters.toQuery(),
    );
    final data = _data(res);
    final rows = (data['listings'] as List? ?? const [])
        .cast<Map<dynamic, dynamic>>();

    return rows
        .map((row) => Listing.fromJson(row.cast<String, dynamic>()))
        .toList(growable: false);
  });

  @override
  Future<Listing> find(int id) => guardApi(() async {
    final res = await _dio.get<Map<String, dynamic>>('/listings/$id');

    return Listing.fromJson(_data(res));
  });

  @override
  Future<Listing> publish(PublishListingInput input) => guardApi(() async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/listings',
      data: input.toJson(),
    );

    return Listing.fromJson(_data(res));
  });

  @override
  Future<List<ListingPhoto>> attachPhotos(int id, List<String> keys) =>
      guardApi(() async {
        final res = await _dio.post<Map<String, dynamic>>(
          '/listings/$id/photos',
          data: {
            'photos': [
              for (final key in keys) {'key': key},
            ],
          },
        );

        return ListingPhoto.listFrom(_data(res)['photos']);
      });

  Map<String, dynamic> _data(Response<Map<String, dynamic>> res) =>
      (res.data?['data'] as Map).cast<String, dynamic>();
}
