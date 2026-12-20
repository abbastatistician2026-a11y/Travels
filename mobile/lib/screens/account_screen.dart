// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../core/api.dart';
import '../core/config.dart';
import '../core/i18n.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'info_page_screen.dart';
import 'pilot/payment_screen.dart';

class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key});
  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  final _name = TextEditingController(), _phone = TextEditingController();
  bool _offers = false;
  Map<String, String> _err = {};
  String _version = '';

  @override
  void initState() {
    super.initState();
    final u = SessionScope.read(context).user ?? {};
    _name.text = '${u['name'] ?? ''}';
    _phone.text = '${u['phone'] ?? ''}';
    _offers = u['offers'] == true;
    PackageInfo.fromPlatform().then((p) { if (mounted) setState(() => _version = '${p.version} (${p.buildNumber})'); }).catchError((_) {});
  }

  Future<void> _save() async {
    final s = SessionScope.read(context);
    setState(() => _err = {});
    try {
      final r = await Api.instance.post('me.update', {'name': _name.text, 'phone': _phone.text, 'offers': _offers ? '1' : '0'});
      s.setUser(Map<String, dynamic>.from(r['user'] as Map));
      if (mounted) toast(context, context.tr('Saved', 'சேவ் ஆயிடுச்சு'));
    } on ApiError catch (e) {
      setState(() => _err = e.fields);
      if (mounted) toast(context, e.message, error: true);
    }
  }

  Future<void> _delete() async {
    final s = SessionScope.read(context);
    final c = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: Text(context.tr('Delete my account', 'என் கணக்கை நீக்கு')),
        content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(s.role == AppRole.pilot
              ? context.tr('Your Pilot account and personal details will be removed. Trips already done stay in our records without your details.',
                  'உங்க பைலட் கணக்கும் தனிப்பட்ட விவரங்களும் நீக்கப்படும்.')
              : context.tr('Your account and personal details will be removed and open bookings cancelled. Past trips stay in our accounts records without your details.',
                  'உங்க கணக்கும் தனிப்பட்ட விவரங்களும் நீக்கப்படும், நடப்பு புக்கிங்ஸ் ரத்தாகும்.')),
          const SizedBox(height: 12),
          Text(context.tr('Type DELETE to confirm', 'உறுதி செய்ய DELETE என டைப் பண்ணுங்க')),
          TextField(controller: c, autofocus: true),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Cancel', 'வேணாம்'))),
          FilledButton(style: FilledButton.styleFrom(backgroundColor: Brand.red, foregroundColor: Colors.white),
              onPressed: () => Navigator.pop(context, c.text.trim().toUpperCase() == 'DELETE'), child: Text(context.tr('Delete', 'நீக்கு'))),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    final r = await guard(context, () => Api.instance.post('account.delete', {'role': s.role.api}));
    if (r != null) {
      await Api.instance.clearToken();
      await s.logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = SessionScope.of(context);
    final u = s.user ?? {};
    final pilot = s.role == AppRole.pilot;
    return Scaffold(
      appBar: AppBar(title: Text(context.tr('Account', 'கணக்கு'))),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Card(child: ListTile(
          leading: CircleAvatar(backgroundColor: Brand.gold2, child: Text('${u['name'] ?? '?'}'.isEmpty ? '?' : '${u['name']}'[0].toUpperCase(), style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w800))),
          title: Text('${u['name'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text('${u['email'] ?? ''}'),
        )),
        if (!pilot) ...[
          SectionTitle(context.tr('Your details', 'உங்க விவரங்கள்')),
          TextField(controller: _name, decoration: InputDecoration(labelText: context.tr('Name', 'பெயர்'), errorText: _err['name'])),
          const SizedBox(height: 12),
          TextField(controller: _phone, keyboardType: TextInputType.phone, maxLength: 10,
              decoration: InputDecoration(labelText: context.tr('Mobile number', 'மொபைல் எண்'), prefixText: '+91 ', counterText: '', errorText: _err['phone'])),
          SwitchListTile(contentPadding: EdgeInsets.zero, activeThumbColor: Brand.gold, value: _offers, onChanged: (v) => setState(() => _offers = v),
              title: Text(context.tr('Send me offers and discounts', 'ஆஃபர்கள், தள்ளுபடிகள் அனுப்புங்க'))),
          BigButton(context.tr('Save', 'சேமி'), onPressed: _save),
        ] else ...[
          SectionTitle(context.tr('Your Pilot profile', 'உங்க பைலட் விவரம்')),
          Card(child: Column(children: [
            ListTile(leading: const Icon(Icons.phone_android), title: Text(u['phone'] == '' ? '—' : '+91 ${u['phone']}')),
            ListTile(leading: const Icon(Icons.directions_car), title: Text('${u['vehicle'] ?? ''} · ${u['vehicle_no'] ?? ''}'), subtitle: Text('${u['vehicle_model'] ?? ''}')),
            if (u['rating'] != null) ListTile(leading: const Icon(Icons.star, color: Brand.gold), title: Text((u['rating'] as num).toStringAsFixed(1))),
          ])),
          Padding(padding: const EdgeInsets.only(top: 8), child: Text(context.tr('To change these details, call UniGo.', 'இவற்றை மாற்ற UniGo-வை அழையுங்க.'), style: const TextStyle(color: Brand.muted))),
          const SizedBox(height: 10),
          Card(
            child: ListTile(
              leading: const CircleAvatar(backgroundColor: Brand.gold, child: Icon(Icons.account_balance_wallet_outlined, color: Brand.navy)),
              title: Text(context.tr('Payment details', 'பேமென்ட் விவரம்'), style: const TextStyle(fontWeight: FontWeight.w800)),
              subtitle: Text(context.tr('UPI or bank account to get paid (optional)', 'பணம் பெற UPI / வங்கி கணக்கு (விருப்பம்)')),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const PaymentDetailsScreen())),
            ),
          ),
        ],
        SectionTitle(context.tr('Settings & help', 'அமைப்புகள் & உதவி')),
        Card(child: Column(children: [
          SwitchListTile(secondary: const Icon(Icons.translate), value: s.tamil, activeThumbColor: Brand.gold, onChanged: s.setTamil, title: const Text('தமிழ் / Tamil')),
          ListTile(
            leading: const Icon(Icons.brightness_6_outlined),
            title: Text(context.tr('Theme', 'தீம்')),
            subtitle: Padding(
              padding: const EdgeInsets.only(top: 8),
              child: SegmentedButton<String>(
                showSelectedIcon: false,
                segments: [
                  ButtonSegment(value: 'system', label: Text(context.tr('Same as phone', 'போன் மாதிரி'))),
                  ButtonSegment(value: 'light', label: Text(context.tr('Light', 'லைட்'))),
                  ButtonSegment(value: 'dark', label: Text(context.tr('Dark', 'டார்க்'))),
                ],
                selected: {s.theme},
                onSelectionChanged: (v) => s.setTheme(v.first),
              ),
            ),
          ),
          ListTile(leading: const Icon(Icons.support_agent), title: Text(context.tr('Call UniGo', 'UniGo-வை அழைக்க')), onTap: () => callPhone('${s.config['support_phone']}')),
          ListTile(leading: const Icon(Icons.chat_outlined), title: const Text('WhatsApp'), onTap: () => openUrl('https://wa.me/${s.config['whatsapp']}')),
          ListTile(leading: const Icon(Icons.help_outline), title: Text(pilot ? context.tr('Pilot help', 'பைலட் உதவி') : context.tr('Help', 'உதவி')), onTap: () => openInfoPage(context, 'help')),
          ListTile(leading: const Icon(Icons.description_outlined), title: Text(pilot ? context.tr('Pilot terms & rules', 'பைலட் விதிமுறைகள்') : context.tr('Terms & passenger rules', 'விதிமுறைகள் & பயணி விதிகள்')), onTap: () => openInfoPage(context, 'terms')),
          ListTile(leading: const Icon(Icons.undo), title: Text(pilot ? context.tr('Pilot cancellation policy', 'பைலட் ரத்து கொள்கை') : context.tr('Cancellation & refund policy', 'ரத்து & பணம் திரும்ப')), onTap: () => openInfoPage(context, 'cancel')),
          ListTile(leading: const Icon(Icons.privacy_tip_outlined), title: Text(context.tr('Privacy policy', 'தனியுரிமைக் கொள்கை')), onTap: () => openInfoPage(context, 'privacy')),
        ])),
        const SizedBox(height: 16),
        OutlinedButton.icon(onPressed: s.logout, icon: const Icon(Icons.logout), label: Text(context.tr('Log out', 'வெளியேறு'))),
        TextButton(onPressed: _delete, style: TextButton.styleFrom(foregroundColor: Brand.red), child: Text(context.tr('Delete my account', 'என் கணக்கை நீக்கு'))),
        Center(child: Text('${s.role.appName} $_version', style: const TextStyle(color: Brand.muted, fontSize: 12))),
      ]),
    );
  }
}
