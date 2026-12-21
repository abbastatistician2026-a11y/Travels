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

    await place(t, 'From', 'Puducherry', pick: 'Pondicherry'); // other name for the same town
    await place(t, 'To', 'Chennai');

    await tap(t, find.text('Travel date'));
    await waitFor(t, find.text('OK'));
    await tap(t, find.text('OK'));
    await tap(t, find.text('Pickup time'));
    await waitFor(t, find.text('OK'));
    await tap(t, find.text('OK'));

    await type(t, 'Pickup address — tap 📍 to pin', 'Bus stand');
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
    await waitFor(t, find.textContaining(' → Chennai'));
    await tap(t, find.textContaining(' → Chennai'));
    await waitFor(t, find.text('Cancel booking'));
    await t.pageBack();
    await t.pump(const Duration(seconds: 1));

    // Book a seat on a Pilot's ride (seeded by the CI script); the Pilot's ride is shown on the home tab.
    await tap(t, find.text('Book').last);
    await scrollTo(t, find.text('Lalpet → Chennai Airport'));
    await tap(t, find.text('Lalpet → Chennai Airport'));
    await waitFor(t, find.text('Book a Pilot ride'));
    await waitFor(t, find.text('Pickup town'));
    await type(t, 'Pickup address — tap 📍 to pin', 'Lalpet bus stand');
    await t.testTextInput.receiveAction(TextInputAction.done);
    await scrollTo(t, find.textContaining('I agree to the Terms'));
    await tap(t, find.textContaining('I agree to the Terms'));
    await tap(t, find.text('Send booking request'));
    await waitFor(t, find.text('Booking received!'));
    await tap(t, find.text('OK'));
    await waitFor(t, find.textContaining('Lalpet'));

    await tap(t, find.text('Account'));
    await scrollTo(t, find.text('Delete my account'));
    await tap(t, find.text('Log out'));
    await waitFor(t, find.text('Send login code'));
  });
}
