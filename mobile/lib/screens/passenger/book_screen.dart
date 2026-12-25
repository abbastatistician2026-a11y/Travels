// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:latlong2/latlong.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../core/session.dart';
import '../../ui/map.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import '../info_page_screen.dart';

class BookingStart {
  const BookingStart({this.type = 'shared', this.dir = 'drop', this.from = '', this.to = '', this.pkg = '', this.ride});
  final String type, dir, from, to, pkg;
  final Map<String, dynamic>? ride;
}

class BookScreen extends StatefulWidget {
  const BookScreen({super.key, required this.start});
  final BookingStart start;
  @override
  State<BookScreen> createState() => _BookScreenState();
}

class _BookScreenState extends State<BookScreen> {
  late String _type = widget.start.type;
  late String _dir = widget.start.dir;
  late final _from = TextEditingController(text: widget.start.ride?['from'] ?? widget.start.from);
  late final _to = TextEditingController(text: widget.start.ride?['to'] ?? widget.start.to);
  final _town = TextEditingController(), _address = TextEditingController(), _dropAddress = TextEditingController(), _landmark = TextEditingController();
  bool _findingAddr = false;
  final _flightNo = TextEditingController(), _notes = TextEditingController(), _coupon = TextEditingController();
  final _offer = TextEditingController(), _extra = TextEditingController();
  late final _name = TextEditingController();
  late final _phone = TextEditingController();
  String _airport = 'MAA', _vehicle = 'sedan', _priceChoice = 'request', _payChoice = 'advance';
  late String _pkg = widget.start.pkg;
  bool _ret = false, _agree = false;
  int _seats = 1;
  DateTime? _date, _flightDate;
  TimeOfDay? _time, _flightTime;
  LatLng? _fromPt, _toPt, _addrPt, _dropPt;
  Map<String, dynamic>? _fare;
  List<Map> _packages = [];
  Map<String, String> _err = {};
  Timer? _fareTimer;
  final Set<String> _seatCodes = {};   // seats picked on the seat map (when the Pilot set seat prices)
  String? _rideMsg;                     // on-the-way note or why the part of the route cannot be booked

  List<Map> get _seatMap => _ride?['seat_map'] is List ? List<Map>.from(_ride!['seat_map'] as List) : const [];
  int get _maxSeats => _ride != null ? ((_ride!['max_seats'] ?? _ride!['seats_left']) as num?)?.toInt() ?? 1 : 7;

  Map<String, dynamic>? get _ride => widget.start.ride;

  @override
  void initState() {
    super.initState();
    final u = SessionScope.read(context).user ?? {};
    _name.text = '${u['name'] ?? ''}';
    _phone.text = '${u['phone'] ?? ''}';
    if (_ride != null) {
      _date = DateTime.tryParse('${_ride!['date']}');
      final t = '${_ride!['time'] ?? ''}'.split(':');
      final h = t.isNotEmpty ? int.tryParse(t[0]) : null, m = t.length >= 2 ? int.tryParse(t[1]) : null;
      if (h != null && m != null) _time = TimeOfDay(hour: h, minute: m);
    }
    if (_type == 'tour') _loadPackages();
    _refreshFare();
  }

  Future<void> _loadPackages() async {
    try {
      final r = await Api.instance.get('home');
      if (mounted) setState(() => _packages = List<Map>.from(r['packages'] ?? []));
    } catch (_) {}
  }

