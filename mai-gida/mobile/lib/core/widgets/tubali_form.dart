import 'package:maigida_mobile/core/widgets/ring_ink_well.dart';
import 'package:maigida_mobile/core/layout/pane_scope.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_text_styles.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';
import 'package:maigida_mobile/core/widgets/tubali_screen_head.dart';

/// Shared Tubali form chrome for the onboarding / verification screens (01–05).
///
/// A calm header under the Zankwaye silhouette, a scrollable body and a thumb-zone dock — used by
/// every screen in this feature slice so they match the `docs/ui/mocks/mai-gida.html` blueprint.
class TubaliFormScaffold extends StatelessWidget {
  const TubaliFormScaffold({
    super.key,
    required this.kicker,
    required this.subtitle,
    required this.body,
    this.dock,
    this.floatDock = false,
    this.pill,
    this.icon = Icons.home_work_outlined,
    this.alignTop = false,
    this.gap = 0,
    this.footer,
  });

  final bool alignTop;

  /// The mock's `.spacer` then a closing button: pinned to the bottom of the body area.
  final Widget? footer;

  /// The mock's `.p-main` `gap:12px` between the body's children.
  final double gap;
  final IconData icon;
  final String kicker;
  final String subtitle;
  final String? pill;
  final List<Widget> body;
  final Widget? dock;

  /// Float [dock] over the bottom of the body (a glass dock) so content scrolls under it.
  final bool floatDock;

  Widget get _main =>
      TubaliMain(alignTop: alignTop, gap: gap, footer: footer, children: body);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            TubaliScreenHead(
              icon: icon,
              title: kicker,
              subtitle: subtitle,
              pill: pill,
            ),
            // The mock's `.p-main`: content sits at the bottom (justify-content:flex-end) and
            // scrolls when taller than the space; `alignTop` is its `.p-main--top`.
            Expanded(
              child: floatDock
                  ? TubaliDockOverlay(body: _main, dock: dock)
                  : dock == null
                  ? _main
                  // A fixed dock under the tab bar's float: the dock clears the bar, the body
                  // does not pad twice.
                  : TubaliBottomInset(inset: 0, child: _main),
            ),
            if (!floatDock && dock != null)
              Padding(
                padding: EdgeInsets.only(bottom: TubaliBottomInset.of(context)),
                child: dock,
              ),
          ],
        ),
      ),
    );
  }
}

/// The mock's `.p-main`: padding 14/16/12, a column bottom-aligned (or top-aligned with [alignTop],
/// `.p-main--top`) that scrolls when taller than the space. Put it where a screen would put a ListView.
class TubaliMain extends StatelessWidget {
  const TubaliMain({
    super.key,
    required this.children,
    this.alignTop = false,
    this.gap = 0,
    this.footer,
  });

  /// Pinned under a flexible gap (the mock's `.spacer`), so it sits at the bottom of a short body.
  final Widget? footer;
  final List<Widget> children;
  final bool alignTop;
  final double gap;

  @override
  Widget build(BuildContext context) {
    // A floating bar (the tab bar, a glass dock) covers the bottom: pad the end of the scroll
    // clear of it, as the mock's `.phone--nav .p-main{padding-bottom:112px}` does.
    final inset = TubaliBottomInset.of(context);
    final top = alignTop || PaneScope.of(context);
    return LayoutBuilder(
      builder: (context, box) => SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(16, 14, 16, 12 + inset),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: box.maxHeight - 26 - inset),
          child: footer == null
              ? Column(
                  spacing: gap,
                  mainAxisAlignment: top
                      ? MainAxisAlignment.start
                      : MainAxisAlignment.end,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: children,
                )
              : IntrinsicHeight(
                  child: Column(
                    spacing: gap,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [...children, const Spacer(), footer!],
                  ),
                ),
        ),
      ),
    );
  }
}

