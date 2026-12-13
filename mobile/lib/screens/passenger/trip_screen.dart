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
      }
    } on ApiError catch (e) {
      if (mounted) setState(() => _err = e.message);
    }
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
    if (r['message'] != null) toast(context, '${r['message']}');
    if (r['booking'] != null) {
      setState(() => _b = Map<String, dynamic>.from(r['booking']));
    } else {
      _load();
    }
  }

  Future<void> _cancel() async {
    final ref = _b!['refund'] as Map?;
    final paid = (ref?['paid'] as num?)?.toInt() ?? 0;
    final reason = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: Text(context.tr('Cancel this booking?', 'இந்த புக்கிங்கை ரத்து செய்யவா?')),
        content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          if (paid > 0) Text('${context.tr('Refund', 'திரும்ப கிடைக்கும்')}: ${rupees(ref?['amount'])} (${ref?['percent']}%)'),
          const SizedBox(height: 10),
          TextField(controller: reason, decoration: InputDecoration(labelText: context.tr('Reason (optional)', 'காரணம் (விருப்பம்)'))),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Keep booking', 'வேண்டாம்'))),
          FilledButton(style: FilledButton.styleFrom(backgroundColor: Brand.red, foregroundColor: Colors.white), onPressed: () => Navigator.pop(context, true),
              child: Text(context.tr('Yes, cancel', 'ஆம், ரத்து'))),
        ],
      ),
    );
    if (ok == true) await _act('booking.cancel', {'reason': reason.text});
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
        title: Text(context.tr('Add extra to your fare', 'கட்டணத்தில் கூடுதல் சேர்')),
        content: TextField(controller: c, keyboardType: TextInputType.number, decoration: const InputDecoration(prefixText: '₹ ')),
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
          ListTile(leading: const Icon(Icons.support_agent, color: Brand.navy), title: Text(context.tr('Call UniGo', 'UniGo-வை அழைக்க')), onTap: () => callPhone('${s.config['support_phone']}')),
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
      const SizedBox(height: 12),
      Text('${b['from']} → ${b['to']}', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: Brand.navy)),
      const SizedBox(height: 6),
      Text('📅 ${niceDate(b['date'])} · ⏰ ${niceTime(b['time'])}${b['type'] != 'full' ? ' · 💺 ${b['seats']}' : ''}', style: const TextStyle(fontSize: 15)),
      if ('${b['seat_codes'] ?? ''}'.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 2), child: Text('💺 ${context.tr('Seats', 'சீட்கள்')}: ${b['seat_codes']}')),
      if (b['seg_status'] == 'pending')
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: Text(context.tr("You are joining a Pilot's ride on the way. The Pilot will check the price for your part of the route — we tell you as soon as they accept.",
                  'நீங்க வழியில் ஒரு பைலட்டின் ரைடில் சேர்கிறீங்க. உங்க பகுதிக்கான விலையை பைலட் சரிபார்ப்பார் — ஏற்றதும் சொல்வோம்.'),
              style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w600)),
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
            Text(b['fare'] != null ? '${b['fare_mode'] == 'offer' && b['status'] == 'requested' ? '${context.tr('Your offer', 'உங்க விலை')}: ' : ''}${rupees(b['fare'])} ${b['unit']}' : context.tr('Waiting for Pilot quotes', 'பைலட் விலைக்காக காத்திருக்கிறோம்'),
                style: const TextStyle(fontWeight: FontWeight.w700)),
            if ((b['discount'] as num? ?? 0) > 0) Text('${context.tr('Discount', 'தள்ளுபடி')}: −${rupees(b['discount'])}', style: const TextStyle(color: Brand.green)),
          ])),
          if (total != null) Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Text(context.tr('Total', 'மொத்தம்'), style: const TextStyle(color: Brand.muted)),
            Text(rupees(total), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: Brand.navy)),
            Text(b['pay_choice'] == 'cash' ? context.tr('Cash to Pilot', 'பைலட்டிடம் பணம்') : (b['paid'] == true ? context.tr('Paid ✓', 'செலுத்தப்பட்டது ✓') : context.tr('Pay online', 'ஆன்லைன்')),
                style: const TextStyle(fontSize: 12, color: Brand.muted)),
          ]),
        ]),
      )),
      if (b['can_pay'] == true) ...[
        const SizedBox(height: 12),
        BigButton(context.tr('Pay now ${rupees(total)}', 'இப்போது செலுத்து ${rupees(total)}'), icon: Icons.lock, onPressed: () => openUrl('${b['web_url']}#pay')),
        const SizedBox(height: 4),
        Text(context.tr('Opens the secure UniGo payment page. Come back here after paying.', 'பாதுகாப்பான UniGo பேமென்ட் பக்கம் திறக்கும். பணம் செலுத்தியதும் இங்கே திரும்புங்க.'),
            style: const TextStyle(color: Brand.muted, fontSize: 12.5), textAlign: TextAlign.center),
      ],
      // ---- pilot ----
      if (pilot != null) ...[
        SectionTitle(context.tr('Your Pilot', 'உங்க பைலட்')),
        Card(child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(children: [
            Row(children: [
              CircleAvatar(radius: 28, backgroundColor: Brand.cream,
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
      if (b['can_bump'] == true) ...[const SizedBox(height: 8), OutlinedButton.icon(onPressed: _bump, icon: const Icon(Icons.trending_up), label: Text(context.tr('Add extra to find a Pilot faster', 'விரைவில் பைலட் கிடைக்க கூடுதல் சேர்')))],
      if (b['pay_mode'] == 'both' && ['requested', 'confirmed', 'matched'].contains(b['status'])) ...[
        const SizedBox(height: 8),
        OutlinedButton.icon(
          onPressed: () => _act('booking.paychoice', {'pay_choice': b['pay_choice'] == 'cash' ? 'advance' : 'cash'}),
          icon: const Icon(Icons.swap_horiz),
          label: Text(b['pay_choice'] == 'cash' ? context.tr('Switch to online payment', 'ஆன்லைன் பேமென்டுக்கு மாற்று') : context.tr('Switch to cash to Pilot', 'பைலட்டிடம் பணம் கொடுக்க மாற்று')),
        ),
      ],
      if (b['can_cancel'] == true) ...[
        const SizedBox(height: 8),
        TextButton.icon(onPressed: _cancel, style: TextButton.styleFrom(foregroundColor: Brand.red), icon: const Icon(Icons.cancel_outlined), label: Text(context.tr('Cancel booking', 'புக்கிங் ரத்து'))),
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
