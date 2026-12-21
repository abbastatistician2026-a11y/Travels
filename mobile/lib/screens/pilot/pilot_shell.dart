// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:permission_handler/permission_handler.dart';

import '../../core/alerts.dart';
import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../core/session.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import '../account_screen.dart';
import 'ride_share.dart';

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

  Timer? _poll;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
    // Live pop-ups: new ride requests, confirmations and cancellations, checked every 25 seconds.
    _poll = Timer.periodic(const Duration(seconds: 25), (_) => _checkEvents());
    _checkEvents();
    // Phone alerts: permission + register this phone; a push while the app is open shows as a pop-up.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      Alerts.instance.register('pilot', SessionScope.read(context).tamil);
      Alerts.instance.onForeground = (title, body, kind) {
        if (!mounted) return;
        showPopup(context, popupIcon(kind), title, body);
        _checkEvents(silent: true);
      };
      Alerts.instance.opened.addListener(_openAlert);
      _openAlert();
    });
  }

  /// The Pilot tapped a phone alert: show their trip, or the open requests.
  void _openAlert() {
    final d = Alerts.instance.opened.value;
    if (d == null || !mounted) return;
    Alerts.instance.opened.value = null;
    final id = int.tryParse(d['booking'] ?? '');
    final mine = _list('trips').any((t) => t['id'] == id);
    setState(() => _tab = mine || d['kind'] == 'accept' || d['kind'] == 'cancel' ? 0 : 1);
    _load();
  }

  int _lastEvent = 0;
  Future<void> _checkEvents({bool silent = false}) async {
    try {
      final r = await Api.instance.get('events', {'role': 'pilot', 'since': '$_lastEvent'});
      final ev = ((r['events'] as List?) ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
      final first = _lastEvent == 0;
      _lastEvent = (r['last'] as num?)?.toInt() ?? _lastEvent;
      if (first || ev.isEmpty || !mounted) return;
      if (!silent) {
        for (final e in ev.take(2)) {
          final title = eventTitle(context, '${e['title']}');
          if (Alerts.instance.foreground) {
            showPopup(context, popupIcon('${e['kind']}'), title, '${e['text']}');
          } else if (!Alerts.instance.firebaseOn) {
            // App in the background (e.g. Online with the location service): a phone notification instead.
            Alerts.instance.show(title, '${e['text']}', {'kind': '${e['kind']}', 'ref': '${e['ref']}'});
          }
        }
      }
      _load();
    } catch (_) {/* offline: try again next time */}
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _gps?.cancel();
    _poll?.cancel();
    Alerts.instance.opened.removeListener(_openAlert);
    Alerts.instance.onForeground = null;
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
    // Android 13+: the "UniGo Pilot is online" notification is only shown if notifications are allowed.
    if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android && !await Permission.notification.isGranted) {
      await Permission.notification.request();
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
          if (i == 3) _loadMoney();
        },
        destinations: [
          NavigationDestination(icon: const Icon(Icons.local_taxi_outlined), selectedIcon: const Icon(Icons.local_taxi), label: context.tr('Trips', 'பயணங்கள்')),
          NavigationDestination(
              icon: Badge(isLabelVisible: _list('requests').any((r) => r['my_quote'] == null), child: const Icon(Icons.campaign_outlined)),
              label: context.tr('Requests', 'கோரிக்கைகள்')),
          NavigationDestination(
              icon: Badge(isLabelVisible: _list('seg_requests').isNotEmpty, child: const Icon(Icons.alt_route)), label: context.tr('My rides', 'என் ரைடுகள்')),
          NavigationDestination(
              icon: Badge(isLabelVisible: _list('done').any((d) => d['can_rate'] == true), child: const Icon(Icons.currency_rupee)),
              label: context.tr('My money', 'என் பணம்')),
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
      if (trips.isEmpty) _empty('No trips assigned yet. Send prices on Requests to get trips.', 'இன்னும் பயணம் ஒதுக்கப்படல. கோரிக்கைகளில் விலை அனுப்புங்க.'),
      for (final (i, t) in trips.indexed) FadeIn(index: i, child: _tripCard(t)),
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
          Text('${'${pax['name'] ?? ''}'.isEmpty ? context.tr('Passenger', 'பயணி') : '👤 ${pax['name']}'}'
              ' · ${t['seats']} ${context.tr('seat(s)', 'சீட்')}'),
          if ('${t['pickup_address'] ?? ''}'.isNotEmpty) Text('📍 ${t['pickup_address']}'),
          if ('${t['drop_address'] ?? ''}'.isNotEmpty) Text('🏁 ${t['drop_address']}'),
          if (t['flight_no'] != null && '${t['flight_no']}'.isNotEmpty) Text('✈️ ${t['flight_no']} ${t['flight_time'] ?? ''}'),
          if ('${t['notes'] ?? ''}'.isNotEmpty) Text('📝 ${t['notes']}'),
          const SizedBox(height: 6),
          if ('${t['seat_codes'] ?? ''}'.isNotEmpty) Text('💺 ${context.tr('Seats', 'சீட்டுகள்')}: ${t['seat_codes']}'),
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
              FilledButton.icon(onPressed: () => callPhone('${pax['phone']}'), icon: const Icon(Icons.call), label: Text(context.tr('Call', 'கால்')))
            else if ('${t['support_phone'] ?? ''}'.isNotEmpty)
              OutlinedButton.icon(onPressed: () => callPhone('${t['support_phone']}'), icon: const Icon(Icons.support_agent),
                  label: Text(context.tr('Call UniGo', 'UniGo-க்கு கால்'))),
            OutlinedButton.icon(
              onPressed: () => openUrl(pickup != null
                  ? 'https://www.google.com/maps/dir/?api=1&destination=${pickup[0]},${pickup[1]}'
                  : 'https://www.google.com/maps/dir/?api=1&destination=${Uri.encodeComponent('${t['pickup_address'] ?? ''} ${t['from']}')}'),
              icon: const Icon(Icons.navigation_outlined),
              label: Text(context.tr('Navigate', 'வழி')),
            ),
            if (t['can_arrive'] == true)
              FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: Brand.gold, foregroundColor: Brand.navy2),
                  onPressed: () => _arrived(t),
                  icon: const Icon(Icons.where_to_vote),
                  label: Text(context.tr("I've arrived", 'வந்துட்டேன்')))
            else if (t['arrived'] == true)
              Chip(avatar: const Icon(Icons.where_to_vote, size: 18, color: Brand.green), label: Text(context.tr('Passenger told you arrived', 'நீங்க வந்ததை பயணிக்கு சொல்லியாச்சு'))),
            if (t['can_complete'] == true)
              FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: Brand.green, foregroundColor: Colors.white),
                  onPressed: () => _complete(t),
                  icon: const Icon(Icons.check),
                  label: Text(context.tr('Trip done', 'பயணம் முடிந்தது'))),
            if (t['cancel_requested'] == true)
              Chip(avatar: const Icon(Icons.hourglass_top, size: 18), label: Text(context.tr('Cancellation asked — waiting for UniGo', 'ரத்து கேட்டாச்சு — UniGo பதிலுக்கு காத்திருக்கு')))
            else if (t['can_request_cancel'] == true)
              TextButton(style: TextButton.styleFrom(foregroundColor: Brand.red), onPressed: () => _decline(t),
                  child: Text(context.tr("Can't do this trip? Ask UniGo", 'இந்த ட்ரிப் முடியாதா? UniGo-விடம் கேளுங்க'))),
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

  Future<void> _arrived(Map t) async {
    final r = await guard(context, () => Api.instance.post('pilot.arrived', {'id': t['id']}));
    if (r != null && mounted) {
      toast(context, context.tr('The passenger has been told you have arrived.', 'நீங்க வந்ததை பயணிக்கு சொல்லியாச்சு.'));
      _load();
    }
  }

  Future<void> _complete(Map t) async {
    if (!await _confirm(context.tr('Trip completed?', 'பயணம் முடிந்ததா?'), '${t['ref']} · ${t['from']} → ${t['to']}') || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.complete', {'id': t['id']}));
    if (r != null && mounted) {
      toast(context, '${r['message']}');
      await _load();
      if (!mounted) return;
      // Optional: costs for this trip and a rating for the passenger(s)
      final next = await showModalBottomSheet<String>(
          context: context,
          showDragHandle: true,
          builder: (c) => SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
                  child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Text(context.tr('Great job! 🎉', 'சூப்பர்! 🎉'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900)),
                    const SizedBox(height: 6),
                    Text(context.tr('Optional: add your costs to see your profit, and rate your passenger.',
                        'விருப்பம்னா: லாபம் தெரிய செலவை போடுங்க, பயணிக்கு ரேட்டிங் குடுங்க.')),
                    const SizedBox(height: 14),
                    FilledButton.icon(onPressed: () => Navigator.pop(c, 'cost'), icon: const Icon(Icons.local_gas_station), label: Text(context.tr('Add diesel / costs', 'டீசல் / செலவு போடு'))),
                    const SizedBox(height: 8),
                    OutlinedButton.icon(onPressed: () => Navigator.pop(c, 'rate'), icon: const Icon(Icons.star_outline), label: Text(context.tr('Rate passenger', 'பயணிக்கு ரேட்டிங்'))),
                    TextButton(onPressed: () => Navigator.pop(c), child: Text(context.tr('Later', 'அப்புறம்'))),
                  ]),
                ),
              ));
      if (!mounted) return;
      if (next == 'cost') await _addExpense(bookingId: t['id']);
      if (next == 'rate') await _rate({'id': t['id'], 'from': t['from'], 'to': t['to']});
    }
  }

  Future<void> _decline(Map t) async {
    final pick = await pickReason(context,
        reasons: SessionScope.read(context).config['pilot_cancel_reasons'] as List? ?? const [],
        title: context.tr('Ask UniGo to cancel this trip?', 'இந்த ட்ரிப்பை ரத்து பண்ண UniGo-விடம் கேக்கவா?'),
        intro: context.tr('You cannot cancel an accepted trip yourself. UniGo checks your reason and decides. Until then the trip stays yours.',
            'ஒத்துக்கிட்ட ட்ரிப்பை நீங்களே ரத்து பண்ண முடியாது. UniGo காரணத்தை பாத்து முடிவு பண்ணும். அதுவரைக்கும் ட்ரிப் உங்களோடது தான்.'),
        confirm: context.tr('Send cancellation request', 'ரத்து கோரிக்கை அனுப்பு'));
    if (pick == null || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.cancel_request', {'id': t['id'], ...pick}));
    if (r != null && mounted) {
      showPopup(context, '📨', context.tr('Request sent', 'கோரிக்கை அனுப்பியாச்சு'), '${r['message']}');
      _load();
    }
  }

  Future<void> _rideCancel(Map r) async {
    final pick = await pickReason(context,
        reasons: SessionScope.read(context).config['pilot_cancel_reasons'] as List? ?? const [],
        title: context.tr('Ask UniGo to cancel this ride?', 'இந்த ரைடை ரத்து பண்ண UniGo-விடம் கேக்கவா?'),
        intro: context.tr('${r['bookings']} passenger booking(s) on this ride. UniGo checks your reason; if approved, they get a full refund and are told.',
            'இந்த ரைடில் ${r['bookings']} புக்கிங் இருக்கு. UniGo உங்க காரணத்தை பாக்கும்; ஒப்புதல் கிடைச்சா பயணிகளுக்கு முழு பணமும் திரும்ப கிடைக்கும்.'),
        confirm: context.tr('Send cancellation request', 'ரத்து கோரிக்கை அனுப்பு'));
    if (pick == null || !mounted) return;
    final res = await guard(context, () => Api.instance.post('pilot.ride_cancel_request', {'id': r['id'], ...pick}));
    if (res != null && mounted) {
      showPopup(context, '📨', context.tr('Request sent', 'கோரிக்கை அனுப்பியாச்சு'), '${res['message']}');
      _load();
    }
  }

  // Requests: every Pilot sees open requests (first name, trip, date, time, pickup, drop, kind — never the number)
  Widget _requestsPage() {
    final reqs = _list('requests');
    return _page(context.tr('Ride requests', 'ட்ரிப் கோரிக்கைகள்'), [
      Text(context.tr('Accept at the passenger\'s price, or send your own price — they can accept it or offer more. The first Pilot to accept gets the trip.',
              'பயணி விலையிலேயே ஓகே பண்ணுங்க, இல்லன்னா உங்க விலையை அனுப்புங்க — அவங்க ஓகே பண்ணலாம் இல்லன்னா கூட்டி சொல்லலாம். முதல்ல ஓகே பண்றவங்களுக்கு ட்ரிப்.'),
          style: const TextStyle(color: Brand.muted)),
      const SizedBox(height: 8),
      FairPriceCard(rules: _data?['fair_price']),
      if (reqs.isEmpty) _empty('No open requests right now. Pull down to refresh.', 'இப்போது கோரிக்கைகள் இல்லை.'),
      for (final (i, b) in reqs.indexed) FadeIn(index: i, child: Press(child: _requestCard(b))),
    ]);
  }

  Widget _requestCard(Map<String, dynamic> b) {
    Widget line(String icon, String text) => Padding(
        padding: const EdgeInsets.only(top: 3),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(icon), const SizedBox(width: 6), Expanded(child: Text(text))]));
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('${b['from']} → ${b['to']}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
          const SizedBox(height: 6),
          Chip(label: Text('${b['kind'] ?? b['type_label']}'), visualDensity: VisualDensity.compact, materialTapTargetSize: MaterialTapTargetSize.shrinkWrap),
          line('👤', '${b['passenger_name'] ?? ''}'),
          line('📅', _when(b)),
          line('💺', '${b['seats']} ${b['type'] == 'full' ? context.tr('passenger(s)', 'பயணி') : context.tr('seat(s)', 'சீட்')}'),
          if ('${b['pickup_address'] ?? ''}'.isNotEmpty) line('📍', '${b['pickup_address']}'),
          if ('${b['drop_address'] ?? ''}'.isNotEmpty) line('🏁', '${b['drop_address']}'),
          if ('${b['flight_no'] ?? ''}'.isNotEmpty) line('✈️', '${b['flight_no']} ${b['flight_time'] ?? ''}'),
          const SizedBox(height: 8),
          if (b['offer'] != null)
            Text('${b['own_offer'] == true ? context.tr("Passenger's price, in your hand", 'பயணி சொன்ன விலை, உங்க கையில') : context.tr('In your hand', 'உங்க கையில')}: '
                '${rupees(b['offer'])} ${b['unit'] ?? ''}${(b['extra'] ?? 0) > 0 ? '  (+${rupees(b['extra'])} ${context.tr('extra', 'கூடுதல்')})' : ''}',
                style: const TextStyle(fontWeight: FontWeight.w800)),
          if (b['normal'] != null) Text('${context.tr('Normal price', 'சாதாரண விலை')}: ${rupees(b['normal'])}', style: const TextStyle(color: Brand.muted)),
          if (b['my_quote'] != null) Text('✅ ${context.tr('Your price sent', 'நீங்க அனுப்பின விலை')}: ${rupees(b['my_quote'])}'),
          const SizedBox(height: 10),
          Wrap(spacing: 8, runSpacing: 8, children: [
            if (b['can_accept'] == true)
              FilledButton.icon(onPressed: () => _accept(b), icon: const Icon(Icons.check), label: Text(context.tr('Accept', 'ஓகே பண்ணு'))),
            OutlinedButton(onPressed: () => _quote(b), child: Text(b['my_quote'] == null ? context.tr('Send my price', 'என் விலை அனுப்பு') : context.tr('Change my price', 'என் விலை மாற்று'))),
          ]),
        ]),
      ),
    );
  }

  Future<void> _accept(Map b) async {
    if (!await _confirm(context.tr('Accept this trip?', 'இந்த ட்ரிப்பை ஓகே பண்ணவா?'),
            '${b['from']} → ${b['to']} · ${_when(b)}\n${context.tr('You get', 'உங்களுக்கு')} ${rupees(b['offer'])} ${b['unit'] ?? ''}.\n\n'
            '${context.tr('After accepting you cannot cancel it yourself — only ask UniGo.', 'ஒத்துக்கிட்டதுக்கு அப்புறம் நீங்களே ரத்து பண்ண முடியாது — UniGo-விடம் தான் கேக்கணும்.')}') ||
        !mounted) {
      return;
    }
    final r = await guard(context, () => Api.instance.post('pilot.accept', {'id': b['id']}));
    if (r != null && mounted) {
      showPopup(context, '🤝', context.tr('Trip accepted', 'ட்ரிப் உங்களுக்கு'), '${r['message']}');
      setState(() => _tab = 0);
      _load();
    } else if (mounted) {
      _load();
    }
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
                    decoration: InputDecoration(
                        labelText: '${context.tr('Your price — in your hand', 'உங்க விலை — கையில')} ${b['unit'] ?? ''}',
                        helperText: b['normal'] != null ? '${context.tr('Normal price', 'சாதாரண விலை')}: ${rupees(b['normal'])}' : null,
                        prefixText: '₹ ')),
                TextField(controller: note, decoration: InputDecoration(labelText: context.tr('Note (optional)', 'குறிப்பு'))),
              ]),
              actions: [
                TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Cancel', 'வேணாம்'))),
                FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(context.tr('Send price', 'அனுப்பு'))),
              ],
            ));
    if (ok != true || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.quote', {'id': b['id'], 'fare': int.tryParse(fare.text.trim()) ?? 0, 'note': note.text}));
    if (r != null && mounted) {
      toast(context, '${r['message']} ${r['passenger_pays'] != null ? '${context.tr('Passenger pays', 'பயணி கட்டுறது')} ${rupees(r['passenger_pays'])}.' : ''}');
      _load();
    }
  }

  // Rides offered by the pilot
  Widget _ridesPage() {
    final rides = _list('rides');
    return _page(
      context.tr('My rides', 'என் ரைடுகள்'),
      [
        Text(_data?['auto_mode'] == true
                ? context.tr('Going somewhere with empty seats? Post your ride with a price per seat — it goes live at once and passengers book it.',
                    'காலி சீட்களுடன் போறீங்களா? ஒரு சீட்டுக்கு விலை போட்டு ரைடை போடுங்க — உடனே லைவ் ஆகும், பயணிகள் புக் பண்ணுவாங்க.')
                : context.tr('Going somewhere with empty seats? Offer a ride; after UniGo approves, passengers can book it.',
                    'காலி சீட்களுடன் போறீங்களா? ரைடு வழங்குங்க; UniGo ஒப்புதலுக்குப் பின் பயணிகள் புக் செய்யலாம்.'),
            style: const TextStyle(color: Brand.muted)),
        const SizedBox(height: 8),
        if (_list('seg_requests').isNotEmpty) ...[
          SectionTitle(context.tr('Passengers waiting for your OK', 'உங்க ஓகேக்கு காத்திருக்கும் பயணிகள்')),
          Text(context.tr('Accept the price or change it. Prices shown are what you get in hand.',
                  'விலையை ஓகே பண்ணுங்க இல்லன்னா மாத்துங்க. காட்டுற விலை உங்க கையில வர்றது.'),
              style: const TextStyle(color: Brand.muted)),
          for (final b in _list('seg_requests')) _segCard(b),
          SectionTitle(context.tr('Your rides', 'உங்க ரைடுகள்')),
        ],
        if (rides.isEmpty) _empty('No rides offered yet.', 'இன்னும் ரைடு இல்லை.'),
        for (final (i, r) in rides.indexed) FadeIn(index: i, child: _rideCard(r)),
      ],
      fab: FloatingActionButton.extended(onPressed: _offerRide, icon: const Icon(Icons.add), label: Text(context.tr('Offer a ride', 'ரைடு வழங்கு'))),
    );
  }

  Widget _rideCard(Map<String, dynamic> r) {
    final live = r['status'] == 'published', open = live || r['status'] == 'pending';
    final label = {'pending': context.tr('Waiting approval', 'ஒப்புதலுக்கு காத்திருக்கு'), 'published': context.tr('LIVE — taking bookings', 'லைவ் — புக்கிங் வருது'),
          'closed': context.tr('Closed', 'மூடியாச்சு'), 'rejected': context.tr('Not approved', 'ஒப்புதல் இல்லை')}['${r['status']}'] ?? '${r['status']}';
    return Card(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: BorderSide(color: live ? Brand.green : Colors.transparent, width: 1.5)),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Icon(live ? Icons.circle : Icons.circle_outlined, size: 12, color: live ? Brand.green : Brand.muted),
            const SizedBox(width: 6),
            Expanded(child: Text(label, style: TextStyle(fontWeight: FontWeight.w800, color: live ? Brand.green : Brand.muted, fontSize: 13))),
          ]),
          const SizedBox(height: 6),
          Text('${r['from']} → ${r['to']}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
          Text(_when(r), style: const TextStyle(color: Brand.muted)),
          const SizedBox(height: 4),
          Text('${rupees(r['fare'])}/${context.tr('seat', 'சீட்')} · ${r['seats_left']}/${r['seats_total']} ${context.tr('seats left', 'சீட் மீதம்')}',
              style: const TextStyle(fontWeight: FontWeight.w700)),
          if (r['seat_prices'] is Map) Text('💺 ${(r['seat_prices'] as Map).entries.map((e) => '${e.key} ${rupees(e.value)}').join(' · ')}'),
          if ((r['bookings'] as num? ?? 0) > 0) Text('👥 ${r['bookings']} ${context.tr('booking(s)', 'புக்கிங்')}', style: const TextStyle(fontWeight: FontWeight.w600)),
          if (r['share'] is Map) ...[
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFF25D366), foregroundColor: Colors.white),
                onPressed: () => shareRide(context, r),
                icon: const Icon(Icons.share),
                label: Text(context.tr('Share ride — WhatsApp status, Insta, Facebook', 'ரைடை பகிர் — வாட்ஸ்அப் ஸ்டேட்டஸ், இன்ஸ்டா, ஃபேஸ்புக்')),
              ),
            ),
          ],
          if (r['cancel_requested'] == true) ...[
            const SizedBox(height: 8),
            Chip(avatar: const Icon(Icons.hourglass_top, size: 18), label: Text(context.tr('Cancellation asked — waiting for UniGo', 'ரத்து கேட்டாச்சு — UniGo பதிலுக்கு காத்திருக்கு'))),
          ] else if (r['can_request_cancel'] == true) ...[
            const SizedBox(height: 4),
            TextButton.icon(
              style: TextButton.styleFrom(foregroundColor: Brand.red),
              onPressed: () => _rideCancel(r),
              icon: const Icon(Icons.report_outlined),
              label: Text(context.tr("Can't do this ride? Ask UniGo to cancel", 'இந்த ரைடு முடியாதா? ரத்து பண்ண UniGo-விடம் கேளுங்க')),
            ),
          ],
          if (open) ...[
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                style: OutlinedButton.styleFrom(foregroundColor: Brand.red, side: const BorderSide(color: Brand.red, width: 1.6)),
                onPressed: () => _closeRide(r),
                icon: const Icon(Icons.stop_circle_outlined),
                label: Text(context.tr('Close bookings for this ride', 'இந்த ரைடுக்கு புக்கிங்கை நிறுத்து')),
              ),
            ),
          ],
        ]),
      ),
    );
  }

  Widget _segCard(Map<String, dynamic> b) => Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${b['from']} → ${b['to']}${b['seg_km'] != null ? '  (~${b['seg_km']} km)' : ''}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
            Text('${context.tr('On your ride', 'உங்க ரைடு')} ${b['ride_from']} → ${b['ride_to']} · ${_when(b)} · ${b['seats']} ${context.tr('seat(s)', 'சீட்')}',
                style: const TextStyle(color: Brand.muted)),
            const SizedBox(height: 6),
            Text(
                b['own_offer'] == true
                    ? '${context.tr("Passenger's price, in your hand", 'பயணி சொன்ன விலை, உங்க கையில')}: ${rupees(b['suggested'])}/${context.tr('seat', 'சீட்')}'
                        '${b['normal'] != null ? ' · ${context.tr('Normal', 'சாதாரண விலை')} ${rupees(b['normal'])}' : ''} · ${context.tr('Total', 'மொத்தம்')} ${rupees(b['suggested_total'])}'
                    : '${context.tr('Suggested for you', 'உங்களுக்கான பரிந்துரை')}: ${rupees(b['suggested'])}/${context.tr('seat', 'சீட்')} '
                        '(${context.tr('full ride', 'முழு ரைடு')} ${rupees(b['ride_fare'])}) · ${context.tr('Total', 'மொத்தம்')} ${rupees(b['suggested_total'])}',
                style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Wrap(spacing: 8, runSpacing: 8, children: [
              FilledButton(onPressed: () => _seg(b, 'accept'), child: Text(context.tr('Accept', 'ஏற்குறேன்'))),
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
                  decoration: InputDecoration(labelText: context.tr('Your price per seat', 'ஒரு சீட்டுக்கு உங்க விலை'), prefixText: '₹ ')),
              actions: [
                TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.tr('Cancel', 'வேணாம்'))),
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
            maxSeats: (_data?['max_seats'] as num?)?.toInt() ?? 7,
            seatSelect: _data?['seat_select'] == true,
            layout: layout.map((k, v) => MapEntry(k, '$v')),
            saved: _list('saved_prices'),
            guide: _data?['guide'] == true,
            fairRules: _data?['fair_price'],
            autoMode: _data?['auto_mode'] == true)));
    if (sent == true) _load();
  }

  // My money: stats, costs, profit, rate passengers (no passenger names)
  Map<String, dynamic>? _money;
  bool _moneyAsked = false;

  Future<void> _loadMoney() async {
    _moneyAsked = true;
    try {
      final r = await Api.instance.get('pilot.money');
      if (mounted) setState(() => _money = r);
    } on ApiError catch (_) {/* the page shows the home data */}
  }

  Widget _stat(String label, String value, IconData icon) => Expanded(
        child: Card(
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Icon(icon, color: Brand.gold, size: 22),
              const SizedBox(height: 6),
              Text(value, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: context.head)),
              Text(label, style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
            ]),
          ),
        ),
      );

  Widget _profitCard(String title, Map m) {
    final profit = (m['profit'] as num?) ?? 0;
    return Expanded(
      child: Card(
        color: Brand.navy,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title, style: const TextStyle(color: Colors.white70)),
            Text(rupees(m['earned'] ?? 0), style: const TextStyle(color: Brand.gold2, fontSize: 22, fontWeight: FontWeight.w900)),
            Text('${context.tr('Spent', 'செலவு')} ${rupees(m['expenses'] ?? 0)}', style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
            Text('${context.tr('Profit', 'லாபம்')} ${rupees(profit)}',
                style: TextStyle(color: profit < 0 ? const Color(0xFFFCA5A5) : const Color(0xFF86EFAC), fontWeight: FontWeight.w800)),
          ]),
        ),
      ),
    );
  }

  Widget _earningsPage() {
    if (!_moneyAsked && _data != null) Future.microtask(_loadMoney);
    final all = Map<String, dynamic>.from((_money?['all'] ?? _data?['stats'] ?? {}) as Map);
    final month = Map<String, dynamic>.from((_money?['month'] ?? {}) as Map);
    final done = ((_money?['done'] ?? _data?['done'] ?? []) as List).map((e) => Map<String, dynamic>.from(e as Map)).toList();
    final costs = ((_money?['expenses'] ?? []) as List).map((e) => Map<String, dynamic>.from(e as Map)).toList();
    final kinds = {for (final k in (SessionScope.of(context).config['expense_kinds'] as List? ?? [])) '${(k as Map)['key']}': k};
    return _page(
      context.tr('My money', 'என் பணம்'),
      [
        Row(children: [
          _stat(context.tr('Rides done', 'முடிச்ச ட்ரிப்'), '${all['rides'] ?? 0}', Icons.route),
          _stat(context.tr('Passengers', 'பயணிகள்'), '${all['passengers'] ?? 0}', Icons.groups_outlined),
          _stat(context.tr('Rating', 'ரேட்டிங்'), all['rating'] == null ? '—' : '★ ${all['rating']}', Icons.star_outline),
        ]),
        const SizedBox(height: 6),
        Row(children: [
          if (month.isNotEmpty) _profitCard(context.tr('This month', 'இந்த மாசம்'), month),
          _profitCard(context.tr('All time', 'இதுவரை'), all),
        ]),
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Text(context.tr('Adding costs is optional — only you see them.', 'செலவு போடுறது விருப்பம் — உங்களுக்கு மட்டும் தெரியும்.'),
              style: const TextStyle(color: Brand.muted)),
        ),
        const SizedBox(height: 8),
        FilledButton.icon(onPressed: () => _addExpense(), icon: const Icon(Icons.add), label: Text(context.tr('Add a cost (diesel, service…)', 'செலவு சேரு (டீசல், சர்வீஸ்…)'))),
        if (done.isNotEmpty) ...[
          SectionTitle(context.tr('Completed trips', 'முடிச்ச ட்ரிப்'), ),
          for (final d in done)
            Card(
              child: ListTile(
                title: Text('${d['from']} → ${d['to']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text('${niceDate('${d['date']}')} · ${d['seats']} ${context.tr('seat(s)', 'சீட்')} · ${rupees(d['earned'])}'),
                trailing: d['rated'] != null
                    ? Text('★ ${d['rated']}', style: const TextStyle(color: Brand.gold, fontWeight: FontWeight.w800))
                    : d['can_rate'] == true
                        ? TextButton(onPressed: () => _rate(d), child: Text(context.tr('Rate', 'ரேட்டிங்')))
                        : null,
              ),
            ),
        ],
        if (costs.isNotEmpty) ...[
          SectionTitle(context.tr('My costs', 'என் செலவுகள்')),
          for (final c in costs)
            Card(
              child: ListTile(
                leading: const Icon(Icons.receipt_long_outlined),
                title: Text('${context.tr('${kinds[c['kind']]?['en'] ?? c['label']}', '${kinds[c['kind']]?['ta'] ?? c['label_ta']}')} · ${rupees(c['amount'])}'),
                subtitle: Text('${niceDate('${c['date']}')}${'${c['note'] ?? ''}'.isNotEmpty ? ' · ${c['note']}' : ''}'),
                trailing: IconButton(icon: const Icon(Icons.delete_outline), onPressed: () => _deleteExpense(c)),
              ),
            ),
        ],
      ],
    );
  }

  Future<void> _addExpense({Object? bookingId}) async {
    final kinds = (SessionScope.read(context).config['expense_kinds'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
    if (kinds.isEmpty) return;
    var kind = '${kinds.first['key']}';
    final amount = TextEditingController(), note = TextEditingController();
    final ok = await showDialog<bool>(
        context: context,
        builder: (c) => StatefulBuilder(
              builder: (c, set) => AlertDialog(
                title: Text(context.tr('Add a cost', 'செலவு சேரு')),
                content: SingleChildScrollView(
                  child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Wrap(spacing: 6, runSpacing: 6, children: [
                      for (final k in kinds)
                        ChoiceChip(
                            label: Text(context.tr('${k['en']}', '${k['ta']}')),
                            selected: kind == k['key'],
                            onSelected: (_) => set(() => kind = '${k['key']}')),
                    ]),
                    const SizedBox(height: 10),
                    TextField(controller: amount, autofocus: true, keyboardType: TextInputType.number,
                        decoration: InputDecoration(labelText: context.tr('Amount', 'தொகை'), prefixText: '₹ ')),
                    const SizedBox(height: 8),
                    TextField(controller: note, decoration: InputDecoration(labelText: context.tr('Note (optional)', 'குறிப்பு'))),
                  ]),
                ),
                actions: [
                  TextButton(onPressed: () => Navigator.pop(c, false), child: Text(context.tr('Cancel', 'வேணாம்'))),
                  FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(context.tr('Save', 'சேவ்'))),
                ],
              ),
            ));
    if (ok != true || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.expense_add',
        {'kind': kind, 'amount': int.tryParse(amount.text.trim()) ?? 0, 'note': note.text.trim(), 'booking_id': ?bookingId}));
    if (r != null && mounted) {
      toast(context, context.tr('Saved.', 'சேவ் ஆச்சு.'));
      _loadMoney();
    }
  }

  Future<void> _deleteExpense(Map c) async {
    if (!await _confirm(context.tr('Delete this cost?', 'இந்த செலவை அழிக்கவா?'), rupees(c['amount'])) || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.expense_delete', {'id': c['id']}));
    if (r != null && mounted) _loadMoney();
  }

  Future<void> _rate(Map d) async {
    var stars = 5;
    final note = TextEditingController();
    final ok = await showDialog<bool>(
        context: context,
        builder: (c) => StatefulBuilder(
              builder: (c, set) => AlertDialog(
                title: Text(context.tr('Rate your passenger', 'பயணிக்கு ரேட்டிங்')),
                content: Column(mainAxisSize: MainAxisSize.min, children: [
                  Text('${d['from']} → ${d['to']}'),
                  Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                    for (var i = 1; i <= 5; i++)
                      IconButton(
                          tooltip: '$i',
                          onPressed: () => set(() => stars = i),
                          icon: Icon(i <= stars ? Icons.star : Icons.star_border, color: Brand.gold, size: 32)),
                  ]),
                  TextField(controller: note, decoration: InputDecoration(labelText: context.tr('Comment (optional)', 'கருத்து (விருப்பம்)'))),
                  const SizedBox(height: 6),
                  Text(context.tr('Only UniGo sees this.', 'இது UniGo-க்கு மட்டும் தான் தெரியும்.'), style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
                ]),
                actions: [
                  TextButton(onPressed: () => Navigator.pop(c, false), child: Text(context.tr('Cancel', 'வேணாம்'))),
                  FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(context.tr('Send', 'அனுப்பு'))),
                ],
              ),
            ));
    if (ok != true || !mounted) return;
    final r = await guard(context, () => Api.instance.post('pilot.rate', {'id': d['id'], 'rating': stars, 'note': note.text.trim()}));
    if (r != null && mounted) {
      toast(context, '${r['message']}');
      _load();
      _loadMoney();
    }
  }
}

