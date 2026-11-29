import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:material_ui/material_ui.dart';

/// One real listing photo from its signed url (no auth header; the url lasts 10 minutes).
///
/// While it loads a flat placeholder shows; when it cannot load (an expired 403, or no network) [fallback]
/// shows and [onExpired] is called once so the screen can re-read the listing for fresh urls.
/// The decoded image is cached by Flutter's image cache for the life of the url.
class ListingPhotoView extends StatefulWidget {
  const ListingPhotoView({
    super.key,
    required this.url,
    required this.fallback,
    this.onExpired,
    this.fit = BoxFit.cover,
  });

  final String url;
  final Widget fallback;
  final VoidCallback? onExpired;
  final BoxFit fit;

  @override
  State<ListingPhotoView> createState() => _ListingPhotoViewState();
}

class _ListingPhotoViewState extends State<ListingPhotoView> {
  bool _reported = false;

  @override
  void didUpdateWidget(covariant ListingPhotoView old) {
    super.didUpdateWidget(old);
    if (old.url != widget.url) {
      _reported = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Image.network(
      widget.url,
      fit: widget.fit,
      width: double.infinity,
      height: double.infinity,
      gaplessPlayback: true,
      loadingBuilder: (context, child, progress) => progress == null
          ? child
          : ColoredBox(
              color: context.tubali.plasterDeep,
              child: const Center(
                child: SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
              ),
            ),
      errorBuilder: (context, error, stack) {
        if (!_reported && widget.onExpired != null) {
          _reported = true;
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (mounted) {
              widget.onExpired!();
            }
          });
        }

        return widget.fallback;
      },
    );
  }
}

/// A swipeable gallery over [urls] with a dark-glass `1 / N` counter (bottom right).
class ListingGallery extends StatefulWidget {
  const ListingGallery({
    super.key,
    required this.urls,
    required this.fallback,
    this.onExpired,
  });

  final List<String> urls;
  final Widget fallback;
  final VoidCallback? onExpired;

  @override
  State<ListingGallery> createState() => _ListingGalleryState();
}

class _ListingGalleryState extends State<ListingGallery> {
  int _page = 0;

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        PageView.builder(
          key: const Key('gallery.pages'),
          itemCount: widget.urls.length,
          onPageChanged: (i) => setState(() => _page = i),
          itemBuilder: (context, i) => ListingPhotoView(
            url: widget.urls[i],
            fallback: widget.fallback,
            onExpired: widget.onExpired,
          ),
        ),
        Positioned(
          right: 10,
          bottom: 10,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
            decoration: BoxDecoration(
              color: const Color(0xB324160E),
              borderRadius: BorderRadius.circular(99),
              border: Border.all(color: const Color(0x42FFFFFF)),
            ),
            child: Text(
              '${_page + 1} / ${widget.urls.length}',
              key: const Key('gallery.counter'),
              style: const TextStyle(
                fontFamily: 'IBM Plex Mono',
                fontSize: 11.5,
                fontWeight: FontWeight.w600,
                color: Colors.white,
              ),
            ),
          ),
        ),
      ],
    );
  }
}
