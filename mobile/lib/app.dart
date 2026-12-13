// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'core/config.dart';
import 'core/i18n.dart';
import 'core/session.dart';
import 'screens/login_screen.dart';
import 'screens/passenger/passenger_shell.dart';
import 'screens/pilot/pilot_shell.dart';
import 'ui/theme.dart';
import 'ui/widgets.dart';

Future<void> runUniGo(AppRole role) async {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(statusBarColor: Colors.transparent));
  final session = Session(role);
  runApp(UniGoApp(session: session));
  await session.start();
}

class UniGoApp extends StatelessWidget {
  const UniGoApp({super.key, required this.session});
  final Session session;
  @override
  Widget build(BuildContext context) => SessionScope(
        session: session,
        child: ListenableBuilder(
          listenable: session,
          builder: (context, _) => MaterialApp(
            title: session.role.appName,
            debugShowCheckedModeBanner: false,
            theme: appTheme(),
            darkTheme: appTheme(dark: true),
            // Light, dark, or the same as the phone (default) — Account → Settings.
            themeMode: {'light': ThemeMode.light, 'dark': ThemeMode.dark}[session.theme] ?? ThemeMode.system,
            home: const _Gate(),
          ),
        ),
      );
}

/// Splash → (update needed) → login → the app.
class _Gate extends StatelessWidget {
  const _Gate();
  @override
  Widget build(BuildContext context) {
    final s = SessionScope.of(context);
    if (!s.ready) {
      return Scaffold(
        backgroundColor: Brand.navy,
        body: Center(child: Column(mainAxisSize: MainAxisSize.min, children: [
          Image.asset('assets/unigo-logo.png', width: 210),
          const SizedBox(height: 26),
          const CircularProgressIndicator(color: Brand.gold),
        ])),
      );
    }
    if (s.mustUpdate) {
      return Scaffold(
        body: ErrorView(context.tr('A new version of ${s.role.appName} is available. Please update the app from the Play Store.',
            '${s.role.appName}-இன் புதிய பதிப்பு வந்துள்ளது. Play Store-இல் அப்டேட் பண்ணுங்க.')),
      );
    }
    if (s.config.isEmpty && s.startupError != null && !s.loggedIn) {
      return Scaffold(body: ErrorView(s.startupError!, onRetry: s.retry));
    }
    if (!s.loggedIn) return const LoginScreen();
    return s.role == AppRole.pilot ? const PilotShell() : const PassengerShell();
  }
}
