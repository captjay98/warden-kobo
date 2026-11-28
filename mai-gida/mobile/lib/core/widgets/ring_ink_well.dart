import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';

/// An [InkWell] that draws a clear ring while it has keyboard focus, in light and dark: the ink colour
/// of the theme, 3 px, on the same radius as the control. Tapping with a pointer shows no ring.
class RingInkWell extends StatefulWidget {
  const RingInkWell({
    super.key,
    required this.onTap,
    required this.child,
    this.onLongPress,
    this.borderRadius,
    this.customBorder,
    this.focusColor,
    this.hoverColor,
    this.focusNode,
    this.autofocus = false,
  });

  final VoidCallback? onTap;
  final VoidCallback? onLongPress;
  final BorderRadius? borderRadius;
  final ShapeBorder? customBorder;
  final Color? focusColor;
  final Color? hoverColor;
  final FocusNode? focusNode;
  final bool autofocus;
  final Widget child;

  @override
  State<RingInkWell> createState() => _RingInkWellState();
}

class _RingInkWellState extends State<RingInkWell> {
  bool _ring = false;

  @override
  Widget build(BuildContext context) {
    final shape = widget.customBorder;
    final radius =
        widget.borderRadius ??
        (shape is RoundedRectangleBorder
            ? shape.borderRadius.resolve(Directionality.of(context))
            : shape != null
            ? BorderRadius.circular(999)
            : BorderRadius.circular(4));
    return InkWell(
      onTap: widget.onTap,
      onLongPress: widget.onLongPress,
      borderRadius: widget.borderRadius,
      customBorder: widget.customBorder,
      focusColor: widget.focusColor,
      hoverColor: widget.hoverColor,
      focusNode: widget.focusNode,
      autofocus: widget.autofocus,
      onFocusChange: (f) {
        // Only keyboard focus draws the ring.
        final show =
            f &&
            FocusManager.instance.highlightMode ==
                FocusHighlightMode.traditional;
        if (show != _ring) {
          setState(() => _ring = show);
        }
      },
      child: DecoratedBox(
        key: _ring ? const Key('focus-ring') : null,
        position: DecorationPosition.foreground,
        decoration: BoxDecoration(
          borderRadius: radius,
          border: _ring
              ? Border.all(color: context.tubali.ink, width: 3)
              : null,
        ),
        child: widget.child,
      ),
    );
  }
}
