// ignore_for_file: deprecated_member_use
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/i18n.dart';
import '../../ui/theme.dart';
import '../../ui/widgets.dart';

/// Pilot shares an open ride: a poster picture + booking link for WhatsApp status, Instagram, Facebook…
Future<void> shareRide(BuildContext context, Map ride) {
  final sh = Map<String, dynamic>.from(ride['share'] as Map);
  final key = GlobalKey();
  final text = context.tr('${sh['text']}', '${sh['text_ta']}');
  Future<void> sharePicture() async {
    try {
      final box = key.currentContext!.findRenderObject() as RenderRepaintBoundary;
      final img = await box.toImage(pixelRatio: 3);
      final data = await img.toByteData(format: ui.ImageByteFormat.png);
      await SharePlus.instance.share(ShareParams(
          text: text, files: [XFile.fromData(data!.buffer.asUint8List(), mimeType: 'image/png', name: 'unigo-ride.png')], fileNameOverrides: ['unigo-ride.png']));
    } catch (_) {
      await SharePlus.instance.share(ShareParams(text: text));
    }
  }

  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (ctx) => SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text(context.tr('Share your ride', 'உங்க ரைடை பகிருங்க'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          Text(context.tr('Passengers open the link and book a seat on UniGo.', 'பயணிகள் லிங்கை திறந்து UniGo-வில் சீட் புக் பண்ணலாம்.'), style: const TextStyle(color: Brand.muted)),
          const SizedBox(height: 12),
          RepaintBoundary(key: key, child: _Poster(ride: ride, share: sh)),
          const SizedBox(height: 14),
          FilledButton.icon(
              onPressed: sharePicture,
              icon: const Icon(Icons.ios_share),
              label: Text(context.tr('Share picture + link (Status, Instagram, Facebook…)', 'படம் + லிங்க் பகிர் (ஸ்டேட்டஸ், இன்ஸ்டா, ஃபேஸ்புக்…)'))),
          const SizedBox(height: 8),
          Row(children: [
            Expanded(
                child: OutlinedButton.icon(
                    onPressed: () => openUrl('https://wa.me/?text=${Uri.encodeComponent(text)}'), icon: const Icon(Icons.chat), label: const Text('WhatsApp'))),
            const SizedBox(width: 8),
            Expanded(
                child: OutlinedButton.icon(
                    onPressed: () => openUrl('https://www.facebook.com/sharer/sharer.php?u=${Uri.encodeComponent('${sh['url']}')}'),
                    icon: const Icon(Icons.facebook),
                    label: const Text('Facebook'))),
          ]),
          TextButton.icon(
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: text));
                if (ctx.mounted) toast(ctx, context.tr('Copied — paste it anywhere', 'காப்பி ஆச்சு — எங்கும் பேஸ்ட் பண்ணுங்க'));
              },
              icon: const Icon(Icons.copy),
              label: Text(context.tr('Copy text + link', 'டெக்ஸ்ட் + லிங்க் காப்பி'))),
        ]),
      ),
    ),
  );
}

class _Poster extends StatelessWidget {
  const _Poster({required this.ride, required this.share});
  final Map ride;
  final Map share;
  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(20),
          gradient: const LinearGradient(colors: [Brand.navy2, Brand.navy], begin: Alignment.topLeft, end: Alignment.bottomRight),
        ),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            const Text('Uni', style: TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w900)),
            const Text('Go', style: TextStyle(color: Brand.gold2, fontSize: 22, fontWeight: FontWeight.w900)),
            const Spacer(),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
              decoration: BoxDecoration(color: Brand.gold, borderRadius: BorderRadius.circular(20)),
              child: Text(context.tr('SHARE TAXI', 'ஷேர் டாக்ஸி'), style: const TextStyle(color: Brand.navy2, fontWeight: FontWeight.w800, fontSize: 12)),
            ),
          ]),
          const SizedBox(height: 16),
          Text('${ride['from']}', style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800)),
          const Icon(Icons.arrow_downward_rounded, color: Brand.gold2),
          Text('${ride['to']}', style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800)),
          const SizedBox(height: 12),
          Text('📅 ${share['when']}', style: const TextStyle(color: Colors.white70, fontSize: 15)),
          const SizedBox(height: 4),
          Text('💺 ${ride['seats_left']} ${context.tr('seat(s) left', 'சீட் மீதம்')}', style: const TextStyle(color: Colors.white70, fontSize: 15)),
          const SizedBox(height: 14),
          Text('${rupees(share['price'])} / ${context.tr('seat', 'சீட்')}', style: const TextStyle(color: Brand.gold2, fontSize: 30, fontWeight: FontWeight.w900)),
          const SizedBox(height: 10),
          Text(context.tr('Book your seat on the UniGo app or website', 'UniGo ஆப் அல்லது வெப்சைட்டில் சீட் புக் பண்ணுங்க'), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600)),
          Text('${share['url']}'.replaceFirst(RegExp(r'^https?://'), ''), style: const TextStyle(color: Colors.white60, fontSize: 12)),
        ]),
      );
}