/// A Tubali paper card with the lattice frieze and the standard padding.
class TubaliCard extends StatelessWidget {
  const TubaliCard({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            height: 10,
            child: CustomPaint(
              size: Size.infinite,
              painter: TubaliBandLatticePainter(context.tubali),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: children,
            ),
          ),
        ],
      ),
    );
  }
}

/// A native inline rule strip: a dot, a bold line and a quiet explanation (never an AI sparkle card).
///
/// State is never colour alone — the caller always supplies a [title] label.
class TubaliRuleStrip extends StatelessWidget {
  const TubaliRuleStrip({
    super.key,
    required this.title,
    required this.detail,
    this.tone = TubaliRuleTone.ok,
  });

  final String title;
  final String detail;
  final TubaliRuleTone tone;

  Color _dot(BuildContext context) => switch (tone) {
    TubaliRuleTone.ok => context.tubali.ok,
    TubaliRuleTone.stop => context.tubali.stop,
    TubaliRuleTone.brass => context.tubali.brass,
  };

  @override
  Widget build(BuildContext context) {
    return Container(
      // Mock `.rule-strip`: no box, only a hairline above it.
      padding: const EdgeInsets.only(top: 12),
      decoration: BoxDecoration(
        border: Border(top: BorderSide(color: context.tubali.hair)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 5),
            width: 9,
            height: 9,
            decoration: BoxDecoration(
              color: _dot(context),
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Mock `.rule-strip strong` (14 px bold, line 1.25) and `span` (12.5 px, inherited line 1.4).
                Text(
                  title,
                  style: context.type.title.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    height: 1.25,
                  ),
                ),
                Text(
                  detail,
                  style: context.type.caption.copyWith(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w400,
                    // The mock's detail is an inline span in a 15 px / 1.4 line: each line is 21 px tall.
                    height: 21 / 12.5,
                    // shortcut: -0.2 px tracking offsets CanvasKit's hinted 12.5 px advances (about 3% wider than
                    // the mock's browser text), so a detail that fits one line there fits here; revisit if the face changes.
                    letterSpacing: -0.2,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

enum TubaliRuleTone { ok, stop, brass }

/// A labelled Tubali input. The key on this widget resolves to the inner `TextField` for tests.
class TubaliTextField extends StatelessWidget {
  const TubaliTextField({
    super.key,
    required this.label,
    required this.controller,
    this.hintText,
    this.keyboardType,
    this.maxLength,
    this.obscureText = false,
    this.onChanged,
    this.compact = false,
  });

  final String label;
  final TextEditingController controller;
  final String? hintText;
  final TextInputType? keyboardType;
  final int? maxLength;
  final bool obscureText;
  final ValueChanged<String>? onChanged;

  /// The browse mock's `.field input`: min-height 40, 7 px padding (the other mocks use 46).
  final bool compact;

  bool get _numeric =>
      keyboardType == TextInputType.phone ||
      keyboardType == TextInputType.number ||
      keyboardType == TextInputType.datetime;

  @override
  Widget build(BuildContext context) {
    // MergeSemantics joins the visible label to the input, so a screen reader announces "Phone number, text field"
    // instead of an unlabelled field after a separate line of text (WCAG 1.3.1, 4.1.2).
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: MergeSemantics(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: context.type.caption.copyWith(
                fontSize: 12,
                height: 1.26,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: TubaliTokens.s1),
            TextField(
              controller: controller,
              keyboardType: keyboardType,
              maxLength: maxLength,
              obscureText: obscureText,
              onChanged: onChanged,
              // Numbers (phone, amount, code) are set in IBM Plex Mono like the mock's figures.
              style: _numeric
                  ? context.type.body.copyWith(
                      fontFamily: 'IBM Plex Mono',
                      fontFamilyFallback: const [
                        'Noto Sans Naira',
                        'monospace',
                      ],
                      fontSize: 14,
                      letterSpacing: 0,
                    )
                  : context.type.body.copyWith(fontSize: 14, letterSpacing: 0),
              decoration: InputDecoration(
                hintText: hintText,
                counterText: '',
                isDense: compact,
                constraints: compact
                    ? const BoxConstraints(minHeight: 40)
                    : null,
                contentPadding: compact
                    ? const EdgeInsets.symmetric(horizontal: 13, vertical: 7)
                    : null,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// A Tubali chip (the mock's `.fpill`): paper pill with a hairline, filled dark ink when chosen.
/// Place several in a `Wrap` for the mock's single wrapping chip row.
class TubaliSelectPill extends StatelessWidget {
  const TubaliSelectPill({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? context.tubali.ink : context.tubali.paper,
      shape: StadiumBorder(
        side: BorderSide(
          color: selected ? context.tubali.ink : context.tubali.hair,
        ),
      ),
      child: RingInkWell(
        customBorder: const StadiumBorder(),
        onTap: onTap,
        // Sized to its label (no alignment), so a Wrap of chips stays one wrapping row.
        child: Container(
          constraints: const BoxConstraints(minHeight: 40),
          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
          child: Text(
            label,
            style: context.type.title.copyWith(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: selected ? context.tubali.ground : context.tubali.ink,
            ),
          ),
        ),
      ),
    );
  }
}

/// The mock's `.pill-btn`: an equal-width choice button (`flex:1`, min 42, radius 11, 1.5 px line).
/// Chosen is dark ink (role pickers) or Tubali red when [tubali] is set (bank, percent pickers,
/// the mock's `.pill-btn--tubali`). Put them in a [TubaliPillRow]; use [TubaliSelectPill] for filters.
class TubaliPillButton extends StatelessWidget {
  const TubaliPillButton({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
    this.tubali = false,
    this.minHeight = 42,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;
  final bool tubali;

  /// The mock's `.pill-btn` is 42 px; its `--sm` size (filter sheets, state rows) is 38.
  final double minHeight;

  @override
  Widget build(BuildContext context) {
    final on = tubali ? context.tubali.brand : context.tubali.ink;
    return Semantics(
      button: true,
      selected: selected,
      child: Material(
        color: selected ? on : context.tubali.paper,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(11),
          side: BorderSide(
            color: selected ? on : context.tubali.hair,
            width: 1.5,
          ),
        ),
        child: RingInkWell(
          customBorder: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(11),
          ),
          onTap: onTap,
          child: Container(
            constraints: BoxConstraints(minHeight: minHeight),
            alignment: Alignment.center,
            padding: const EdgeInsets.symmetric(horizontal: 6),
            child: Text(
              label,
              textAlign: TextAlign.center,
              style: context.type.title.copyWith(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: selected
                    ? (tubali ? Colors.white : context.tubali.onInk)
                    : context.tubali.ink,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// The mock's `.pill-row`: pill buttons side by side, 6 px apart, sharing the width equally.
/// shortcut: the mock only shows 3 or 4 choices per row, so more than [perRow] (4) start a new
/// row of equal cells; upgrade to measured wrapping if a label ever needs more than a quarter row.
class TubaliPillRow extends StatelessWidget {
  const TubaliPillRow({super.key, required this.children, this.perRow = 4});

  final List<Widget> children;
  final int perRow;

  @override
  Widget build(BuildContext context) {
    final rows = <Widget>[];
    for (var start = 0; start < children.length; start += perRow) {
      final chunk = children.sublist(
        start,
        start + perRow > children.length ? children.length : start + perRow,
      );
      rows.add(
        Row(
          children: [
            for (var i = 0; i < perRow; i++) ...[
              if (i > 0) const SizedBox(width: 6),
              Expanded(child: i < chunk.length ? chunk[i] : const SizedBox()),
            ],
          ],
        ),
      );
    }
    return Column(
      children: [
        for (var i = 0; i < rows.length; i++) ...[
          if (i > 0) const SizedBox(height: 6),
          rows[i],
        ],
      ],
    );
  }
}
