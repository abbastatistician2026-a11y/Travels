# PRD — UniGo (short; rewrite after every task)

## Product
UniGo: shared/full-cab taxi booking across Tamil Nadu, Pondy & neighbouring states. Owner: Unicorn Travel and Tourism.
Website unigo.unicorntravelandtourism.com + Android apps on Play (closed testing): **UniGo** (passenger), **UniGo Pilot** (driver).
Goal: users can do everything in the apps that the website does, simple and attractive, English/Tamil.

## Users
- **Passenger:** book share seat / full cab / package, see Pilot price offers and accept, pay (UPI/UTR, cash/advance, online), e-ticket, track, cancel with reason (policy-based refund). A trip that has started (pickup time passed and the Pilot came to the pickup point within an hour of it) cannot be cancelled by the passenger.
- **Pilot:** register (admin verifies), publish rides, request board (no passenger phone numbers), accept requests, price offers, stats/expenses, payment details (UPI/bank, optional, encrypted). Cannot cancel — asks UniGo with a reason.
- **Admin:** approve Pilots/rides/cancel requests, bookings, settings, Excel export, offers, notifications (email/WhatsApp/app push).

## Key rules
- Pickup / drop pins stay within 10 km of the chosen town. On a Pilot's ride, pickup and drop may be anywhere within 10 km of the way from its start to its end (straight line, not the road).
- Auto-publish rides & requests; per-seat price; bargaining rule; seat limits sedan 4 / SUV 7.
- Refunds: 24h+ 100%, 6h+ 75%, 2h+ 50%, later 0%; Pilot recorded more than 60 min late: 100% (checked by Admin).
- Once a passenger has paid online, price, seats and cash/online cannot change, and the payment stays with the booking if the Pilot changes.
- Cancellation policy like major travel apps; admin approval for Pilot cancellations (full refund to passengers).
- Data stored safely (encryption for payment details/keys); no leaks.
- No booking, ride or enquiry for a past date/time (server + app + web checks).
- Alerts (app push, `inc/push.php`; titles in `event_title()` `inc/market.php`):
  Pilot — new request, passenger added money / accepted price, passenger cancelled (with reason), 1 day + 1 hour before, cancel request approved/not, account approved.
  Passenger — Pilot accepted / price, confirmed, live tracking started, 1 day + 1 hour before, UniGo cancelled, another Pilot being found, refund, trip done → rate, offers.
  Also: Pilot arrived (auto near pickup / button), pay reminder for unpaid online trips.
  Reminders: `push_tick()` (every 5 min after any request; `bookings.reminded` bits 1=day, 2=hour).
- Admin is always called "Admin" in text (never owner).
- Booking: pin on map fills the address; landmark typed separately.
- Pilots share open rides (WhatsApp status, Instagram, Facebook) with a booking link.
- Login kept until logout / reinstall (apps).
- In-app pages per app (Terms, Privacy, Help, Cancellation): `inc/app_pages.php`, API `page`, app `info_page_screen.dart`; web: passenger terms/privacy/policy/help.php, Pilot pilot-*.php.

## UTT site (unicorntravelandtourism.com)
Enquiries for hotels, visa, Umrah, holidays. **Bus, train and flight pages**: request → fare → pay (UPI/UTR) → e-ticket (team books on its portals). Once paid, the fare cannot change; a booked, closed or past-date request cannot be re-quoted or paid.
- Places database (`utt_places`): 19,586 Indian PIN codes (165,558 areas), 3,456 towns, 8,547 railway stations, 9,052 airports worldwide. Any name can still be typed.
- Bus: From/To plus pickup and dropping point by PIN code or area. Train: class, quota (Tatkal max 4). Flight: class, up to 9 people, babies, foreign mobile numbers.
Future: live search + instant booking needs partner access (AbhiBus for bus, an IRCTC-authorised provider for rail, an airline/consolidator API for flights).

## Current status
All above built and live. Push alerts on (Firebase project unigo-41265). App builds upload to Play closed testing automatically.
Ads: realistic photo-style videos of two men talking in spoken Tamil (men only, passenger + Pilot) in `docs/reels/UniGo-real-*.mp4` (travel, pilot, airport, stand); older cartoon ads `UniGo-ad-*.mp4`. Do not claim public Play Store download until the apps are public.

## Open / ideas
- 2026-12-26: new ad scripts ready ("3 hours 40 minutes", "The driver who talks to his car"): waiting for the user's Gemini clips, then edit with countdown, real app screens, logo, end card.
- Truly realistic ad videos (airport, taxi stand): user generates clips in Gemini from our prompts; we edit the final ads. The photo-style ads did not meet expectations.
- (add new user requests here at the start of a task; move to "Current status" when done)
