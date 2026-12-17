// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/material.dart';

import '../../core/api.dart';
import '../../core/i18n.dart';
import '../../ui/widgets.dart';
import '../account_screen.dart';
import 'home_screen.dart';
import 'trips_screen.dart';

class PassengerShell extends StatefulWidget {
  const PassengerShell({super.key});
  static final tripsKey = GlobalKey<TripsScreenState>();
  @override
  State<PassengerShell> createState() => PassengerShellState();
}

class PassengerShellState extends State<PassengerShell> {
  int _tab = 0;
  Timer? _poll;
  int _last = 0;

  @override
  void initState() {
    super.initState();
    // Live pop-ups: a Pilot accepted, sent a price, trip confirmed or cancelled — checked every 25 seconds.
    _poll = Timer.periodic(const Duration(seconds: 25), (_) => _events());
    _events();
  }

  @override
  void dispose() {
    _poll?.cancel();
    super.dispose();
  }

  Future<void> _events() async {
    try {
      final r = await Api.instance.get('events', {'role': 'customer', 'since': '$_last'});
      final ev = List<Map>.from(r['events'] ?? const []);
      final first = _last == 0;
      _last = (r['last'] as num?)?.toInt() ?? _last;
      if (first || ev.isEmpty || !mounted) return;
      for (final e in ev.take(2)) {
        showPopup(context, popupIcon('${e['kind']}'), eventTitle(context, '${e['title']}'), '${e['text']}');
      }
      PassengerShell.tripsKey.currentState?.reload();
    } catch (_) {/* not signed in or offline */}
  }

  void showTrips() {
    setState(() => _tab = 1);
    PassengerShell.tripsKey.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        body: IndexedStack(index: _tab, children: [
          HomeScreen(onBooked: showTrips),
          TripsScreen(key: PassengerShell.tripsKey),
          const AccountScreen(),
        ]),
        bottomNavigationBar: NavigationBar(
          selectedIndex: _tab,
          onDestinationSelected: (i) {
            setState(() => _tab = i);
            if (i == 1) PassengerShell.tripsKey.currentState?.reload();
          },
          destinations: [
            NavigationDestination(icon: const Icon(Icons.home_outlined), selectedIcon: const Icon(Icons.home), label: context.tr('Book', 'புக்')),
            NavigationDestination(icon: const Icon(Icons.receipt_long_outlined), selectedIcon: const Icon(Icons.receipt_long), label: context.tr('My trips', 'என் பயணங்கள்')),
            NavigationDestination(icon: const Icon(Icons.person_outline), selectedIcon: const Icon(Icons.person), label: context.tr('Account', 'கணக்கு')),
          ],
        ),
      );
}
