import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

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
  String? startupError;

  bool get loggedIn => user != null;

  Future<void> start() async {
    final prefs = await SharedPreferences.getInstance();
    tamil = prefs.getBool('tamil') ?? false;
    Api.instance.onLoggedOut = () {
      user = null;
      notifyListeners();
    };
    try {
      config = await Api.instance.get('config');
      startupError = null;
    } on ApiError catch (e) {
      startupError = e.message;
    }
    if (await Api.instance.loadToken() != null) {
      try {
        final r = await Api.instance.get('me', {'role': role.api});
        user = Map<String, dynamic>.from(r['user'] as Map);
      } on ApiError catch (e) {
        if (!e.needsLogin) startupError ??= e.message;
      }
    }
    ready = true;
    notifyListeners();
  }

  int get minBuild => (config['min_app_build'] as num?)?.toInt() ?? 1;
  bool get mustUpdate => minBuild > AppConfig.build;

  Future<void> loggedInWith(Map<String, dynamic> r) async {
    await Api.instance.saveToken('${r['token']}');
    user = Map<String, dynamic>.from(r['user'] as Map);
    notifyListeners();
  }

  void setUser(Map<String, dynamic> u) {
    user = u;
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await Api.instance.post('logout');
    } catch (_) {}
    await Api.instance.clearToken();
    user = null;
    notifyListeners();
  }

  Future<void> setTamil(bool v) async {
    tamil = v;
    (await SharedPreferences.getInstance()).setBool('tamil', v);
    notifyListeners();
  }
}

/// Gives every screen access to the [Session] (rebuilds on change).
class SessionScope extends InheritedNotifier<Session> {
  const SessionScope({super.key, required Session session, required super.child}) : super(notifier: session);
  static Session of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<SessionScope>()!.notifier!;
  static Session read(BuildContext context) => context.getInheritedWidgetOfExactType<SessionScope>()!.notifier!;
}
