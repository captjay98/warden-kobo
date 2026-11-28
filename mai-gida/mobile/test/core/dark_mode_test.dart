import 'dart:math' as math;

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/app/theme/theme_mode.dart';
import 'package:maigida_mobile/core/widgets/tubali_glass.dart';
import 'package:maigida_mobile/features/auth/presentation/sign_in_screen.dart';
import 'package:maigida_mobile/features/auth/presentation/sign_up_screen.dart';
import 'package:maigida_mobile/features/auth/providers/auth_providers.dart';
import 'package:maigida_mobile/features/settings/data/member_profile.dart';
import 'package:maigida_mobile/features/settings/data/settings_repository.dart';
import 'package:maigida_mobile/features/settings/presentation/settings_screen.dart';
import 'package:maigida_mobile/features/settings/providers/settings_providers.dart';
import 'package:material_ui/material_ui.dart';

import '../support/fakes.dart';

double _lum(Color c) {
  double ch(double v) =>
      v <= 0.03928 ? v / 12.92 : math.pow((v + 0.055) / 1.055, 2.4).toDouble();
  return 0.2126 * ch(c.r) + 0.7152 * ch(c.g) + 0.0722 * ch(c.b);
}

double contrast(Color a, Color b) {
  final x = _lum(a);
  final y = _lum(b);
  return (math.max(x, y) + 0.05) / (math.min(x, y) + 0.05);
}

class _Memory extends ThemeModeStore {
  _Memory();
  ThemeMode value = ThemeMode.system;
  @override
  Future<ThemeMode> read() async => value;
  @override
  Future<void> write(ThemeMode mode) async => value = mode;
}

class _Settings extends SettingsRepository {
  _Settings() : super(Dio());
  @override
  Future<MemberProfile> me() async => const MemberProfile(
    id: 1,
    name: 'Hajiya Amina Sani',
    phone: '08034421908',
    phoneVerified: true,
    kind: 'member',
    workspaceId: 1,
  );
}

