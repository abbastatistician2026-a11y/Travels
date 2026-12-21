import 'dart:convert';

import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'alerts.dart';
import 'api.dart';
import 'config.dart';

/// App-wide state: who is logged in, server settings and the language.
class Session extends ChangeNotifier {
  Session(this.role);
  final AppRole role;

  Map<String, dynamic> config = {};
  Map<String, dynamic>? user;
  bool ready = false;
  bool tamil = false;
  /// English / Tamil picked once on the first run, before the login screen.
  bool langChosen = false;
  /// 'system' (same as the phone, default), 'light' or 'dark'.
  String theme = 'system';
  String? startupError;
  /// A login is saved on this phone (kept until Log out, app data cleared or reinstall).
  bool savedLogin = false;
  /// Server message when the account can't be used right now (e.g. Pilot still under review).
  String? blockedMessage;

  bool get loggedIn => user != null;

  static const _userKey = 'last_user_json';
  Future<void> _cacheUser() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      if (user == null) {
        await prefs.remove(_userKey);
      } else {
        await prefs.setString(_userKey, jsonEncode(user));
      }
    } catch (_) {}
  }

  Future<void> start() async {
    // The showcase loading screen stays at least this long, so it can be seen.
    final minSplash = Future<void>.delayed(const Duration(milliseconds: 2600));
    try {
      final prefs = await SharedPreferences.getInstance();
      tamil = prefs.getBool('tamil') ?? false;
      langChosen = prefs.getBool('lang_chosen') ?? prefs.containsKey('tamil');
      theme = prefs.getString('theme') ?? 'system';
    } catch (_) {}
    Api.instance.onLoggedOut = () {
      user = null;
      savedLogin = false;
      notifyListeners();
      _cacheUser();
    };
    try {
      config = await Api.instance.get('config');
      startupError = null;
    } on ApiError catch (e) {
      startupError = e.message;
    }
    String? token;
    for (var i = 0; i < 2 && token == null; i++) {
      try {
        token = await Api.instance.loadToken();
        break;
      } catch (_) {
        // Secure storage busy / unreadable for a moment: try once more, and never wipe the saved login here.
        await Future<void>.delayed(const Duration(milliseconds: 400));
      }
    }
    savedLogin = token != null && token.isNotEmpty;
    blockedMessage = null;
    if (savedLogin) {
      try {
        final r = await Api.instance.get('me', {'role': role.api});
        user = Map<String, dynamic>.from(r['user'] as Map);
        await _cacheUser();
      } on ApiError catch (e) {
        if (e.needsLogin) {
          savedLogin = false;   // the server really ended this login
        } else if (e.code == 'blocked') {
          blockedMessage = e.message;
        } else {
          // No internet / slow server: open the app with the last known account instead of asking to log in again.
          try {
            final cached = (await SharedPreferences.getInstance()).getString(_userKey);
            if (cached != null) user = Map<String, dynamic>.from(jsonDecode(cached) as Map);
          } catch (_) {}
          if (user == null) startupError ??= e.message;
        }
      }
    }
    await minSplash;
    ready = true;
    notifyListeners();
  }

  /// "Try again" on the start-up error screen: show the splash while it reloads.
  Future<void> retry() {
    ready = false;
    notifyListeners();
    return start();
  }

  int get minBuild => (config['min_app_build'] as num?)?.toInt() ?? 1;
  bool get mustUpdate => minBuild > AppConfig.build;

  Future<void> loggedInWith(Map<String, dynamic> r) async {
    await Api.instance.saveToken('${r['token']}');
    user = Map<String, dynamic>.from(r['user'] as Map);
    savedLogin = true;
    blockedMessage = null;
    notifyListeners();
    await _cacheUser();
  }

  void setUser(Map<String, dynamic> u) {
    user = u;
    notifyListeners();
    _cacheUser();
  }

  Future<void> logout() async {
    try {
      await Api.instance.post('logout', {'push_token': Alerts.instance.token ?? ''});
    } catch (_) {}
    await Api.instance.clearToken();
    user = null;
    savedLogin = false;
    blockedMessage = null;
    notifyListeners();
    await _cacheUser();
  }

  Future<void> setTheme(String v) async {
    theme = const ['light', 'dark'].contains(v) ? v : 'system';
    notifyListeners();
    (await SharedPreferences.getInstance()).setString('theme', theme);
  }

  Future<void> setTamil(bool v) async {
    tamil = v;
    langChosen = true;
    notifyListeners();
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool('tamil', v);
    await prefs.setBool('lang_chosen', true);
  }
}

/// Gives every screen access to the [Session] (rebuilds on change).
class SessionScope extends InheritedNotifier<Session> {
  const SessionScope({super.key, required Session session, required super.child}) : super(notifier: session);
  static Session of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<SessionScope>()!.notifier!;
  static Session read(BuildContext context) => context.getInheritedWidgetOfExactType<SessionScope>()!.notifier!;
}
