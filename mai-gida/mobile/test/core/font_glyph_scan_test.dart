import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// Non-ASCII characters in lib/ strings that every bundled font draws (checked against the fonts'
/// cmap tables: Besley, Hanken Grotesk and IBM Plex Mono have them, the naira sign comes from the
/// Noto Sans Naira fallback). A check mark, arrow or other symbol is a missing glyph (an empty
/// box) on web, so it must be a drawn icon instead; add a character here only after checking the fonts.
const _drawnByFonts = '§·–—’•…›₦';

void main() {
  test('lib has no symbol the bundled fonts cannot draw', () {
    final bad = <String>[];
    for (final file in Directory('lib').listSync(recursive: true)) {
      if (file is! File || !file.path.endsWith('.dart')) continue;
      final lines = file.readAsLinesSync();
      for (var n = 0; n < lines.length; n++) {
        for (final rune in lines[n].runes) {
          final c = String.fromCharCode(rune);
          if (rune > 0x7f && !_drawnByFonts.contains(c)) {
            bad.add('${file.path}:${n + 1} U+${rune.toRadixString(16)} $c');
          }
        }
      }
    }
    expect(bad, isEmpty);
  });
}
