// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/api.dart';
import '../core/i18n.dart';
import 'theme.dart';

/// Short message as a pop-up card at the top of the screen (errors in red).
void toast(BuildContext context, String msg, {bool error = false}) {
  if (msg.trim().isEmpty) return;
  showPopup(context, error ? '⚠️' : popupIcon(msg), '', msg, error: error);
}

/// Icon for a pop-up, from the event kind or from words in the message.
String popupIcon(String s) {
  final t = s.toLowerCase();
  if (t == 'cancel' || t.contains('cancel') || t.contains('ரத்து')) return '❌';
  if (t == 'price' || t.contains('price') || t.contains('₹') || t.contains('விலை')) return '💰';
  if (t == 'accept' || t.contains('accept') || t.contains('confirm') || t.contains('paid') || t.contains('உறுதி')) return '✅';
  if (t.contains('request') || t.contains('book') || t.contains('live') || t.contains('புக்')) return '🚕';
  return 'ℹ️';
}

/// Pilot / passenger live event titles in Tamil.
String eventTitle(BuildContext context, String t) => context.tr(t, const {
      'New ride request': 'புது ட்ரிப் கோரிக்கை', 'Trip confirmed': 'ட்ரிப் உறுதி', 'Trip cancelled': 'ட்ரிப் ரத்து',
      'Price update': 'விலை மாற்றம்', 'Booking update': 'புக்கிங் அப்டேட்', 'Booking cancelled': 'புக்கிங் ரத்து',
      'New price for your trip': 'உங்க ட்ரிப்புக்கு புது விலை', 'A Pilot accepted your trip': 'ஒரு பைலட் உங்க ட்ரிப்பை ஒத்துக்கிட்டார்'}[t] ?? t);

OverlayEntry? _popup;

/// A card that slides in at the top for a few seconds (bookings, requests, acceptances, cancellations).
void showPopup(BuildContext context, String icon, String title, String text, {bool error = false, int seconds = 4}) {
  final overlay = Overlay.maybeOf(context, rootOverlay: true);
  if (overlay == null) return;
  _popup?.remove();
  late OverlayEntry entry;
  entry = OverlayEntry(builder: (_) => _PopupCard(icon: icon, title: title, text: text, error: error, seconds: seconds, onDone: () {
        if (_popup == entry) _popup = null;
        if (entry.mounted) entry.remove();
      }));
  _popup = entry;
  overlay.insert(entry);
}

class _PopupCard extends StatefulWidget {
  const _PopupCard({required this.icon, required this.title, required this.text, required this.error, required this.seconds, required this.onDone});
  final String icon, title, text;
  final bool error;
  final int seconds;
  final VoidCallback onDone;
  @override
  State<_PopupCard> createState() => _PopupCardState();
}

class _PopupCardState extends State<_PopupCard> with SingleTickerProviderStateMixin {
  late final AnimationController _a = AnimationController(vsync: this, duration: const Duration(milliseconds: 280))..forward();
  Timer? _t;

  @override
  void initState() {
    super.initState();
    _t = Timer(Duration(seconds: widget.seconds), _close);
  }

  Future<void> _close() async {
    _t?.cancel();
    if (!mounted) return;
    await _a.reverse();
    widget.onDone();
  }