void main() {
  const l = TubaliColors.light;
  const d = TubaliColors.dark;

  test('light palette keeps the shipped values', () {
    expect(l.ground, const Color(0xFFF4ECE0));
    expect(l.paper, const Color(0xFFFBF8F2));
    expect(l.ink, const Color(0xFF24160E));
    expect(l.brand, const Color(0xFF8D3314));
    expect(l.ok, const Color(0xFF15623A));
    expect(l.stop, const Color(0xFFB42318));
    expect(l.glassFill, const Color(0xDBFBF8F2));
  });

  test('dark palette is the mock token table', () {
    expect(d.ground, const Color(0xFF1C1511));
    expect(d.paper, const Color(0xFF271E18));
    expect(d.ink, const Color(0xFFF4EAD9));
    expect(d.brandInk, const Color(0xFFF2A583));
    expect(d.glassSolid, const Color(0xFF271E18));
  });

  for (final (name, c) in [('light', l), ('dark', d)]) {
    test('$name: text pairs reach 4.5:1', () {
      final pairs = <(String, Color, Color)>[
        ('ink on ground', c.ink, c.ground),
        ('ink on paper', c.ink, c.paper),
        ('ink on raised', c.ink, c.raised),
        ('muted on ground', c.muted, c.ground),
        ('muted on paper', c.muted, c.paper),
        ('onBrand on brand (primary button)', c.onBrand, c.brand),
        ('onBrand on brandDeep', c.onBrand, c.brandDeep),
        ('brandInk on ground', c.brandInk, c.ground),
        ('brandInk on paper', c.brandInk, c.paper),
        ('okInk on okSoft', c.okInk, c.okSoft),
        ('stopInk on stopSoft', c.stopInk, c.stopSoft),
        ('brassInk on brassSoft', c.brassInk, c.brassSoft),
        ('okInk on paper', c.okInk, c.paper),
        ('stopInk on paper', c.stopInk, c.paper),
        ('onBand on band', c.onBand, c.band),
        ('onBandSoft on band', c.onBandSoft, c.band),
        ('navInk on glassSolid', c.navInk, c.glassSolid),
        ('ink on glassSolid', c.ink, c.glassSolid),
        ('onInk on ink (selected pill)', c.onInk, c.ink),
        ('onOk on ok', Colors.white, c.ok),
        ('onStop on stop', Colors.white, c.stop),
      ];
      for (final (label, fg, bg) in pairs) {
        expect(
          contrast(fg, bg),
          greaterThanOrEqualTo(4.5),
          reason: '$name: $label',
        );
      }
    });
  }

  testWidgets('themes carry their palette and brightness', (tester) async {
    late TubaliColors seen;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.dark(),
        home: Builder(
          builder: (context) {
            seen = context.tubali;
            return const SizedBox();
          },
        ),
      ),
    );
    expect(seen.isDark, isTrue);
    expect(AppTheme.light().colorScheme.brightness, Brightness.light);
    expect(AppTheme.dark().colorScheme.surface, d.paper);
  });

  testWidgets('glass turns solid in dark with reduced motion', (tester) async {
    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(disableAnimations: true),
        child: MaterialApp(
          theme: AppTheme.dark(),
          home: Builder(
            builder: (context) => TubaliGlass(
              fill: context.tubali.glassFill,
              solid: context.tubali.glassSolid,
              child: const SizedBox(width: 50, height: 50),
            ),
          ),
        ),
      ),
    );
    expect(find.byType(BackdropFilter), findsNothing);
    final box = tester.widget<DecoratedBox>(
      find.descendant(
        of: find.byType(TubaliGlass),
        matching: find.byType(DecoratedBox),
      ),
    );
    expect((box.decoration as BoxDecoration).color, d.glassSolid);
  });

  for (final w in [360.0, 390.0, 430.0]) {
    testWidgets(
      'sign-in, sign-up and settings build in dark at ${w.toInt()} wide',
      (tester) async {
        tester.view.physicalSize = Size(w, 900);
        tester.view.devicePixelRatio = 1.0;
        addTearDown(tester.view.reset);
        for (final screen in <Widget>[
          const SignInScreen(),
          const SignUpScreen(),
          const SettingsScreen(),
        ]) {
          await tester.pumpWidget(
            ProviderScope(
              overrides: [
                authRepositoryProvider.overrideWithValue(FakeAuthRepository()),
                settingsRepositoryProvider.overrideWithValue(_Settings()),
                themeModeStoreProvider.overrideWithValue(_Memory()),
              ],
              child: MaterialApp(theme: AppTheme.dark(), home: screen),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull, reason: '$screen at $w');
        }
      },
    );
  }

  testWidgets('Appearance row persists the choice and applies it at once', (
    tester,
  ) async {
    final store = _Memory();
    tester.view.physicalSize = const Size(390, 1400);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          settingsRepositoryProvider.overrideWithValue(_Settings()),
          themeModeStoreProvider.overrideWithValue(store),
        ],
        child: Consumer(
          builder: (context, ref, _) => MaterialApp(
            theme: AppTheme.light(),
            darkTheme: AppTheme.dark(),
            themeMode: ref.watch(themeModeProvider),
            home: const SettingsScreen(),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    Color ground() => Theme.of(
      tester.element(find.byType(SettingsScreen)),
    ).extension<TubaliColors>()!.ground;
    expect(ground(), l.ground);
    expect(
      find.textContaining('Follow my phone uses your phone'),
      findsOneWidget,
    );

    await tester.tap(find.byKey(const Key('appearance-dark')));
    await tester.pumpAndSettle();
    expect(ground(), d.ground);
    expect(store.value, ThemeMode.dark);
    expect(find.textContaining('Dark is stored on this phone'), findsOneWidget);

    await tester.tap(find.byKey(const Key('appearance-system')));
    await tester.pumpAndSettle();
    expect(store.value, ThemeMode.system);
  });
}
