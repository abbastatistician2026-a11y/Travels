// ignore_for_file: deprecated_member_use
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../core/i18n.dart';
import 'theme.dart';
import 'widgets.dart';

const tamilNadu = LatLng(11.1271, 78.6569);

TileLayer osmTiles() => TileLayer(
      urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
      userAgentPackageName: 'com.unicorntravelandtourism.unigo',
      maxZoom: 19,
    );

Widget osmCredit() => const Align(
      alignment: Alignment.bottomRight,
      child: Padding(
        padding: EdgeInsets.all(4),
        child: DecoratedBox(
          decoration: BoxDecoration(color: Colors.white70),
          child: Padding(padding: EdgeInsets.symmetric(horizontal: 4), child: Text('© OpenStreetMap', style: TextStyle(fontSize: 10))),
        ),
      ),
    );

/// Asks for location permission and returns the phone's position (null if refused / off).
Future<LatLng?> myLocation(BuildContext context) async {
  if (!await Geolocator.isLocationServiceEnabled()) {
    if (context.mounted) toast(context, context.tr('Turn on location (GPS) first.', 'முதலில் லொகேஷன் (GPS) ஆன் பண்ணுங்க.'), error: true);
    return null;
  }
  var p = await Geolocator.checkPermission();
  if (p == LocationPermission.denied) p = await Geolocator.requestPermission();
  if (p == LocationPermission.denied || p == LocationPermission.deniedForever) {
    if (context.mounted) toast(context, context.tr('Location permission is needed for this.', 'இதற்கு லொகேஷன் அனுமதி தேவை.'), error: true);
    return null;
  }
  try {
    final pos = await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, timeLimit: Duration(seconds: 20)));
    return LatLng(pos.latitude, pos.longitude);
  } catch (_) {
    if (context.mounted) toast(context, context.tr('Could not find your location. Move the map by hand.', 'உங்க இடம் கிடைக்கல. மேப்பை கையால நகர்த்துங்க.'), error: true);
    return null;
  }
}

/// Where a pin may go: around the chosen place and, on a Pilot's ride, along the way.
class PickArea {
  const PickArea({required this.name, required this.points, required this.radiusKm, this.route});
  final String name;
  final List<LatLng> points;
  final List<LatLng>? route;
  final double radiusKm;

  /// From the server's `geo.point` answer. Null when the place is not known.
  static PickArea? from(Map r, String name) {
    LatLng ll(dynamic p) => LatLng((p[0] as num).toDouble(), (p[1] as num).toDouble());
    final points = [for (final p in (r['points'] as List? ?? const [])) ll(p)];
    final route = r['route'] is List ? [for (final p in r['route'] as List) ll(p)] : null;
    if (points.isEmpty && route == null) return null;
    return PickArea(name: name, points: points, route: route, radiusKm: (r['radius'] as num).toDouble());
  }

  static double gapKm(LatLng p, LatLng a, LatLng b) {
    final kx = 111.32 * math.cos((a.latitude + b.latitude) / 2 * math.pi / 180);
    const ky = 110.57;
    final bx = (b.longitude - a.longitude) * kx, by = (b.latitude - a.latitude) * ky;
    final px = (p.longitude - a.longitude) * kx, py = (p.latitude - a.latitude) * ky;
    final l2 = bx * bx + by * by;
    final c = l2 == 0 ? 0.0 : ((px * bx + py * by) / l2).clamp(0.0, 1.0);
    return math.sqrt(math.pow(px - c * bx, 2) + math.pow(py - c * by, 2));
  }

  bool allows(LatLng p) =>
      (points.isEmpty || points.any((q) => gapKm(p, q, q) <= radiusKm)) && (route == null || gapKm(p, route![0], route![1]) <= radiusKm);
}

/// Full-screen map: move the map under the pin, then confirm.
class MapPickScreen extends StatefulWidget {
  const MapPickScreen({super.key, required this.title, this.start, this.area});
  final String title;
  final LatLng? start;
  final PickArea? area;
  @override
  State<MapPickScreen> createState() => _MapPickScreenState();
}

class _MapPickScreenState extends State<MapPickScreen> {
  final _map = MapController();
  late LatLng _center = widget.start ?? (widget.area?.points.isNotEmpty == true ? widget.area!.points.first : tamilNadu);

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(widget.title)),
        body: Stack(children: [
          FlutterMap(
            mapController: _map,
            options: MapOptions(
              initialCenter: _center,
              initialZoom: widget.start != null ? 16 : (widget.area != null ? 12 : 7),
              onPositionChanged: (cam, _) => _center = cam.center,
            ),
            children: [
              osmTiles(),
              if (widget.area?.points.isNotEmpty == true)
                CircleLayer(circles: [
                  CircleMarker(point: widget.area!.points.first, radius: widget.area!.radiusKm * 1000, useRadiusInMeter: true, color: const Color(0x1416A34A), borderColor: const Color(0xFF16A34A), borderStrokeWidth: 2),
                ]),
              if (widget.area?.route != null) PolylineLayer(polylines: [Polyline(points: widget.area!.route!, color: Brand.navy, strokeWidth: 3)]),
              osmCredit(),
            ],
          ),
          const IgnorePointer(child: Center(child: Padding(padding: EdgeInsets.only(bottom: 44), child: Icon(Icons.location_on, size: 48, color: Brand.red)))),
          Positioned(
            right: 14,
            top: 14,
            child: FloatingActionButton.small(
              heroTag: 'me',
              backgroundColor: Colors.white,
              onPressed: () async {
                final me = await myLocation(context);
                if (me != null) _map.move(me, 17);
              },
              child: const Icon(Icons.my_location, color: Brand.navy),
            ),
          ),
          Positioned(
            left: 16,
            right: 16,
            bottom: 20,
            child: SafeArea(
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12)),
                  child: Text(context.tr('Move the map so the pin is on the exact spot.', 'பின் சரியான இடத்தில் வரும்படி மேப்பை நகர்த்துங்க.'), textAlign: TextAlign.center),
                ),
                const SizedBox(height: 10),
                BigButton(context.tr('Use this spot', 'இந்த இடத்தை பயன்படுத்து'), icon: Icons.check, onPressed: () async {
                  final a = widget.area;
                  if (a != null && !a.allows(_center)) {
                    final km = a.radiusKm.round();
                    toast(context, context.tr('Too far. Choose a spot within $km km of ${a.name}.', 'ரொம்ப தூரம். ${a.name}-ல இருந்து $km கி.மீ-க்குள்ள ஒரு இடத்தை தேர்ந்தெடுங்க.'), error: true);
                    return;
                  }
                  Navigator.of(context).pop(_center);
                }),
              ]),
            ),
          ),
        ]),
      );
}