  @override
  void dispose() {
    _t?.cancel();
    _a.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final accent = widget.error ? Brand.red : Brand.gold;
    return Positioned(
      top: MediaQuery.of(context).padding.top + 8,
      left: 12,
      right: 12,
      child: SlideTransition(
        position: Tween(begin: const Offset(0, -1.4), end: Offset.zero).animate(CurvedAnimation(parent: _a, curve: Curves.easeOutBack)),
        child: FadeTransition(
          opacity: _a,
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 520),
              child: Material(
                elevation: 10,
                shadowColor: Colors.black45,
                borderRadius: BorderRadius.circular(16),
                color: dark ? const Color(0xFF1B2538) : Colors.white,
                child: InkWell(
                  borderRadius: BorderRadius.circular(16),
                  onTap: _close,
                  child: Container(
                    decoration: BoxDecoration(borderRadius: BorderRadius.circular(16), border: Border(left: BorderSide(color: accent, width: 5))),
                    padding: const EdgeInsets.fromLTRB(14, 12, 10, 12),
                    child: Row(children: [
                      Text(widget.icon, style: const TextStyle(fontSize: 26)),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
                          if (widget.title.isNotEmpty) Text(widget.title, style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: widget.error ? Brand.red : null)),
                          Text(widget.text, maxLines: 4, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 14, color: widget.title.isEmpty && widget.error ? Brand.red : null)),
                        ]),
                      ),
                      const Icon(Icons.close, size: 18, color: Brand.muted),
                    ]),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// The fair-price rule (price per seat; fuller car → lower price; passengers may offer more or bargain).
class FairPriceCard extends StatelessWidget {
  const FairPriceCard({super.key, this.rules});
  final dynamic rules;   // {'en': [...], 'ta': [...]} from the server
  @override
  Widget build(BuildContext context) {
    final r = rules is Map ? rules as Map : const {};
    final lines = ((context.tr('en', 'ta') == 'ta' ? r['ta'] : r['en']) as List?)?.map((e) => '$e').toList() ??
        [context.tr('Pilots set one price per seat. The more seats booked, the lower the price per seat should be. Passengers may offer more or bargain.',
            'பைலட் ஒரு சீட்டுக்கு ஒரு விலை வைக்கணும். அதிக சீட் புக் ஆனா சீட் விலை குறையணும். பயணிகள் கூட்டி சொல்லலாம், பேரம் பேசலாம்.')];
    return Card(
      color: Brand.gold.withOpacity(.12),
      elevation: 0,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: Brand.gold.withOpacity(.5))),
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          leading: const Text('⚖️', style: TextStyle(fontSize: 22)),
          title: Text(context.tr('Fair price rule', 'நியாய விலை விதி'), style: const TextStyle(fontWeight: FontWeight.w800)),
          childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
          expandedCrossAxisAlignment: CrossAxisAlignment.start,
          children: [for (final l in lines) Padding(padding: const EdgeInsets.only(bottom: 4), child: Text('• $l'))],
        ),
      ),
    );
  }
}

/// Runs an API call with a toast on error. Returns null on failure.
Future<T?> guard<T>(BuildContext context, Future<T> Function() f) async {
  try {
    return await f();
  } on ApiError catch (e) {
    if (context.mounted && !e.needsLogin) toast(context, e.message, error: true);
    return null;
  }
}

/// Opens a link in the browser / matching app. Never throws (no app for it → nothing happens).
Future<void> openUrl(String url) async {
  final u = Uri.tryParse(url);
  if (u == null || !u.hasScheme) return;
  try {
    if (!await launchUrl(u, mode: LaunchMode.externalApplication)) await launchUrl(u);
  } catch (_) {}
}

Future<void> callPhone(String phone) async {
  final digits = phone.replaceAll(RegExp(r'[^\d+]'), '');
  if (digits.isEmpty) return;
  try {
    await launchUrl(Uri.parse('tel:${digits.startsWith('+') || digits.length <= 10 ? digits : '+$digits'}'));
  } catch (_) {}
}

/// True when the day + time is already in the past (no bookings / rides for past times).
bool isPastTime(DateTime day, TimeOfDay t) => DateTime(day.year, day.month, day.day, t.hour, t.minute).isBefore(DateTime.now());
String hm(TimeOfDay t) => '${t.hour.toString().padLeft(2, '0')}:${t.minute.toString().padLeft(2, '0')}';

class Busy extends StatelessWidget {
  const Busy({super.key});
  @override
  Widget build(BuildContext context) => const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator(color: Brand.gold)));
}

class ErrorView extends StatelessWidget {
  const ErrorView(this.message, {super.key, this.onRetry});
  final String message;
  final VoidCallback? onRetry;
  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.wifi_off_rounded, size: 48, color: Brand.muted),
            const SizedBox(height: 12),
            Text(message, textAlign: TextAlign.center),
            if (onRetry != null) ...[
              const SizedBox(height: 16),
              OutlinedButton.icon(onPressed: onRetry, icon: const Icon(Icons.refresh), label: Text(context.tr('Try again', 'மீண்டும் முயற்சி'))),
            ],
          ]),
        ),
      );
}

/// Big gold button with a spinner while [onPressed] runs.
class BigButton extends StatefulWidget {
  const BigButton(this.label, {super.key, required this.onPressed, this.icon});
  final String label;
  final IconData? icon;
  final Future<void> Function()? onPressed;
  @override
  State<BigButton> createState() => _BigButtonState();
}

