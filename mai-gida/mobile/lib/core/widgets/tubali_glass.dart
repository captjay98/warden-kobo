import 'dart:ui' as ui;

import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// In-app "solid surfaces" switch. Flutter has no built-in reduce-transparency flag, so a glass
/// surface turns solid when this is on, or when the system asks for reduced motion
/// ([MediaQueryData.disableAnimations]) or more contrast ([MediaQueryData.highContrast]).
/// shortcut: no settings row flips this yet (settings is another worker's file); a low-end-device
/// probe or a Settings toggle can set it, and every glass surface follows.
final ValueNotifier<bool> tubaliSolidSurfaces = ValueNotifier<bool>(false);

/// Blur radius from the mock's `backdrop-filter:blur(16px) saturate(1.5)`.
const double kGlassSigma = 16;

/// True when glass must be drawn as a flat colour. Reads the media query, so a change repaints.
bool tubaliGlassSolid(BuildContext context) =>
    tubaliSolidSurfaces.value ||
    MediaQuery.disableAnimationsOf(context) ||
    MediaQuery.highContrastOf(context);

/// `saturate(1.5)` as a colour matrix.
const _saturate = ColorFilter.matrix(<double>[
  1.7155, -0.7154, -0.0721, 0, 0, //
  -0.2845, 1.2846, -0.0721, 0, 0, //
  -0.2845, -0.7154, 1.9279, 0, 0, //
  0, 0, 0, 1, 0,
]);

/// The mock's `.glass`: blur and saturate what is behind it, a tinted fill, a hairline border.
/// [solid] is the fallback colour (`--solid`), used with no blur whenever [tubaliGlassSolid].
///
/// Cost: one [BackdropFilter] per surface, inside a [RepaintBoundary] and clipped to the surface,
/// so only its own small area is blurred. Never wrap a scrolling full-screen list in one.
class TubaliGlass extends StatelessWidget {
  const TubaliGlass({
    super.key,
    required this.fill,
    required this.solid,
    required this.child,
    this.radius = BorderRadius.zero,
    this.clipper,
    this.borderColor,
    this.borderless = false,
  });

  /// The translucent tint over the blur.
  final Color fill;

  /// The flat colour used instead of [fill] when glass is off.
  final Color solid;
  final BorderRadius radius;

  /// A custom outline (the nav's roof-horn peaks). Replaces [radius] and draws no border.
  final CustomClipper<Path>? clipper;
  final Color? borderColor;

  /// Skip the hairline (the nav draws its own edge).
  final bool borderless;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: tubaliSolidSurfaces,
      builder: (context, _) {
        final flat = tubaliGlassSolid(context);
        final border = borderless || clipper != null
            ? null
            : Border.all(
                color: flat
                    ? const Color(0x00000000)
                    : borderColor ?? context.tubali.glassEdge,
              );
        final surface = DecoratedBox(
          decoration: BoxDecoration(
            color: flat ? solid : fill,
            borderRadius: clipper == null ? radius : null,
            border: border,
          ),
          child: child,
        );
        Widget out = flat
            ? surface
            : BackdropFilter(
                filter: ui.ImageFilter.compose(
                  outer: ui.ImageFilter.blur(
                    sigmaX: kGlassSigma,
                    sigmaY: kGlassSigma,
                    tileMode: TileMode.clamp,
                  ),
                  inner: _saturate,
                ),
                child: surface,
              );
        out = clipper != null
            ? ClipPath(clipper: clipper, child: out)
            : ClipRRect(borderRadius: radius, child: out);
        return RepaintBoundary(child: out);
      },
    );
  }
}

/// The mock's `.glass--dark` tag over a picture: a pill (or rounded rectangle) of dark glass with
/// white text. It sits on a photo of unknown brightness, so the tint is strong (66%).
class TubaliPhotoTag extends StatelessWidget {
  const TubaliPhotoTag(
    this.text, {
    super.key,
    this.mono = false,
    this.lighter = false,
    this.radius = 99,
  });

  final String text;
  final bool mono;

  /// `.pfacts` and `.xloc` use a 62% tint; tags use 66%.
  final bool lighter;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return TubaliGlass(
      fill: Color(lighter ? 0x9E24160E : 0xA824160E),
      solid: const Color(0xFF382419),
      radius: BorderRadius.circular(radius),
      borderColor: const Color(0x42FFFFFF),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
        child: Text(
          text,
          style: TextStyle(
            fontFamily: mono ? 'IBM Plex Mono' : null,
            fontSize: 12,
            fontWeight: FontWeight.w600,
            height: 1.4,
            color: Colors.white,
          ),
        ),
      ),
    );
  }
}

/// How much of the bottom of the screen a floating bar (the tab bar, a glass dock) covers, so a
/// scrolling body pads its end clear of it. Zero when nothing floats.
class TubaliBottomInset extends InheritedWidget {
  const TubaliBottomInset({
    super.key,
    required this.inset,
    required super.child,
  });

  final double inset;

  static double of(BuildContext context) =>
      context.dependOnInheritedWidgetOfExactType<TubaliBottomInset>()?.inset ??
      0;

  @override
  bool updateShouldNotify(TubaliBottomInset old) => inset != old.inset;
}

/// A body with a [dock] floating over its bottom edge, so content scrolls under the glass. The
/// body is told the dock's measured height through [TubaliBottomInset].
class TubaliDockOverlay extends StatefulWidget {
  const TubaliDockOverlay({super.key, required this.body, this.dock});

  final Widget body;
  final Widget? dock;

  @override
  State<TubaliDockOverlay> createState() => _TubaliDockOverlayState();
}

class _TubaliDockOverlayState extends State<TubaliDockOverlay> {
  final _dockKey = GlobalKey();
  double _height = 0;

  void _measure() {
    final h = (_dockKey.currentContext?.size?.height) ?? 0;
    if (mounted && h != _height) {
      setState(() => _height = h);
    }
  }

  @override
  Widget build(BuildContext context) {
    final dock = widget.dock;
    if (dock == null) {
      return widget.body;
    }
    WidgetsBinding.instance.addPostFrameCallback((_) => _measure());
    return Stack(
      children: [
        Positioned.fill(
          child: TubaliBottomInset(inset: _height, child: widget.body),
        ),
        Positioned(
          left: 0,
          right: 0,
          bottom: 0,
          child: KeyedSubtree(key: _dockKey, child: dock),
        ),
      ],
    );
  }
}
