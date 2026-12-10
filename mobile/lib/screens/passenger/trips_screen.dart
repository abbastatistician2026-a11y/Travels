// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';
import 'trip_screen.dart';

class TripsScreen extends StatefulWidget {
  const TripsScreen({super.key});
  @override
  State<TripsScreen> createState() => TripsScreenState();
}

class TripsScreenState extends State<TripsScreen> {
  List<Map>? _list;
  String? _err;

  @override
  void initState() {
    super.initState();
    reload();
  }

  Future<void> reload() async {
    try {
      final r = await Api.instance.get('bookings');
      if (mounted) setState(() { _list = List<Map>.from(r['bookings']); _err = null; });
    } on ApiError catch (e) {
      if (mounted) setState(() => _err = e.message);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(context.tr('My trips', 'என் பயணங்கள்'))),
        body: RefreshIndicator(
          onRefresh: reload,
          color: Brand.gold,
          child: _err != null
              ? ListView(children: [ErrorView(_err!, onRetry: reload)])
              : _list == null
                  ? const Busy()
                  : _list!.isEmpty
                      ? ListView(children: [
                          const SizedBox(height: 80),
                          const Icon(Icons.directions_car_outlined, size: 64, color: Brand.muted),
                          const SizedBox(height: 12),
                          Text(context.tr('No trips yet. Book your first ride!', 'இன்னும் பயணம் இல்லை. முதல் பயணத்தை புக் பண்ணுங்க!'), textAlign: TextAlign.center),
                        ])
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _list!.length,
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (_, i) {
                            final b = _list![i];
                            return Card(
                              child: InkWell(
                                borderRadius: BorderRadius.circular(18),
                                onTap: () async {
                                  await Navigator.of(context).push(MaterialPageRoute(builder: (_) => TripScreen(id: (b['id'] as num).toInt())));
                                  reload();
                                },
                                child: Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                    Row(children: [
                                      Text('${b['ref']}', style: const TextStyle(color: Brand.muted, fontWeight: FontWeight.w600)),
                                      const Spacer(),
                                      StatusChip('${b['status']}', '${b['status_label']}'),
                                    ]),
                                    const SizedBox(height: 8),
                                    Text('${b['from']} → ${b['to']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Brand.navy)),
                                    const SizedBox(height: 4),
                                    Text('${niceDate(b['date'])} · ${niceTime(b['time'])} · ${b['type_label']}${b['type'] != 'full' ? ' · ${b['seats']} ${context.tr('seat(s)', 'சீட்')}' : ''}',
                                        style: const TextStyle(color: Brand.muted)),
                                    if (b['total'] != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(b['fare_mode'] == 'offer' && b['status'] == 'requested' ? '${context.tr('Your offer', 'உங்க விலை')}: ${rupees(b['total'])}' : rupees(b['total']), style: const TextStyle(fontWeight: FontWeight.w800))),
                                  ]),
                                ),
                              ),
                            );
                          },
                        ),
        ),
      );
}
