// ignore_for_file: deprecated_member_use
// Runs on a real Android device/emulator against a test server that has the Play review login on:
//   flutter test integration_test/pilot_test.dart --flavor pilot --dart-define=API=http://10.0.2.2:8097
//     --dart-define=REVIEW_EMAIL=... --dart-define=REVIEW_CODE=...
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:unigo/app.dart';
import 'package:unigo/core/config.dart';

import 'helpers.dart';

const reviewEmail = String.fromEnvironment('REVIEW_EMAIL');
const reviewCode = String.fromEnvironment('REVIEW_CODE');

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('pilot: register (review account), log in, go online, all tabs', (t) async {
    await runUniGo(AppRole.pilot);
    await login(t, reviewEmail, code: reviewCode);

    // First login: the "Become a Pilot" form.
    // Only name + mobile are required; the other details are optional.
    await waitFor(t, find.text('Full name'));
    await type(t, 'Full name', 'Review Pilot');
    await type(t, 'Mobile number', '9000011122');
    await type(t, 'Your town (optional)', 'Puducherry');
    await t.testTextInput.receiveAction(TextInputAction.done);
    await scrollTo(t, find.text('Send application'));
    await tap(t, find.text('Send application'));
    await waitFor(t, find.text('Your account is ready. Log in again with the same email.'));
    await tap(t, find.text('OK'));

    await waitFor(t, find.text('Change email / send again'));
    await tap(t, find.text('Change email / send again'));
    await login(t, reviewEmail, code: reviewCode);

    await waitFor(t, find.text('You are offline'));
    await tap(t, find.byType(Switch));
    await waitFor(t, find.text('You are online'));

    for (final tab in ['Requests', 'My rides', 'My money', 'Account']) {
      await tap(t, find.text(tab).last);
      await t.pump(const Duration(seconds: 2));
    }
    await scrollTo(t, find.text('Delete my account'));
    await tap(t, find.text('My rides').last);
    await tap(t, find.text('Offer a ride'));
    await waitFor(t, find.textContaining(RegExp('Send to UniGo|Publish now')));
    await t.pageBack();
    await t.pump(const Duration(seconds: 1));
  });
}
