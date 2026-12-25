<?php
/* In-app pages (Terms, Privacy, Help, Cancellation policy) — separate content for the passenger app and the Pilot app,
   English + Tamil. Served by api/app.php?a=page&role=customer|pilot&page=terms|privacy|help|cancel and shown natively in the apps. */

const APP_PAGES = ['terms', 'privacy', 'help', 'cancel'];

/** One page: ['title' => [en, ta], 'intro' => [en, ta], 'sections' => [['h' => [en, ta], 'items' => [[en, ta], ...]], ...]] */
function app_page(string $role, string $page): ?array {
    if (!in_array($page, APP_PAGES, true)) return null;
    $pages = $role === 'pilot' ? app_pages_pilot() : app_pages_passenger();
    $p = $pages[$page];
    $p['sections'][] = app_page_contact();
    $p['updated'] = '20 Dec 2026';
    return $p;
}

function app_page_contact(): array {
    $phone = support_phone(); $mail = (string) cfg('mail.from_email');
    return ['h' => ['Contact UniGo', 'UniGo-வை தொடர்பு கொள்ள'], 'items' => array_values(array_filter([
        $phone ? ["Call / WhatsApp: $phone", "அழைக்க / வாட்ஸ்அப்: $phone"] : null,
        $mail ? ["Email: $mail", "மின்னஞ்சல்: $mail"] : null,
        ['Emergency during a trip: use the 🆘 SOS button or call 112.', 'பயணத்தின் போது அவசரம்: 🆘 SOS பொத்தானை அழுத்துங்க அல்லது 112-க்கு அழைங்க.'],
        ['UniGo is run by Unicorn Travel & Tourism, Office No. 3, Chidambaram Main Road, Lalpet – 608303, Cuddalore District, Tamil Nadu, India.', 'UniGo-வை நடத்துவது Unicorn Travel & Tourism, அலுவலகம் எண் 3, சிதம்பரம் மெயின் ரோடு, லால்பேட்டை – 608303, கடலூர் மாவட்டம், தமிழ்நாடு, இந்தியா.'],
    ]))];
}

