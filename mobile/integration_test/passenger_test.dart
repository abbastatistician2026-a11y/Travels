// Runs on a real Android device/emulator against a test server:
//   flutter test integration_test/passenger_test.dart --flavor passenger --dart-define=API=http://10.0.2.2:8097
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:unigo/app.dart';
import 'package:unigo/core/config.dart';

import 'helpers.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('passenger: log in, book a seat, see it in My trips, account', (t) async {
    await runUniGo(AppRole.passenger);
    final email = 'emu${DateTime.now().millisecondsSinceEpoch}@example.com';
    await login(t, email);

    await waitFor(t, find.text('Where are you going?'));
    await tap(t, find.text('Share a seat'));
    await waitFor(t, find.text('Book your ride'));

    await type(t, 'From', 'Puducherry');
    await type(t, 'To', 'Chennai');
    await t.tapAt(const Offset(5, 300)); // close suggestions
    await t.pump(const Duration(seconds: 1));

    await tap(t, find.text('Travel date'));
    await waitFor(t, find.text('OK'));
    await tap(t, find.text('OK'));
    await tap(t, find.text('Pickup time'));
    await waitFor(t, find.text('OK'));
    await tap(t, find.text('OK'));

    await type(t, 'Pickup address / landmark', 'Bus stand');
    await type(t, 'Your name', 'Emulator Tester');

    // Mobile number is mandatory: booking without it must be refused.
    await tap(t, find.textContaining('I agree to the Terms'));
    await tap(t, find.text('Send booking request'));
    await t.pump(const Duration(seconds: 3));
    expect(find.text('Booking received!'), findsNothing);

    final phone = '9${(DateTime.now().millisecondsSinceEpoch % 1000000000).toString().padLeft(9, '0')}';
    await type(t, 'Mobile number (required)', phone);
    await tap(t, find.text('Send booking request'));
    await waitFor(t, find.text('Booking received!'));
    await tap(t, find.text('OK'));

    await waitFor(t, find.text('My trips'));
    await waitFor(t, find.textContaining('Puducherry'));
    await tap(t, find.textContaining('Puducherry'));
    await waitFor(t, find.text('Cancel booking'));
    await t.pageBack();
    await t.pump(const Duration(seconds: 1));

    await tap(t, find.text('Account'));
    await scrollTo(t, find.text('Delete my account'));
    await tap(t, find.text('Log out'));
    await waitFor(t, find.text('Send login code'));
  });
}
