import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:maigida_mobile/app/locale.dart';
import 'package:maigida_mobile/app/router/app_router.dart';
import 'package:maigida_mobile/app/theme/app_theme.dart';
import 'package:maigida_mobile/app/theme/theme_mode.dart';
import 'package:maigida_mobile/app/theme/design_tokens.dart';
import 'package:maigida_mobile/core/widgets/tubali_painters.dart';

class MaiGidaApp extends ConsumerWidget {
  const MaiGidaApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(appRouterProvider);
    return MaterialApp.router(
      title: 'MaiGida',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      themeMode: ref.watch(themeModeProvider),
      locale: kAppLocale,
      supportedLocales: const [kAppLocale],
      localizationsDelegates: kAppLocalizationsDelegates,
      routerConfig: router,
      builder: (context, child) => AppFrame(child: child!),
    );
  }
}

/// Phones (under 600 dp wide) fill the screen. Wider screens keep a centred 390 column.
// shortcut: no desktop layout yet, so wide screens get the phone column; replace when a desktop mock exists.
class AppFrame extends StatelessWidget {
  const AppFrame({super.key, required this.child});

  final Widget child;

  static const double phoneBreakpoint = 600;

  @override
  Widget build(BuildContext context) {
    // The mock's `.phone` ground: plaster with a dotted texture. Scaffolds are transparent
    // (see AppTheme) so every screen shows it.
    final c = context.tubali;
    final ground = ColoredBox(
      color: c.ground,
      child: CustomPaint(painter: PlasterDotsPainter(c.dots), child: child),
    );
    // System bars follow the theme: light icons on a dark ground, dark icons on a light one.
    final icons = c.isDark ? Brightness.light : Brightness.dark;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: icons,
        statusBarBrightness: c.isDark ? Brightness.dark : Brightness.light,
        systemNavigationBarColor: c.ground,
        systemNavigationBarIconBrightness: icons,
      ),
      child: _frame(context, c, ground),
    );
  }

  Widget _frame(BuildContext context, TubaliColors c, Widget ground) {
    if (MediaQuery.sizeOf(context).width < phoneBreakpoint) {
      return ground;
    }

    return ColoredBox(
      color: c.plasterDeep,
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 390),
          child: ground,
        ),
      ),
    );
  }
}