  void _refreshFare() {
    _fareTimer?.cancel();
    _fareTimer = Timer(const Duration(milliseconds: 400), () async {
      if (_ride != null) {
        // Whole ride or a part of it on the way: priced per km in the same proportion; the Pilot confirms a part.
        try {
          final q = <String, String>{'ride': '${_ride!['id']}', 'from': _from.text, 'to': _to.text, 'seats': '$_seats', 'seat_codes': _seatCodes.join(',')};
          final a = _fromPt, b = _toPt;
          if (a != null) { q['plat'] = '${a.latitude}'; q['plng'] = '${a.longitude}'; }
          if (b != null) { q['dlat'] = '${b.latitude}'; q['dlng'] = '${b.longitude}'; }
          final r = await Api.instance.get('ride.quote', q);
          if (!mounted) return;
          setState(() {
            _fare = {'mode': 'fixed', 'unit': r['unit'], 'list': r['list'], 'per': 'seat', 'total': _seatCodes.isNotEmpty ? r['total'] : null};
            _rideMsg = r['part'] == true
                ? context.tr('You join this ride on the way (~${r['km']} km). The Pilot confirms this price.', 'நீங்க வழியில் இந்த ரைடில் சேர்கிறீங்க (~${r['km']} கி.மீ). இந்த விலையை பைலட் உறுதி செய்வாங்க.')
                : null;
          });
        } on ApiError catch (e) {
          if (mounted) setState(() { _fare = {'mode': 'none'}; _rideMsg = e.message; });
        } catch (_) {}
        return;
      }
      final q = <String, String>{'type': _type, 'vehicle': _vehicle, 'ret': _ret ? '1' : ''};
      if (_type == 'airport') {
        q['airport'] = _airport;
        q['from'] = _dir == 'drop' ? _town.text : _airportName;
        q['to'] = _dir == 'drop' ? _airportName : _town.text;
        final p = _addrPt ?? _fromPt;
        if (p != null) { q['plat'] = '${p.latitude}'; q['plng'] = '${p.longitude}'; }
      } else if (_type == 'tour') {
        q['pkg'] = _pkg;
      } else {
        q['from'] = _from.text; q['to'] = _to.text;
        final a = _addrPt ?? _fromPt, b = _dropPt ?? _toPt;
        if (a != null) { q['plat'] = '${a.latitude}'; q['plng'] = '${a.longitude}'; }
        if (b != null) { q['dlat'] = '${b.latitude}'; q['dlng'] = '${b.longitude}'; }
      }
      try {
        final r = await Api.instance.get('fare', q);
        if (mounted) setState(() => _fare = r);
      } catch (_) {}
    });
  }

  String get _airportName {
    final list = List<Map>.from(SessionScope.read(context).config['airports'] ?? []);
    final a = list.firstWhere((x) => x['code'] == _airport, orElse: () => {'name': _airport});
    return '${a['name']}';
  }

  Future<void> _pickDate({bool flight = false}) async {
    final now = DateTime.now();
    final d = await showDatePicker(context: context, firstDate: DateTime(now.year, now.month, now.day), lastDate: now.add(const Duration(days: 120)),
        initialDate: (flight ? _flightDate : _date) ?? now.add(const Duration(days: 1)));
    if (d != null) setState(() { if (flight) { _flightDate = d; } else { _date = d; if (_time != null && isPastTime(d, _time!)) _time = null; } });
  }

  Future<void> _pickTime({bool flight = false}) async {
    final t = await showTimePicker(context: context, initialTime: (flight ? _flightTime : _time) ?? const TimeOfDay(hour: 6, minute: 0));
    if (t == null || !mounted) return;
    final day = flight ? _flightDate : _date;
    if (!flight && day != null && isPastTime(day, t)) {
      toast(context, context.tr('That time has already passed. Please choose a later time.', 'அந்த நேரம் கடந்துவிட்டது. பிந்தைய நேரத்தைத் தேர்வு செய்யுங்க.'), error: true);
      return;
    }
    setState(() => flight ? _flightTime = t : _time = t);
  }

  /// The area around the place chosen for this pin (and along a Pilot's ride).
  Future<PickArea?> _pinArea(bool drop) async {
    if (drop && (_type == 'airport' || _type == 'tour')) return null;
    final name = (drop ? _to.text : (_type == 'airport' ? _town.text : _from.text)).trim();
    if (name.isEmpty && _ride == null) return null;
    try {
      final r = await Api.instance.get('geo.point', {'name': name, if (_ride != null) 'ride': '${_ride!['id']}'});
      return PickArea.from(r, name.replaceAll(RegExp(r'\s*\(?\d{6}\)?$'), ''));
    } catch (_) {
      return null; // the server checks the pin again when booking
    }
  }

  Future<void> _pin({bool drop = false}) async {
    final area = await _pinArea(drop);
    if (!mounted) return;
    final p = await Navigator.of(context).push<LatLng>(MaterialPageRoute(
        builder: (_) => MapPickScreen(title: drop ? context.tr('Drop point', 'இறங்கும் இடம்') : context.tr('Pickup point', 'ஏறும் இடம்'),
            area: area, start: drop ? (_dropPt ?? _toPt) : (_addrPt ?? _fromPt))));
    if (p != null) {
      setState(() => drop ? _dropPt = p : _addrPt = p);
      _refreshFare();
      _fillAddress(p, drop ? _dropAddress : _address);
    }
  }

