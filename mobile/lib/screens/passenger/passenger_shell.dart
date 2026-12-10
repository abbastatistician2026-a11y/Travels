// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../../core/i18n.dart';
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