class _BigButtonState extends State<BigButton> {
  bool _busy = false;
  @override
  Widget build(BuildContext context) => SizedBox(
        width: double.infinity,
        child: FilledButton(
          onPressed: widget.onPressed == null || _busy
              ? null
              : () async {
                  setState(() => _busy = true);
                  try {
                    await widget.onPressed!();
                  } finally {
                    if (mounted) setState(() => _busy = false);
                  }
                },
          child: _busy
              ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Brand.navy))
              : Row(mainAxisSize: MainAxisSize.min, children: [
                  if (widget.icon != null) ...[Icon(widget.icon), const SizedBox(width: 8)],
                  Flexible(child: Text(widget.label, textAlign: TextAlign.center)),
                ]),
        ),
      );
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.trailing});
  final String text;
  final Widget? trailing;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(2, 18, 2, 10),
        child: Row(children: [
          Expanded(child: Text(text, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: context.head))),
          ?trailing,
        ]),
      );
}

const _statusColors = {
  'requested': Color(0xFF2563EB),
  'confirmed': Color(0xFF7C3AED),
  'matched': Color(0xFFD97706),
  'payment_review': Color(0xFFD97706),
  'paid': Brand.green,
  'completed': Brand.muted,
  'cancelled': Brand.red,
  'pending': Color(0xFFD97706),
  'published': Brand.green,
  'closed': Brand.muted,
  'rejected': Brand.red,
};

String statusTa(String s) => const {
      'requested': 'கோரிக்கை அனுப்பியாச்சு',
      'confirmed': 'UniGo உறுதி செய்தது',
      'matched': 'பைலட் ரெடி – பணம் செலுத்துங்க',
      'payment_review': 'பணம் சரிபார்க்கப்படுகிறது',
      'paid': 'பயணம் உறுதி',
      'completed': 'முடிந்தது',
      'cancelled': 'கேன்சல் ஆயிடுச்சு',
      'pending': 'ஒப்புதலுக்கு காத்திருக்கு',
      'published': 'லைவ்',
      'closed': 'மூடப்பட்டது',
    }[s] ??
    s;

class StatusChip extends StatelessWidget {
  const StatusChip(this.status, this.label, {super.key});
  final String status;
  final String label;
  @override
  Widget build(BuildContext context) {
    final c = _statusColors[status] ?? Brand.navy;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: c.withValues(alpha: .12), borderRadius: BorderRadius.circular(99)),
      child: Text(context.tr(label, statusTa(status)), style: TextStyle(color: c, fontWeight: FontWeight.w700, fontSize: 12.5)),
    );
  }
}

/// Text field that suggests towns/areas from the server as you type.
class PlaceField extends StatefulWidget {
  const PlaceField({super.key, required this.label, required this.controller, this.error, this.icon = Icons.place_outlined, this.onPicked, this.onTyped, this.onLeave});
  final String label;
  final TextEditingController controller;
  final String? error;
  final IconData icon;
  final void Function(Map<String, dynamic> place)? onPicked;
  /// Called on every key press (the old map point no longer matches the text).
  final VoidCallback? onTyped;
  /// Called when the user leaves the field.
  final VoidCallback? onLeave;
  @override
  State<PlaceField> createState() => _PlaceFieldState();
}

class _PlaceFieldState extends State<PlaceField> {
  Timer? _debounce;
  List<Map<String, dynamic>> _items = [];
  final _focus = FocusNode();

  @override
  void initState() {
    super.initState();
    // Close the suggestions when the user moves on without picking one (after a moment, so a tap on a suggestion still works).
    _focus.addListener(() {
      if (!_focus.hasFocus) {
        widget.onLeave?.call();
        Future.delayed(const Duration(milliseconds: 250), () {
          if (mounted && !_focus.hasFocus && _items.isNotEmpty) setState(() => _items = []);
        });
      }
    });
  }

  void _changed(String q) {
    widget.onTyped?.call();
    _debounce?.cancel();
    if (q.trim().length < 2) {
      setState(() => _items = []);
      return;
    }
    _debounce = Timer(const Duration(milliseconds: 300), () async {
      try {
        final r = await Api.instance.get('places', {'q': q.trim()});
        if (!mounted || !_focus.hasFocus) return;
        setState(() => _items = List<Map<String, dynamic>>.from((r['places'] as List).map((e) => Map<String, dynamic>.from(e as Map))));
      } catch (_) {}
    });
  }

