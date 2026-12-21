// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'core/alerts.dart';
import 'core/config.dart';
import 'core/i18n.dart';
import 'core/session.dart';
import 'screens/intro_screens.dart';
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
  unawaited(Alerts.instance.init(role));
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

/// Showcase loading screen → (update needed) → language (first run) → login → the app.
class _Gate extends StatelessWidget {
  const _Gate();
  // Smooth fade between the loading screen, language choice, login and the app.
  // Each page is built once here, so the page fading out never changes into another one.
  @override
  Widget build(BuildContext context) {
    final (name, page) = _page(context);
    return AnimatedSwitcher(duration: const Duration(milliseconds: 450), child: KeyedSubtree(key: ValueKey(name), child: page));
  }

  (String, Widget) _page(BuildContext context) {
    final s = SessionScope.of(context);
    if (!s.ready) return ('splash', const ShowcaseSplash());
    if (s.mustUpdate) {
      return ('update', Scaffold(
        body: ErrorView(context.tr('A new version of ${s.role.appName} is available. Please update the app from the Play Store.',
            '${s.role.appName}-இன் புதிய பதிப்பு வந்துள்ளது. Play Store-இல் அப்டேட் பண்ணுங்க.')),
      ));
    }
    if (s.config.isEmpty && s.startupError != null && !s.loggedIn) {
      return ('error', Scaffold(body: ErrorView(s.startupError!, onRetry: s.retry)));
    }
    if (!s.loggedIn && s.savedLogin) {
      // Logged in on this phone, but the account can't be opened right now — never show the login screen for that.
      return ('wait', Scaffold(
        body: SafeArea(
          child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
            Expanded(child: ErrorView(s.blockedMessage ?? s.startupError ?? context.tr('Could not reach UniGo. Please try again.', 'UniGo-வை அணுக முடியவில்லை. மீண்டும் முயற்சிக்கவும்.'), onRetry: s.retry)),
            TextButton(onPressed: s.logout, child: Text(context.tr('Log out', 'வெளியேறு'))),
            const SizedBox(height: 16),
          ]),
        ),
      ));
    }
    if (!s.loggedIn) return s.langChosen ? ('login', const LoginScreen()) : ('lang', const LanguageScreen());
    return ('app', s.role == AppRole.pilot ? const PilotShell() : const PassengerShell());
  }
}
