// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';

/// "Become a Pilot" form, shown after a verified email/Google login that has no Pilot account yet.
class PilotRegisterScreen extends StatefulWidget {
  const PilotRegisterScreen({super.key, required this.ticket, required this.email, this.name = ''});
  final String ticket, email, name;
  @override
  State<PilotRegisterScreen> createState() => _PilotRegisterScreenState();
}

class _PilotRegisterScreenState extends State<PilotRegisterScreen> {
  static const vehicles = ['Sedan (4 seats)', 'SUV (6–7 seats)', 'Innova / MUV', 'Tempo Traveller'];
  late final _name = TextEditingController(text: widget.name);
  final _phone = TextEditingController(), _town = TextEditingController(), _vno = TextEditingController();
  final _dl = TextEditingController(), _exp = TextEditingController();
  String _vehicle = vehicles.first;
  Map<String, String> _err = {};
  bool _done = false;
  bool _approved = false;

  Future<void> _submit() async {
    setState(() => _err = {});
    try {
      final r = await Api.instance.post('pilot.register', {
        'ticket': widget.ticket, 'name': _name.text, 'phone': _phone.text, 'town': _town.text,
        'vehicle': _vehicle, 'vehicle_no': _vno.text, 'licence': _dl.text, 'experience': _exp.text,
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

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(context.tr('Become a Pilot', 'பைலட் ஆகுங்க'))),
        body: _done
            ? Padding(
                padding: const EdgeInsets.all(28),
                child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                  const Icon(Icons.verified_rounded, color: Brand.green, size: 72),
                  const SizedBox(height: 16),
                  Text(context.tr('Application sent!', 'விண்ணப்பம் அனுப்பப்பட்டது!'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Text(_approved
                          ? context.tr('Your account is ready. Log in again with the same email.', 'உங்க கணக்கு ரெடி. அதே இமெயிலில் மீண்டும் லாகின் பண்ணுங்க.')
                          : context.tr('We will check your details and call you soon. After approval, log in again with the same email.',
                              'உங்க விவரங்களை சரிபார்த்து விரைவில் அழைப்போம். அனுமதி கிடைத்ததும் அதே இமெயிலில் லாகின் பண்ணுங்க.'),
                      textAlign: TextAlign.center),
                  const SizedBox(height: 22),
                  BigButton(context.tr('OK', 'சரி'), onPressed: () async => Navigator.of(context).pop()),
                ]),
              )
            : ListView(padding: const EdgeInsets.all(18), children: [
                Text('${context.tr('Email', 'இமெயில்')}: ${widget.email}', style: const TextStyle(color: Brand.muted)),
                const SizedBox(height: 14),
                TextField(controller: _name, decoration: InputDecoration(labelText: context.tr('Full name', 'முழு பெயர்'), errorText: _err['name'])),
                const SizedBox(height: 12),
                TextField(controller: _phone, keyboardType: TextInputType.phone, maxLength: 10,
                    decoration: InputDecoration(labelText: context.tr('Mobile number', 'மொபைல் எண்'), prefixText: '+91 ', counterText: '', errorText: _err['phone'])),
                const SizedBox(height: 12),
                TextField(controller: _town, decoration: InputDecoration(labelText: context.tr('Your town', 'உங்க ஊர்'))),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: _vehicle,
                  items: vehicles.map((v) => DropdownMenuItem(value: v, child: Text(v))).toList(),
                  onChanged: (v) => setState(() => _vehicle = v ?? vehicles.first),
                  decoration: InputDecoration(labelText: context.tr('Vehicle', 'வாகனம்'), errorText: _err['vehicle']),
                ),
                const SizedBox(height: 12),
                TextField(controller: _vno, textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(labelText: context.tr('Vehicle number (TN31AB1234)', 'வாகன எண் (TN31AB1234)'), errorText: _err['vehicle_no'])),
                const SizedBox(height: 12),
                TextField(controller: _dl, textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(labelText: context.tr('Driving licence number', 'ஓட்டுநர் உரிம எண்'), errorText: _err['licence'])),
                const SizedBox(height: 12),
                TextField(controller: _exp, keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: context.tr('Driving experience (years)', 'ஓட்டும் அனுபவம் (ஆண்டுகள்)'), errorText: _err['experience'])),
                const SizedBox(height: 20),
                BigButton(context.tr('Send application', 'விண்ணப்பம் அனுப்பு'), onPressed: _submit),
              ]),
      );
}
