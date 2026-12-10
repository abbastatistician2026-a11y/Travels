import 'package:flutter/widgets.dart';
import 'package:intl/intl.dart';

import 'session.dart';

/// English / Tamil: every text is written as context.tr('English', 'தமிழ்').
extension Tr on BuildContext {
  String tr(String en, String ta) => SessionScope.of(this).tamil ? ta : en;
}

final _rupee = NumberFormat.decimalPattern('en_IN');
String rupees(num? n) => n == null ? '—' : '₹${_rupee.format(n)}';

String niceDate(String? ymd) {
  if (ymd == null || ymd.isEmpty) return '';
  final d = DateTime.tryParse(ymd);
  return d == null ? ymd : DateFormat('EEE, d MMM').format(d);
}

String niceTime(String? hm) {
  if (hm == null || hm.isEmpty) return '';
  final p = hm.split(':');
  if (p.length < 2) return hm;
  final d = DateTime(2000, 1, 1, int.tryParse(p[0]) ?? 0, int.tryParse(p[1]) ?? 0);
  return DateFormat('h:mm a').format(d);
}

String ymd(DateTime d) => DateFormat('yyyy-MM-dd').format(d);