function app_pages_passenger(): array {
    $policy = cancel_policy_lines();
    return [
    'terms' => ['title' => ['Terms & passenger rules', 'விதிமுறைகள் & பயணி விதிகள்'],
        'intro' => ['By booking on UniGo (app, website, phone or WhatsApp) you agree to these terms.', 'UniGo-வில் (ஆப், வெப்சைட், போன், வாட்ஸ்அப்) புக் செய்தால் இந்த விதிமுறைகளை ஏற்கிறீர்கள்.'],
        'sections' => [
        ['h' => ['1. About UniGo', '1. UniGo பற்றி'], 'items' => [
            ['UniGo connects passengers with verified drivers (“Pilots”) who drive their own cars.', 'சரிபார்க்கப்பட்ட டிரைவர்களை (“பைலட்”) பயணிகளுடன் UniGo இணைக்கிறது. அவர்கள் சொந்த காரை ஓட்டுகிறார்கள்.'],
            ['We check every Pilot\'s licence, car papers and identity before they can take trips.', 'ஒவ்வொரு பைலட்டின் லைசென்ஸ், கார் ஆவணங்கள், அடையாளம் சரிபார்த்த பிறகே ட்ரிப் கிடைக்கும்.']]],
        ['h' => ['2. Booking', '2. புக்கிங்'], 'items' => [
            ['A booking is a request until a Pilot accepts it. You get an alert and the Pilot\'s details as soon as that happens.', 'பைலட் ஏற்கும் வரை புக்கிங் ஒரு கோரிக்கை தான். ஏற்றவுடன் உங்களுக்கு அறிவிப்பும் பைலட் விவரமும் வரும்.'],
            ['Bookings are only for a future date and time — at least 1 hour from now.', 'எதிர்கால தேதி, நேரத்துக்கு மட்டுமே புக் செய்யலாம் — இப்போதிலிருந்து குறைந்தது 1 மணி நேரம் கழித்து.'],
            ['Give a correct name, mobile number and pickup point. A trip missed because of wrong details or an unreachable phone is not refunded.', 'சரியான பெயர், மொபைல் எண், பிக்கப் இடம் கொடுங்க. தவறான விவரம் அல்லது போன் எடுக்காததால் தவறிய ட்ரிப்புக்கு பணம் திரும்ப கிடையாது.'],
            ['Share trips carry other passengers going the same way. Full cab trips are only for your group (Sedan up to 4, SUV up to 7).', 'ஷேர் ட்ரிப்பில் அதே வழியில் போகும் மற்ற பயணிகளும் இருப்பாங்க. ஃபுல் கேப் உங்க குழுவுக்கு மட்டும் (செடான் 4, SUV 7 வரை).'],
            ['Your e-ticket is your proof of booking. Show it to the Pilot if asked.', 'இ-டிக்கெட் தான் உங்க புக்கிங் சான்று. பைலட் கேட்டால் காட்டுங்க.']]],
        ['h' => ['3. Fares & payment', '3. கட்டணம் & பணம்'], 'items' => [
            ['The fare is shown before you confirm. A price you offer, or extra money you add, becomes the fare once a Pilot accepts.', 'உறுதி செய்யும் முன் கட்டணம் காட்டப்படும். நீங்க சொல்லும் விலை அல்லது சேர்க்கும் பணம், பைலட் ஏற்றவுடன் கட்டணமாகும்.'],
            ['Toll, parking and state-entry charges on full-cab and package trips are paid by the passenger, as actuals, unless the fare says otherwise.', 'ஃபுல் கேப், பேக்கேஜ் ட்ரிப்பில் டோல், பார்க்கிங், மாநில நுழைவு கட்டணம் பயணி கட்டணும் (கட்டணத்தில் சேர்க்கப்படாவிட்டால்).'],
            ['Cash trips: pay exactly the fare shown to the Pilot. Never pay more — report any extra demand to us.', 'கேஷ் ட்ரிப்: காட்டிய கட்டணத்தை மட்டும் பைலட்டிடம் கொடுங்க. அதிகம் கேட்டால் எங்களிடம் சொல்லுங்க.'],
            ['UniGo never asks for your card PIN, UPI PIN or OTP.', 'UniGo ஒருபோதும் உங்க கார்டு PIN, UPI PIN, OTP கேட்காது.']]],
        ['h' => ['4. Pickup & waiting', '4. பிக்கப் & காத்திருப்பு'], 'items' => [
            ['Share-taxi times can shift a little because of other passengers and traffic — mostly earlier. Be ready before your pickup time.', 'மற்ற பயணிகள், டிராஃபிக் காரணமாக ஷேர் டாக்ஸி நேரம் சிறிது மாறலாம் — பெரும்பாலும் முன்னதாக. நேரத்துக்கு முன்பே தயாராக இருங்க.'],
            ['The Pilot waits at most 10 minutes at the pickup point. After that it is a no-show (no refund).', 'பிக்கப் இடத்தில் பைலட் அதிகபட்சம் 10 நிமிஷம் காத்திருப்பார். அதன் பிறகு வரவில்லை என கருதப்படும் (பணம் திரும்ப இல்லை).'],
            ['Airport drops: reach at least 2 hours before departure (3 hours for international).', 'விமான நிலைய டிராப்: புறப்படும் நேரத்துக்கு குறைந்தது 2 மணி நேரம் முன்னதாக (வெளிநாடு 3 மணி நேரம்) சேருங்க.']]],
        ['h' => ['5. Passenger rules', '5. பயணி விதிகள்'], 'items' => [
            ['No alcohol, drugs or smoking. No abuse or unsafe behaviour. The Pilot may stop the trip — no refund.', 'மது, போதைப்பொருள், புகை கூடாது. தவறான நடத்தை கூடாது. பைலட் ட்ரிப்பை நிறுத்தலாம் — பணம் திரும்ப இல்லை.'],
            ['Wear seat belts. Children travel with an adult. Pets only if the Pilot agrees.', 'சீட் பெல்ட் போடுங்க. குழந்தைகள் பெரியவருடன் மட்டும். செல்லப் பிராணி பைலட் சம்மதித்தால் மட்டும்.'],
            ['Damage to the car caused by a passenger must be paid by that passenger.', 'பயணியால் காருக்கு சேதம் ஏற்பட்டால் அந்த பயணி கட்டணும்.'],
            ['Luggage on share trips: one suitcase and one small bag per seat. Valuables stay with you.', 'ஷேர் ட்ரிப் லக்கேஜ்: ஒரு சீட்டுக்கு ஒரு சூட்கேஸ், ஒரு சின்ன பை. விலை உயர்ந்தவை உங்களிடமே வையுங்க.']]],
        ['h' => ['6. Delays & liability', '6. தாமதம் & பொறுப்பு'], 'items' => [
            ['We are not responsible for delays from traffic, weather, road closures, breakdowns or events outside our control. We will try to arrange another car.', 'டிராஃபிக், வானிலை, சாலை மூடல், பழுது போன்ற எங்கள் கட்டுப்பாட்டுக்கு அப்பாற்பட்ட தாமதங்களுக்கு நாங்கள் பொறுப்பல்ல. வேறு கார் ஏற்பாடு செய்ய முயல்வோம்.'],
            ['Our liability for a booking is limited to the fare paid for it.', 'ஒரு புக்கிங்குக்கான எங்கள் பொறுப்பு அதற்கு கட்டிய தொகை வரை மட்டுமே.'],
            ['Coupons are single-use unless stated and cannot be exchanged for cash. Misuse can cancel offers or bookings.', 'கூப்பன் ஒருமுறை மட்டும் (வேறு சொல்லாவிட்டால்), பணமாக மாற்ற முடியாது. தவறாக பயன்படுத்தினால் சலுகை/புக்கிங் ரத்தாகும்.'],
            ['Complaints: tell us within 7 days. Disputes are subject to the courts of Tamil Nadu, India.', 'புகார்: 7 நாட்களுக்குள் சொல்லுங்க. தகராறுகள் தமிழ்நாடு நீதிமன்றங்களின் அதிகாரத்துக்கு உட்பட்டவை.']]],
    ]],

    'privacy' => ['title' => ['Privacy policy (passengers)', 'தனியுரிமைக் கொள்கை (பயணிகள்)'],
        'intro' => ['How the UniGo app uses and protects your data.', 'UniGo ஆப் உங்க தகவலை எப்படி பயன்படுத்தி பாதுகாக்கிறது.'],
        'sections' => [
        ['h' => ['What we collect', 'நாங்கள் சேகரிப்பது'], 'items' => [
            ['Your name, mobile number, email, pickup and drop points, trip and flight details, payment reference and feedback.', 'உங்க பெயர், மொபைல் எண், மின்னஞ்சல், பிக்கப்/டிராப் இடம், ட்ரிப் & விமான விவரம், பேமெண்ட் குறிப்பு, கருத்து.'],
            ['Location: only when you choose to pick your pickup point on the map. We do not track passengers in the background.', 'இருப்பிடம்: மேப்பில் பிக்கப் இடத்தை தேர்வு செய்யும் போது மட்டும். பின்னணியில் பயணிகளை கண்காணிப்பதில்லை.']]],
        ['h' => ['How we use it', 'எப்படி பயன்படுத்துகிறோம்'], 'items' => [
            ['To run your trip, send booking alerts (app, WhatsApp, email), handle payments and refunds, and keep you safe.', 'உங்க ட்ரிப்பை நடத்த, புக்கிங் அறிவிப்பு அனுப்ப (ஆப், வாட்ஸ்அப், மின்னஞ்சல்), பணம்/ரீஃபண்ட், உங்க பாதுகாப்புக்கு.'],
            ['Offers are sent only if you said yes to offers. You can turn them off any time.', 'சலுகைகள் நீங்க சம்மதித்தால் மட்டுமே அனுப்பப்படும். எப்போ வேணும்னாலும் நிறுத்தலாம்.']]],
        ['h' => ['Who sees it', 'யார் பார்க்கலாம்'], 'items' => [
            ['Only the Pilot of your trip gets your name, number and pickup point. We never sell your data.', 'உங்க ட்ரிப் பைலட்டுக்கு மட்டுமே உங்க பெயர், எண், பிக்கப் இடம் கிடைக்கும். உங்க தகவலை விற்பதில்லை.'],
            ['Payments go through your UPI app / payment gateway — we never see your card number or UPI PIN.', 'பணம் உங்க UPI ஆப் / பேமெண்ட் கேட்வே மூலம் — உங்க கார்டு எண், UPI PIN எங்களுக்கு தெரியாது.']]],
        ['h' => ['Security & your choices', 'பாதுகாப்பு & உங்க விருப்பம்'], 'items' => [
            ['Data is kept on our secured server (HTTPS). Your login stays encrypted on your phone.', 'தகவல் பாதுகாப்பான சர்வரில் (HTTPS). உங்க லாகின் போனில் என்கிரிப்ட் செய்யப்பட்டுள்ளது.'],
            ['Delete your account: Account → Delete my account. Records needed for tax/accounts are kept as the law requires.', 'கணக்கை நீக்க: கணக்கு → என் கணக்கை நீக்கு. வரி/கணக்குக்கு தேவையான பதிவுகள் சட்டப்படி வைக்கப்படும்.'],
            ['Delete your account without the app: ' . url('delete-account.php'), 'ஆப் இல்லாமல் கணக்கை நீக்க: ' . url('delete-account.php')]]],
    ]],

    'help' => ['title' => ['Help', 'உதவி'],
        'intro' => ['Everything you need to book and travel with UniGo.', 'UniGo-வில் புக் செய்து பயணிக்க தேவையானவை.'],
        'sections' => [
        ['h' => ['🚕 Book a ride', '🚕 ட்ரிப் புக் செய்ய'], 'items' => [
            ['Tap Book, choose Share, Full cab or Package, type your From and To, then pick a date and time (from now onwards).', 'புக் அழுத்தி, ஷேர் / ஃபுல் கேப் / பேக்கேஜ் தேர்வு செய்து, எங்கிருந்து–எங்கு டைப் செய்து, தேதி & நேரம் (இப்போதிலிருந்து) தேர்வு செய்யுங்க.'],
            ['Your request goes to all Pilots at once. The first Pilot who accepts gets your trip and you get an alert.', 'உங்க கோரிக்கை எல்லா பைலட்டுக்கும் போகும். முதலில் ஏற்பவருக்கு ட்ரிப் கிடைக்கும்; உங்களுக்கு அறிவிப்பு வரும்.'],
            ['Want a better price? Name your own price. Pilots may accept it or send theirs — you can accept or offer more.', 'நல்ல விலை வேணுமா? உங்க விலையை சொல்லுங்க. பைலட் ஏற்கலாம் அல்லது அவர் விலை அனுப்பலாம் — நீங்க ஏற்கலாம் அல்லது கூட்டலாம்.']]],
        ['h' => ['🔔 Alerts you will get', '🔔 உங்களுக்கு வரும் அறிவிப்புகள்'], 'items' => [
            ['A Pilot accepted / sent a price, trip confirmed, the Pilot started live tracking, 1 day and 1 hour before the trip, trip cancelled, refund updates, offers.', 'பைலட் ஏற்றார் / விலை அனுப்பினார், ட்ரிப் உறுதி, பைலட் லைவ் டிராக்கிங் தொடங்கினார், ட்ரிப்புக்கு 1 நாள் & 1 மணி நேரம் முன், ரத்து, ரீஃபண்ட், சலுகைகள்.'],
            ['Not getting alerts? Allow notifications for UniGo in your phone settings and keep the app updated.', 'அறிவிப்பு வரவில்லையா? போன் செட்டிங்ஸில் UniGo-க்கு நோட்டிஃபிகேஷன் அனுமதியுங்க, ஆப்பை அப்டேட் செய்யுங்க.']]],
        ['h' => ['💵 Payment', '💵 பணம்'], 'items' => [
            ['Cash to Pilot: the trip is confirmed when a Pilot accepts. Pay the Pilot after the ride.', 'பைலட்டிடம் கேஷ்: பைலட் ஏற்றவுடன் ட்ரிப் உறுதி. பயணத்துக்கு பின் பைலட்டிடம் கொடுங்க.'],
            ['Pay online: after a Pilot accepts, tap Pay with UPI, pay, then enter the 12-digit transaction ID (UTR).', 'ஆன்லைன்: பைலட் ஏற்ற பின் UPI-ல் பணம் அனுப்பி, 12 இலக்க பரிவர்த்தனை ID (UTR) போடுங்க.']]],
        ['h' => ['📍 On the day', '📍 பயண நாளில்'], 'items' => [
            ['Open the trip to see the Pilot, car number and live location once the Pilot starts. Share live tracking with family.', 'பைலட் தொடங்கியதும் ட்ரிப்பில் பைலட், கார் எண், நேரடி இருப்பிடம் பார்க்கலாம். குடும்பத்துடன் லைவ் டிராக்கிங் பகிருங்க.'],
            ['After the ride, rate your Pilot — it helps everyone.', 'பயணத்துக்கு பின் பைலட்டை மதிப்பிடுங்க — எல்லாருக்கும் உதவும்.']]],
        ['h' => ['↩️ Change or cancel', '↩️ மாற்ற / ரத்து செய்ய'], 'items' => [
            ['Open the trip → Cancel booking, pick a reason (or choose Other and type it) and confirm.', 'ட்ரிப்பை திறந்து → புக்கிங் ரத்து, காரணத்தை தேர்வு செய்யுங்க (அல்லது “வேற காரணம்” தேர்ந்து எழுதுங்க), உறுதி செய்யுங்க.'],
            ['To change date, time or pickup point, call or WhatsApp us with your booking code.', 'தேதி, நேரம், பிக்கப் இடம் மாற்ற புக்கிங் குறியீட்டுடன் அழைங்க / வாட்ஸ்அப் செய்யுங்க.']]],
    ]],

    'cancel' => ['title' => ['Cancellation & refund policy', 'ரத்து & பணம் திரும்ப கொள்கை'],
        'intro' => ['What you get back if you cancel, and what happens if UniGo or the Pilot cancels.', 'நீங்க ரத்து செய்தால் எவ்வளவு திரும்ப கிடைக்கும், UniGo / பைலட் ரத்து செய்தால் என்ன ஆகும்.'],
        'sections' => [
        ['h' => ['When you cancel', 'நீங்க ரத்து செய்தால்'], 'items' => array_map(fn($l) => [$l[0], $l[1]], $policy)],
        ['h' => ['How to cancel', 'எப்படி ரத்து செய்வது'], 'items' => [
            ['Open the trip → Cancel booking. Choose the reason that fits (or Other and type it) — it helps us improve.', 'ட்ரிப்பை திறந்து → புக்கிங் ரத்து. பொருத்தமான காரணத்தை தேர்வு செய்யுங்க (அல்லது “வேற” எழுதுங்க) — இது எங்களுக்கு உதவும்.'],
            ['Refunds go back to the same payment method within 5–7 working days. Cash trips have nothing to refund.', 'ரீஃபண்ட் அதே பேமெண்ட் முறைக்கு 5–7 வேலை நாட்களில் திரும்பும். கேஷ் ட்ரிப்புக்கு திரும்ப எதுவும் இல்லை.'],
            ['Coupons used on a cancelled booking are given back to you.', 'ரத்தான புக்கிங்கில் பயன்படுத்திய கூப்பன் உங்களுக்கு திரும்ப கிடைக்கும்.']]],
        ['h' => ['If your Pilot cannot come', 'பைலட் வர முடியாவிட்டால்'], 'items' => [
            ['A Pilot cannot cancel an accepted trip alone — they must ask UniGo. If we approve, your trip goes back to all Pilots and you keep your booking.', 'ஏற்ற ட்ரிப்பை பைலட் தானாக ரத்து செய்ய முடியாது — UniGo-விடம் கேட்க வேண்டும். ஒப்புக்கொண்டால் உங்க ட்ரிப் மீண்டும் எல்லா பைலட்டுக்கும் போகும்; புக்கிங் தொடரும்.'],
            ['If no Pilot can take it, or UniGo cancels, you get 100% back. If the Pilot is more than 60 minutes late, you may cancel with a full refund.', 'எந்த பைலட்டும் எடுக்காவிட்டால் அல்லது UniGo ரத்து செய்தால் 100% திரும்ப. பைலட் 60 நிமிஷத்துக்கு மேல் தாமதமானால் முழு ரீஃபண்டுடன் ரத்து செய்யலாம்.']]],
    ]],
    ];
}