  String _label(Map<String, dynamic> p) => '${p['name'] ?? p['label'] ?? ''}';

  @override
  void dispose() {
    _debounce?.cancel();
    _focus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        TextField(
          controller: widget.controller,
          focusNode: _focus,
          onChanged: _changed,
          textCapitalization: TextCapitalization.words,
          decoration: InputDecoration(labelText: widget.label, prefixIcon: Icon(widget.icon), errorText: widget.error),
        ),
        if (_items.isNotEmpty)
          Card(
            margin: const EdgeInsets.only(top: 4),
            child: Column(
              children: _items.take(6).map((p) {
                final sub = [p['district'], p['pin']].where((x) => x != null && '$x'.isNotEmpty).join(' · ');
                return ListTile(
                  dense: true,
                  leading: const Icon(Icons.location_on, color: Brand.gold),
                  title: Text(_label(p)),
                  subtitle: sub.isEmpty ? null : Text(sub),
                  onTap: () {
                    widget.controller.text = _label(p);
                    setState(() => _items = []);
                    FocusScope.of(context).unfocus();
                    widget.onPicked?.call(p);
                  },
                );
              }).toList(),
            ),
          ),
      ]);
}

/// Bottom sheet: pick a reason from categories (English / Tamil as per the app language) + "Other — tell us".
/// Returns {'reason_key': ..., 'reason': ...} or null when closed.
Future<Map<String, String>?> pickReason(BuildContext context,
    {required List reasons, required String title, String intro = '', required String confirm, bool danger = true, Widget? extra}) {
  String? key;
  final more = TextEditingController();
  String? err;
  return showModalBottomSheet<Map<String, String>>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (ctx) => StatefulBuilder(builder: (ctx, set) {
      final list = reasons.map((e) => Map<String, dynamic>.from(e as Map)).toList();
      if (list.isEmpty) list.add({'key': 'other', 'en': 'Other — please tell us', 'ta': 'வேற காரணம் — சொல்லுங்க'});   // config not loaded yet
      return Padding(
        padding: EdgeInsets.fromLTRB(20, 0, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
        child: SingleChildScrollView(
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text(title, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
            if (intro.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text(intro, style: const TextStyle(color: Brand.muted))),
            ?extra,
            const SizedBox(height: 8),
            Text(context.tr('Why?', 'ஏன்?'), style: const TextStyle(fontWeight: FontWeight.w700)),
            RadioGroup<String>(
              groupValue: key,
              onChanged: (v) => set(() { key = v; err = null; }),
              child: Column(children: [
                for (final r in list)
                  RadioListTile<String>(
                    value: '${r['key']}',
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    activeColor: Brand.gold,
                    title: Text(context.tr('${r['en']}', '${r['ta']}')),
                  ),
              ]),
            ),
            AnimatedSize(
              duration: const Duration(milliseconds: 200),
              child: key == null
                  ? const SizedBox.shrink()
                  : TextField(
                      controller: more,
                      maxLength: 180,
                      autofocus: key == 'other',
                      decoration: InputDecoration(
                          labelText: key == 'other' ? context.tr('Please tell us the reason', 'காரணத்தை சொல்லுங்க') : context.tr('More details (optional)', 'கூடுதல் விவரம் (விருப்பம்)')),
                    ),
            ),
            if (err != null) Text(err!, style: const TextStyle(color: Brand.red)),
            const SizedBox(height: 8),
            FilledButton(
              style: danger ? FilledButton.styleFrom(backgroundColor: Brand.red, foregroundColor: Colors.white) : null,
              onPressed: () {
                if (key == null) return set(() => err = context.tr('Please choose a reason.', 'ஒரு காரணத்தை தேர்ந்தெடுங்க.'));
                if (key == 'other' && more.text.trim().length < 4) return set(() => err = context.tr('Please write the reason in a few words.', 'காரணத்தை கொஞ்சம் எழுதுங்க.'));
                Navigator.pop(ctx, {'reason_key': key!, 'reason': more.text.trim()});
              },
              child: Text(confirm),
            ),
            TextButton(onPressed: () => Navigator.pop(ctx), child: Text(context.tr('Go back', 'திரும்பு'))),
          ]),
        ),
      );
    }),
  );
}