  /// The pinned spot gives the street address automatically; the passenger only adds a landmark.
  Future<void> _fillAddress(LatLng p, TextEditingController c) async {
    final before = c.text;
    setState(() => _findingAddr = true);
    try {
      final r = await Api.instance.get('geo.reverse', {'lat': '${p.latitude}', 'lng': '${p.longitude}'});
      final a = '${r['address'] ?? ''}';
      if (mounted && a.isNotEmpty && c.text == before) c.text = a;
    } catch (_) {
      // no address found: the passenger can type it
    } finally {
      if (mounted) setState(() => _findingAddr = false);
    }
  }

  Future<void> _submit() async {
    final s = SessionScope.read(context);
    final airportPickup = _type == 'airport' && _dir == 'pickup';
    final body = <String, dynamic>{
      'type': _type, 'dir': _dir, 'airport': _airport, 'town': _town.text, 'pkg': _pkg,
      'from': _from.text, 'to': _to.text, 'seats': _type == 'full' ? 1 : _seats,
      'date': _date == null ? '' : ymd(_date!), 'time': _time == null ? '' : hm(_time!),
      'address': _address.text, 'landmark': _landmark.text, 'drop_address': _dropAddress.text,
      'addr_lat': _addrPt?.latitude ?? '', 'addr_lng': _addrPt?.longitude ?? '',
      'drop_lat': _dropPt?.latitude ?? '', 'drop_lng': _dropPt?.longitude ?? '',
      'from_lat': _fromPt?.latitude ?? '', 'from_lng': _fromPt?.longitude ?? '',
      'to_lat': _toPt?.latitude ?? '', 'to_lng': _toPt?.longitude ?? '',
      'flight_no': _flightNo.text, 'flight_date': _flightDate == null ? '' : ymd(_flightDate!), 'flight_time': _flightTime == null ? '' : hm(_flightTime!),
      'vehicle': _vehicle, 'ret': _ret ? '1' : '', 'price_choice': _priceChoice, 'offer': _offer.text, 'extra': _extra.text,
      'pay_choice': _payChoice, 'coupon': _coupon.text, 'name': _name.text, 'phone': _phone.text, 'notes': _notes.text,
      'agree': _agree ? '1' : '', if (_ride != null) 'ride': _ride!['id'], if (_seatCodes.isNotEmpty) 'seat_codes': _seatCodes.join(','),
    };
    if (airportPickup) body['address'] = _address.text;
    setState(() => _err = {});
    try {
      final r = await Api.instance.post('book', body);
      if (!mounted) return;
      try {
        // Refresh the saved name/phone; the booking is already made, so ignore errors here.
        final me = await Api.instance.get('me', {'role': 'customer'});
        s.setUser(Map<String, dynamic>.from(me['user'] as Map));
      } catch (_) {}
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (_) => AlertDialog(
          icon: const Icon(Icons.check_circle, color: Brand.green, size: 56),
          title: Text(context.tr('Booking received!', 'புக்கிங் கிடைத்தது!')),
          content: Text('${r['booking']['ref']}\n\n${r['booking']['seg_status'] == 'pending' ? context.tr('The Pilot is checking your price. You can follow it in My trips.', 'பைலட் உங்க விலையை பாத்துட்டு இருக்காங்க. "என் பயணங்கள்"-ல பாக்கலாம்.') : context.tr('Our team will call you shortly to confirm. You can follow it in My trips.', 'கன்பார்ம் பண்ண எங்க டீம் சீக்கிரம் கால் பண்ணுவாங்க. "என் பயணங்கள்"-ல பாக்கலாம்.')}',
              textAlign: TextAlign.center),
          actions: [FilledButton(onPressed: () => Navigator.of(context).pop(), child: Text(context.tr('OK', 'சரி')))],
        ),
      );
      if (mounted) Navigator.of(context).pop(true);
    } on ApiError catch (e) {
      if (!mounted) return;
      setState(() => _err = e.fields);
      toast(context, e.fields.length == 1 ? e.fields.values.first : e.message, error: true);
    }
  }

  @override
  void dispose() {
    _fareTimer?.cancel();
    for (final c in [_from, _to, _town, _address, _landmark, _dropAddress, _flightNo, _notes, _coupon, _offer, _extra, _name, _phone]) {
      c.dispose();
    }
    super.dispose();
  }

  Widget _gap([double h = 12]) => SizedBox(height: h);

  Widget _picker(String label, String value, IconData icon, VoidCallback onTap, {String? error}) => InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: InputDecorator(
          decoration: InputDecoration(labelText: label, prefixIcon: Icon(icon), errorText: error),
          child: Text(value.isEmpty ? context.tr('Choose', 'தேர்வு பண்ணுங்க') : value, style: TextStyle(color: value.isEmpty ? Brand.muted : null)),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final s = SessionScope.of(context);
    final airports = List<Map>.from(s.config['airports'] ?? []);
    final payBoth = s.config['pay_mode'] == 'both';
    final airportPickup = _type == 'airport' && _dir == 'pickup';
    final mode = '${_fare?['mode'] ?? ''}';
    final hasPrice = (mode == 'fixed' || mode == 'estimate') && _fare?['unit'] != null;
    // Passengers can name their own price for any trip; the normal price stays as a reference.
    final canOffer = _fare != null;
    final offering = canOffer && _priceChoice == 'offer';
    return Scaffold(
      appBar: AppBar(title: Text(_ride != null ? context.tr('Book a Pilot ride', 'பைலட் ரைட் புக்') : context.tr('Book your ride', 'உங்க பயணத்தை புக் பண்ணுங்க'))),
      body: ListView(padding: const EdgeInsets.fromLTRB(16, 14, 16, 30), children: [
        if (_ride == null)
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(children: [
              for (final t in [
                ['shared', context.tr('🚕 Share', '🚕 ஷேர்')],
                ['airport', context.tr('✈️ Airport', '✈️ ஏர்போர்ட்')],
                ['full', context.tr('🚙 Full cab', '🚙 முழு கார்')],
                ['tour', context.tr('🗺️ Package', '🗺️ பேக்கேஜ்')],
              ])
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(t[1]),
                    selected: _type == t[0],
                    selectedColor: Brand.gold2,
                    onSelected: (_) {
                      setState(() => _type = t[0]);
                      if (_type == 'tour' && _packages.isEmpty) _loadPackages();
                      _refreshFare();
                    },
                  ),
                ),
            ]),
          ),
        _gap(16),
        // ---------------- Where ----------------
        if (_ride != null) ...[
          Card(child: ListTile(
            leading: const Text('🧑‍✈️', style: TextStyle(fontSize: 26)),
            title: Text('${_ride!['from']} → ${_ride!['to']}', style: const TextStyle(fontWeight: FontWeight.w800)),
            subtitle: Text('${niceDate(_ride!['date'])} ${niceTime(_ride!['time'])} · ${_ride!['pilot']} · ${_ride!['vehicle']}'),
          )),
          _gap(),
          PlaceField(label: context.tr('Pickup town', 'பிக்அப் ஊர்'), controller: _from, error: _err['from'], icon: Icons.trip_origin,
              onTyped: () => _fromPt = null, onLeave: _refreshFare,
              onPicked: (p) { _fromPt = p['lat'] != null ? LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble()) : null; _refreshFare(); }),
          _gap(),
          PlaceField(label: context.tr('Drop town', 'டிராப் ஊர்'), controller: _to, error: _err['to'], icon: Icons.flag_outlined,
              onTyped: () => _toPt = null, onLeave: _refreshFare,
              onPicked: (p) { _toPt = p['lat'] != null ? LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble()) : null; _refreshFare(); }),
          Padding(
            padding: const EdgeInsets.only(top: 6),
            child: Text(context.tr('Going only part of the way? Change the pickup / drop to a town on this route.', 'வழியில் ஒரு பகுதி மட்டும் போறீங்களா? இந்த வழியில் உள்ள ஊரை பிக்அப் / டிராப் ஆக மாற்றுங்க.'),
                style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
          ),
          if (_rideMsg != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(_rideMsg!, style: TextStyle(color: _fare?['mode'] == 'none' ? Brand.red : Brand.green))),
        ] else if (_type == 'airport') ...[
          SegmentedButton<String>(
            segments: [
              ButtonSegment(value: 'drop', label: Text(context.tr('Drop to airport', 'ஏர்போர்ட்டுக்கு')), icon: const Icon(Icons.flight_takeoff)),
              ButtonSegment(value: 'pickup', label: Text(context.tr('Pickup from airport', 'ஏர்போர்ட்டிலிருந்து')), icon: const Icon(Icons.flight_land)),
            ],
            selected: {_dir},
            onSelectionChanged: (v) { setState(() => _dir = v.first); _refreshFare(); },
          ),
          _gap(),
          DropdownButtonFormField<String>(
            initialValue: airports.any((a) => a['code'] == _airport) ? _airport : (airports.isNotEmpty ? '${airports.first['code']}' : null),
            items: airports.map((a) => DropdownMenuItem(value: '${a['code']}', child: Text('${a['name']}'))).toList(),
            onChanged: (v) { setState(() => _airport = v ?? 'MAA'); _refreshFare(); },
            decoration: InputDecoration(labelText: context.tr('Airport', 'ஏர்போர்ட்'), prefixIcon: const Icon(Icons.local_airport), errorText: _err['airport']),
          ),
          _gap(),
          PlaceField(label: context.tr('Your town / area', 'உங்க ஊர் / பகுதி'), controller: _town, error: _err['town'],
              onTyped: () => _fromPt = null, onLeave: _refreshFare,
              onPicked: (p) { _fromPt = p['lat'] != null ? LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble()) : null; _refreshFare(); }),
          _gap(),
          Row(children: [
            Expanded(child: _picker(_dir == 'drop' ? context.tr('Flight departs', 'விமானம் புறப்படும்') : context.tr('Flight lands', 'விமானம் தரையிறங்கும்'),
                _flightDate == null ? '' : niceDate(ymd(_flightDate!)), Icons.event, () => _pickDate(flight: true), error: _err['flight_date'])),
            const SizedBox(width: 10),
            Expanded(child: _picker(context.tr('Flight time', 'விமான நேரம்'), _flightTime == null ? '' : niceTime(hm(_flightTime!)), Icons.schedule,
                () => _pickTime(flight: true), error: _err['flight_time'])),
          ]),
          _gap(),
          TextField(controller: _flightNo, textCapitalization: TextCapitalization.characters,
              decoration: InputDecoration(labelText: context.tr('Flight number (optional)', 'விமான எண் (விருப்பம்)'), prefixIcon: const Icon(Icons.confirmation_number_outlined), errorText: _err['flight_no'])),
        ] else if (_type == 'tour') ...[
          DropdownButtonFormField<String>(
            key: ValueKey('pkg-${_packages.length}'),
            initialValue: _packages.any((p) => p['name'] == _pkg) ? _pkg : null,
            isExpanded: true,
            items: _packages.map((p) => DropdownMenuItem(value: '${p['name']}', child: Text('${p['icon'] ?? ''} ${p['name']}', overflow: TextOverflow.ellipsis))).toList(),
            onChanged: (v) { setState(() => _pkg = v ?? ''); _refreshFare(); },
            decoration: InputDecoration(labelText: context.tr('Tour package', 'சுற்றுலா பேக்கேஜ்'), errorText: _err['pkg']),
          ),
          _gap(),
          PlaceField(label: context.tr('Starting from', 'புறப்படும் இடம்'), controller: _from, error: _err['from'], icon: Icons.trip_origin,
              onPicked: (p) => _fromPt = p['lat'] != null ? LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble()) : null),
        ] else ...[
          PlaceField(label: context.tr('From', 'எங்கிருந்து'), controller: _from, error: _err['from'], icon: Icons.trip_origin,
              onTyped: () => _fromPt = null, onLeave: _refreshFare,
              onPicked: (p) { _fromPt = p['lat'] != null ? LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble()) : null; _refreshFare(); }),
          _gap(),
          PlaceField(label: context.tr('To', 'எங்கே'), controller: _to, error: _err['to'], icon: Icons.flag_outlined,
              onTyped: () => _toPt = null, onLeave: _refreshFare,
              onPicked: (p) { _toPt = p['lat'] != null ? LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble()) : null; _refreshFare(); }),
          if (_type == 'full') ...[
            _gap(),
            SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'sedan', label: Text(context.tr('Sedan · 4', 'செடான் · 4'))),
                ButtonSegment(value: 'suv', label: Text(context.tr('SUV · 6–7', 'SUV · 6–7'))),
              ],
              selected: {_vehicle},
              onSelectionChanged: (v) { setState(() => _vehicle = v.first); _refreshFare(); },
            ),
            SwitchListTile(contentPadding: EdgeInsets.zero, value: _ret, activeThumbColor: Brand.gold,
                title: Text(context.tr('Return trip (come back the same day)', 'திரும்பும் பயணம் (அதே நாள்)')),
                onChanged: (v) { setState(() => _ret = v); _refreshFare(); }),
          ],
        ],
        _gap(),
        // ---------------- When ----------------
        Row(children: [
          Expanded(child: _picker(context.tr('Travel date', 'பயண தேதி'), _date == null ? '' : niceDate(ymd(_date!)), Icons.calendar_today,
              _ride != null ? () {} : () => _pickDate(), error: _err['date'])),
          const SizedBox(width: 10),
          Expanded(child: _picker(context.tr('Pickup time', 'பிக்கப் நேரம்'), _time == null ? '' : niceTime(hm(_time!)), Icons.access_time,
              _ride != null && _ride!['time'] != null ? () {} : () => _pickTime(), error: _err['time'])),
        ]),
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Text(context.tr('⏱ Share taxi: pickup & drop times may vary — mostly EARLIER. Plan early. The Pilot waits at most 10 minutes at the pickup point.',
                  '⏱ ஷேர் டாக்ஸி: பிக்அப், டிராப் நேரம் மாறலாம் — பெரும்பாலும் முன்னதாக. சீக்கிரம் தயாராகுங்க. பைலட் பிக்அப் இடத்தில் அதிகபட்சம் 10 நிமிடம் மட்டுமே காத்திருப்பார்.'),
              style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
        ),
        if (_seatMap.isNotEmpty) ...[
          _gap(),
          Text(context.tr('Choose your seat(s)', 'உங்க சீட்டை தேர்வு செய்யுங்க'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
          const SizedBox(height: 6),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final st in _seatMap)
              FilterChip(
                label: Text('${s.tamil ? st['label_ta'] : st['label']}\n${st['taken'] == true ? '—' : rupees(st['price'])}', textAlign: TextAlign.center),
                selected: _seatCodes.contains('${st['code']}'),
                selectedColor: Brand.gold2,
                onSelected: st['taken'] == true
                    ? null
                    : (on) {
                        setState(() {
                          on ? _seatCodes.add('${st['code']}') : _seatCodes.remove('${st['code']}');
                          _seats = _seatCodes.isEmpty ? 1 : _seatCodes.length;
                        });
                        _refreshFare();
                      },
              ),
          ]),
          if (_err['seats'] != null) Text(_err['seats']!, style: const TextStyle(color: Brand.red)),
        ] else if (_type != 'full') ...[
          _gap(),
          Row(children: [
            Text(context.tr('Seats', 'சீட்கள்'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
            const Spacer(),
            IconButton.outlined(onPressed: _seats > 1 ? () { setState(() => _seats--); if (_ride != null) _refreshFare(); } : null, icon: const Icon(Icons.remove)),
            Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: Text('$_seats', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800))),
            IconButton.outlined(
                onPressed: _seats < _maxSeats ? () { setState(() => _seats++); if (_ride != null) _refreshFare(); } : null,
                icon: const Icon(Icons.add)),
          ]),
          if (_err['seats'] != null) Text(_err['seats']!, style: const TextStyle(color: Brand.red)),
        ],
        _gap(),
        // ---------------- Address ----------------
        TextField(controller: _address, maxLines: 2, minLines: 1,
            decoration: InputDecoration(
              labelText: airportPickup ? context.tr('Drop address — tap 📍 to pin', 'இறங்கும் முகவரி — 📍 தட்டி குறிக்கவும்') : context.tr('Pickup address — tap 📍 to pin', 'ஏறும் முகவரி — 📍 தட்டி குறிக்கவும்'),
              prefixIcon: const Icon(Icons.home_outlined), errorText: _err['address'],
              suffixIcon: IconButton(tooltip: context.tr('Pin on map', 'மேப்பில் குறி'), icon: Icon(Icons.pin_drop, color: _addrPt != null ? Brand.green : Brand.gold), onPressed: () => _pin()),
            )),
        if (_findingAddr) const Padding(padding: EdgeInsets.only(top: 6), child: LinearProgressIndicator(minHeight: 2)),
        if (_addrPt != null) Padding(padding: const EdgeInsets.only(top: 4, left: 4), child: Text(context.tr('✓ Exact spot pinned on the map', '✓ சரியான இடம் மேப்பில் குறிக்கப்பட்டது'), style: const TextStyle(color: Brand.green, fontSize: 12.5))),
        _gap(),
        TextField(controller: _landmark, maxLength: 100,
            decoration: InputDecoration(
              labelText: context.tr('Landmark (optional)', 'அடையாளம் (விருப்பம்)'),
              hintText: context.tr('e.g. Opposite the bus stand, near the mosque', 'உதா: பஸ் ஸ்டாண்ட் எதிரில், பள்ளிவாசல் அருகில்'),
              prefixIcon: const Icon(Icons.flag_circle_outlined), counterText: '',
            )),
        if (_type == 'shared' || _type == 'full') ...[
          _gap(),
          TextField(controller: _dropAddress,
              decoration: InputDecoration(labelText: context.tr('Drop address (optional)', 'இறங்கும் முகவரி (விருப்பம்)'), prefixIcon: const Icon(Icons.flag_outlined),
                  suffixIcon: IconButton(icon: Icon(Icons.pin_drop, color: _dropPt != null ? Brand.green : Brand.gold), onPressed: () => _pin(drop: true)))),
        ],
        _gap(18),
        // ---------------- Price ----------------
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(color: Brand.navy, borderRadius: BorderRadius.circular(18)),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(context.tr('Fare', 'கட்டணம்'), style: const TextStyle(color: Colors.white70)),
            const SizedBox(height: 4),
            if (hasPrice) ...[
              Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
                if (_fare?['list'] != null) Padding(padding: const EdgeInsets.only(right: 8, bottom: 4),
                    child: Text(rupees(_fare!['list']), style: const TextStyle(color: Colors.white54, decoration: TextDecoration.lineThrough))),
                Text(rupees(_fare!['unit']), style: const TextStyle(color: Brand.gold2, fontSize: 30, fontWeight: FontWeight.w900)),
                Padding(padding: const EdgeInsets.only(left: 6, bottom: 5),
                    child: Text(_fare!['per'] == 'cab' ? context.tr('for the cab', 'காருக்கு') : _fare!['per'] == 'person' ? context.tr('per person', 'ஒருவருக்கு') : context.tr('per seat', 'ஒரு சீட்'),
                        style: const TextStyle(color: Colors.white70))),
              ]),
              if (mode == 'estimate') Text(context.tr('Estimate — the Pilot confirms the final fare.', 'மதிப்பீடு — இறுதி கட்டணத்தை பைலட் உறுதி செய்வாங்க.'), style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
              if (_type != 'full' && (_seats > 1 || _fare?['total'] != null) && mode == 'fixed')
                Text('${context.tr('Total', 'மொத்தம்')}: ${rupees(_fare?['total'] ?? (num.tryParse('${_fare!['unit']}') ?? 0) * _seats)}', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
              if ('${_fare?['wait'] ?? ''}'.isNotEmpty) Text('${_fare!['wait']}', style: const TextStyle(color: Colors.white60, fontSize: 12)),
            ] else if (_ride != null)
              Text(_rideMsg ?? '—', style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w700))
            else
              Text(context.tr('Our Pilots will quote a price', 'எங்க பைலட்ஸ் விலை சொல்வாங்க'), style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w700)),
            if (canOffer) ...[
              const SizedBox(height: 10),
              Wrap(spacing: 8, runSpacing: 6, children: [
                ChoiceChip(
                    label: Text(hasPrice ? context.tr('Book at this fare', 'இந்த கட்டணத்தில் புக்') : context.tr('Get quotes', 'விலை கேள்')),
                    selected: _priceChoice == 'request',
                    onSelected: (_) => setState(() => _priceChoice = 'request')),
                ChoiceChip(
                    avatar: const Icon(Icons.local_offer_outlined, size: 18),
                    label: Text(context.tr('Name my price', 'நான் விலை சொல்குறேன்')),
                    selected: _priceChoice == 'offer',
                    onSelected: (_) => setState(() => _priceChoice = 'offer')),
              ]),
              if (offering) ...[
                const SizedBox(height: 12),
                Text('${context.tr('Your price', 'உங்க விலை')} (${_fare?['per'] == 'cab' ? context.tr('for the cab', 'காருக்கு') : context.tr('per seat', 'ஒரு சீட்')})',
                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
                const SizedBox(height: 6),
                TextField(controller: _offer, keyboardType: TextInputType.number,
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                    decoration: InputDecoration(hintText: context.tr('e.g. 300', 'உதா. 300'), prefixText: '₹ ', errorText: _err['offer'])),
                if (hasPrice)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text('${context.tr('Normal price', 'சாதாரண விலை')}: ${rupees(_fare!['unit'])} · ${context.tr('total payable', 'மொத்தம் கட்ட வேண்டியது')}',
                        style: const TextStyle(color: Brand.gold2, fontWeight: FontWeight.w700)),
                  ),
                const SizedBox(height: 6),
                Text(
                    _ride != null
                        ? context.tr('The Pilot sees your price and accepts it or tells you theirs. Nothing to pay now.',
                            'பைலட் உங்க விலையை பாத்து ஓகே சொல்லுவாங்க, இல்லன்னா அவங்க விலையை சொல்லுவாங்க. இப்போ எதுவும் கட்ட வேணாம்.')
                        : context.tr('Pilots see your price and reply with theirs. We confirm with you before anything is final.',
                            'பைலட்ஸ் உங்க விலையை பாத்து அவங்க விலையை சொல்லுவாங்க. கன்பார்ம் பண்றதுக்கு முன்னாடி உங்ககிட்ட கேப்போம்.'),
                    style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
              ],
            ],
          ]),
        ),
        if (!offering && (hasPrice && mode != 'fixed' || (_fare != null && !hasPrice))) ...[
          _gap(),
          TextField(controller: _extra, keyboardType: TextInputType.number,
              decoration: InputDecoration(labelText: context.tr('Add extra to get a Pilot faster (optional ₹)', 'விரைவில் பைலட் கிடைக்க கூடுதல் (விருப்பம் ₹)'), prefixText: '₹ ')),
        ],
        if (payBoth) ...[
          _gap(),
          SegmentedButton<String>(
            segments: [
              ButtonSegment(value: 'advance', label: Text(context.tr('Pay online', 'ஆன்லைனில்'))),
              ButtonSegment(value: 'cash', label: Text(context.tr('Cash to Pilot', 'பைலட்டிடம் பணம்'))),
            ],
            selected: {_payChoice},
            onSelectionChanged: (v) => setState(() => _payChoice = v.first),
          ),
          if ('${s.config['adv_offer'] ?? ''}'.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text('🎁 ${s.config['adv_offer']}', style: const TextStyle(color: Brand.green))),
        ],
        _gap(18),
        // ---------------- Who ----------------
        SectionTitle(context.tr('Your details', 'உங்க விவரங்கள்')),
        TextField(controller: _name, textCapitalization: TextCapitalization.words,
            decoration: InputDecoration(labelText: context.tr('Your name', 'உங்க பெயர்'), prefixIcon: const Icon(Icons.person_outline), errorText: _err['name'])),
        _gap(),
        TextField(controller: _phone, keyboardType: TextInputType.phone, maxLength: 10,
            decoration: InputDecoration(labelText: context.tr('Mobile number (required)', 'மொபைல் எண் (கட்டாயம்)'), prefixText: '+91 ', counterText: '',
                prefixIcon: const Icon(Icons.phone_android), errorText: _err['phone'],
                helperText: context.tr('The Pilot and UniGo call this number.', 'பைலட் மற்றும் UniGo இந்த எண்ணுக்கு அழைப்பார்கள்.'))),
        _gap(),
        TextField(controller: _notes, maxLines: 2, minLines: 1,
            decoration: InputDecoration(labelText: context.tr('Notes for us (optional)', 'குறிப்பு (விருப்பம்)'), prefixIcon: const Icon(Icons.notes))),
        _gap(),
        TextField(controller: _coupon, textCapitalization: TextCapitalization.characters,
            decoration: InputDecoration(labelText: context.tr('Coupon code (optional)', 'கூப்பன் (விருப்பம்)'), prefixIcon: const Icon(Icons.local_offer_outlined), errorText: _err['coupon'])),
        _gap(),
        CheckboxListTile(
          contentPadding: EdgeInsets.zero,
          controlAffinity: ListTileControlAffinity.leading,
          value: _agree,
          activeColor: Brand.navy,
          onChanged: (v) => setState(() => _agree = v ?? false),
          title: Text(context.tr('I agree to the Terms, passenger rules and cancellation policy', 'விதிமுறைகள், பயணி விதிகள், ரத்து கொள்கையை ஏற்குறேன்')),
          subtitle: _err['agree'] != null ? Text(_err['agree']!, style: const TextStyle(color: Brand.red)) : null,
          secondary: IconButton(icon: const Icon(Icons.open_in_new, size: 20), onPressed: () => openInfoPage(context, 'terms')),
        ),
        if (_err['form'] != null) Padding(padding: const EdgeInsets.only(bottom: 10), child: Text(_err['form']!, style: const TextStyle(color: Brand.red))),
        _gap(6),
        BigButton(context.tr('Send booking request', 'புக்கிங் அனுப்பு'), icon: Icons.check_circle_outline, onPressed: _submit),
        _gap(8),
        Text(context.tr('No payment now. We confirm by phone first.', 'இப்போது பணம் இல்லை. முதலில் போனில் உறுதி செய்வோம்.'),
            textAlign: TextAlign.center, style: const TextStyle(color: Brand.muted)),
      ]),
    );
  }
}