function app_pages_pilot(): array {
    return [
    'terms' => ['title' => ['Pilot terms & rules', 'பைலட் விதிமுறைகள்'],
        'intro' => ['These terms apply to every Pilot who takes trips through UniGo Pilot.', 'UniGo Pilot மூலம் ட்ரிப் எடுக்கும் ஒவ்வொரு பைலட்டுக்கும் இந்த விதிமுறைகள் பொருந்தும்.'],
        'sections' => [
        ['h' => ['1. Joining', '1. சேருதல்'], 'items' => [
            ['You drive your own car. You must hold a valid driving licence, RC, insurance and the permits your trips need.', 'நீங்க உங்க சொந்த காரை ஓட்டுறீங்க. செல்லுபடியான லைசென்ஸ், RC, இன்சூரன்ஸ், தேவையான பர்மிட் இருக்க வேண்டும்.'],
            ['UniGo checks your documents before approving your account and may ask for them again. Keep them up to date.', 'கணக்கை அனுமதிக்கும் முன் UniGo உங்க ஆவணங்களை சரிபார்க்கும்; மீண்டும் கேட்கலாம். அவற்றை புதுப்பித்து வையுங்க.']]],
        ['h' => ['2. Accepting trips', '2. ட்ரிப் ஏற்பது'], 'items' => [
            ['Accept a trip only if you can surely do it. Once accepted, you cannot cancel it yourself — you must request UniGo with a valid reason.', 'நிச்சயமாக செய்ய முடிந்தால் மட்டும் ஏற்கவும். ஏற்ற பின் நீங்களே ரத்து செய்ய முடியாது — சரியான காரணத்துடன் UniGo-விடம் கோர வேண்டும்.'],
            ['Rides you publish must be for a future date and time, with the real seats free in your car.', 'நீங்க வெளியிடும் ரைடு எதிர்கால தேதி, நேரத்துக்கு மட்டும்; காரில் உண்மையாக காலியான சீட்டுகளுடன்.'],
            ['Too many cancel requests or no-shows may pause or block your account.', 'அடிக்கடி ரத்து கோரிக்கை அல்லது வராமல் இருந்தால் உங்க கணக்கு நிறுத்தப்படலாம்.']]],
        ['h' => ['3. Fares & payment', '3. கட்டணம் & பணம்'], 'items' => [
            ['Never ask a passenger for more than the fare shown on the booking. Report any dispute to UniGo.', 'புக்கிங்கில் காட்டிய கட்டணத்துக்கு மேல் பயணியிடம் கேட்கக் கூடாது. பிரச்சனை இருந்தால் UniGo-விடம் சொல்லுங்க.'],
            ['Cash trips: collect the shown fare from the passenger. Online trips: UniGo pays your share to the UPI / bank details in your profile.', 'கேஷ் ட்ரிப்: காட்டிய கட்டணத்தை பயணியிடம் வாங்குங்க. ஆன்லைன் ட்ரிப்: உங்க ப்ரொஃபைலில் உள்ள UPI / வங்கி விவரத்துக்கு UniGo உங்க பங்கை அனுப்பும்.'],
            ['Toll, parking and permit charges on full-cab and package trips are paid by the passenger as actuals, unless the fare includes them.', 'ஃபுல் கேப், பேக்கேஜ் ட்ரிப்பில் டோல், பார்க்கிங், பர்மிட் கட்டணம் பயணி கட்டுவார் (கட்டணத்தில் சேர்க்காவிட்டால்).']]],
        ['h' => ['4. On the trip', '4. பயணத்தின் போது'], 'items' => [
            ['Reach the pickup point on time and call the passenger before pickup. Wait up to 10 minutes after reaching.', 'நேரத்துக்கு பிக்கப் இடத்துக்கு சென்று முன்பே பயணியை அழையுங்க. சென்ற பின் 10 நிமிஷம் வரை காத்திருங்க.'],
            ['Go Online and share live location during the trip so passengers and UniGo can follow the car.', 'பயணத்தின் போது ஆன்லைனில் இருந்து லைவ் இருப்பிடம் பகிருங்க — பயணிகளும் UniGo-வும் காரை பார்க்கலாம்.'],
            ['Drive safely and follow traffic rules. No alcohol, no phone while driving. Keep the car clean.', 'பாதுகாப்பாக ஓட்டுங்க, டிராஃபிக் விதிகளை பின்பற்றுங்க. மது கூடாது, ஓட்டும் போது போன் கூடாது. காரை சுத்தமாக வையுங்க.'],
            ['Be polite to every passenger. Abuse, harassment or unsafe driving ends your account.', 'எல்லா பயணிகளிடமும் மரியாதையாக இருங்க. தவறான நடத்தை, துன்புறுத்தல், ஆபத்தான ஓட்டுதல் இருந்தால் கணக்கு நீக்கப்படும்.']]],
        ['h' => ['5. Responsibility', '5. பொறுப்பு'], 'items' => [
            ['You are responsible for your car, its insurance and driving lawfully. Accidents are handled under your insurance and the law.', 'உங்க கார், இன்சூரன்ஸ், சட்டப்படி ஓட்டுவது உங்க பொறுப்பு. விபத்துகள் உங்க இன்சூரன்ஸ் மற்றும் சட்டப்படி கையாளப்படும்.'],
            ['Items left in the car: tell UniGo and help return them to the passenger.', 'காரில் விட்டுச்சென்ற பொருட்கள்: UniGo-விடம் சொல்லி பயணிக்கு திருப்பி கொடுக்க உதவுங்க.'],
            ['Disputes are subject to the courts of Tamil Nadu, India. UniGo may update these terms; the app shows the latest version.', 'தகராறுகள் தமிழ்நாடு நீதிமன்றங்களின் அதிகாரத்துக்கு உட்பட்டவை. UniGo விதிகளை புதுப்பிக்கலாம்; ஆப்பில் சமீபத்தியது காட்டப்படும்.']]],
    ]],

    'privacy' => ['title' => ['Privacy policy (Pilots)', 'தனியுரிமைக் கொள்கை (பைலட்)'],
        'intro' => ['How UniGo Pilot uses and protects your data.', 'UniGo Pilot உங்க தகவலை எப்படி பயன்படுத்தி பாதுகாக்கிறது.'],
        'sections' => [
        ['h' => ['What we collect', 'நாங்கள் சேகரிப்பது'], 'items' => [
            ['Your name, phone, email, photo, licence and vehicle details, car photo, and (if you add them) UPI / bank details for payouts.', 'உங்க பெயர், போன், மின்னஞ்சல், புகைப்படம், லைசென்ஸ் & வாகன விவரம், கார் படம், (சேர்த்தால்) பணம் பெற UPI / வங்கி விவரம்.'],
            ['Live location — only while you are Online. A notification is always shown while it is on.', 'லைவ் இருப்பிடம் — நீங்க ஆன்லைனில் இருக்கும் போது மட்டும். அப்போது எப்போதும் ஒரு அறிவிப்பு தெரியும்.'],
            ['Your trips, earnings, expenses you record and ratings from passengers.', 'உங்க ட்ரிப்புகள், வருமானம், நீங்க பதிவு செய்யும் செலவுகள், பயணிகளின் மதிப்பீடுகள்.']]],
        ['h' => ['Who sees it', 'யார் பார்க்கலாம்'], 'items' => [
            ['Passengers of your trip see your name, photo, car, car number and rating, and your live location during their trip.', 'உங்க ட்ரிப் பயணிகள் உங்க பெயர், படம், கார், கார் எண், மதிப்பீடு, அவர்கள் பயணத்தின் போது உங்க இருப்பிடம் பார்க்கலாம்.'],
            ['Your phone number is shown to passengers only if UniGo allows it; otherwise they call UniGo.', 'UniGo அனுமதித்தால் மட்டுமே உங்க போன் எண் பயணிகளுக்கு தெரியும்; இல்லையென்றால் அவர்கள் UniGo-வை அழைப்பார்கள்.'],
            ['Payout details are stored encrypted and seen only by UniGo admin. We never sell your data.', 'பணம் பெறும் விவரங்கள் என்கிரிப்ட் செய்து சேமிக்கப்படும்; UniGo அட்மின் மட்டும் பார்க்கலாம். உங்க தகவலை விற்பதில்லை.']]],
        ['h' => ['Your choices', 'உங்க விருப்பம்'], 'items' => [
            ['Go Offline any time to stop sharing location.', 'இருப்பிடம் பகிர்வதை நிறுத்த எப்போ வேணும்னாலும் ஆஃப்லைன் ஆகுங்க.'],
            ['Delete your account: Account → Delete my account. Records needed for tax/accounts are kept as the law requires.', 'கணக்கை நீக்க: கணக்கு → என் கணக்கை நீக்கு. வரி/கணக்குக்கு தேவையான பதிவுகள் சட்டப்படி வைக்கப்படும்.'],
            ['Delete your account without the app: ' . url('delete-account.php'), 'ஆப் இல்லாமல் கணக்கை நீக்க: ' . url('delete-account.php')]]],
    ]],

    'help' => ['title' => ['Pilot help', 'பைலட் உதவி'],
        'intro' => ['How to get trips, publish rides and get paid with UniGo Pilot.', 'UniGo Pilot-ல் ட்ரிப் பெற, ரைடு வெளியிட, பணம் பெற.'],
        'sections' => [
        ['h' => ['🚦 Get started', '🚦 தொடங்க'], 'items' => [
            ['Register with your details. UniGo verifies you and you get an alert when your account is approved.', 'விவரங்களுடன் பதிவு செய்யுங்க. UniGo சரிபார்த்து கணக்கு அனுமதிக்கப்பட்டதும் அறிவிப்பு வரும்.'],
            ['Add your UPI or bank details in Account so online-trip payouts reach you.', 'ஆன்லைன் ட்ரிப் பணம் வர, கணக்கில் உங்க UPI அல்லது வங்கி விவரம் சேருங்க.']]],
        ['h' => ['📥 Ride requests', '📥 ட்ரிப் கோரிக்கைகள்'], 'items' => [
            ['New passenger requests appear in Requests and as an alert. Accept the price, or send your own price.', 'புதிய பயணி கோரிக்கைகள் “கோரிக்கைகள்” பகுதியிலும் அறிவிப்பாகவும் வரும். விலையை ஏற்கலாம் அல்லது உங்க விலையை அனுப்பலாம்.'],
            ['If the passenger offers more money or accepts your price, you get an alert straight away.', 'பயணி கூடுதல் பணம் தந்தால் அல்லது உங்க விலையை ஏற்றால் உடனே அறிவிப்பு வரும்.']]],
        ['h' => ['🛣️ Publish a ride', '🛣️ ரைடு வெளியிட'], 'items' => [
            ['Going somewhere with free seats? Publish a ride with From, To, a future date and time, seats and your price per seat.', 'காலி சீட்டுடன் எங்காவது போறீங்களா? எங்கிருந்து, எங்கு, எதிர்கால தேதி & நேரம், சீட், ஒரு சீட் விலையுடன் ரைடு வெளியிடுங்க.'],
            ['Passengers can book seats or join on the way; you approve or adjust the along-the-way price.', 'பயணிகள் சீட் புக் செய்யலாம் அல்லது வழியில் சேரலாம்; வழியில் சேரும் விலையை நீங்க ஏற்கலாம் / மாற்றலாம்.']]],
        ['h' => ['🔔 Alerts you will get', '🔔 உங்களுக்கு வரும் அறிவிப்புகள்'], 'items' => [
            ['New ride request, passenger offered more money, passenger accepted your price, new booking on your ride, 1 day and 1 hour before your trip, passenger cancelled, cancel request approved / not approved, account approved.', 'புது கோரிக்கை, பயணி கூடுதல் பணம், பயணி உங்க விலையை ஏற்றார், உங்க ரைடில் புது புக்கிங், ட்ரிப்புக்கு 1 நாள் & 1 மணி நேரம் முன், பயணி ரத்து, ரத்து கோரிக்கை ஏற்பு / மறுப்பு, கணக்கு அனுமதி.'],
            ['Not getting alerts? Allow notifications for UniGo Pilot in phone settings and keep the app updated.', 'அறிவிப்பு வரவில்லையா? போன் செட்டிங்ஸில் UniGo Pilot-க்கு நோட்டிஃபிகேஷன் அனுமதியுங்க, ஆப்பை அப்டேட் செய்யுங்க.']]],
        ['h' => ['📍 On the trip', '📍 பயணத்தின் போது'], 'items' => [
            ['Tap Go Online before you start — the passenger gets an alert and can follow your car live.', 'கிளம்பும் முன் “ஆன்லைன்” அழுத்துங்க — பயணிக்கு அறிவிப்பு போகும், உங்க காரை நேரலையில் பார்க்கலாம்.'],
            ['Mark the trip completed at the drop. Record fuel and other costs in Expenses to see your real earnings.', 'டிராப்பில் ட்ரிப்பை முடிந்ததாக குறியுங்க. எரிபொருள் போன்ற செலவுகளை “செலவுகள்”-ல் பதிவு செய்து உண்மையான வருமானம் பாருங்க.']]],
        ['h' => ['🙋 Can\'t do a trip?', '🙋 ட்ரிப் செய்ய முடியவில்லையா?'], 'items' => [
            ['Open the trip → Request cancellation, choose the reason and send it. UniGo reviews it and you get an alert with the decision.', 'ட்ரிப்பை திறந்து → ரத்து கோரிக்கை, காரணத்தை தேர்வு செய்து அனுப்புங்க. UniGo பார்த்து முடிவை அறிவிப்பாக அனுப்பும்.']]],
    ]],

    'cancel' => ['title' => ['Pilot cancellation policy', 'பைலட் ரத்து கொள்கை'],
        'intro' => ['Passengers trust that an accepted trip will happen. These rules keep it fair for everyone.', 'ஏற்ற ட்ரிப் நடக்கும் என பயணிகள் நம்புகிறார்கள். இந்த விதிகள் எல்லாருக்கும் நியாயமாக வைக்கின்றன.'],
        'sections' => [
        ['h' => ['If you cannot do an accepted trip', 'ஏற்ற ட்ரிப்பை செய்ய முடியாவிட்டால்'], 'items' => [
            ['You cannot cancel an accepted trip yourself. Send a cancel request to UniGo with a valid reason (breakdown, illness, emergency…), as early as possible.', 'ஏற்ற ட்ரிப்பை நீங்களே ரத்து செய்ய முடியாது. சரியான காரணத்துடன் (பழுது, உடல்நலம், அவசரம்…) முடிந்தவரை முன்பே UniGo-க்கு ரத்து கோரிக்கை அனுப்புங்க.'],
            ['If UniGo approves, the trip goes back to all Pilots and the passenger keeps the booking. If not approved, you must do the trip.', 'UniGo ஒப்புக்கொண்டால் ட்ரிப் மீண்டும் எல்லா பைலட்டுக்கும் போகும்; பயணியின் புக்கிங் தொடரும். ஒப்புக்கொள்ளாவிட்டால் நீங்க ட்ரிப்பை செய்ய வேண்டும்.'],
            ['A published ride that already has bookings can also be cancelled only through a request to UniGo.', 'புக்கிங் உள்ள வெளியிட்ட ரைடையும் UniGo-க்கு கோரிக்கை மூலம் மட்டுமே ரத்து செய்ய முடியும்.']]],
        ['h' => ['Effect on your account', 'உங்க கணக்கில் விளைவு'], 'items' => [
            ['Frequent cancel requests, late cancellations or not turning up lower your standing and may pause or block your account.', 'அடிக்கடி ரத்து கோரிக்கை, கடைசி நேர ரத்து, வராமல் இருப்பது உங்க மதிப்பை குறைத்து கணக்கை நிறுத்தலாம்.']]],
        ['h' => ['If the passenger cancels', 'பயணி ரத்து செய்தால்'], 'items' => [
            ['You get an alert with the passenger\'s reason. The seats on your ride are freed for others automatically.', 'பயணியின் காரணத்துடன் உங்களுக்கு அறிவிப்பு வரும். உங்க ரைடில் சீட்டுகள் தானாக மற்றவர்களுக்கு காலியாகும்.'],
            ['No-show: wait 10 minutes after reaching the pickup point and call the passenger. Then tell UniGo — you may leave.', 'பயணி வரவில்லை: பிக்கப் இடத்தை அடைந்த பின் 10 நிமிஷம் காத்திருந்து அழையுங்க. பிறகு UniGo-க்கு சொல்லிவிட்டு கிளம்பலாம்.'],
            ['Late cancellations by passengers are recorded; repeat cash cancellers must pay online in advance.', 'பயணிகளின் கடைசி நேர ரத்துகள் பதிவாகும்; திரும்ப திரும்ப ரத்து செய்யும் கேஷ் பயணிகள் முன்பணம் கட்ட வேண்டும்.']]],
    ]],
    ];
}

