import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/core/widgets/tubali_dock.dart';
import 'package:maigida_mobile/core/widgets/tubali_glyphs.dart';

void main() {
  // Web and desktop default to compact density: the built CTA was 42 px there while every test (on
  // Android) saw 50. Run the check on the platforms that differ.
  for (final platform in [
    TargetPlatform.android,
    TargetPlatform.macOS,
    TargetPlatform.windows,
  ]) {
    testWidgets(
      'dock primary is 50 px and secondary 44 px on $platform (mock .cta, .btn-soft)',
      (t) async {
        debugDefaultTargetPlatformOverride = platform;
        await t.pumpWidget(
          MaterialApp(
            theme: AppTheme.light(),
            home: Scaffold(
              bottomNavigationBar: TubaliThumbDock(
                primaryLabel: 'Go',
                onPrimaryPressed: () {},
                secondaryLabel: 'Soft',
                onSecondaryPressed: () {},
              ),
            ),
          ),
        );
        expect(t.getSize(find.byType(FilledButton)).height, 50);
        expect(t.getSize(find.byType(OutlinedButton)).height, 44);
        debugDefaultTargetPlatformOverride = null;
      },
    );
  }

  test('mock glyph paths parse and stay inside the 24 box', () {
    for (final paths in [
      TubaliGlyphs.houseDoor,
      TubaliGlyphs.house,
      TubaliGlyphs.chat,
      TubaliGlyphs.bubble,
      TubaliGlyphs.bank,
      TubaliGlyphs.bolt,
      TubaliGlyphs.link,
      TubaliGlyphs.lock,
      TubaliGlyphs.keyReady,
      TubaliGlyphs.key,
      TubaliGlyphs.square,
      TubaliGlyphs.warning,
      TubaliGlyphs.scales,
      TubaliGlyphs.check,
      TubaliGlyphs.settings,
    ]) {
      for (final d in paths) {
        final b = parseSvgPath(d).getBounds();
        expect(b.isEmpty, isFalse, reason: d);
        expect(b.left, greaterThanOrEqualTo(0), reason: d);
        expect(b.right, lessThanOrEqualTo(24.5), reason: d);
        expect(b.top, greaterThanOrEqualTo(0), reason: d);
        expect(b.bottom, lessThanOrEqualTo(24.5), reason: d);
      }
    }
    final house = parseSvgPath(TubaliGlyphs.house.first).getBounds();
    expect([house.left, house.top, house.right, house.bottom], [4, 3, 20, 21]);
  });
}
