// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

/// Pumps until [f] finds something (network calls make pumpAndSettle unreliable).
Future<void> waitFor(WidgetTester t, Finder f, {int seconds = 30}) async {
  // ignore: avoid_print
  print('STEP wait: $f');
  final end = DateTime.now().add(Duration(seconds: seconds));
  while (DateTime.now().isBefore(end)) {
    await t.pump(const Duration(milliseconds: 300));
    if (f.evaluate().isNotEmpty) return;
  }
  throw TestFailure('Timed out waiting for $f');
}

Finder field(String label) => find.ancestor(of: find.text(label), matching: find.byType(TextField)).first;

Future<void> type(WidgetTester t, String label, String text) async {
  // ignore: avoid_print
  print('STEP type: $label');
  // Long forms build rows lazily: scroll down until the field exists.
  final list = find.byWidgetPredicate((w) => w is Scrollable && w.axisDirection == AxisDirection.down);
  for (var i = 0; i < 25 && find.text(label).evaluate().isEmpty && list.evaluate().isNotEmpty; i++) {
    await t.drag(list.first, const Offset(0, -200), warnIfMissed: false);
    await t.pump(const Duration(milliseconds: 300));
  }
  final f = field(label);
  await t.ensureVisible(f);
  await t.pump();
  await t.enterText(f, text);
  await t.pump(const Duration(milliseconds: 300));
}

Future<void> tap(WidgetTester t, Finder f) async {
  // ignore: avoid_print
  print('STEP tap: $f');
  try {
    await waitFor(t, f, seconds: 8);
  } on TestFailure {
    // Long lists build rows lazily: scroll down until the item exists, then wait as before.
    final list = find.byWidgetPredicate((w) => w is Scrollable && w.axisDirection == AxisDirection.down);
    for (var i = 0; i < 25 && f.evaluate().isEmpty && list.evaluate().isNotEmpty; i++) {
      await t.drag(list.first, const Offset(0, -250), warnIfMissed: false);
      await t.pump(const Duration(milliseconds: 300));
    }
    await waitFor(t, f, seconds: 20); // slow emulators: wait until it is on screen
  }
  await t.ensureVisible(f.first);
  await t.pump(const Duration(milliseconds: 200));
  await t.tap(f.first);
  await t.pump(const Duration(milliseconds: 500));
}

/// Email-code login. Returns when the code field was submitted.
Future<void> login(WidgetTester t, String email, {String? code}) async {
  // First run: the language choice comes before the login screen.
  await waitFor(t, find.textContaining(RegExp('Send login code|Continue in English')));
  if (find.text('Continue in English').evaluate().isNotEmpty) await tap(t, find.text('Continue in English'));
  await waitFor(t, find.text('Send login code'));
  await type(t, 'Email address', email);
  await tap(t, find.text('Send login code'));
  await waitFor(t, find.text('Verify & continue'));
  if (code == null) {
    final info = find.textContaining('TEST:');
    await waitFor(t, info);
    final s = (info.evaluate().first.widget as Text).data!;
    code = RegExp(r'TEST:\s*(\d{6})').firstMatch(s)!.group(1);
  }
  await type(t, '6-digit code', code!); // auto-submits at 6 digits
  await t.pump(const Duration(seconds: 1));
}

/// Scrolls the visible list down until [f] is built (long lists only build what is on screen).
Future<void> scrollTo(WidgetTester t, Finder f) async {
  // ignore: avoid_print
  print('STEP scroll to: $f');
  for (var i = 0; i < 15; i++) {
    await t.pump(const Duration(milliseconds: 300));
    if (f.evaluate().isNotEmpty) return;
    final lists = find.byType(Scrollable).hitTestable();
    if (lists.evaluate().isNotEmpty) await t.drag(lists.first, const Offset(0, -300));
  }
  await waitFor(t, f, seconds: 10);
}

/// Types a place and picks it from the suggestions, like a passenger would. If no suggestion
/// shows up, the keyboard is closed so the list cannot open later over other fields.
Future<void> place(WidgetTester t, String label, String text, {String? pick}) async {
  await type(t, label, text);
  Finder hitFor(String s) => find.descendant(of: find.byType(ListTile), matching: find.textContaining(s));
  var hit = hitFor(pick ?? text);
  try {
    try {
      await waitFor(t, hit, seconds: 10);
    } on TestFailure {
      if (pick == null) rethrow;
      hit = hitFor(text); // the list may show the other name of the town
      await waitFor(t, hit, seconds: 5);
    }
    // The suggestion can sit under the app bar or keyboard: scroll it into view, then tap it.
    await t.ensureVisible(hit.first);
    await t.pump(const Duration(milliseconds: 400));
    await t.tap(hit.first, warnIfMissed: false);
  } on TestFailure {
    // no suggestion: keep the typed text
  }
  await t.pump(const Duration(seconds: 1));
  if (hit.evaluate().isNotEmpty) {
    FocusManager.instance.primaryFocus?.unfocus();
    await t.pump(const Duration(seconds: 1));
  }
}