/** Website version of an in-app page (English, Tamil switches with the site's language button). */
function app_page_web(string $role, string $page): void {
    $p = app_page($role, $page);
    $t = fn(array $pair, string $tag, string $attrs = '') => "<$tag$attrs data-ta=\"" . e($pair[1]) . '">' . e($pair[0]) . "</$tag>";
    page_head($p['title'][0], ['desc' => $p['intro'][0]]);
    echo '<section class="page-top"><div class="container">' . $t($p['title'], 'h1') . $t($p['intro'], 'p', ' class="sub"') . '</div></section>';
    echo '<div class="container narrow" style="padding-bottom:60px">';
    echo '<p class="small">' . ($role === 'pilot' ? '🚖 <span data-ta="பைலட்களுக்கான பக்கம்">For UniGo Pilots (drivers)</span>' : '🧳 <span data-ta="பயணிகளுக்கான பக்கம்">For passengers</span>')
        . ' · <span data-ta="கடைசியாக புதுப்பித்தது">Last updated</span>: ' . e($p['updated']) . '</p>';
    foreach ($p['sections'] as $s) {
        echo '<div class="panel">' . $t($s['h'], 'h3') . '<ul class="policy-list">';
        foreach ($s['items'] as $it) echo $t($it, 'li');
        echo '</ul></div>';
    }
    echo '<p class="small">' . legal_links_html($role) . '</p></div>';
    page_foot();
}

/** Links to the other pages for the same group of people. */
function legal_links_html(string $role): string {
    $l = $role === 'pilot'
        ? [['pilot-terms.php', 'Pilot terms', 'பைலட் விதிமுறைகள்'], ['pilot-privacy.php', 'Pilot privacy', 'பைலட் தனியுரிமை'], ['pilot-cancellation.php', 'Pilot cancellation policy', 'பைலட் ரத்து கொள்கை'], ['pilot-help.php', 'Pilot help', 'பைலட் உதவி']]
        : [['terms.php', 'Terms & passenger rules', 'விதிமுறைகள்'], ['privacy.php', 'Privacy', 'தனியுரிமை'], ['policy.php', 'Cancellation & refund', 'ரத்து & ரீஃபண்ட்'], ['help.php', 'Help', 'உதவி']];
    return implode(' · ', array_map(fn($x) => '<a href="' . e(url($x[0])) . '" data-ta="' . e($x[2]) . '">' . e($x[1]) . '</a>', $l));
}
