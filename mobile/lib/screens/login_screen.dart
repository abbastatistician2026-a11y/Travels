// ignore_for_file: deprecated_member_use
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:google_sign_in/google_sign_in.dart';

import '../core/api.dart';
import '../core/config.dart';
import '../core/i18n.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'pilot/pilot_register_screen.dart';

/// Log in with Google or with a 6-digit code sent to the email. Same screen for both apps.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});
  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController();
  final _code = TextEditingController();
  bool _codeSent = false;
  String? _emailErr, _codeErr, _info, _blocked;
  static bool _googleReady = false;
  bool _verifying = false;

  String get _googleId {
    final s = SessionScope.read(context);
    return AppConfig.googleServerClientId.isNotEmpty ? AppConfig.googleServerClientId : '${s.config['google_client_id'] ?? ''}';
  }

  bool get _googleOn => !kIsWeb && _googleId.isNotEmpty;

  Future<void> _sendCode() async {
    final s = SessionScope.read(context);
    final email = _email.text.trim().toLowerCase();
    if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(email)) {
      setState(() => _emailErr = context.tr('Enter a valid email address', 'சரியான இமெயில் முகவரி போடுங்க'));
      return;
    }
    setState(() => _emailErr = null);
    try {
      final r = await Api.instance.post('auth.email_send', {'email': email, 'role': s.role.api});
      if (!mounted) return;
      setState(() {
        _codeSent = true;
        _info = '${r['message']}';
        if (r['dev_code'] != null) _info = '$_info  (TEST: ${r['dev_code']})';
      });
    } on ApiError catch (e) {
      if (mounted) setState(() => _emailErr = e.message);
    }
  }

  Future<void> _verify() async {
    final s = SessionScope.read(context);
    final code = _code.text.replaceAll(RegExp(r'\D'), '');
    if (code.length != 6) {
      setState(() => _codeErr = context.tr('Enter the 6-digit code', '6 இலக்க கோடை போடுங்க'));
      return;
    }
    // The code field submits by itself at 6 digits; don't send it twice if the button is also tapped.
    if (_verifying) return;
    _verifying = true;
    try {
      final r = await Api.instance.post('auth.email_verify',
          {'email': _email.text.trim().toLowerCase(), 'code': code, 'role': s.role.api, 'device': 'android'});
      await _done(r);
    } on ApiError catch (e) {
      if (mounted) setState(() => _codeErr = e.message);
    } finally {
      _verifying = false;
    }
  }

  Future<void> _google() async {
    final s = SessionScope.read(context);
    try {
      final g = GoogleSignIn.instance;
      if (!_googleReady) {
        await g.initialize(serverClientId: _googleId);
        _googleReady = true;
      }
      final acct = await g.authenticate();
      final idToken = acct.authentication.idToken;
      if (idToken == null) throw ApiError('Google did not return a login. Please use the email code.');
      final r = await Api.instance.post('auth.google', {'id_token': idToken, 'role': s.role.api, 'device': 'android'});
      await g.signOut();   // we keep our own login; next time the account picker shows again
      await _done(r);
    } on GoogleSignInException catch (e) {
      if (e.code != GoogleSignInExceptionCode.canceled && mounted) {
        toast(context, context.tr('Google login failed. Please use the email code.', 'Google லாகின் ஆகவில்லை. இமெயில் கோடு பயன்படுத்துங்க.'), error: true);
      }
    } on ApiError catch (e) {
      if (mounted) toast(context, e.message, error: true);
    }
  }

  Future<void> _done(Map<String, dynamic> r) async {
    final s = SessionScope.read(context);
    if (r['token'] != null) {
      await s.loggedInWith(r);
      return;
    }
    if (r['register'] == true && mounted) {
      await Navigator.of(context).push(MaterialPageRoute(
          builder: (_) => PilotRegisterScreen(ticket: '${r['ticket']}', email: '${r['email']}', name: '${r['name'] ?? ''}')));
      return;
    }
    if (r['blocked'] == true && mounted) setState(() => _blocked = '${r['message']}');
  }

  @override
  void dispose() {
    _email.dispose();
    _code.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = SessionScope.of(context);
    final pilot = s.role == AppRole.pilot;
    return Scaffold(
      backgroundColor: Brand.navy,
      body: SafeArea(
        child: ListView(padding: const EdgeInsets.fromLTRB(22, 28, 22, 22), children: [
          Row(children: [
            Image.asset('assets/unigo-logo.png', height: 40),
            const Spacer(),
            TextButton(
              onPressed: () => s.setTamil(!s.tamil),
              style: TextButton.styleFrom(foregroundColor: Brand.gold2),
              child: Text(s.tamil ? 'English' : 'தமிழ்'),
            ),
          ]),
          const SizedBox(height: 26),
          Text(
            pilot ? context.tr('Drive with UniGo', 'UniGo-வுடன் ஓட்டுங்க') : context.tr('Namma ooru share taxi', 'இது நம்ம ஊரு ஷேர் டாக்ஸி'),
            style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w800, height: 1.2),
          ),
          const SizedBox(height: 8),
          Text(
            pilot
                ? context.tr('Pilots: log in to see your trips, requests and earnings.', 'பைலட்ஸ்: உங்க ட்ரிப்ஸ், கோரிக்கைகள், வருமானம் பார்க்க லாகின் பண்ணுங்க.')
                : context.tr('Book · Share · Travel. Seats, airport drops and full cabs.', 'புக் பண்ணுங்க · ஷேர் பண்ணுங்க · டிராவல் பண்ணுங்க.'),
            style: const TextStyle(color: Colors.white70, fontSize: 15),
          ),
          const SizedBox(height: 28),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(22)),
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              if (_blocked != null) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(12)),
                  child: Text(_blocked!, style: const TextStyle(color: Color(0xFF92400E))),
                ),
                const SizedBox(height: 14),
              ],
              if (_googleOn) ...[
                OutlinedButton.icon(
                  onPressed: _google,
                  icon: const Text('G', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 20, color: Color(0xFF4285F4))),
                  label: Text(context.tr('Continue with Google', 'Google மூலம் தொடருங்க')),
                ),
                const SizedBox(height: 14),
                Row(children: [
                  const Expanded(child: Divider()),
                  Padding(padding: const EdgeInsets.symmetric(horizontal: 10), child: Text(context.tr('or with email', 'அல்லது இமெயில்'), style: const TextStyle(color: Brand.muted))),
                  const Expanded(child: Divider()),
                ]),
                const SizedBox(height: 14),
              ],
              TextField(
                controller: _email,
                enabled: !_codeSent,
                keyboardType: TextInputType.emailAddress,
                autofillHints: const [AutofillHints.email],
                decoration: InputDecoration(labelText: context.tr('Email address', 'இமெயில் முகவரி'), prefixIcon: const Icon(Icons.mail_outline), errorText: _emailErr),
              ),
              const SizedBox(height: 12),
              if (!_codeSent)
                BigButton(context.tr('Send login code', 'லாகின் கோடு அனுப்பு'), onPressed: _sendCode, icon: Icons.send_rounded)
              else ...[
                if (_info != null) Padding(padding: const EdgeInsets.only(bottom: 10), child: Text(_info!, style: const TextStyle(color: Brand.green))),
                TextField(
                  controller: _code,
                  autofocus: true,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  autofillHints: const [AutofillHints.oneTimeCode],
                  style: const TextStyle(fontSize: 22, letterSpacing: 6, fontWeight: FontWeight.w700),
                  decoration: InputDecoration(labelText: context.tr('6-digit code', '6 இலக்க கோடு'), counterText: '', errorText: _codeErr),
                  onChanged: (v) {
                    if (v.length == 6) _verify();
                  },
                ),
                const SizedBox(height: 12),
                BigButton(context.tr('Verify & continue', 'சரிபார்த்து தொடருங்க'), onPressed: _verify),
                TextButton(
                  onPressed: () => setState(() {
                    _codeSent = false;
                    _code.clear();
                    _codeErr = null;
                  }),
                  child: Text(context.tr('Change email / send again', 'இமெயில் மாற்ற / மீண்டும் அனுப்ப')),
                ),
              ],
            ]),
          ),
          const SizedBox(height: 18),
          Text(
            context.tr('By continuing you agree to the UniGo Terms and Privacy Policy.', 'தொடர்வதன் மூலம் UniGo விதிமுறைகள் மற்றும் தனியுரிமைக் கொள்கையை ஏற்கிறீர்கள்.'),
            textAlign: TextAlign.center,
            style: const TextStyle(color: Colors.white60, fontSize: 12.5),
          ),
          Row(mainAxisAlignment: MainAxisAlignment.center, children: [
            TextButton(onPressed: () => openUrl('${s.config['terms'] ?? '${AppConfig.site}/terms.php'}'), child: Text(context.tr('Terms', 'விதிமுறைகள்'), style: const TextStyle(color: Brand.gold2))),
            TextButton(onPressed: () => openUrl('${s.config['privacy'] ?? '${AppConfig.site}/privacy.php'}'), child: Text(context.tr('Privacy', 'தனியுரிமை'), style: const TextStyle(color: Brand.gold2))),
          ]),
        ]),
      ),
    );
  }
}
