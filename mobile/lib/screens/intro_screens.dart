// ignore_for_file: deprecated_member_use
import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../core/config.dart';
import '../core/session.dart';
import '../ui/theme.dart';

/// Loading screen that shows what the app does: logo, a car driving along a road and rotating feature lines.
class ShowcaseSplash extends StatefulWidget {
  const ShowcaseSplash({super.key});
  @override
  State<ShowcaseSplash> createState() => _ShowcaseSplashState();
}

class _ShowcaseSplashState extends State<ShowcaseSplash> with TickerProviderStateMixin {
  late final AnimationController _intro = AnimationController(vsync: this, duration: const Duration(milliseconds: 900))..forward();
  late final AnimationController _road = AnimationController(vsync: this, duration: const Duration(milliseconds: 2400))..repeat();
  late final AnimationController _caption = AnimationController(vsync: this, duration: const Duration(milliseconds: 2600))..repeat();

  @override
  void dispose() {
    _intro.dispose();
    _road.dispose();
    _caption.dispose();
    super.dispose();
  }

  List<(String, String, String)> _features(bool pilot) => pilot
      ? const [
          ('🚕', 'Fill your empty seats', 'காலி சீட்களை நிரப்புங்க'),
          ('📋', 'Accept ride requests in one tap', 'ஒரே டேப்பில் ட்ரிப் கோரிக்கையை ஓகே பண்ணுங்க'),
          ('💰', 'Set your price, know your profit', 'உங்க விலை, உங்க லாபம்'),
          ('🛡️', 'Verified passengers, safe trips', 'சரிபார்த்த பயணிகள், பாதுகாப்பான பயணம்'),
        ]
      : const [
          ('🤝', 'Share a taxi, pay less', 'டாக்ஸியை பகிருங்க, குறைவா கட்டுங்க'),
          ('💬', 'Name your price, Pilots reply', 'உங்க விலையை சொல்லுங்க, பைலட்ஸ் பதில் சொல்வாங்க'),
          ('✈️', 'Airport drops & full cabs', 'ஏர்போர்ட் & முழு கார்'),
          ('📍', 'Live tracking & e-ticket', 'லைவ் டிராக்கிங் & இ-டிக்கெட்'),
        ];

  @override
  Widget build(BuildContext context) {
    final s = SessionScope.of(context);
    final pilot = s.role == AppRole.pilot;
    final feats = _features(pilot);
    final w = MediaQuery.of(context).size.width;
    return Scaffold(
      backgroundColor: Brand.navy,
      body: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Brand.navy, Brand.navy2]),
        ),
        child: SafeArea(
          child: Column(children: [
            const Spacer(flex: 3),
            // Logo pops in
            ScaleTransition(
              scale: CurvedAnimation(parent: _intro, curve: Curves.elasticOut),
              child: Image.asset('assets/unigo-logo.png', width: math.min(230, w * .6)),
            ),
            if (pilot)
              FadeTransition(
                opacity: _intro,
                child: Container(
                  margin: const EdgeInsets.only(top: 10),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
                  decoration: BoxDecoration(color: Brand.gold, borderRadius: BorderRadius.circular(20)),
                  child: const Text('PILOT', style: TextStyle(color: Brand.navy, fontWeight: FontWeight.w900, letterSpacing: 3)),
                ),
              ),
            const Spacer(flex: 2),
            // Rotating feature line
            SizedBox(
              height: 64,
              child: AnimatedBuilder(
                animation: _caption,
                builder: (context, _) {
                  final total = _caption.lastElapsedDuration?.inMilliseconds ?? 0;
                  final i = (total ~/ 2600) % feats.length;
                  final t = _caption.value;   // fade in, hold, fade out
                  final o = t < .15 ? t / .15 : (t > .85 ? (1 - t) / .15 : 1.0);
                  final f = feats[i];
                  return Opacity(
                    opacity: o.clamp(0, 1),
                    child: Transform.translate(
                      offset: Offset(0, (1 - o) * 10),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 24),
                        child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                          Text(f.$1, style: const TextStyle(fontSize: 26)),
                          const SizedBox(width: 10),
                          Flexible(
                            child: Text(s.tamil ? f.$3 : f.$2,
                                textAlign: TextAlign.center,
                                style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w700)),
                          ),
                        ]),
                      ),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(height: 18),
            // Road with a moving car
            SizedBox(height: 70, width: double.infinity, child: AnimatedBuilder(animation: _road, builder: (_, _) => CustomPaint(painter: _RoadPainter(_road.value)))),
            const Spacer(flex: 2),
            Text(s.tamil ? 'தமிழ்நாடு, புதுச்சேரி & அருகிலுள்ள மாநிலங்கள்' : 'All over Tamil Nadu, Pondy & neighbouring states',
                textAlign: TextAlign.center, style: const TextStyle(color: Colors.white60, fontSize: 12.5)),
            const SizedBox(height: 18),
          ]),
        ),
      ),
    );
  }
}

