// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';

/// Optional payout details for a Pilot: UPI ID / UPI mobile number, or a bank account. Stored encrypted by UniGo.
class PaymentDetailsScreen extends StatefulWidget {
  const PaymentDetailsScreen({super.key});
  @override
  State<PaymentDetailsScreen> createState() => _PaymentDetailsScreenState();
}

class _PaymentDetailsScreenState extends State<PaymentDetailsScreen> {
  final _upi = TextEditingController(), _holder = TextEditingController(), _acct = TextEditingController(),
      _ifsc = TextEditingController(), _bank = TextEditingController();
  Map<String, String> _err = {};
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  void _fill(Map p) {
    _upi.text = '${p['upi'] ?? ''}';
    _holder.text = '${p['holder'] ?? ''}';
    _acct.text = '${p['account_masked'] ?? ''}';
    _ifsc.text = '${p['ifsc'] ?? ''}';
    _bank.text = '${p['bank'] ?? ''}';
  }

  Future<void> _load() async {
    try {
      final r = await Api.instance.get('pilot.home');
      _fill(Map.from(r['pay'] ?? const {}));
    } catch (_) {}
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _save() async {
    setState(() => _err = {});
    try {
      final r = await Api.instance.post('pilot.pay_update', {
        'pay_upi': _upi.text, 'pay_holder': _holder.text, 'pay_account': _acct.text, 'pay_ifsc': _ifsc.text, 'pay_bankname': _bank.text,
      });
      _fill(Map.from(r['pay'] ?? const {}));
      if (mounted) showPopup(context, '✅', context.tr('Saved', 'சேமிச்சாச்சு'), context.tr('Your payment details are saved securely.', 'உங்க பேமென்ட் விவரம் பாதுகாப்பா சேமிச்சாச்சு.'));
    } on ApiError catch (e) {
      if (!mounted) return;
      setState(() => _err = Map<String, String>.from(e.fields));
      if (_err.isEmpty) toast(context, e.message, error: true);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(context.tr('Payment details', 'பேமென்ட் விவரம்'))),
        body: _loading
            ? const Busy()
            : ListView(padding: const EdgeInsets.all(16), children: [
                FadeIn(
                  child: Card(
                    color: Brand.green.withOpacity(.08),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Row(children: [
                        const Icon(Icons.lock_outline, color: Brand.green),
                        const SizedBox(width: 10),
                        Expanded(child: Text(context.tr('Optional. UniGo uses this only to pay you. It is stored encrypted and never shown to passengers.',
                            'விருப்பம் தான். உங்களுக்கு பணம் அனுப்ப மட்டும் UniGo இதை பயன்படுத்தும். பாதுகாப்பா (என்க்ரிப்ட்) சேமிக்கப்படும், பயணிகளுக்கு காட்டப்படாது.'))),
                      ]),
                    ),
                  ),
                ),
                SectionTitle(context.tr('UPI', 'UPI')),
                TextField(controller: _upi, decoration: InputDecoration(labelText: context.tr('UPI ID or UPI mobile number', 'UPI ID அல்லது UPI மொபைல் எண்'), hintText: 'name@okaxis / 98765 43210', errorText: _err['pay_upi'])),
                SectionTitle(context.tr('Bank account', 'வங்கி கணக்கு')),
                TextField(controller: _holder, decoration: InputDecoration(labelText: context.tr('Account holder name', 'கணக்கு வைத்திருப்பவர் பெயர்'))),
                const SizedBox(height: 10),
                TextField(controller: _acct, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: context.tr('Account number', 'கணக்கு எண்'), errorText: _err['pay_account'],
                    helperText: _acct.text.contains('•') ? context.tr('Shown hidden. Type a new number to change it.', 'மறைச்சு காட்டுது. மாத்த புது எண்ணை டைப் பண்ணுங்க.') : null)),
                const SizedBox(height: 10),
                TextField(controller: _ifsc, textCapitalization: TextCapitalization.characters, decoration: InputDecoration(labelText: 'IFSC', hintText: 'SBIN0001234', errorText: _err['pay_ifsc'])),
                const SizedBox(height: 10),
                TextField(controller: _bank, decoration: InputDecoration(labelText: context.tr('Bank & branch', 'வங்கி & கிளை'))),
                const SizedBox(height: 18),
                BigButton(context.tr('Save', 'சேமி'), icon: Icons.save_outlined, onPressed: _save),
                const SizedBox(height: 8),
                Text(context.tr('Leave a box empty to remove that detail.', 'ஒரு விவரத்தை நீக்க அந்த பெட்டியை காலியா விடுங்க.'), style: const TextStyle(color: Brand.muted), textAlign: TextAlign.center),
              ]),
      );
}