class _OfferRideScreen extends StatefulWidget {
  const _OfferRideScreen({this.maxSeats = 7, this.seatSelect = false, this.layout = const {}, this.saved = const [], this.guide = false, this.fairRules, this.autoMode = false});
  final dynamic fairRules;
  final bool autoMode;   // rides go live at once (no UniGo approval)
  final int maxSeats;
  final bool seatSelect;
  final Map<String, String> layout;
  final List<Map<String, dynamic>> saved;   // the Pilot's last prices per route (reused, editable)
  final bool guide;   // "Guide me" (only when the admin turns it on)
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
  String _hint = '';
  Map<String, dynamic>? _guide;
  bool _usedSaved = false;
  Timer? _t;

  @override
  void initState() {
    super.initState();
    for (final c in [_from, _to, _fare]) {
      c.addListener(_later);
    }
  }

  @override
  void dispose() {
    _t?.cancel();
    super.dispose();
  }

  String _k(String s) => s.toLowerCase().replaceAll(RegExp('[^a-z]'), '');

  void _later() {
    _t?.cancel();
    _t = Timer(const Duration(milliseconds: 600), _info);
  }

  /// Fill in the last price for this route (editable), and show the normal price / what passengers pay.
  Future<void> _info() async {
    if (_from.text.trim().length < 2 || _to.text.trim().length < 2) return;
    final saved = widget.saved.where((x) => _k('${x['from']}') == _k(_from.text) && _k('${x['to']}') == _k(_to.text)).firstOrNull;
    if (saved != null && _fare.text.isEmpty) {
      _fare.text = '${saved['fare']}';
      if (saved['seat_prices'] is Map) {
        (saved['seat_prices'] as Map).forEach((k, v) {
          if (_seatPrice['$k']?.text.isEmpty ?? false) _seatPrice['$k']!.text = '$v';
        });
      }
      _usedSaved = true;
    }
    try {
      final r = await Api.instance.get('pilot.ref_price', {'from': _from.text.trim(), 'to': _to.text.trim(), 'fare': _fare.text.trim()});
      if (!mounted) return;
      setState(() => _hint = [
            if (_usedSaved) context.tr('💾 Your last price for this route is filled in — change it if you like.', '💾 இந்த ரூட்டுக்கு நீங்க கடைசியா போட்ட விலை — வேணும்னா மாத்துங்க.'),
            if (r['in_hand'] != null)
              '${context.tr('Normal price in hand', 'சாதாரண விலை கையில')}: ${rupees(r['in_hand'])} · ${context.tr('passenger pays', 'பயணி கட்டுறது')} ${rupees(r['passenger_pays'])}',
            if (r['pays_for'] != null) '${context.tr('For your price, passengers pay', 'உங்க விலைக்கு பயணி கட்டுறது')} ${rupees(r['pays_for'])}',
          ].join('\n'));
    } on ApiError catch (_) {}
  }