class _RoadPainter extends CustomPainter {
  _RoadPainter(this.t);
  final double t;
  @override
  void paint(Canvas c, Size size) {
    final y = size.height - 18;
    c.drawRRect(RRect.fromLTRBR(0, y - 8, size.width, y + 12, const Radius.circular(4)), Paint()..color = const Color(0xFF243150));
    // Dashes moving left: the car looks like it is driving.
    final dash = Paint()..color = Brand.gold.withOpacity(.8)..strokeWidth = 3;
    const gap = 34.0;
    for (var x = -gap + (1 - t) * gap * 3 % gap; x < size.width; x += gap) {
      c.drawLine(Offset(x, y + 2), Offset(x + 16, y + 2), dash);
    }
    // Car moving across the screen with a little bounce.
    final cx = -50 + (size.width + 100) * t;
    final bounce = math.sin(t * math.pi * 16).abs() * 2;
    final tp = TextPainter(text: const TextSpan(text: '🚕', style: TextStyle(fontSize: 38)), textDirection: TextDirection.ltr)..layout();
    c.save();
    c.translate(cx + tp.width, 0);
    c.scale(-1, 1);   // the emoji faces left: flip it to drive right
    tp.paint(c, Offset(0, y - tp.height + 6 - bounce));
    c.restore();
  }

  @override
  bool shouldRepaint(_RoadPainter old) => old.t != t;
}

/// First run: English or Tamil, before the login screen. Can be changed later in Account.
class LanguageScreen extends StatelessWidget {
  const LanguageScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = SessionScope.read(context);
    Widget choice(String big, String small, bool tamil, String key) => Padding(
          padding: const EdgeInsets.only(bottom: 14),
          child: Material(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            child: InkWell(
              key: Key(key),
              borderRadius: BorderRadius.circular(18),
              onTap: () => s.setTamil(tamil),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
                child: Row(children: [
                  CircleAvatar(radius: 22, backgroundColor: Brand.gold, child: Text(tamil ? 'த' : 'A', style: const TextStyle(color: Brand.navy, fontWeight: FontWeight.w900, fontSize: 20))),
                  const SizedBox(width: 16),
                  Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(big, style: const TextStyle(color: Brand.navy, fontSize: 18, fontWeight: FontWeight.w800)),
                    Text(small, style: const TextStyle(color: Brand.muted)),
                  ])),
                  const Icon(Icons.arrow_forward_ios, size: 18, color: Brand.navy),
                ]),
              ),
            ),
          ),
        );
    return Scaffold(
      backgroundColor: Brand.navy,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Center(child: Image.asset('assets/unigo-logo.png', width: 170)),
                const SizedBox(height: 30),
                const Text('Choose your language', textAlign: TextAlign.center, style: TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w800)),
                const Text('உங்க மொழியை தேர்ந்தெடுங்க', textAlign: TextAlign.center, style: TextStyle(color: Brand.gold2, fontSize: 17, fontWeight: FontWeight.w600)),
                const SizedBox(height: 26),
                choice('Continue in English', 'English', false, 'lang_en'),
                choice('தமிழில் தொடருங்க', 'Tamil', true, 'lang_ta'),
                const SizedBox(height: 8),
                const Text('You can change this later in Account · பின்னர் கணக்கில் மாற்றலாம்',
                    textAlign: TextAlign.center, style: TextStyle(color: Colors.white60, fontSize: 12.5)),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}
