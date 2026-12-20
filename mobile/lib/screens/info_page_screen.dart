// ignore_for_file: deprecated_member_use
import 'package:flutter/material.dart';

import '../core/api.dart';
import '../core/config.dart';
import '../core/i18n.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';

/// Terms, Privacy, Help and Cancellation policy — shown inside the app, with separate content for passengers and Pilots.
/// page: 'terms' | 'privacy' | 'help' | 'cancel'
void openInfoPage(BuildContext context, String page) =>
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => InfoPageScreen(page: page)));

class InfoPageScreen extends StatefulWidget {
  const InfoPageScreen({super.key, required this.page});
  final String page;
  @override
  State<InfoPageScreen> createState() => _InfoPageScreenState();
}

class _InfoPageScreenState extends State<InfoPageScreen> {
  static final Map<String, Map> _cache = {};
  Map? _p;
  String? _err;

  String get _key => '${SessionScope.read(context).role.api}/${widget.page}';

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_p == null && _err == null) _load();
  }

  Future<void> _load() async {
    final key = _key;
    if (_cache[key] != null) return setState(() => _p = _cache[key]);
    setState(() => _err = null);
    try {
      final r = await Api.instance.get('page', {'role': SessionScope.read(context).role.api, 'page': widget.page});
      _cache[key] = Map.from(r['page'] as Map);
      if (mounted) setState(() => _p = _cache[key]);
    } catch (e) {
      if (mounted) setState(() => _err = '$e');
    }
  }

  String _t(dynamic pair) => pair is List && pair.length > 1 ? context.tr('${pair[0]}', '${pair[1]}') : '';

  @override
  Widget build(BuildContext context) {
    final p = _p;
    return Scaffold(
      appBar: AppBar(title: Text(p == null ? '' : _t(p['title']))),
      body: _err != null
          ? ErrorView(context.tr('Could not open this page. Check your internet.', 'இந்த பக்கத்தை திறக்க முடியவில்லை. இணையத்தை சரிபாருங்க.'), onRetry: _load)
          : p == null
              ? const Center(child: CircularProgressIndicator())
              : ListView(padding: const EdgeInsets.fromLTRB(18, 12, 18, 32), children: [
                  if (_t(p['intro']).isNotEmpty) Text(_t(p['intro']), style: const TextStyle(color: Brand.muted, fontSize: 15)),
                  for (final s in List<Map>.from(p['sections'] ?? const [])) ...[
                    const SizedBox(height: 18),
                    Text(_t(s['h']), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 6),
                    for (final it in List.from(s['items'] ?? const []))
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          const Padding(padding: EdgeInsets.only(top: 7, right: 10), child: Icon(Icons.circle, size: 6, color: Brand.gold)),
                          Expanded(child: SelectableText(_t(it), style: const TextStyle(height: 1.4))),
                        ]),
                      ),
                  ],
                  const SizedBox(height: 20),
                  Text('${context.tr('Last updated', 'கடைசியாக புதுப்பித்தது')}: ${p['updated'] ?? ''}', style: const TextStyle(color: Brand.muted, fontSize: 12)),
                ]),
    );
  }
}