  Future<void> _guideMe() async {
    if (_from.text.trim().length < 2 || _to.text.trim().length < 2) {
      toast(context, context.tr('Enter From and To first.', 'முதல்ல From, To போடுங்க.'), error: true);
      return;
    }
    final r = await guard(context, () => Api.instance.get('pilot.guide', {'from': _from.text.trim(), 'to': _to.text.trim(), 'seats': '$_seats'}));
    if (r != null && mounted) setState(() => _guide = r);
  }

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
                      if (d != null) setState(() { _date = d; if (_time != null && isPastTime(d, _time!)) _time = null; });
                    })),
            const SizedBox(width: 10),
            Expanded(
                child: OutlinedButton.icon(
                    icon: const Icon(Icons.schedule),
                    label: Text(_time == null ? context.tr('Time', 'நேரம்') : _time!.format(context)),
                    onPressed: () async {
                      final t = await showTimePicker(context: context, initialTime: _time ?? const TimeOfDay(hour: 6, minute: 0));
                      if (t == null || !context.mounted) return;
                      if (isPastTime(_date, t)) {
                        toast(context, context.tr('That time has already passed. Please choose a later time.', 'அந்த நேரம் கடந்துவிட்டது. பிந்தைய நேரத்தைத் தேர்வு செய்யுங்க.'), error: true);
                        return;
                      }
                      setState(() => _time = t);
                    })),
          ]),
          if (_err['date'] != null) Text(_err['date']!, style: const TextStyle(color: Brand.red)),
          const SizedBox(height: 12),
          TextField(
              controller: _fare,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(
                  labelText: context.tr('Your price per seat — in your hand', 'ஒரு சீட்டுக்கு உங்க விலை — கையில'),
                  prefixText: '₹ ',
                  errorText: _err['fare'],
                  helperText: _hint.isEmpty ? null : _hint)),
          const SizedBox(height: 8),
          FairPriceCard(rules: widget.fairRules),
          if (widget.guide) ...[
            const SizedBox(height: 8),
            OutlinedButton.icon(onPressed: _guideMe, icon: const Icon(Icons.explore_outlined), label: Text(context.tr('Guide me', 'கைடு பண்ணு'))),
            if (_guide != null)
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    if (_guide!['ok'] == true) ...[
                      Text('${context.tr('Suggested', 'பரிந்துரை')}: ${rupees(_guide!['suggest'])}  (${rupees(_guide!['low'])} – ${rupees(_guide!['high'])})',
                          style: TextStyle(fontWeight: FontWeight.w900, fontSize: 16, color: context.head)),
                      TextButton(
                          onPressed: () => setState(() => _fare.text = '${_guide!['suggest']}'),
                          child: Text(context.tr('Use this price', 'இந்த விலையை போடு'))),
                    ],
                    for (final l in (_guide!['lines'] as List? ?? []))
                      Padding(padding: const EdgeInsets.only(top: 4), child: Text(context.tr('${(l as Map)['en']}', '${l['ta']}'))),
                  ]),
                ),
              ),
          ],
          const SizedBox(height: 12),
          Row(children: [
            Expanded(
                child: Text('${context.tr('Seats available', 'காலி சீட்டுகள்')} (max ${widget.maxSeats})', style: const TextStyle(fontWeight: FontWeight.w700))),
            IconButton(onPressed: _seats > 1 ? () => setState(() => _seats--) : null, icon: const Icon(Icons.remove_circle_outline)),
            Text('$_seats', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            IconButton(onPressed: _seats < widget.maxSeats ? () => setState(() => _seats++) : null, icon: const Icon(Icons.add_circle_outline)),
          ]),
          if (_err['seats'] != null) Text(_err['seats']!, style: const TextStyle(color: Brand.red)),
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Text(
                context.tr('Passengers can also join on the way (a town between From and To). You confirm their price first.',
                    'From, To இடையே உள்ள ஊரில் பயணிகள் வழியில் சேரலாம். அவங்க விலையை நீங்க முதலில் உறுதி செய்வீங்க.'),
                style: const TextStyle(color: Brand.muted)),
          ),
          if (widget.seatSelect && widget.layout.isNotEmpty)
            ExpansionTile(
              tilePadding: EdgeInsets.zero,
              title: Text(context.tr('Different price for each seat? (optional)', 'ஒவ்வொரு சீட்டுக்கும் வேறு விலை? (விருப்பம்)')),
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
          BigButton(widget.autoMode ? context.tr('Publish now', 'இப்போவே லைவ் பண்ணு') : context.tr('Send to UniGo', 'UniGo-க்கு அனுப்பு'),
              icon: widget.autoMode ? Icons.rocket_launch : null, onPressed: _submit),
        ]),
      );
}
