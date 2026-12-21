// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../core/session.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import '../info_page_screen.dart';

/// "Become a Pilot" form, shown after a verified email/Google login that has no Pilot account yet.
/// Only name + mobile are required; the rest is optional but helps UniGo verify the Pilot by hand.
class PilotRegisterScreen extends StatefulWidget {
  const PilotRegisterScreen({super.key, required this.ticket, required this.email, this.name = ''});
  final String ticket, email, name;
  @override
  State<PilotRegisterScreen> createState() => _PilotRegisterScreenState();
}

class _PilotRegisterScreenState extends State<PilotRegisterScreen> {
  static const vehicles = ['Sedan (4 seats)', 'SUV (6–7 seats)', 'Innova / MUV', 'Tempo Traveller'];
  late final _name = TextEditingController(text: widget.name);
  final _phone = TextEditingController(), _town = TextEditingController(), _address = TextEditingController();
  final _vno = TextEditingController(), _model = TextEditingController(), _colour = TextEditingController();
  final _dl = TextEditingController(), _rc = TextEditingController(), _exp = TextEditingController(), _notes = TextEditingController();
  String? _vehicle;
  DateTime? _dlExpiry, _insExpiry;
  Map<String, String> _err = {};
  bool _done = false;
  bool _approved = false;

  String _ymd(DateTime? d) => d == null ? '' : '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

  Future<void> _submit() async {
    setState(() => _err = {});
    try {
      final r = await Api.instance.post('pilot.register', {
        'ticket': widget.ticket, 'name': _name.text, 'phone': _phone.text, 'town': _town.text, 'address': _address.text,
        'vehicle': _vehicle ?? '', 'vehicle_no': _vno.text, 'vehicle_model': _model.text, 'vehicle_color': _colour.text,
        'licence': _dl.text, 'licence_expiry': _ymd(_dlExpiry), 'rc_no': _rc.text, 'insurance_expiry': _ymd(_insExpiry),
        'experience': _exp.text, 'notes': _notes.text,
      });
      setState(() {
        _done = true;
        _approved = r['status'] == 'approved';
      });
    } on ApiError catch (e) {
      setState(() => _err = e.fields);
      if (mounted) toast(context, e.message, error: true);
    }
  }

  Future<void> _pickDate(bool licence) async {
    final now = DateTime.now();
    final d = await showDatePicker(context: context, firstDate: now.subtract(const Duration(days: 365)), lastDate: DateTime(now.year + 25),
        initialDate: (licence ? _dlExpiry : _insExpiry) ?? now.add(const Duration(days: 365)));
    if (d != null) setState(() => licence ? _dlExpiry = d : _insExpiry = d);
  }

  Widget _gap() => const SizedBox(height: 12);
  String _opt(BuildContext c, String en, String ta) => '${c.tr(en, ta)} ${c.tr('(optional)', '(விருப்பம்)')}';

