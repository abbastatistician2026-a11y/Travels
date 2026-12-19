// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../core/session.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import 'book_screen.dart';
import 'trip_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.onBooked});
  final VoidCallback onBooked;
  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  Map<String, dynamic>? _home;
  Map<String, dynamic>? _next;   // the passenger's next active trip (shown on top)
  String? _err;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final r = await Api.instance.get('home');
      if (mounted) setState(() { _home = r; _err = null; });
    } on ApiError catch (e) {
      if (mounted) setState(() => _err = e.message);
      return;
    }
    try {
      final t = await Api.instance.get('bookings');
      final act = List<Map>.from(t['bookings'] ?? const [])
          .where((b) => !['completed', 'cancelled'].contains(b['status']))
          .map((b) => Map<String, dynamic>.from(b))
          .toList()
        ..sort((a, b) => '${a['date']} ${a['time']}'.compareTo('${b['date']} ${b['time']}'));
      if (mounted) setState(() => _next = act.isEmpty ? null : act.first);
    } catch (_) {/* the next-trip card is optional */}
  }

  Future<void> _book(BookingStart start) async {
    final done = await Navigator.of(context).push<bool>(MaterialPageRoute(builder: (_) => BookScreen(start: start)));
    if (done == true) widget.onBooked();
    _load();
  }

  Widget _nextTrip(BuildContext context, Map<String, dynamic> b) {
    final offers = (b['offers'] as List?)?.length ?? 0;
    final todo = offers > 0
        ? context.tr('💰 $offers Pilot price(s) waiting — tap to choose', '💰 $offers பைலட் விலை காத்திருக்கு — தேர்ந்தெடுக்க டேப் பண்ணுங்க')
        : b['can_pay'] == true
            ? context.tr('💳 Pilot accepted — pay to confirm', '💳 பைலட் ஒத்துக்கிட்டார் — பணம் செலுத்துங்க')
            : b['status'] == 'paid'
                ? context.tr('✅ Confirmed — see Pilot & live location', '✅ உறுதி — பைலட் & லைவ் லொகேஷன் பாருங்க')
                : context.tr('⏳ Looking for a Pilot… raise your price to get one faster', '⏳ பைலட்டை தேடுறோம்… சீக்கிரம் கிடைக்க விலையை கூட்டுங்க');
    return FadeIn(
      child: Press(
        onTap: () async {
          await Navigator.of(context).push(MaterialPageRoute(builder: (_) => TripScreen(id: (b['id'] as num).toInt())));
          _load();
        },
        child: Container(
          margin: const EdgeInsets.fromLTRB(16, 16, 16, 0),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            gradient: const LinearGradient(colors: [Brand.gold, Brand.gold2], begin: Alignment.topLeft, end: Alignment.bottomRight),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [BoxShadow(color: Brand.gold.withValues(alpha: .35), blurRadius: 16, offset: const Offset(0, 6))],
          ),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Text(context.tr('YOUR NEXT TRIP', 'உங்க அடுத்த பயணம்'), style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w900, fontSize: 12, letterSpacing: 1.2)),
              const Spacer(),
              StatusChip('${b['status']}', '${b['status_label']}'),
            ]),
            const SizedBox(height: 6),
            Text('${b['from']} → ${b['to']}', style: const TextStyle(color: Brand.navy2, fontWeight: FontWeight.w900, fontSize: 19)),
            Text('${niceDate(b['date'])} · ${niceTime(b['time'])}', style: const TextStyle(color: Brand.navy)),
            const SizedBox(height: 10),
            Row(children: [
              Expanded(child: Text(todo, style: const TextStyle(color: Brand.navy2, fontWeight: FontWeight.w700))),
              const Icon(Icons.arrow_forward_rounded, color: Brand.navy),
            ]),
          ]),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = SessionScope.of(context);
    final name = '${s.user?['name'] ?? ''}'.split(' ').first;
    final routes = List<Map>.from(_home?['routes'] ?? []);
    final rides = List<Map>.from(_home?['rides'] ?? []);
    final pkgs = List<Map>.from(_home?['packages'] ?? []);
    return RefreshIndicator(
      onRefresh: _load,
      color: Brand.gold,
      child: CustomScrollView(slivers: [
        SliverToBoxAdapter(
          child: Container(
            padding: EdgeInsets.fromLTRB(20, MediaQuery.of(context).padding.top + 16, 20, 26),
            decoration: const BoxDecoration(
              gradient: LinearGradient(colors: [Brand.navy2, Brand.navy], begin: Alignment.topLeft, end: Alignment.bottomRight),
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Image.asset('assets/unigo-logo.png', height: 32),
                const Spacer(),
                TextButton(onPressed: () => s.setTamil(!s.tamil), style: TextButton.styleFrom(foregroundColor: Brand.gold2), child: Text(s.tamil ? 'EN' : 'தமிழ்')),
              ]),
              const SizedBox(height: 18),
              Text(name.isEmpty ? context.tr('Vanakkam! 👋', 'வணக்கம்! 👋') : context.tr('Vanakkam, $name! 👋', 'வணக்கம், $name! 👋'),
                  style: const TextStyle(color: Colors.white70, fontSize: 15)),
              const SizedBox(height: 4),
              Text(context.tr('Where are you going?', 'எங்க போகணும்?'),
                  style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w800)),
              const SizedBox(height: 16),
              InkWell(
                onTap: () => _book(const BookingStart(type: 'shared')),
                borderRadius: BorderRadius.circular(16),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16)),
                  child: Row(children: [
                    const Icon(Icons.search, color: Brand.navy),
                    const SizedBox(width: 10),
                    Expanded(child: Text(context.tr('Search your destination', 'உங்க இடத்தை தேடுங்க'), style: const TextStyle(color: Brand.muted, fontSize: 16))),
                    const Icon(Icons.arrow_forward, color: Brand.gold),
                  ]),
                ),
              ),
            ]),
          ),
        ),
        if (_next != null) SliverToBoxAdapter(child: _nextTrip(context, _next!)),
        SliverPadding(
          padding: const EdgeInsets.fromLTRB(16, 18, 16, 8),
          sliver: SliverGrid.count(
            crossAxisCount: 2,
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            childAspectRatio: 1.45,
            children: [
              _Tile('🚕', context.tr('Share a seat', 'சீட் ஷேர்'), context.tr('Town to town', 'ஊர் டு ஊர்'), () => _book(const BookingStart(type: 'shared'))),
              _Tile('✈️', context.tr('Airport drop', 'ஏர்போர்ட் டிராப்'), context.tr('Shared seat', 'ஷேர் சீட்'), () => _book(const BookingStart(type: 'airport', dir: 'drop'))),
              _Tile('🛬', context.tr('Airport pickup', 'ஏர்போர்ட் பிக்கப்'), context.tr('Shared seat', 'ஷேர் சீட்'), () => _book(const BookingStart(type: 'airport', dir: 'pickup'))),
              _Tile('🚙', context.tr('Full cab', 'முழு கார்'), context.tr('Sedan or SUV', 'செடான் / SUV'), () => _book(const BookingStart(type: 'full'))),
            ],
          ),
        ),
        SliverToBoxAdapter(child: _trust(context)),
        if (_err != null) SliverToBoxAdapter(child: ErrorView(_err!, onRetry: _load)),
        if (_home == null && _err == null) const SliverToBoxAdapter(child: Busy()),
        if (rides.isNotEmpty) ...[
          SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: SectionTitle(context.tr('Pilot rides — seats available', 'பைலட் ரைட்ஸ் — சீட் இருக்கு')))),
          SliverList.builder(
            itemCount: rides.length,
            itemBuilder: (_, i) {
              final r = rides[i];
              return Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
                child: Card(
                  child: ListTile(
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                    isThreeLine: true,
                    leading: CircleAvatar(backgroundColor: context.soft, child: Text('🧑‍✈️')),
                    title: Text('${r['from']} → ${r['to']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text('${niceDate(r['date'])}${r['time'] != null ? ' · ${niceTime(r['time'])}' : ''} · ${r['max_seats'] ?? r['seats_left']} ${context.tr('seats left', 'சீட் உள்ளது')}\n${context.tr('Pickup on the way possible', 'வழியிலும் ஏறலாம்')}'),
                    trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                      if (r['list'] != null) Text(rupees(r['list']), style: const TextStyle(color: Brand.muted, decoration: TextDecoration.lineThrough, fontSize: 12)),
                      Text(rupees(r['fare']), style: TextStyle(fontWeight: FontWeight.w800, color: context.head, fontSize: 16)),
                    ]),
                    onTap: () => _book(BookingStart(type: 'shared', ride: Map<String, dynamic>.from(r))),
                  ),
                ),
              );
            },
          ),
        ],
        if (routes.isNotEmpty) ...[
          SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: SectionTitle(context.tr('Popular routes', 'பிரபல வழித்தடங்கள்')))),
          SliverList.builder(
            itemCount: routes.length,
            itemBuilder: (_, i) {
              final r = routes[i];
              final airport = '${r['to']}'.contains('(') || '${r['from']}'.contains('(');
              return Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
                child: Card(
                  child: ListTile(
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
                    leading: Text(airport ? '✈️' : '🚕', style: const TextStyle(fontSize: 24)),
                    title: Text('${r['from']} → ${r['to']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text([if (r['km'] != null) '${r['km']} km', if ('${r['duration']}'.isNotEmpty) r['duration']].join(' · ')),
                    trailing: r['seat'] == null
                        ? null
                        : Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                            if (r['list'] != null)
                              Text(rupees(r['list']), style: const TextStyle(decoration: TextDecoration.lineThrough, color: Brand.muted, fontSize: 12)),
                            Text(rupees(r['seat']), style: TextStyle(fontWeight: FontWeight.w800, color: context.head, fontSize: 16)),
                            Text(context.tr('per seat', 'ஒரு சீட்'), style: const TextStyle(fontSize: 11, color: Brand.muted)),
                          ]),
                    onTap: () => _book(BookingStart(type: 'shared', from: '${r['from']}', to: '${r['to']}')),
                  ),
                ),
              );
            },
          ),
        ],
        if (pkgs.isNotEmpty) ...[
          SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: SectionTitle(context.tr('Tour packages', 'சுற்றுலா பேக்கேஜ்')))),
          SliverToBoxAdapter(
            child: SizedBox(
              height: 150,
              child: ListView.separated(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                scrollDirection: Axis.horizontal,
                itemCount: pkgs.length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (_, i) {
                  final p = pkgs[i];
                  return SizedBox(
                    width: 220,
                    child: Card(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(18),
                        onTap: () => _book(BookingStart(type: 'tour', pkg: '${p['name']}')),
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                            Text('${p['icon'] ?? '🗺️'}', style: const TextStyle(fontSize: 26)),
                            const SizedBox(height: 6),
                            Text('${p['name']}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w800)),
                            const Spacer(),
                            Text(p['price'] != null ? '${rupees(p['price'])} · ${p['duration'] ?? ''}' : '${p['duration'] ?? ''}',
                                style: const TextStyle(color: Brand.muted, fontSize: 13)),
                          ]),
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
          ),
        ],
        const SliverToBoxAdapter(child: SizedBox(height: 28)),
      ]),
    );
  }

  Widget _trust(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 0),
        child: Wrap(spacing: 8, runSpacing: 8, children: [
          _pill('🛡️', context.tr('Verified Pilots', 'சரிபார்த்த பைலட்ஸ்')),
          _pill('📍', context.tr('Live tracking', 'லைவ் டிராக்கிங்')),
          _pill('🆘', context.tr('SOS in every trip', 'ஒவ்வொரு பயணத்திலும் SOS')),
          _pill('💸', context.tr('No surge pricing', 'சர்ஜ் விலை இல்லை')),
        ]),
      );

  Widget _pill(String e, String t) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(color: Theme.of(context).cardColor, borderRadius: BorderRadius.circular(99), border: Border.all(color: Theme.of(context).dividerColor)),
        child: Text('$e $t', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
      );
}

class _Tile extends StatelessWidget {
  const _Tile(this.emoji, this.title, this.sub, this.onTap);
  final String emoji, title, sub;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Press(
      child: Card(
        child: InkWell(
          borderRadius: BorderRadius.circular(18),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
              Text(emoji, style: const TextStyle(fontSize: 28)),
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(title, style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5, color: context.head)),
                Text(sub, style: const TextStyle(color: Brand.muted, fontSize: 12.5)),
              ]),
            ]),
          ),
        ),
      ));
}
