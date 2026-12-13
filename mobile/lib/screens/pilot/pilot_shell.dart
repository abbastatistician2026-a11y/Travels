// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../core/session.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import '../account_screen.dart';

/// Home of the UniGo Pilot app: trips, open requests, ride offers, earnings and account.
class PilotShell extends StatefulWidget {
  const PilotShell({super.key});
  @override
  State<PilotShell> createState() => _PilotShellState();
}

class _PilotShellState extends State<PilotShell> with WidgetsBindingObserver {
  int _tab = 0;
  Map<String, dynamic>? _data;
  String? _error;
  bool _online = false;
  StreamSubscription<Position>? _gps;
  DateTime _lastSent = DateTime(2000);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _gps?.cancel();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState s) {
    if (s == AppLifecycleState.resumed) _load();
  }

  Future<void> _load() async {
    try {
      final r = await Api.instance.get('pilot.home');
      if (!mounted) return;
      final me = Map<String, dynamic>.from(r['me'] as Map);
      SessionScope.read(context).setUser(me);
      setState(() {
        _data = r;
        _error = null;
        _online = me['online'] == true;
      });
      if (_online && _gps == null) _startSharing(quiet: true);
    } on ApiError catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  List<Map<String, dynamic>> _list(String k) =>
      ((_data?[k] as List?) ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();

  // ---------- Online + live location ----------

  Future<void> _setOnline(bool on) async {
    if (on) {
      final ok = await _startSharing();
      if (!ok) return;
    } else {
      await _gps?.cancel();
      _gps = null;
    }
    if (!mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.online', {'online': on ? '1' : '0'}));
    if (r != null && mounted) setState(() => _online = on);
  }

  Future<bool> _startSharing({bool quiet = false}) async {
    if (!await Geolocator.isLocationServiceEnabled()) {
      if (mounted && !quiet) toast(context, context.tr('Please turn on Location (GPS).', 'லொகேஷன் (GPS) ஆன் செய்யுங்க.'), error: true);
      return false;
    }
    var p = await Geolocator.checkPermission();
    if (p == LocationPermission.denied) p = await Geolocator.requestPermission();
    if (p == LocationPermission.denied || p == LocationPermission.deniedForever) {
      if (mounted && !quiet) {
        toast(context, context.tr('Allow location so passengers can see you coming.', 'பயணிகள் உங்களை பார்க்க லொகேஷன் அனுமதி தேவை.'), error: true);
        if (p == LocationPermission.deniedForever) Geolocator.openAppSettings();
      }
      return false;
    }
    await _gps?.cancel();
    final LocationSettings settings = !kIsWeb && defaultTargetPlatform == TargetPlatform.android
        ? AndroidSettings(
            accuracy: LocationAccuracy.high,
            distanceFilter: 50,
            intervalDuration: const Duration(seconds: 20),
            foregroundNotificationConfig: const ForegroundNotificationConfig(
              notificationTitle: 'UniGo Pilot is online',
              notificationText: 'Sharing your location with your passengers. Go offline in the app to stop.',
              enableWakeLock: true,
              setOngoing: true,
            ),
          )
        : const LocationSettings(accuracy: LocationAccuracy.high, distanceFilter: 50);
    _gps = Geolocator.getPositionStream(locationSettings: settings).listen(_send, onError: (_) {});
    return true;
  }

  Future<void> _send(Position p) async {
    if (DateTime.now().difference(_lastSent).inSeconds < 20) return;
    _lastSent = DateTime.now();
    try {
      await Api.instance.post('pilot.location', {'lat': '${p.latitude}', 'lng': '${p.longitude}'});
    } catch (_) {/* next fix will retry */}
  }

  // ---------- UI ----------

  @override
  Widget build(BuildContext context) {
    final pages = [_tripsPage(), _requestsPage(), _ridesPage(), _earningsPage(), const AccountScreen()];
    return Scaffold(
      body: IndexedStack(index: _tab, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) {
          setState(() => _tab = i);
          if (i < 4) _load();
        },
        destinations: [
          NavigationDestination(icon: const Icon(Icons.local_taxi_outlined), selectedIcon: const Icon(Icons.local_taxi), label: context.tr('Trips', 'பயணங்கள்')),
          NavigationDestination(
              icon: Badge(isLabelVisible: _list('requests').any((r) => r['my_quote'] == null), child: const Icon(Icons.campaign_outlined)),
              label: context.tr('Requests', 'கோரிக்கைகள்')),
          NavigationDestination(
              icon: Badge(isLabelVisible: _list('seg_requests').isNotEmpty, child: const Icon(Icons.alt_route)), label: context.tr('My rides', 'என் ரைடுகள்')),
          NavigationDestination(icon: const Icon(Icons.currency_rupee), label: context.tr('Earnings', 'வருமானம்')),
          NavigationDestination(icon: const Icon(Icons.person_outline), selectedIcon: const Icon(Icons.person), label: context.tr('Account', 'கணக்கு')),
        ],
      ),
    );
  }

  Widget _page(String title, List<Widget> children, {Widget? fab}) => Scaffold(
        appBar: AppBar(title: Text(title), actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh))]),
        floatingActionButton: fab,
        body: _data == null
            ? (_error != null ? ErrorView(_error!, onRetry: _load) : const Busy())
            : RefreshIndicator(onRefresh: _load, child: ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 96), children: children)),
      );

  Widget _empty(String en, String ta) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 40),
      child: Text(context.tr(en, ta), textAlign: TextAlign.center, style: const TextStyle(color: Brand.muted)));

  String _when(Map b) => '${niceDate('${b['date']}')}${b['time'] != null ? ' · ${niceTime('${b['time']}')}' : ''}';

  // Trips
  Widget _tripsPage() {
    final trips = _list('trips');
    final me = (_data?['me'] as Map?) ?? {};
    return _page('UniGo Pilot', [
      Card(
        color: _online ? Brand.green.withValues(alpha: .1) : null,
        child: SwitchListTile(
          value: _online,
          activeThumbColor: Brand.green,
          onChanged: _setOnline,
          title: Text(_online ? context.tr('You are online', 'நீங்க ஆன்லைன்') : context.tr('You are offline', 'நீங்க ஆஃப்லைன்'),
              style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text(_online
              ? context.tr('Your live location is shared with your paid passengers.', 'உங்க லைவ் லொகேஷன் பயணிகளுக்கு தெரியும்.')
              : context.tr('Go online when you start driving to pickup.', 'பிக்கப்புக்கு கிளம்பும்போது ஆன்லைன் ஆகுங்க.')),
        ),
      ),
      Padding(padding: const EdgeInsets.only(top: 6), child: Text('${context.tr('Hello', 'வணக்கம்')}, ${me['name'] ?? ''}', style: const TextStyle(color: Brand.muted))),
      SectionTitle(context.tr('Your trips', 'உங்க பயணங்கள்')),
      if (trips.isEmpty) _empty('No trips assigned yet. Send prices on Requests to get trips.', 'இன்னும் பயணம் ஒதுக்கப்படவில்லை. கோரிக்கைகளில் விலை அனுப்புங்க.'),
      for (final t in trips) _tripCard(t),
    ]);
  }

  Widget _tripCard(Map<String, dynamic> t) {
    final pax = Map<String, dynamic>.from((t['passenger'] as Map?) ?? {});
    final pickup = t['pickup'] as List?;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(child: Text('${t['from']} → ${t['to']}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16))),
            StatusChip('${t['status']}', '${t['status_label']}'),
          ]),
          const SizedBox(height: 4),
          Text('${t['ref']} · ${_when(t)} · ${t['type_label']}', style: const TextStyle(color: Brand.muted)),
          const SizedBox(height: 8),
          Text('${context.tr('Passenger', 'பயணி')}: ${pax['name'] ?? ''} · ${t['seats']} ${context.tr('seat(s)', 'இருக்கை')}'),
          if ('${t['pickup_address'] ?? ''}'.isNotEmpty) Text('📍 ${t['pickup_address']}'),
          if ('${t['drop_address'] ?? ''}'.isNotEmpty) Text('🏁 ${t['drop_address']}'),
          if (t['flight_no'] != null && '${t['flight_no']}'.isNotEmpty) Text('✈️ ${t['flight_no']} ${t['flight_time'] ?? ''}'),
          if ('${t['notes'] ?? ''}'.isNotEmpty) Text('📝 ${t['notes']}'),
          const SizedBox(height: 6),
          if ('${t['seat_codes'] ?? ''}'.isNotEmpty) Text('💺 ${context.tr('Seats', 'இருக்கைகள்')}: ${t['seat_codes']}'),
          if (t['pilot_fare'] != null)
            Text('${context.tr('You get', 'உங்களுக்கு')}: ${rupees(t['pilot_total'] ?? t['pilot_fare'])}',
                style: const TextStyle(fontWeight: FontWeight.w700)),
          if (t['cash'] == true && (t['collect'] ?? 0) > 0)
            Text('💵 ${context.tr('Collect cash', 'பணம் வசூலிக்கவும்')}: ${rupees(t['collect'])}', style: const TextStyle(fontWeight: FontWeight.w800, color: Brand.red)),
          if (t['status'] != 'paid')
            Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(context.tr('Waiting for the passenger to pay. Do not start until it shows Paid.', 'பயணி பணம் செலுத்த காத்திருக்கிறது. "Paid" ஆன பின் தொடங்குங்க.'),
                    style: const TextStyle(color: Brand.muted))),
          const SizedBox(height: 10),
          Wrap(spacing: 8, runSpacing: 8, children: [
            if (t['status'] == 'paid' && '${pax['phone'] ?? ''}'.isNotEmpty)
              FilledButton.icon(onPressed: () => callPhone('${pax['phone']}'), icon: const Icon(Icons.call), label: Text(context.tr('Call', 'அழை'))),
            OutlinedButton.icon(
              onPressed: () => openUrl(pickup != null
                  ? 'https://www.google.com/maps/dir/?api=1&destination=${pickup[0]},${pickup[1]}'
                  : 'https://www.google.com/maps/dir/?api=1&destination=${Uri.encodeComponent('${t['pickup_address'] ?? ''} ${t['from']}')}'),
              icon: const Icon(Icons.navigation_outlined),
              label: Text(context.tr('Navigate', 'வழி')),
            ),
            if (t['can_complete'] == true)
              FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: Brand.green, foregroundColor: Colors.white),
                  onPressed: () => _complete(t),
                  icon: const Icon(Icons.check),
                  label: Text(context.tr('Trip done', 'பயணம் முடிந்தது'))),
            if (t['can_decline'] == true)
              TextButton(style: TextButton.styleFrom(foregroundColor: Brand.red), onPressed: () => _decline(t), child: Text(context.tr('Can\'t do this trip', 'இந்த பயணம் முடியாது'))),
          ]),
        ]),
      ),
    );
  }

  Future<bool> _confirm(String title, String body) async =>
      await showDialog<bool>(
          context: context,
          builder: (_) => AlertDialog(title: Text(title), content: Text(body), actions: [
                TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('No', 'இல்லை'))),
                FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Yes', 'ஆம்'))),
              ])) ==
      true;

  Future<void> _complete(Map t) async {
    if (!await _confirm(context.tr('Trip completed?', 'பயணம் முடிந்ததா?'), '${t['ref']} · ${t['from']} → ${t['to']}') || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.complete', {'id': t['id']}));
    if (r != null && mounted) {
      toast(context, '${r['message']}');
      _load();
    }
  }

  Future<void> _decline(Map t) async {
    final reason = TextEditingController();
    final ok = await showDialog<bool>(
        context: context,
        builder: (_) => AlertDialog(
              title: Text(context.tr('Return this trip to UniGo?', 'இந்த பயணத்தை UniGo-விடம் திருப்பவா?')),
              content: TextField(controller: reason, decoration: InputDecoration(labelText: context.tr('Reason', 'காரணம்'))),
              actions: [
                TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Cancel', 'வேண்டாம்'))),
                FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Return trip', 'திருப்பு'))),
              ],
            ));
    if (ok != true || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.decline', {'id': t['id'], 'reason': reason.text}));
    if (r != null && mounted) {
      toast(context, '${r['message']}');
      _load();
    }
  }

  // Requests
  Widget _requestsPage() {
    final reqs = _list('requests');
    return _page(context.tr('Ride requests', 'பயணக் கோரிக்கைகள்'), [
      Text(context.tr('Send your price for trips you can do. UniGo picks a Pilot and tells you.', 'நீங்க செய்யக்கூடிய பயணங்களுக்கு விலை அனுப்புங்க. UniGo பைலட்டை தேர்வு செய்யும்.'),
          style: const TextStyle(color: Brand.muted)),
      const SizedBox(height: 8),
      if (reqs.isEmpty) _empty('No open requests right now. Pull down to refresh.', 'இப்போது கோரிக்கைகள் இல்லை.'),
      for (final b in reqs)
        Card(
          child: ListTile(
            contentPadding: const EdgeInsets.fromLTRB(14, 8, 10, 8),
            title: Text('${b['from']} → ${b['to']}', style: const TextStyle(fontWeight: FontWeight.w800)),
            subtitle: Text([
              '${_when(b)} · ${b['type_label']}',
              '${b['seats']} ${context.tr('seat(s)', 'இருக்கை')}${b['vehicle'] != null ? ' · ${b['vehicle']}' : ''}',
              if (b['offer'] != null) '${context.tr('Passenger offers', 'பயணி தரும் விலை')}: ${rupees(b['offer'])} ${b['unit']}',
              if (b['my_quote'] != null) '✅ ${context.tr('Your price', 'உங்க விலை')}: ${rupees(b['my_quote'])}',
            ].join('\n')),
            isThreeLine: true,
            trailing: FilledButton(onPressed: () => _quote(b), child: Text(b['my_quote'] == null ? context.tr('Quote', 'விலை') : context.tr('Edit', 'மாற்று'))),
          ),
        ),
    ]);
  }

  Future<void> _quote(Map b) async {
    final fare = TextEditingController(text: '${b['my_quote'] ?? b['offer'] ?? ''}'), note = TextEditingController();
    final ok = await showDialog<bool>(
        context: context,
        builder: (_) => AlertDialog(
              title: Text('${b['from']} → ${b['to']}'),
              content: Column(mainAxisSize: MainAxisSize.min, children: [
                TextField(
                    controller: fare,
                    autofocus: true,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: '${context.tr('Your price', 'உங்க விலை')} ${b['unit'] ?? ''}', prefixText: '₹ ')),
                TextField(controller: note, decoration: InputDecoration(labelText: context.tr('Note (optional)', 'குறிப்பு'))),
              ]),
              actions: [
                TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Cancel', 'வேண்டாம்'))),
                FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Send price', 'அனுப்பு'))),
              ],
            ));
    if (ok != true || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.quote', {'id': b['id'], 'fare': int.tryParse(fare.text.trim()) ?? 0, 'note': note.text}));
    if (r != null && mounted) {
      toast(context, '${r['message']}');
      _load();
    }
  }

  // Rides offered by the pilot
  Widget _ridesPage() {
    final rides = _list('rides');
    return _page(
      context.tr('My rides', 'என் ரைடுகள்'),
      [
        Text(context.tr('Going somewhere with empty seats? Offer a ride; after UniGo approves, passengers can book it.',
                'காலி இருக்கைகளுடன் போறீங்களா? ரைடு வழங்குங்க; UniGo ஒப்புதலுக்குப் பின் பயணிகள் புக் செய்யலாம்.'),
            style: const TextStyle(color: Brand.muted)),
        const SizedBox(height: 8),
        if (_list('seg_requests').isNotEmpty) ...[
          SectionTitle(context.tr('Passengers joining on the way', 'வழியில் சேரும் பயணிகள்')),
          Text(context.tr('Price worked out per km in the same proportion as your full-ride price. Accept it or change it.',
                  'முழு பயண விலையின் அதே விகிதத்தில் கி.மீ கணக்கில் விலை. ஏற்கவும் அல்லது மாற்றவும்.'),
              style: const TextStyle(color: Brand.muted)),
          for (final b in _list('seg_requests')) _segCard(b),
          SectionTitle(context.tr('Your rides', 'உங்க ரைடுகள்')),
        ],
        if (rides.isEmpty) _empty('No rides offered yet.', 'இன்னும் ரைடு இல்லை.'),
        for (final r in rides)
          Card(
            child: ListTile(
              title: Text('${r['from']} → ${r['to']}', style: const TextStyle(fontWeight: FontWeight.w800)),
              subtitle: Text('${_when(r)}\n${rupees(r['fare'])}/${context.tr('person', 'நபர்')} · ${r['seats_left']}/${r['seats_total']} ${context.tr('seats left', 'இருக்கை மீதம்')}'
                  '${r['seat_prices'] is Map ? '\n💺 ${(r['seat_prices'] as Map).entries.map((e) => '${e.key} ${rupees(e.value)}').join(' · ')}' : ''}'),
              isThreeLine: true,
              trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                StatusChip('${r['status']}', const {'pending': 'Waiting approval', 'published': 'Live', 'closed': 'Closed'}['${r['status']}'] ?? '${r['status']}'),
                if (r['status'] == 'pending' || r['status'] == 'published')
                  InkWell(onTap: () => _closeRide(r), child: Padding(padding: const EdgeInsets.only(top: 6), child: Text(context.tr('Close', 'மூடு'), style: const TextStyle(color: Brand.red)))),
              ]),
            ),
          ),
      ],
      fab: FloatingActionButton.extended(onPressed: _offerRide, icon: const Icon(Icons.add), label: Text(context.tr('Offer a ride', 'ரைடு வழங்கு'))),
    );
  }

  Widget _segCard(Map<String, dynamic> b) => Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${b['from']} → ${b['to']}  (~${b['seg_km']} km)', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
            Text('${context.tr('On your ride', 'உங்க ரைடு')} ${b['ride_from']} → ${b['ride_to']} · ${_when(b)} · ${b['seats']} ${context.tr('seat(s)', 'இருக்கை')}',
                style: const TextStyle(color: Brand.muted)),
            const SizedBox(height: 6),
            Text('${context.tr('Suggested for you', 'உங்களுக்கான பரிந்துரை')}: ${rupees(b['suggested'])}/${context.tr('seat', 'இருக்கை')} '
                '(${context.tr('full ride', 'முழு ரைடு')} ${rupees(b['ride_fare'])}) · ${context.tr('Total', 'மொத்தம்')} ${rupees(b['suggested_total'])}',
                style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Wrap(spacing: 8, runSpacing: 8, children: [
              FilledButton(onPressed: () => _seg(b, 'accept'), child: Text(context.tr('Accept', 'ஏற்கிறேன்'))),
              OutlinedButton(onPressed: () => _segEdit(b), child: Text(context.tr('Change price', 'விலை மாற்று'))),
              TextButton(style: TextButton.styleFrom(foregroundColor: Brand.red), onPressed: () => _seg(b, 'decline'), child: Text(context.tr("Can't pick up", 'ஏற்ற முடியாது'))),
            ]),
          ]),
        ),
      );

  Future<void> _seg(Map b, String what, [int? fare]) async {
    if (what == 'decline' && (!await _confirm(context.tr("Can't pick up this passenger?", 'இந்த பயணியை ஏற்ற முடியாதா?'), '${b['from']} → ${b['to']}') || !mounted)) return;
    final r = await guard(context, () => Api.instance.post('pilot.seg_price', {'id': b['id'], 'do': what, 'fare': ?fare}));
    if (r != null && mounted) {
      toast(context, '${r['message']}');
      _load();
    }
  }

  Future<void> _segEdit(Map b) async {
    final fare = TextEditingController(text: '${b['suggested'] ?? ''}');
    final ok = await showDialog<bool>(
        context: context,
        builder: (_) => AlertDialog(
              title: Text('${b['from']} → ${b['to']}'),
              content: TextField(
                  controller: fare,
                  autofocus: true,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(labelText: context.tr('Your price per seat', 'ஒரு இருக்கைக்கு உங்க விலை'), prefixText: '₹ ')),
              actions: [
                TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Cancel', 'வேண்டாம்'))),
                FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Confirm', 'உறுதி'))),
              ],
            ));
    if (ok != true || !mounted) return;
    await _seg(b, 'accept', int.tryParse(fare.text.trim()) ?? 0);
  }

  Future<void> _closeRide(Map r) async {
    if (!await _confirm(context.tr('Close this ride?', 'இந்த ரைடை மூடவா?'), '${r['from']} → ${r['to']}') || !mounted) return;
    final x = await guard(context, () => Api.instance.post('pilot.ride_close', {'id': r['id']}));
    if (x != null && mounted) _load();
  }

  Future<void> _offerRide() async {
    final layout = _data?['seat_layout'] is Map ? Map<String, dynamic>.from(_data!['seat_layout'] as Map) : <String, dynamic>{};
    final sent = await Navigator.of(context).push<bool>(MaterialPageRoute(
        builder: (_) => _OfferRideScreen(
            maxSeats: (_data?['max_seats'] as num?)?.toInt() ?? 7, seatSelect: _data?['seat_select'] == true, layout: layout.map((k, v) => MapEntry(k, '$v')))));
    if (sent == true) _load();
  }

  // Earnings
  Widget _earningsPage() {
    final done = _list('done');
    return _page(context.tr('Earnings', 'வருமானம்'), [
      Card(
        color: Brand.navy,
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(context.tr('Last 20 completed trips', 'கடைசி 20 முடிந்த பயணங்கள்'), style: const TextStyle(color: Colors.white70)),
            const SizedBox(height: 6),
            Text(rupees(_data?['earned'] ?? 0), style: const TextStyle(color: Brand.gold2, fontSize: 32, fontWeight: FontWeight.w900)),
          ]),
        ),
      ),
      SectionTitle(context.tr('Completed trips', 'முடிந்த பயணங்கள்')),
      if (done.isEmpty) _empty('No completed trips yet.', 'இன்னும் முடிந்த பயணம் இல்லை.'),
      for (final d in done)
        Card(
          child: ListTile(
            title: Text('${d['from']} → ${d['to']}'),
            subtitle: Text('${d['ref']} · ${niceDate('${d['date']}')}${d['rating'] != null ? ' · ${'★' * (d['rating'] as int)}' : ''}'),
            trailing: Text(rupees(d['earned']), style: const TextStyle(fontWeight: FontWeight.w800)),
          ),
        ),
    ]);
  }
}

