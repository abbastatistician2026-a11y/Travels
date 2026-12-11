// ignore_for_file: deprecated_member_use
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/api.dart';
import '../core/i18n.dart';
import 'theme.dart';

void toast(BuildContext context, String msg, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(msg), backgroundColor: error ? Brand.red : Brand.navy, behavior: SnackBarBehavior.floating));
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
          Expanded(child: Text(text, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Brand.navy))),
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
      'requested': 'கோரிக்கை அனுப்பப்பட்டது',
      'confirmed': 'UniGo உறுதி செய்தது',
      'matched': 'பைலட் ரெடி – பணம் செலுத்துங்க',
      'payment_review': 'பணம் சரிபார்க்கப்படுகிறது',
      'paid': 'பயணம் உறுதி',
      'completed': 'முடிந்தது',
      'cancelled': 'ரத்து செய்யப்பட்டது',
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
