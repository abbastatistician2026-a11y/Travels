# PRD — UniGo (short; rewrite after every task)

## Product
UniGo: shared/full-cab taxi booking across Tamil Nadu, Pondy & neighbouring states. Owner: Unicorn Travel and Tourism.
Website unigo.unicorntravelandtourism.com + Android apps on Play (closed testing): **UniGo** (passenger), **UniGo Pilot** (driver).
Goal: users can do everything in the apps that the website does, simple and attractive, English/Tamil.

## Users
- **Passenger:** book share seat / full cab / package, see Pilot price offers and accept, pay (UPI/UTR, cash/advance, online), e-ticket, track, cancel with reason (policy-based refund).
- **Pilot:** register (admin verifies), publish rides, request board (no passenger phone numbers), accept requests, price offers, stats/expenses, payment details (UPI/bank, optional, encrypted). Cannot cancel — asks UniGo with a reason.
- **Admin (owner):** approve Pilots/rides/cancel requests, bookings, settings, Excel export, offers, notifications (email/WhatsApp/app push).

## Key rules
- Auto-publish rides & requests; per-seat price; bargaining rule; seat limits sedan 4 / SUV 7.
- Cancellation policy like major travel apps; admin approval for Pilot cancellations (full refund to passengers).
- Data stored safely (encryption for payment details/keys); no leaks.
- Alerts: new request → all Pilots; accepted/confirmed → passenger (app push + email).

## UTT site (unicorntravelandtourism.com)
Enquiries for flights, hotels, trains, visa, Umrah, holidays. **Bus tickets page**: request → fare → pay (UPI/UTR) → e-ticket; team books via AbhiBus agent portal.
Future: live bus search + instant booking once AbhiBus gives API access.

## Current status
All above built and live; build 28 apps ready. Push alerts need Firebase setup by the user.

## Open / ideas
- (add new user requests here at the start of a task; move to "Current status" when done)
