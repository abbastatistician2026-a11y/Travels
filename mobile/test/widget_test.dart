import 'package:flutter_test/flutter_test.dart';
import 'package:unigo/core/config.dart';
import 'package:unigo/core/i18n.dart';

void main() {
  test('formats rupees and dates', () {
    expect(rupees(1500), '₹1,500');
    expect(rupees(null), '—');
    expect(ymd(DateTime(2026, 1, 5)), '2026-01-05');
  });
  test('roles map to API names', () {
    expect(AppRole.passenger.api, 'customer');
    expect(AppRole.pilot.api, 'pilot');
  });
}
