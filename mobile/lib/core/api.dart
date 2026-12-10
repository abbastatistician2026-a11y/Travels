import 'dart:async';
import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import 'config.dart';

/// An error from the server, with field messages for forms.
class ApiError implements Exception {
  ApiError(this.message, {this.status = 0, this.fields = const {}, this.code = ''});
  final String message;
  final int status;
  final Map<String, String> fields;
  final String code;
  bool get needsLogin => status == 401 || code == 'login';
  @override
  String toString() => message;
}

/// Talks to `<site>/api/app.php`. The login token is kept in the phone's secure storage (Android Keystore).
class Api {
  Api._();
  static final Api instance = Api._();

  static const _storage = FlutterSecureStorage();
  static const _tokenKey = 'unigo_token';
  final http.Client _http = http.Client();
  String? _token;

  /// Called when the server says the login is no longer valid.
  void Function()? onLoggedOut;

  Future<String?> loadToken() async => _token = await _storage.read(key: _tokenKey);
  Future<void> saveToken(String t) async {
    _token = t;
    await _storage.write(key: _tokenKey, value: t);
  }

  Future<void> clearToken() async {
    _token = null;
    await _storage.delete(key: _tokenKey);
  }

  bool get hasToken => _token != null && _token!.isNotEmpty;

  Uri _uri(String action, [Map<String, String>? query]) =>
      Uri.parse('${AppConfig.site}/api/app.php').replace(queryParameters: {'a': action, ...?query});

  Future<Map<String, dynamic>> get(String action, [Map<String, String>? query]) =>
      _send(() => _http.get(_uri(action, query), headers: _headers()));

  Future<Map<String, dynamic>> post(String action, [Map<String, dynamic>? body]) =>
      _send(() => _http.post(_uri(action), headers: _headers(), body: jsonEncode(body ?? {})));

  Map<String, String> _headers() => {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        if (hasToken) 'X-UniGo-Token': _token!,
      };

  Future<Map<String, dynamic>> _send(Future<http.Response> Function() call) async {
    http.Response r;
    try {
      r = await call().timeout(const Duration(seconds: 25));
    } on TimeoutException {
      throw ApiError('The internet is slow. Please try again.');
    } catch (_) {
      throw ApiError('No internet connection. Please check and try again.');
    }
    Map<String, dynamic> j;
    try {
      j = jsonDecode(utf8.decode(r.bodyBytes)) as Map<String, dynamic>;
    } catch (_) {
      throw ApiError('Server error (${r.statusCode}). Please try again later.', status: r.statusCode);
    }
    if (j['ok'] == true) return j;
    final fields = <String, String>{};
    if (j['fields'] is Map) {
      (j['fields'] as Map).forEach((k, v) => fields['$k'] = '$v');
    }
    final err = ApiError('${j['error'] ?? 'Something went wrong.'}', status: r.statusCode, fields: fields, code: '${j['code'] ?? ''}');
    if (err.needsLogin && hasToken) {
      await clearToken();
      onLoggedOut?.call();
    }
    throw err;
  }
}
