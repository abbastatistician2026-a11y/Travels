// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../core/session.dart';
import '../../ui/map.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import '../info_page_screen.dart';

class TripScreen extends StatefulWidget {
  const TripScreen({super.key, required this.id});
  final int id;
  @override
  State<TripScreen> createState() => _TripScreenState();
}

class _TripScreenState extends State<TripScreen> with WidgetsBindingObserver {
  Map<String, dynamic>? _b;
  String? _err;
  LatLng? _car;
  int? _carAge;
  Timer? _poll;
  final _map = MapController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState s) {
    if (s == AppLifecycleState.resumed) _load();   // e.g. back from the payment page
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _poll?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final r = await Api.instance.get('booking', {'id': '${widget.id}'});
      if (!mounted) return;
      setState(() { _b = Map<String, dynamic>.from(r['booking']); _err = null; });
      _poll?.cancel();
      if (_b!['status'] == 'paid') {
        _track();
        _poll = Timer.periodic(const Duration(seconds: 15), (_) => _track());
      } else if (['requested', 'confirmed', 'matched', 'payment_review'].contains(_b!['status'])) {
        // Waiting for a Pilot / prices / payment check: refresh quietly so new offers appear by themselves.
        _poll = Timer.periodic(const Duration(seconds: 20), (_) => _refresh());
      }
    } on ApiError catch (e) {
      if (mounted) setState(() => _err = e.message);
    }
  }

  Future<void> _refresh() async {
    try {
      final r = await Api.instance.get('booking', {'id': '${widget.id}'});
      if (!mounted) return;
      final nb = Map<String, dynamic>.from(r['booking']);
      final changed = nb['status'] != _b?['status'];
      setState(() => _b = nb);
      if (changed) _load();
    } catch (_) {}
  }

  Future<void> _track() async {
    try {
      final r = await Api.instance.get('booking.track', {'id': '${widget.id}'});
      if (!mounted) return;
      if (r['live'] == true) {
        final p = LatLng((r['lat'] as num).toDouble(), (r['lng'] as num).toDouble());
        final first = _car == null;
        setState(() { _car = p; _carAge = (r['age'] as num).toInt(); });
        if (first) WidgetsBinding.instance.addPostFrameCallback((_) { try { _map.move(p, 14); } catch (_) {} });
      } else if (_car != null) {
        setState(() => _car = null);
      }
    } catch (_) {}
  }

  Future<void> _act(String action, Map<String, dynamic> body) async {
    final r = await guard(context, () => Api.instance.post(action, {'id': widget.id, ...body}));
    if (r == null || !mounted) return;
    if (r['message'] != null) showPopup(context, popupIcon(action.contains('cancel') ? 'cancel' : '${r['message']}'), '', '${r['message']}');
    if (r['booking'] != null) {
      setState(() => _b = Map<String, dynamic>.from(r['booking']));
    } else {
      _load();
    }
  }

  Future<void> _cancel() async {
    final b0 = _b!;
    final ref = b0['refund'] as Map?;
    final paid = (ref?['paid'] as num?)?.toInt() ?? 0;
    final info = Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      const SizedBox(height: 10),
      if ('${ref?['free'] ?? ''}'.isNotEmpty)
        Text('✅ ${context.tr('Free cancellation', 'இலவச ரத்து')}', style: const TextStyle(color: Brand.green, fontWeight: FontWeight.w700))
      else if (b0['pay_choice'] == 'cash' && b0['pilot'] != null)
        Text(context.tr('A Pilot is already on this trip. Late cancellations of cash trips are counted — after 2, you must pay in advance.',
            'ஒரு பைலட் ஏற்கனவே இந்த ட்ரிப்பில் இருக்கார். கடைசி நேர ரத்துகள் கணக்கில் வரும் — 2-க்கு அப்புறம் முன்பணம் கட்டணும்.')),
      if (paid > 0) Text('${context.tr('Refund', 'திரும்ப கிடைக்கும்')}: ${rupees(ref?['amount'])} (${ref?['percent']}%)', style: const TextStyle(fontWeight: FontWeight.w700)),
      TextButton(style: TextButton.styleFrom(padding: EdgeInsets.zero), onPressed: _policy, child: Text(context.tr('See cancellation policy', 'ரத்து விதிகளை பார்'))),
    ]);
    final pick = await pickReason(context,
        reasons: SessionScope.read(context).config['cancel_reasons'] as List? ?? const [],
        title: context.tr('Cancel this booking?', 'இந்த புக்கிங்கை ரத்து செய்யவா?'),
        extra: info,
        confirm: context.tr('Yes, cancel my booking', 'ஆம், ரத்து பண்ணு'));
    if (pick != null) await _act('booking.cancel', pick);
  }

  /// Pay inside the app: open the phone's UPI app with the amount filled in, then enter the 12-digit UTR.
  Future<void> _payUpi() async {
    final u = Map<String, dynamic>.from(_b!['upi_pay'] as Map);
    await openUrl('${u['link']}');
    if (!mounted) return;
    await _enterUtr(u);
  }

  Future<void> _enterUtr(Map u) async {
    final c = TextEditingController();
    String? err;
    final utr = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) => StatefulBuilder(builder: (ctx, set) => Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(context.tr('Paid? Enter the transaction ID', 'பணம் அனுப்பிட்டீங்களா? பரிவர்த்தனை ID-யை போடுங்க'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800)),
              const SizedBox(height: 6),
              Text(context.tr('Pay ${rupees(_b!['total'])} to ${u['vpa']} (${u['payee']}). Then copy the 12-digit UPI reference (UTR) from your UPI app.',
                  '${rupees(_b!['total'])}-ஐ ${u['vpa']} (${u['payee']})-க்கு அனுப்புங்க. அப்புறம் UPI ஆப்பில் இருக்குற 12 இலக்க UTR எண்ணை போடுங்க.'),
                  style: const TextStyle(color: Brand.muted)),
              const SizedBox(height: 12),
              TextField(controller: c, keyboardType: TextInputType.number, maxLength: 12, autofocus: true,
                  decoration: InputDecoration(labelText: context.tr('12-digit UTR / reference number', '12 இலக்க UTR எண்'), errorText: err)),
              FilledButton(
                onPressed: () {
                  final d = c.text.replaceAll(RegExp(r'\D'), '');
                  if (d.length != 12) return set(() => err = context.tr('Enter all 12 digits.', '12 இலக்கத்தையும் போடுங்க.'));
                  Navigator.pop(ctx, d);
                },
                child: Text(context.tr('Submit payment', 'பேமென்ட் சமர்ப்பி')),
              ),
              TextButton(onPressed: () => openUrl('${u['link']}'), child: Text(context.tr('Open UPI app again', 'UPI ஆப்பை மீண்டும் திற'))),
            ]),
          )),
    );
    if (utr != null) await _act('booking.upi', {'utr': utr});
  }

  void _policy() {
    final lines = List<Map>.from(SessionScope.read(context).config['cancel_policy'] ?? const []);
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(context.tr('Cancellation policy', 'ரத்து விதிகள்'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800)),
            const SizedBox(height: 10),
            for (final l in lines) Padding(padding: const EdgeInsets.only(bottom: 6), child: Text('• ${context.tr('${l['en']}', '${l['ta']}')}')),
          ]),
        ),
      ),
    );
  }

  Future<void> _acceptOffer(Map o) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: Text(context.tr('Accept this price?', 'இந்த விலையை ஓகே பண்ணவா?')),
        content: Text('${o['pilot']} · ${o['vehicle']}\n${rupees(o['pays'])} ${o['unit'] ?? ''}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Not now', 'இப்போ வேணாம்'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Accept', 'ஓகே'))),
        ],
      ),
    );
    if (ok == true) await _act('booking.accept_offer', {'offer_id': o['id']});
  }

  Future<void> _seats() async {
    var n = (_b!['seats'] as num).toInt();
    final v = await showDialog<int>(
      context: context,
      builder: (_) => StatefulBuilder(builder: (ctx, set) => AlertDialog(
            title: Text(context.tr('Change seats', 'சீட் மாற்று')),
            content: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
              IconButton.outlined(onPressed: n > 1 ? () => set(() => n--) : null, icon: const Icon(Icons.remove)),
              Padding(padding: const EdgeInsets.symmetric(horizontal: 18), child: Text('$n', style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800))),
              IconButton.outlined(onPressed: n < 7 ? () => set(() => n++) : null, icon: const Icon(Icons.add)),
            ]),
            actions: [FilledButton(onPressed: () => Navigator.pop(ctx, n), child: Text(context.tr('Save', 'சேமி')))],
          )),
    );
    if (v != null && v != _b!['seats']) await _act('booking.seats', {'seats': v});
  }

  Future<void> _bump() async {
    final c = TextEditingController(text: '100');
    final ok = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: Text(context.tr('Raise your price', 'உங்க விலையை கூட்டு')),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          Text(context.tr('Add a little more so a Pilot says yes sooner. You can bargain too — Pilots may send their own price.',
              'பைலட் சீக்கிரம் ஓகே சொல்ல கொஞ்சம் கூட்டுங்க. பேரமும் பேசலாம் — பைலட்ஸ் அவங்க விலையை அனுப்பலாம்.')),
          const SizedBox(height: 8),
          TextField(controller: c, keyboardType: TextInputType.number, decoration: InputDecoration(prefixText: '₹ ', labelText: context.tr('Add per seat', 'ஒரு சீட்டுக்கு கூடுதல்'))),
        ]),
        actions: [FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Send to Pilots', 'பைலட்ஸுக்கு அனுப்பு')))],
      ),
    );
    if (ok == true) await _act('booking.bump', {'add': int.tryParse(c.text) ?? 0});
  }

  Future<void> _rate() async {
    final stars = {'pilot_rating': 5, 'car_rating': 5, 'service_rating': 5};
    final comment = TextEditingController();
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(builder: (ctx, set) => Padding(
            padding: EdgeInsets.fromLTRB(20, 20, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(context.tr('Rate your ride', 'உங்க பயணத்தை மதிப்பிடுங்க'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              for (final k in [
                ['pilot_rating', context.tr('Pilot', 'பைலட்')],
                ['car_rating', context.tr('Car', 'கார்')],
                ['service_rating', 'UniGo'],
              ])
                Row(children: [
                  SizedBox(width: 80, child: Text(k[1])),
                  for (var i = 1; i <= 5; i++)
                    IconButton(onPressed: () => set(() => stars[k[0]] = i),
                        icon: Icon(i <= stars[k[0]]! ? Icons.star_rounded : Icons.star_outline_rounded, color: Brand.gold, size: 32)),
                ]),
              TextField(controller: comment, maxLines: 3, decoration: InputDecoration(labelText: context.tr('Comment (optional)', 'கருத்து (விருப்பம்)'))),
              const SizedBox(height: 14),
              FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(context.tr('Submit', 'சமர்ப்பி'))),
            ]),
          )),
    );
    if (ok == true) await _act('booking.feedback', {...stars, 'comment': comment.text});
  }

  void _sos() {
    final s = SessionScope.read(context);
    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          ListTile(leading: const Icon(Icons.local_police, color: Brand.red), title: Text(context.tr('Call 112 (Police / Emergency)', '112 அழைக்க (காவல் / அவசரம்)')), onTap: () => callPhone('112')),
          ListTile(leading: Icon(Icons.support_agent, color: context.head), title: Text(context.tr('Call UniGo', 'UniGo-வை அழைக்க')), onTap: () => callPhone('${s.config['support_phone']}')),
          if ('${_b!['track_url']}'.isNotEmpty)
            ListTile(leading: const Icon(Icons.share_location, color: Brand.green), title: Text(context.tr('Share my live trip with family', 'குடும்பத்துடன் லைவ் பயணத்தை பகிர்')),
                onTap: () => SharePlus.instance.share(ShareParams(text: '${context.tr('Track my UniGo ride live', 'என் UniGo பயணத்தை லைவாக பாருங்க')}: ${_b!['track_url']}'))),
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final b = _b;
    return Scaffold(
      appBar: AppBar(title: Text(b == null ? context.tr('Trip', 'பயணம்') : '${b['ref']}'), actions: [
        if (b != null && ['paid', 'matched'].contains(b['status']))
          Padding(padding: const EdgeInsets.only(right: 8), child: FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: Brand.red, foregroundColor: Colors.white, minimumSize: const Size(60, 38)),
              onPressed: _sos, icon: const Icon(Icons.sos), label: const Text('SOS'))),
      ]),
      body: _err != null
          ? ErrorView(_err!, onRetry: _load)
          : b == null
              ? const Busy()
              : RefreshIndicator(onRefresh: _load, color: Brand.gold, child: _body(context, b)),
    );
  }

  Widget _body(BuildContext context, Map<String, dynamic> b) {
    final pilot = b['pilot'] as Map?;
    final total = b['total'];
    return ListView(padding: const EdgeInsets.all(16), children: [
      Row(children: [StatusChip('${b['status']}', '${b['status_label']}'), const Spacer(), Text('${b['type_label']}', style: const TextStyle(color: Brand.muted))]),
      if (b['cancel'] is Map) ...[
        const SizedBox(height: 10),
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(color: Brand.red.withValues(alpha: .08), borderRadius: BorderRadius.circular(14)),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(b['cancel']['by'] == 'customer' ? context.tr('You cancelled this booking', 'நீங்க இந்த புக்கிங்கை ரத்து செய்தீங்க') : context.tr('UniGo cancelled this booking', 'UniGo இந்த புக்கிங்கை ரத்து செய்தது'),
                style: const TextStyle(fontWeight: FontWeight.w800, color: Brand.red)),
            if ('${b['cancel']['reason']}'.isNotEmpty) Text('${context.tr('Reason', 'காரணம்')}: ${b['cancel']['reason']}'),
            if ((b['cancel']['refund'] as num? ?? 0) > 0)
              Text('${context.tr('Refund', 'திரும்ப கிடைக்கும்')}: ${rupees(b['cancel']['refund'])} · ${b['cancel']['refund_status'] == 'refunded' ? context.tr('sent', 'அனுப்பப்பட்டது') : context.tr('in progress', 'நடைபெறுகிறது')}'),
          ]),
        ),
      ],
      const SizedBox(height: 12),
      Text('${b['from']} → ${b['to']}', style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: context.head)),
      const SizedBox(height: 6),
      Text('📅 ${niceDate(b['date'])} · ⏰ ${niceTime(b['time'])}${b['type'] != 'full' ? ' · 💺 ${b['seats']}' : ''}', style: const TextStyle(fontSize: 15)),
      if ('${b['seat_codes'] ?? ''}'.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 2), child: Text('💺 ${context.tr('Seats', 'சீட்கள்')}: ${b['seat_codes']}')),
      if (b['seg_status'] == 'pending')
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: Text(context.tr('The Pilot is checking your price — we tell you as soon as they say OK.',
                  'பைலட் உங்க விலையை பாத்துட்டு இருக்காங்க — ஓகே சொன்னதும் சொல்றோம்.'),
              style: TextStyle(color: context.head, fontWeight: FontWeight.w600)),
        ),
      Padding(
        padding: const EdgeInsets.only(top: 4),
        child: Text(context.tr('⏱ Times may vary — mostly earlier. Be ready early; the Pilot waits at most 10 minutes.', '⏱ நேரம் மாறலாம் — பெரும்பாலும் முன்னதாக. சீக்கிரம் தயாராகுங்க; பைலட் அதிகபட்சம் 10 நிமிடம் காத்திருப்பார்.'),
            style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
      ),
      if ('${b['pickup_address']}'.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text('📍 ${b['pickup_address']}')),
      if ('${b['drop_address']}'.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 2), child: Text('🏁 ${b['drop_address']}')),
      if (b['flight_date'] != null) Padding(padding: const EdgeInsets.only(top: 2), child: Text('✈️ ${b['flight_no'] ?? ''} ${niceDate(b['flight_date'])} ${niceTime(b['flight_time'])}')),
      const SizedBox(height: 14),
      // ---- price ----
      Card(child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(children: [
          Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(context.tr('Fare', 'கட்டணம்'), style: const TextStyle(color: Brand.muted)),
            Text(b['fare'] != null ? '${b['fare_mode'] == 'offer' && b['status'] == 'requested' ? '${context.tr('Your offer', 'உங்க விலை')}: ' : ''}${rupees(b['fare'])} ${b['unit']}' : context.tr('Waiting for Pilot quotes', 'பைலட் விலைக்காக காத்திருக்குறோம்'),
                style: const TextStyle(fontWeight: FontWeight.w700)),
            if ((b['discount'] as num? ?? 0) > 0) Text('${context.tr('Discount', 'தள்ளுபடி')}: −${rupees(b['discount'])}', style: const TextStyle(color: Brand.green)),
          ])),
          if (total != null) Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Text(context.tr('Total', 'மொத்தம்'), style: const TextStyle(color: Brand.muted)),
            Text(rupees(total), style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: context.head)),
            Text(b['pay_choice'] == 'cash' ? context.tr('Cash to Pilot', 'பைலட்டிடம் பணம்') : (b['paid'] == true ? context.tr('Paid ✓', 'செலுத்தப்பட்டது ✓') : context.tr('Pay online', 'ஆன்லைன்')),
                style: const TextStyle(fontSize: 12, color: Brand.muted)),
          ]),
        ]),
      )),
      // ---- Pilot prices (counter-offers) ----
      if ((b['offers'] as List?)?.isNotEmpty == true) ...[
        SectionTitle(context.tr('Prices from Pilots', 'பைலட்ஸ் சொன்ன விலை')),
        for (final (i, o) in List<Map>.from(b['offers']).indexed)
          FadeIn(index: i, child: Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: const BorderSide(color: Brand.gold, width: 1.2)),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Row(children: [
                const Text('🧑‍✈️', style: TextStyle(fontSize: 26)),
                const SizedBox(width: 10),
                Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('${o['pilot']}${o['rating'] != null ? '  ⭐ ${(o['rating'] as num).toStringAsFixed(1)}' : ''}', style: const TextStyle(fontWeight: FontWeight.w800)),
                  if ('${o['vehicle']}'.trim().isNotEmpty) Text('${o['vehicle']}', style: const TextStyle(color: Brand.muted)),
                  Text('${rupees(o['pays'])} ${o['unit'] ?? ''}', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 17, color: context.head)),
                  if ('${o['note'] ?? ''}'.isNotEmpty) Text('“${o['note']}”', style: const TextStyle(fontStyle: FontStyle.italic)),
                ])),
                FilledButton(onPressed: () => _acceptOffer(o), child: Text(context.tr('Accept', 'ஓகே'))),
              ]),
            ),
          )),
        Text(context.tr('Not happy? Raise your own price below and Pilots can accept it.', 'பிடிக்கலையா? கீழே உங்க விலையை கூட்டுங்க, பைலட்ஸ் ஓகே பண்ணலாம்.'),
            style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
      ],
      if (b['can_pay'] == true) ...[
        const SizedBox(height: 12),
        FadeIn(
          child: Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: const BorderSide(color: Brand.gold, width: 1.6)),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Text(context.tr('🎉 A Pilot accepted — pay to confirm', '🎉 பைலட் ஒத்துக்கிட்டார் — உறுதி பண்ண பணம் செலுத்துங்க'),
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: context.head)),
                const SizedBox(height: 10),
                if (b['upi_pay'] != null) ...[
                  BigButton(context.tr('Pay ${rupees(total)} with UPI', 'UPI-ல் ${rupees(total)} செலுத்து'), icon: Icons.qr_code_2, onPressed: _payUpi),
                  TextButton(onPressed: () => _enterUtr(Map.from(b['upi_pay'])), child: Text(context.tr('Already paid? Enter the UTR', 'ஏற்கனவே செலுத்திட்டீங்களா? UTR போடுங்க'))),
                ],
                if (SessionScope.read(context).config['razorpay'] == true || b['upi_pay'] == null)
                  OutlinedButton.icon(onPressed: () => openUrl('${b['web_url']}#pay'), icon: const Icon(Icons.credit_card),
                      label: Text(context.tr('Card / net banking (secure page)', 'கார்டு / நெட் பேங்கிங் (பாதுகாப்பான பக்கம்)'))),
              ]),
            ),
          ),
        ),
      ],
      if (b['status'] == 'payment_review')
        Padding(
          padding: const EdgeInsets.only(top: 12),
          child: Card(child: ListTile(leading: const Icon(Icons.hourglass_top, color: Brand.gold),
              title: Text(context.tr('We are checking your payment', 'உங்க பேமென்டை சரிபார்க்கிறோம்')),
              subtitle: Text(context.tr('You get the e-ticket as soon as it is confirmed.', 'உறுதியானதும் இ-டிக்கெட் வரும்.')))),
        ),
      // ---- pilot ----
      if (pilot != null) ...[
        SectionTitle(context.tr('Your Pilot', 'உங்க பைலட்')),
        Card(child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(children: [
            Row(children: [
              CircleAvatar(radius: 28, backgroundColor: context.soft,
                  backgroundImage: '${pilot['photo']}'.isNotEmpty ? NetworkImage('${pilot['photo']}') : null,
                  child: '${pilot['photo']}'.isEmpty ? const Text('🧑‍✈️', style: TextStyle(fontSize: 26)) : null),
              const SizedBox(width: 12),
              Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('${pilot['name']}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                Text('${pilot['vehicle']} · ${pilot['vehicle_no']}', style: const TextStyle(color: Brand.muted)),
                if (pilot['rating'] != null) Text('⭐ ${(pilot['rating'] as num).toStringAsFixed(1)}'),
              ])),
              if ('${pilot['phone']}'.isNotEmpty)
                IconButton.filled(style: IconButton.styleFrom(backgroundColor: Brand.green), onPressed: () => callPhone('${pilot['phone']}'), icon: const Icon(Icons.call, color: Colors.white))
              else if (b['status'] != 'completed' && '${b['support_phone'] ?? ''}'.isNotEmpty)
                // Pilot numbers are hidden (Admin → Site settings): UniGo connects the passenger to the Pilot.
                TextButton.icon(onPressed: () => callPhone('${b['support_phone']}'), icon: const Icon(Icons.support_agent), label: Text(context.tr('Call UniGo', 'UniGo-வை அழை'))),
            ]),
            if ('${pilot['car_photo']}'.isNotEmpty) ...[
              const SizedBox(height: 10),
              ClipRRect(borderRadius: BorderRadius.circular(12), child: Image.network('${pilot['car_photo']}', height: 150, width: double.infinity, fit: BoxFit.cover)),
            ],
          ]),
        )),
      ],
      // ---- live map ----
      if (b['status'] == 'paid') ...[
        SectionTitle(context.tr('Live location', 'லைவ் லொகேஷன்'), trailing: _carAge != null ? Text('${_carAge! < 90 ? '$_carAge s' : '${(_carAge! / 60).round()} min'} ${context.tr('ago', 'முன்')}', style: const TextStyle(color: Brand.muted)) : null),
        ClipRRect(
          borderRadius: BorderRadius.circular(18),
          child: SizedBox(
            height: 260,
            child: _car == null
                ? Container(color: Colors.white, alignment: Alignment.center, padding: const EdgeInsets.all(20),
                    child: Text(context.tr('The map shows your Pilot once they start the trip and share their location.', 'பைலட் பயணத்தை தொடங்கி லொகேஷனை பகிர்ந்ததும் மேப்பில் தெரியும்.'), textAlign: TextAlign.center))
                : FlutterMap(
                    mapController: _map,
                    options: MapOptions(initialCenter: _car!, initialZoom: 14),
                    children: [
                      osmTiles(),
                      MarkerLayer(markers: [
                        Marker(point: _car!, width: 46, height: 46, child: const DecoratedBox(
                            decoration: BoxDecoration(color: Brand.gold, shape: BoxShape.circle, boxShadow: [BoxShadow(blurRadius: 8, color: Colors.black26)]),
                            child: Center(child: Text('🚕', style: TextStyle(fontSize: 24))))),
                        if (b['pickup'] != null)
                          Marker(point: LatLng((b['pickup'][0] as num).toDouble(), (b['pickup'][1] as num).toDouble()), width: 40, height: 40,
                              child: const Icon(Icons.location_on, color: Brand.red, size: 40)),
                      ]),
                      osmCredit(),
                    ],
                  ),
          ),
        ),
        if ('${b['track_url']}'.isNotEmpty)
          TextButton.icon(onPressed: () => SharePlus.instance.share(ShareParams(text: '${context.tr('Track my UniGo ride live', 'என் UniGo பயணத்தை லைவாக பாருங்க')}: ${b['track_url']}')),
              icon: const Icon(Icons.share), label: Text(context.tr('Share live tracking with family', 'குடும்பத்துடன் லைவ் டிராக்கிங் பகிர்'))),
      ],
      // ---- actions ----
      const SizedBox(height: 12),
      if ('${b['ticket_url']}'.isNotEmpty)
        OutlinedButton.icon(onPressed: () => openUrl('${b['ticket_url']}'), icon: const Icon(Icons.confirmation_num_outlined), label: Text(context.tr('E-ticket (PDF)', 'இ-டிக்கெட் (PDF)'))),
      if (b['can_rate'] == true) ...[const SizedBox(height: 8), BigButton(context.tr('Rate this ride', 'இந்த பயணத்தை மதிப்பிடு'), icon: Icons.star, onPressed: _rate)],
      if (b['can_edit_seats'] == true) ...[const SizedBox(height: 8), OutlinedButton.icon(onPressed: _seats, icon: const Icon(Icons.event_seat), label: Text(context.tr('Change seats', 'சீட் மாற்று')))],
      if (b['can_bump'] == true) ...[const SizedBox(height: 8), OutlinedButton.icon(onPressed: _bump, icon: const Icon(Icons.trending_up), label: Text(context.tr('Raise my price / bargain', 'என் விலையை கூட்டு / பேரம்')))],
      if (b['pay_mode'] == 'both' && ['requested', 'confirmed', 'matched'].contains(b['status']) && (b['pay_choice'] == 'cash' || b['cash_allowed'] != false)) ...[
        const SizedBox(height: 8),
        OutlinedButton.icon(
          onPressed: () => _act('booking.paychoice', {'pay_choice': b['pay_choice'] == 'cash' ? 'advance' : 'cash'}),
          icon: const Icon(Icons.swap_horiz),
          label: Text(b['pay_choice'] == 'cash' ? context.tr('Switch to online payment', 'ஆன்லைன் பேமென்டுக்கு மாற்று') : context.tr('Switch to cash to Pilot', 'பைலட்டிடம் பணம் கொடுக்க மாற்று')),
        ),
      ],
      if (b['can_cancel'] == true) ...[
        const SizedBox(height: 8),
        Wrap(alignment: WrapAlignment.spaceBetween, crossAxisAlignment: WrapCrossAlignment.center, children: [
          TextButton.icon(onPressed: _cancel, style: TextButton.styleFrom(foregroundColor: Brand.red), icon: const Icon(Icons.cancel_outlined), label: Text(context.tr('Cancel booking', 'புக்கிங் ரத்து'))),
          TextButton(onPressed: () => openInfoPage(context, 'cancel'), child: Text(context.tr('Cancellation policy', 'ரத்து விதிகள்'))),
        ]),
      ],
      // ---- timeline ----
      SectionTitle(context.tr('Updates', 'அப்டேட்கள்')),
      ...List<Map>.from(b['events'] ?? []).map((e) => ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.circle, size: 10, color: Brand.gold),
            title: Text(context.tr('${e['label']}', statusTa('${e['status']}'))),
            trailing: Text('${e['at']}'.substring(0, 16).replaceFirst('T', ' '), style: const TextStyle(color: Brand.muted, fontSize: 12)),
          )),
    ]);
  }
}
