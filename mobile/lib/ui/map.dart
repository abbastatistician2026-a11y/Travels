// ignore_for_file: deprecated_member_use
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

/// Full-screen map: move the map under the pin, then confirm.
class MapPickScreen extends StatefulWidget {
  const MapPickScreen({super.key, required this.title, this.start});
  final String title;
  final LatLng? start;
  @override
  State<MapPickScreen> createState() => _MapPickScreenState();
}

class _MapPickScreenState extends State<MapPickScreen> {
  final _map = MapController();
  late LatLng _center = widget.start ?? tamilNadu;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(widget.title)),
        body: Stack(children: [
          FlutterMap(
            mapController: _map,
            options: MapOptions(
              initialCenter: _center,
              initialZoom: widget.start != null ? 16 : 7,
              onPositionChanged: (cam, _) => _center = cam.center,
            ),
            children: [osmTiles(), osmCredit()],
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
                BigButton(context.tr('Use this spot', 'இந்த இடத்தை பயன்படுத்து'), icon: Icons.check, onPressed: () async => Navigator.of(context).pop(_center)),
              ]),
            ),
          ),
        ]),
      );
}
