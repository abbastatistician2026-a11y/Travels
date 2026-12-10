/// Build-time settings. Override with --dart-define, e.g.
///   flutter build appbundle --flavor pilot -t lib/main_pilot.dart --dart-define=API=https://...
class AppConfig {
  /// UniGo website (the app talks to `<site>/api/app.php`).
  static const String site = String.fromEnvironment('API', defaultValue: 'https://unigo.unicorntravelandtourism.com');

  /// Google OAuth *Web* client ID (same value as Admin → Site settings → Mobile apps).
  /// If empty, the app reads it from the server at start-up.
  static const String googleServerClientId = String.fromEnvironment('GOOGLE_SERVER_CLIENT_ID');

  /// Increase for every Play Store upload (must match pubspec "version: x.y.z+BUILD").
  static const int build = int.fromEnvironment('BUILD', defaultValue: 1);
}

enum AppRole { passenger, pilot }

extension AppRoleApi on AppRole {
  String get api => this == AppRole.pilot ? 'pilot' : 'customer';
  String get appName => this == AppRole.pilot ? 'UniGo Pilot' : 'UniGo';
}
