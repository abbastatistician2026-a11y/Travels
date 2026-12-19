// ignore_for_file: deprecated_member_use
// Phone alerts: Firebase push (when set up) + local notifications from the app's own checks.
// Uses the FCM registration token (still the default on Android; "registration by FID" is opt-in and left off).
import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import 'api.dart';
import 'config.dart';

/// Push messages that arrive while the app is closed are shown by Android itself (they carry a notification).
@pragma('vm:entry-point')
Future<void> _bgMessage(RemoteMessage m) async {}

class Alerts with WidgetsBindingObserver {
  Alerts._();
  static final Alerts instance = Alerts._();

  final _local = FlutterLocalNotificationsPlugin();
  bool _ready = false, _fb = false;
  final Completer<void> _initDone = Completer<void>();
  String? token;
  bool _foreground = true;
  int _nextId = 100;

  /// Booking / trip the user tapped in an alert: {'booking': id, 'kind': ..., 'role': ...}. Shells listen to this.
  final opened = ValueNotifier<Map<String, String>?>(null);

  /// Called with (title, body, kind) when a push arrives while the app is open (shown as an in-app pop-up).
  void Function(String title, String body, String kind)? onForeground;

  static const _channel = AndroidNotificationChannel('unigo_alerts', 'Trips and requests',
      description: 'New ride requests, accepted, confirmed and cancelled trips', importance: Importance.high);

  bool get firebaseOn => _fb;
  bool get foreground => _foreground;

  Future<void> init(AppRole role) async {
    if (_ready || kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      if (!_initDone.isCompleted) _initDone.complete();
      return;
    }
    try {
      await _init(role);
    } finally {
      if (!_initDone.isCompleted) _initDone.complete();
    }
  }

  /// Firebase IDs: built into the app (GitHub variables) or, if not, read from the server
  /// (uploaded once in UniGo Admin → Site settings → App notifications).
  Future<FirebaseOptions?> _options(AppRole role) async {
    if (AppConfig.firebase) {
      return const FirebaseOptions(
          apiKey: AppConfig.fbApiKey, appId: AppConfig.fbAppId, messagingSenderId: AppConfig.fbSenderId, projectId: AppConfig.fbProjectId);
    }
    try {
      final c = await Api.instance.get('config');
      final f = c['firebase'];
      if (f is! Map) return null;
      final appId = (f['app_ids'] is Map ? f['app_ids'][role == AppRole.pilot ? 'pilot' : 'passenger'] : null)?.toString() ?? '';
      final key = f['api_key']?.toString() ?? '', sender = f['sender_id']?.toString() ?? '', project = f['project_id']?.toString() ?? '';
      if (appId.isEmpty || key.isEmpty || sender.isEmpty || project.isEmpty) return null;
      return FirebaseOptions(apiKey: key, appId: appId, messagingSenderId: sender, projectId: project);
    } catch (e) {
      debugPrint('alerts: no firebase config $e');
      return null;
    }
  }

  Future<void> _init(AppRole role) async {
    _ready = true;
    WidgetsBinding.instance.addObserver(this);
    try {
      await _local.initialize(
        settings: const InitializationSettings(android: AndroidInitializationSettings('@drawable/ic_stat_unigo')),
        onDidReceiveNotificationResponse: (r) => _open(r.payload),
      );
      await _local.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()?.createNotificationChannel(_channel);
      final launch = await _local.getNotificationAppLaunchDetails();
      if (launch?.didNotificationLaunchApp == true) _open(launch?.notificationResponse?.payload);
    } catch (e) {
      debugPrint('alerts: local init failed $e');
    }
    final options = await _options(role);
    if (options == null) return;
    try {
      if (Firebase.apps.isEmpty) await Firebase.initializeApp(options: options);
      FirebaseMessaging.onBackgroundMessage(_bgMessage);
      FirebaseMessaging.onMessage.listen((m) {
        final n = m.notification;
        if (n == null) return;
        if (_foreground) {
          onForeground?.call(n.title ?? '', n.body ?? '', m.data['kind'] ?? '');
        } else {
          show(n.title ?? 'UniGo', n.body ?? '', m.data);
        }
      });
      FirebaseMessaging.onMessageOpenedApp.listen((m) => _openData(m.data));
      final first = await FirebaseMessaging.instance.getInitialMessage();
      if (first != null) _openData(first.data);
      _fb = true;
    } catch (e) {
      debugPrint('alerts: firebase init failed $e');
    }
  }

  /// After login: ask for permission (Android 13+) and tell the server where to send alerts.
  Future<void> register(String role, bool tamil) async {
    await _initDone.future.timeout(const Duration(seconds: 20), onTimeout: () {});
    if (!_ready) return;
    try {
      await _local.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()?.requestNotificationsPermission();
    } catch (_) {}
    if (!_fb) return;
    try {
      token = await FirebaseMessaging.instance.getToken();
      if (token != null) await Api.instance.post('push.register', {'role': role, 'token': token, 'tamil': tamil ? '1' : '0'});
      FirebaseMessaging.instance.onTokenRefresh.listen((t) {
        token = t;
        Api.instance.post('push.register', {'role': role, 'token': t, 'tamil': tamil ? '1' : '0'}).catchError((_) => <String, dynamic>{});
      });
    } catch (e) {
      debugPrint('alerts: token failed $e');
    }
  }

  /// A notification on the phone (used when the app is in the background and Firebase is not sending it).
  Future<void> show(String title, String body, [Map<String, dynamic> data = const {}]) async {
    if (!_ready) return;
    try {
      await _local.show(
        id: _nextId++,
        title: title,
        body: body,
        notificationDetails: NotificationDetails(
            android: AndroidNotificationDetails(_channel.id, _channel.name,
                channelDescription: _channel.description, importance: Importance.high, priority: Priority.high,
                icon: '@drawable/ic_stat_unigo', color: const Color(0xFFD4A23A))),
        payload: data.entries.map((e) => '${e.key}=${e.value}').join('&'),
      );
    } catch (e) {
      debugPrint('alerts: show failed $e');
    }
  }

  void _open(String? payload) {
    if (payload == null || payload.isEmpty) return;
    _openData(Uri.splitQueryString(payload));
  }

  void _openData(Map<String, dynamic> d) {
    if (d.isEmpty) return;
    opened.value = d.map((k, v) => MapEntry(k, '$v'));
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) => _foreground = state == AppLifecycleState.resumed;
}
