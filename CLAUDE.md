# CLAUDE.md — working notes (short; rewrite after every task)

**Start of each task:** read this file and `PRD.md` only. Open other files only as the task needs.
Don't re-read big docs or old chats. **End of each task:** rewrite both files (keep each under ~60 lines),
update "Last change" and "Next", then commit.

## Repo map
- Web (PHP 8 + MySQL, Hostinger): root `*.php`, `inc/` (logic; `bootstrap.php` loads all), `admin/`, `pilot/`, `api/app.php` (app API), `assets/js/i18n.js` (Tamil).
- DB: `sql/schema.sql` + `inc/migrate.php` (`SCHEMA_VERSION`, now 16 — bump when adding columns/tables).
- Apps (Flutter, `mobile/`): flavors `passenger` (UniGo) and `pilot` (UniGo Pilot). `lib/core` (api, session, alerts), `lib/ui` (theme, widgets), `lib/screens`.
- UTT site: `utt/`. Bus/train/flight tickets: `bus.php`, `train.php`, `flight.php` → `inc/trip_page.php`; rules per kind in `TRIP_MODES` (`inc/bus.php`); customer page `bus-ticket.php`; admin card `admin/enquiry.php`; table `utt_bus` (column `mode`).
  Places: `inc/places.php`, `places.php`, `assets/js/places.js`, data in `utt/data/` built by `utt/tools/build_places.py` (sources in `utt/data/README.md`); loads itself into `utt_places`, or open `/places.php?load=1`. Reels: `tools/reels/`, ads: `tools/reels/ads/`. Guides: `docs/`.

## Rules
- Branch `claude/upbeat-maxwell-3u9v4o`; push only there; no PR unless asked.
- Push = auto-deploy (`deploy.yml`, skips `mobile/`, `docs/`). Android build + emulator test = "Android apps" workflow (runs on `mobile/**` changes; JDK 21).
- Never commit `inc/config.php` / `utt/inc/config.php`. Never ask for keys/tokens in chat; user adds secrets (GitHub vars, admin upload).
- Sensitive data sealed with `seal()/unseal()` (`inc/push.php`). Keep user email private.
- Every text: English + Tamil (`context.tr(en, ta)` in app, `data-i18n` on web).
- Commit trailer: `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>` + `Claude-Session:` line. No model names in commits.

## Testing (cheap first)
- PHP: `php -l`; local sqlite copy + `php -S` (scratchpad `ci/`, `smoke4.py`, `smoke5.py`) if still present.
- App: `export PATH=/opt/flutter/bin:$PATH; cd mobile; flutter analyze; flutter test`. No Android SDK locally → rely on CI.

## Last change (2026-12-26)
New two-ad scripts for Gemini (8 clips each, men only): `docs/reels/UniGo-Ad-Scripts.pdf`, prompts in `UniGo-Gemini-prompts.txt`. Gemini is blocked in the cloud browser; the user makes the clips. Before that:
Branch sprint/dec29 (not live): map pins limited to `PIN_RADIUS_KM` = 10 km of the chosen place; joining a Pilot ride = within 10 km of the straight start–end stretch (`pin_near_place` in inc/bookings.php, `pin_on_route`/`route_gap` in inc/rides.php, `geo.point` API, map.js, `PickArea` in mobile/lib/ui/map.dart). Tests: `booking_flow.py`. App not run locally (no Flutter); check the "Android apps" run. Before that:
Branch sprint/dec29 (not live): driver side of ride rules (`pilot_can_complete`: from pickup time, or 1 h early only after "arrived"; no price sent/accepted for a passed trip). Test: `python3 tools/tests/booking_flow.py`. Before that:
Branch sprint/dec29 (not live): Tamil under fixed words on the UTT home page (`HOME_TA` in utt/index.php, `.ta` in utt.css). Admin-edited text stays as typed. Before that:
Branch sprint/dec29 (not live): UTT ticket rules (`bus_customer_can`, `bus_admin_block` in utt/inc/bus.php): paid fare fixed; no new fare after payment/booking/closed/past date; changed fare needs a new yes; no pay after travel date; "booked" needs a PNR. Test: `php utt/tools/test_ticket_rules.php`. Before that:
Branch sprint/dec29 (not live): Tamil for footer, contact labels (`CONTACT_LABELS_TA`), starting packages (`PACKAGE_TA` in inc/site.php), input hints, bad tracking link; UTT home booking tabs wrap on phones, Tamil lines larger. Still English only: terms/privacy pages and the UTT home page. Before that:
Branch sprint/dec29 (not live): booking state audit. Money already sent (`money_in()`) now survives a Pilot release: full refund on cancel, no second payment, no price/seat/cash change; late or Pilot-less payments are recorded (`mark_paid`); release clears the old arrival; auto "arrived" only within 1 h of pickup. Test: `python3 tools/tests/booking_flow.py`. Before that:
Branch sprint/dec29 (not live): Terms §5 now shows the real refund table (CANCEL_TIERS; config 'cancellation' is unused); Pilot recorded >60 min late = 100% refund (razorpay refund waits for admin). Tests: `tools/tests/fare_rules.py`, `booking_flow.py`. Before that:
Branch sprint/dec29 (not live): passenger cannot cancel a started trip (`trip_started()` in inc/bookings.php); owner still can. Test: `python3 tools/tests/booking_flow.py`. Before that:
User rejected all our photo-style ads as not realistic enough; gave Gemini prompts (8 s clips, one Tamil line each) for airport + stand ads. Before that:
On the live branch (2026-12-24):
Made `docs/reels/UniGo-Ad-Kit.pdf` (logos, current app screenshots, app details, 1-min ad outlines) for the user to send to Gemini.
Second pair of realistic ads finished (airport at night; taxi stand), 55 s and 53 s, about -9 LUFS. Before that:
UTT: train and flight booking pages, PIN code pickup/drop for bus, all-India stations and world airports with search; fixed home booking tabs that had fallen outside the card. Tested on MariaDB + SQLite, live checked.
UTT deploy job often fails with "Timeout (control socket)": rerun failed jobs.
Station list is an older public one with renamed stations fixed by hand (`RN` in build_places.py); add newer stations in `XJ`.

## Ads (rules from user)
NO women (photo, character or voice), realistic not cartoon, talk like a person (not reading), spoken Tamil spelling, loud voice, user will not record people.
Done: `docs/reels/UniGo-real-{travel,pilot,airport,stand}.mp4`. Tools: `tools/reels/real/`, how-to in `tools/reels/README.md`.

## Next
- User makes the clips in Gemini and sends them; we join them and add real app screens, captions, logo, end card, loud sound. Do not make more photo-style ads.
- User: set UPI ID in UTT admin; ask AbhiBus for B2B API; choose rail/flight partners for live fares.
- User: Play Console → UniGo Pilot privacy URL = /pilot-privacy.php; check phones get alerts.
