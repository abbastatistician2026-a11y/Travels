// ignore_for_file: deprecated_member_use
// Drives UniGo Pilot for the Play "foreground service: location" demo video
// (recorded by tool/record_pilot_demo.sh): log in, go Online, show the notification, go Offline.
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:unigo/app.dart';
import 'package:unigo/core/config.dart';

import 'helpers.dart';

const reviewEmail = String.fromEnvironment('REVIEW_EMAIL');
const reviewCode = String.fromEnvironment('REVIEW_CODE');

/// Real-time pause with the app still drawing frames (the screen recorder needs time).
Future<void> hold(WidgetTester t, int seconds) async {
  for (var i = 0; i < seconds * 5; i++) {
    await t.pump(const Duration(milliseconds: 100));
    await Future<void>.delayed(const Duration(milliseconds: 200));
  }
}

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('pilot demo: online, notification, offline', (t) async {
    await runUniGo(AppRole.pilot);
    await login(t, reviewEmail, code: reviewCode);
    await waitFor(t, find.text('You are offline'));
    await hold(t, 2);
    debugPrint('DEMO_START');
    await hold(t, 5);

    await tap(t, find.byType(Switch));
    await waitFor(t, find.text('You are online'));
    debugPrint('DEMO_ONLINE');
    await hold(t, 32);           // Android shows the notification ~10 s after Online; the recording script opens and closes the notification shade here

    await tap(t, find.byType(Switch));
    await waitFor(t, find.text('You are offline'));
    debugPrint('DEMO_OFFLINE');
    await hold(t, 6);
    debugPrint('DEMO_END');
    await hold(t, 4);
  });
}