  Widget _help(BuildContext context) {
    final cfg = SessionScope.read(context).config;
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(border: Border.all(color: Brand.gold), borderRadius: BorderRadius.circular(14)),
      child: Column(children: [
        Text(context.tr("Can't fill this form? Call or WhatsApp our team — we will register you.",
            'இந்த படிவத்தை நிரப்ப முடியலையா? எங்க குழுவை அழைங்க அல்லது WhatsApp பண்ணுங்க — நாங்களே பதிவு செய்வோம்.'), textAlign: TextAlign.center),
        const SizedBox(height: 10),
        Wrap(spacing: 10, runSpacing: 8, alignment: WrapAlignment.center, children: [
          OutlinedButton.icon(icon: const Icon(Icons.call), label: Text(context.tr('Call UniGo', 'UniGo-வை அழை')),
              onPressed: () => callPhone('${cfg['support_phone'] ?? ''}')),
          OutlinedButton.icon(icon: const Icon(Icons.chat_outlined), label: const Text('WhatsApp'),
              onPressed: () => openUrl('https://wa.me/${cfg['whatsapp'] ?? ''}?text=${Uri.encodeComponent('Hi UniGo, I want to join as a Pilot. Please help me register.')}')),
        ]),
      ]),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(context.tr('Become a Pilot', 'பைலட் ஆகுங்க'))),
        body: _done
            ? Padding(
                padding: const EdgeInsets.all(28),
                child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                  const Icon(Icons.verified_rounded, color: Brand.green, size: 72),
                  const SizedBox(height: 16),
                  Text(context.tr('Application sent!', 'விண்ணப்பம் அனுப்பியாச்சு!'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Text(_approved
                          ? context.tr('Your account is ready. Log in again with the same email.', 'உங்க கணக்கு ரெடி. அதே இமெயிலில் மீண்டும் லாகின் பண்ணுங்க.')
                          : context.tr('Our team checks your details by hand and will call you to verify them. After approval, log in again with the same email.',
                              'உங்க விவரங்களை எங்க குழு நேரடியாக சரிபார்த்து உங்களை அழைக்கும். அனுமதி கிடைத்ததும் அதே இமெயிலில் லாகின் பண்ணுங்க.'),
                      textAlign: TextAlign.center),
                  const SizedBox(height: 22),
                  BigButton(context.tr('OK', 'சரி'), onPressed: () async => Navigator.of(context).pop()),
                ]),
              )
            : ListView(padding: const EdgeInsets.all(18), children: [
                Text('${context.tr('Email', 'இமெயில்')}: ${widget.email}', style: const TextStyle(color: Brand.muted)),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: Brand.gold.withOpacity(.12), borderRadius: BorderRadius.circular(12)),
                  child: Text(context.tr(
                      'Only your name and mobile number are required. Most other details are optional, but please fill in what you can — we need them to verify you. Our team checks every Pilot by hand before approval.',
                      'உங்க பெயர், மொபைல் எண் மட்டுமே கட்டாயம். மற்ற விவரங்கள் விருப்பம் தான், ஆனால் சரிபார்க்க தேவை — முடிந்ததை நிரப்புங்க. ஒவ்வொரு பைலட்டையும் எங்க குழு நேரடியாக சரிபார்த்த பிறகே ஏற்கும்.')),
                ),
                const SizedBox(height: 14),
                TextField(controller: _name, decoration: InputDecoration(labelText: context.tr('Full name', 'முழு பெயர்'), errorText: _err['name'])),
                _gap(),
                TextField(controller: _phone, keyboardType: TextInputType.phone, maxLength: 10,
                    decoration: InputDecoration(labelText: context.tr('Mobile number', 'மொபைல் எண்'), prefixText: '+91 ', counterText: '', errorText: _err['phone'])),
                _gap(),
                TextField(controller: _town, decoration: InputDecoration(labelText: _opt(context, 'Your town', 'உங்க ஊர்'))),
                _gap(),
                TextField(controller: _address, decoration: InputDecoration(labelText: _opt(context, 'Address', 'முகவரி'))),
                _gap(),
                DropdownButtonFormField<String>(
                  initialValue: _vehicle,
                  items: vehicles.map((v) => DropdownMenuItem(value: v, child: Text(v))).toList(),
                  onChanged: (v) => setState(() => _vehicle = v),
                  decoration: InputDecoration(labelText: _opt(context, 'Vehicle', 'வாகனம்'), errorText: _err['vehicle']),
                ),
                _gap(),
                TextField(controller: _vno, textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(labelText: _opt(context, 'Vehicle number (TN31AB1234)', 'வாகன எண் (TN31AB1234)'), errorText: _err['vehicle_no'])),
                _gap(),
                Row(children: [
                  Expanded(child: TextField(controller: _model, decoration: InputDecoration(labelText: _opt(context, 'Car model', 'கார் மாடல்')))),
                  const SizedBox(width: 10),
                  Expanded(child: TextField(controller: _colour, decoration: InputDecoration(labelText: _opt(context, 'Colour', 'நிறம்')))),
                ]),
                _gap(),
                TextField(controller: _dl, textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(labelText: _opt(context, 'Driving licence number', 'ஓட்டுநர் உரிம எண்'), errorText: _err['licence'])),
                _gap(),
                ListTile(
                  contentPadding: EdgeInsets.zero, leading: const Icon(Icons.event_outlined),
                  title: Text(_opt(context, 'Licence valid till', 'லைசென்ஸ் செல்லுபடி தேதி')),
                  subtitle: Text(_dlExpiry == null ? '—' : _ymd(_dlExpiry), style: TextStyle(color: _err['licence_expiry'] != null ? Colors.red : null)),
                  onTap: () => _pickDate(true),
                ),
                TextField(controller: _rc, textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(labelText: _opt(context, 'RC number', 'RC எண்'))),
                ListTile(
                  contentPadding: EdgeInsets.zero, leading: const Icon(Icons.event_outlined),
                  title: Text(_opt(context, 'Insurance valid till', 'இன்சூரன்ஸ் செல்லுபடி தேதி')),
                  subtitle: Text(_insExpiry == null ? '—' : _ymd(_insExpiry), style: TextStyle(color: _err['insurance_expiry'] != null ? Colors.red : null)),
                  onTap: () => _pickDate(false),
                ),
                TextField(controller: _exp, keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: _opt(context, 'Driving experience (years)', 'ஓட்டும் அனுபவம் (ஆண்டுகள்)'), errorText: _err['experience'])),
                _gap(),
                TextField(controller: _notes, decoration: InputDecoration(labelText: _opt(context, 'Anything else?', 'வேறு ஏதாவது?'))),
                const SizedBox(height: 20),
                BigButton(context.tr('Send application', 'விண்ணப்பம் அனுப்பு'), onPressed: _submit),
                Wrap(alignment: WrapAlignment.center, crossAxisAlignment: WrapCrossAlignment.center, children: [
                  Text(context.tr('By applying you agree to the', 'விண்ணப்பிப்பதன் மூலம் நீங்க ஏற்பது:'), style: const TextStyle(color: Brand.muted, fontSize: 13)),
                  TextButton(onPressed: () => openInfoPage(context, 'terms'), child: Text(context.tr('Pilot terms', 'பைலட் விதிமுறைகள்'))),
                  TextButton(onPressed: () => openInfoPage(context, 'privacy'), child: Text(context.tr('Privacy', 'தனியுரிமை'))),
                ]),
                const SizedBox(height: 18),
                _help(context),
              ]),
      );
}