class _OfferRideScreen extends StatefulWidget {
  const _OfferRideScreen({this.maxSeats = 7, this.seatSelect = false, this.layout = const {}});
  final int maxSeats;
  final bool seatSelect;
  final Map<String, String> layout;
  @override
  State<_OfferRideScreen> createState() => _OfferRideScreenState();
}

class _OfferRideScreenState extends State<_OfferRideScreen> {
  final _from = TextEditingController(), _to = TextEditingController(), _fare = TextEditingController(), _note = TextEditingController();
  DateTime _date = DateTime.now();
  TimeOfDay? _time;
  late int _seats = widget.maxSeats < 3 ? widget.maxSeats : 3;
  late final Map<String, TextEditingController> _seatPrice = {for (final k in widget.layout.keys) k: TextEditingController()};
  Map<String, String> _err = {};

  Future<void> _submit() async {
    setState(() => _err = {});
    try {
      final r = await Api.instance.post('pilot.ride_offer', {
        'from': _from.text.trim(),
        'to': _to.text.trim(),
        'date': ymd(_date),
        'time': _time == null ? '' : hm(_time!),
        'fare': int.tryParse(_fare.text.trim()) ?? 0,
        'seats': _seats,
        'note': _note.text.trim(),
        if (widget.seatSelect)
          'seat_prices': {for (final e in _seatPrice.entries) if ((int.tryParse(e.value.text.trim()) ?? 0) > 0) e.key: int.parse(e.value.text.trim())},
      });
      if (!mounted) return;
      toast(context, '${r['message']}');
      Navigator.pop(context, true);
    } on ApiError catch (e) {
      setState(() => _err = e.fields);
      if (mounted) toast(context, e.message, error: true);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(context.tr('Offer a ride', 'ரைடு வழங்கு'))),
        body: ListView(padding: const EdgeInsets.all(16), children: [
          PlaceField(label: context.tr('From', 'எங்கிருந்து'), controller: _from, error: _err['from'], icon: Icons.trip_origin),
          const SizedBox(height: 12),
          PlaceField(label: context.tr('To', 'எங்கு'), controller: _to, error: _err['to']),
          const SizedBox(height: 12),
          Row(children: [
            Expanded(
                child: OutlinedButton.icon(
                    icon: const Icon(Icons.event),
                    label: Text(niceDate(ymd(_date))),
                    onPressed: () async {
                      final d = await showDatePicker(context: context, initialDate: _date, firstDate: DateTime.now(), lastDate: DateTime.now().add(const Duration(days: 90)));
                      if (d != null) setState(() => _date = d);
                    })),
            const SizedBox(width: 10),
            Expanded(
                child: OutlinedButton.icon(
                    icon: const Icon(Icons.schedule),
                    label: Text(_time == null ? context.tr('Time', 'நேரம்') : _time!.format(context)),
                    onPressed: () async {
                      final t = await showTimePicker(context: context, initialTime: _time ?? const TimeOfDay(hour: 6, minute: 0));
                      if (t != null) setState(() => _time = t);
                    })),
          ]),
          if (_err['date'] != null) Text(_err['date']!, style: const TextStyle(color: Brand.red)),
          const SizedBox(height: 12),
          TextField(
              controller: _fare,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(labelText: context.tr('Your minimum fare per person', 'ஒரு நபருக்கு குறைந்தபட்ச கட்டணம்'), prefixText: '₹ ', errorText: _err['fare'])),
          const SizedBox(height: 12),
          Row(children: [
            Expanded(
                child: Text('${context.tr('Seats available', 'காலி இருக்கைகள்')} (max ${widget.maxSeats})', style: const TextStyle(fontWeight: FontWeight.w700))),
            IconButton(onPressed: _seats > 1 ? () => setState(() => _seats--) : null, icon: const Icon(Icons.remove_circle_outline)),
            Text('$_seats', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            IconButton(onPressed: _seats < widget.maxSeats ? () => setState(() => _seats++) : null, icon: const Icon(Icons.add_circle_outline)),
          ]),
          if (_err['seats'] != null) Text(_err['seats']!, style: const TextStyle(color: Brand.red)),
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Text(
                context.tr('Passengers can also join on the way (a town between From and To). You confirm their price first.',
                    'From, To இடையே உள்ள ஊரில் பயணிகள் வழியில் சேரலாம். அவர்கள் விலையை நீங்கள் முதலில் உறுதி செய்வீர்கள்.'),
                style: const TextStyle(color: Brand.muted)),
          ),
          if (widget.seatSelect && widget.layout.isNotEmpty)
            ExpansionTile(
              tilePadding: EdgeInsets.zero,
              title: Text(context.tr('Different price for each seat? (optional)', 'ஒவ்வொரு இருக்கைக்கும் வேறு விலை? (விருப்பம்)')),
              children: [
                for (final e in widget.layout.entries)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: TextField(
                        controller: _seatPrice[e.key],
                        keyboardType: TextInputType.number,
                        decoration: InputDecoration(labelText: e.value, prefixText: '₹ ')),
                  ),
              ],
            ),
          TextField(controller: _note, decoration: InputDecoration(labelText: context.tr('Note (optional)', 'குறிப்பு'))),
          const SizedBox(height: 20),
          BigButton(context.tr('Send to UniGo', 'UniGo-க்கு அனுப்பு'), onPressed: _submit),
        ]),
      );
}
