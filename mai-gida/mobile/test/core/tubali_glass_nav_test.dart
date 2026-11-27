import 'dart:ui' show Tristate;
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/core/widgets/tubali_nav.dart';
import 'package:material_ui/material_ui.dart';

Widget _host(Widget child, {MediaQueryData? media}) {
  final app = MaterialApp(
    home: Scaffold(
      body: Align(alignment: Alignment.bottomCenter, child: child),
    ),
  );
  return media == null ? app : MediaQuery(data: media, child: app);
}

Widget _nav({
  int selected = 0,
  bool unread = false,
  ValueChanged<int>? onTap,
}) => SizedBox(
  width: 390,
  child: TubaliBottomNav(
    selectedIndex: selected,
    unread: unread,
    onTap: onTap ?? (_) {},
  ),
);

void main() {
  setUp(() => tubaliSolidSurfaces.value = false);

  group('nav B', () {
    testWidgets('shows the four tab labels and nothing else', (tester) async {
      await tester.pumpWidget(_host(_nav()));
      for (final label in ['Lettings', 'Inbox', 'Bank', 'Settings']) {
        expect(find.text(label), findsOneWidget);
      }
    });

    testWidgets('unread dot is on Inbox only while unread', (tester) async {
      await tester.pumpWidget(_host(_nav(unread: true)));
      expect(find.byKey(const Key('inbox-tab-dot')), findsOneWidget);
      await tester.pumpWidget(_host(_nav(unread: false)));
      expect(find.byKey(const Key('inbox-tab-dot')), findsNothing);
    });

    testWidgets('every tab is at least 44 wide and 52 tall', (tester) async {
      await tester.pumpWidget(_host(_nav()));
      for (var i = 0; i < 4; i++) {
        final size = tester.getSize(find.byKey(Key('nav-tab-$i')));
        expect(size.width, greaterThanOrEqualTo(44));
        expect(size.height, greaterThanOrEqualTo(52));
      }
    });

    testWidgets('the tab bar is 92 px tall at 390 wide', (tester) async {
      await tester.pumpWidget(_host(_nav()));
      final size = tester.getSize(find.byKey(const Key('nav-bar')));
      expect(size, const Size(390, 92));
    });

    testWidgets('tapping a tab reports its index', (tester) async {
      var tapped = -1;
      await tester.pumpWidget(_host(_nav(onTap: (i) => tapped = i)));
      await tester.tap(find.text('Bank'));
      expect(tapped, 2);
    });

    testWidgets('the selected tab is announced as selected', (tester) async {
      await tester.pumpWidget(_host(_nav(selected: 1)));
      final node = tester.getSemantics(find.byKey(const Key('nav-tab-1')));
      expect(node.flagsCollection.isSelected, Tristate.isTrue);
      expect(node.label, 'Inbox');
    });

    testWidgets('glass: one blur behind the bar', (tester) async {
      await tester.pumpWidget(_host(_nav()));
      expect(find.byType(BackdropFilter), findsOneWidget);
    });

    testWidgets('fallback: reduce motion or high contrast gives a solid bar', (
      tester,
    ) async {
      await tester.pumpWidget(
        _host(_nav(), media: const MediaQueryData(disableAnimations: true)),
      );
      expect(find.byType(BackdropFilter), findsNothing);
      expect(find.text('Lettings'), findsOneWidget);
      await tester.pumpWidget(
        _host(_nav(), media: const MediaQueryData(highContrast: true)),
      );
      expect(find.byType(BackdropFilter), findsNothing);
    });

    testWidgets('fallback: the in-app solid switch removes the blur', (
      tester,
    ) async {
      tubaliSolidSurfaces.value = true;
      await tester.pumpWidget(_host(_nav()));
      expect(find.byType(BackdropFilter), findsNothing);
      expect(find.text('Inbox'), findsOneWidget);
    });
  });

  group('glass surfaces', () {
    testWidgets('photo tag blurs normally and is solid in the fallback', (
      tester,
    ) async {
      const tag = TubaliPhotoTag('2-Bed Flat · Barnawa GRA');
      await tester.pumpWidget(_host(tag));
      expect(find.byType(BackdropFilter), findsOneWidget);
      tubaliSolidSurfaces.value = true;
      await tester.pumpWidget(_host(tag));
      expect(find.byType(BackdropFilter), findsNothing);
      expect(find.text('2-Bed Flat · Barnawa GRA'), findsOneWidget);
    });

    testWidgets('a blurred surface sits in its own repaint boundary', (
      tester,
    ) async {
      await tester.pumpWidget(_host(const TubaliPhotoTag('Verified')));
      expect(
        find.ancestor(
          of: find.byType(BackdropFilter),
          matching: find.byType(RepaintBoundary),
        ),
        findsWidgets,
      );
    });
  });
}
