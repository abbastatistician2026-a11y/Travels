// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

class Brand {
  static const navy = Color(0xFF14213D);
  static const navy2 = Color(0xFF0A1128);
  static const gold = Color(0xFFD4A23A);
  static const gold2 = Color(0xFFF6D47A);
  static const cream = Color(0xFFFBF8F1);
  static const line = Color(0xFFE9E5DA);
  static const muted = Color(0xFF6B7280);
  static const green = Color(0xFF16A34A);
  static const red = Color(0xFFDC2626);
}

/// Dark-theme colours (same navy + gold brand).
class BrandDark {
  static const bg = Color(0xFF0B1220);
  static const card = Color(0xFF131C2E);
  static const soft = Color(0xFF1B2538);
  static const line = Color(0xFF2A3650);
  static const head = Color(0xFFF3F4F6);
}

/// Colours that follow the light / dark theme.
extension ThemeColors on BuildContext {
  bool get isDark => Theme.of(this).brightness == Brightness.dark;
  Color get head => isDark ? BrandDark.head : Brand.navy;
  Color get soft => isDark ? BrandDark.soft : Brand.cream;
  Color get cardBg => isDark ? BrandDark.card : Colors.white;
}

ThemeData appTheme({bool dark = false}) {
  final scheme = dark
      ? ColorScheme.fromSeed(seedColor: Brand.navy, brightness: Brightness.dark, primary: Brand.gold2, onPrimary: Brand.navy2,
          secondary: Brand.gold, surface: BrandDark.card)
      : ColorScheme.fromSeed(seedColor: Brand.navy, primary: Brand.navy, secondary: Brand.gold, surface: Colors.white);
  final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(14));
  // Every button: shrinks a little and gives a light vibration when pressed.
  Widget fx(BuildContext context, Set<WidgetState> states, Widget? child) => PressFx(pressed: states.contains(WidgetState.pressed), child: child);
  final line = dark ? BrandDark.line : Brand.line;
  final card = dark ? BrandDark.card : Colors.white;
  return ThemeData(
    useMaterial3: true,
    brightness: dark ? Brightness.dark : Brightness.light,
    colorScheme: scheme,
    scaffoldBackgroundColor: dark ? BrandDark.bg : Brand.cream,
    cardColor: card,
    dividerColor: line,
    appBarTheme: const AppBarTheme(backgroundColor: Brand.navy, foregroundColor: Colors.white, centerTitle: false, elevation: 0),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(backgroundColor: Brand.gold, foregroundColor: Brand.navy2, minimumSize: const Size(64, 52),
          shape: shape, textStyle: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16))
          .copyWith(foregroundBuilder: fx, elevation: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.pressed) ? 0 : 1)),
    ),
    textButtonTheme: TextButtonThemeData(style: const ButtonStyle().copyWith(foregroundBuilder: fx)),
    elevatedButtonTheme: ElevatedButtonThemeData(style: const ButtonStyle().copyWith(foregroundBuilder: fx)),
    iconButtonTheme: IconButtonThemeData(style: const ButtonStyle().copyWith(foregroundBuilder: fx)),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(foregroundColor: dark ? BrandDark.head : Brand.navy, minimumSize: const Size(64, 48), shape: shape,
          side: BorderSide(color: line, width: 1.5), textStyle: const TextStyle(fontWeight: FontWeight.w700))
          .copyWith(foregroundBuilder: fx),
    ),
    // Sparkling ripple on every tap, smooth fade-through between screens.
    splashFactory: InkSparkle.splashFactory,
    pageTransitionsTheme: const PageTransitionsTheme(builders: {
      TargetPlatform.android: FadeForwardsPageTransitionsBuilder(),
    }),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      errorMaxLines: 4,
      helperMaxLines: 3,
      fillColor: card,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: line)),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: line)),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Brand.gold, width: 2)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    cardTheme: CardThemeData(color: card, elevation: 0, margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: line))),
    chipTheme: ChipThemeData(side: BorderSide(color: line)),
    navigationBarTheme: NavigationBarThemeData(backgroundColor: card, indicatorColor: dark ? Brand.gold : Brand.gold2),
  );
}

/// Press feedback used by every button: a quick shrink + light vibration.
class PressFx extends StatefulWidget {
  const PressFx({super.key, required this.pressed, this.child});
  final bool pressed;
  final Widget? child;
  @override
  State<PressFx> createState() => _PressFxState();
}

class _PressFxState extends State<PressFx> {
  @override
  void didUpdateWidget(PressFx old) {
    super.didUpdateWidget(old);
    if (widget.pressed && !old.pressed) HapticFeedback.selectionClick();
  }

  @override
  Widget build(BuildContext context) => AnimatedScale(
        scale: widget.pressed ? .93 : 1,
        duration: const Duration(milliseconds: 110),
        curve: Curves.easeOut,
        child: widget.child,
      );
}

/// Wraps any tappable card or tile: it sinks a little while pressed (with a light vibration).
class Press extends StatefulWidget {
  const Press({super.key, required this.child, this.onTap, this.scale = .97});
  final Widget child;
  final VoidCallback? onTap;
  final double scale;
  @override
  State<Press> createState() => _PressState();
}

class _PressState extends State<Press> {
  bool _down = false;
  void _set(bool v) {
    if (v == _down) return;
    if (v) HapticFeedback.selectionClick();
    setState(() => _down = v);
  }

  @override
  Widget build(BuildContext context) => Listener(
        onPointerDown: (_) => _set(true),
        onPointerUp: (_) => _set(false),
        onPointerCancel: (_) => _set(false),
        child: AnimatedScale(
          scale: _down ? widget.scale : 1,
          duration: const Duration(milliseconds: 120),
          curve: Curves.easeOut,
          child: widget.onTap == null ? widget.child : GestureDetector(onTap: widget.onTap, behavior: HitTestBehavior.opaque, child: widget.child),
        ),
      );
}

/// Slides and fades a widget in when it first appears (use [index] to stagger list items).
class FadeIn extends StatefulWidget {
  const FadeIn({super.key, required this.child, this.index = 0});
  final Widget child;
  final int index;
  @override
  State<FadeIn> createState() => _FadeInState();
}

class _FadeInState extends State<FadeIn> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 420));
  @override
  void initState() {
    super.initState();
    Future.delayed(Duration(milliseconds: 40 * widget.index.clamp(0, 10)), () { if (mounted) _c.forward(); });
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final a = CurvedAnimation(parent: _c, curve: Curves.easeOutCubic);
    return FadeTransition(opacity: a, child: SlideTransition(position: Tween(begin: const Offset(0, .08), end: Offset.zero).animate(a), child: widget.child));
  }
}
