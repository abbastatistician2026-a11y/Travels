# CLAUDE.md — working notes (short; rewrite after every task)

**Start of each task:** read this file and `PRD.md` only. Open other files only as the task needs.
Don't re-read big docs or old chats. **End of each task:** rewrite both files (keep each under ~60 lines),
update "Last change" and "Next", then commit.

## Repo map
- Web (PHP 8 + MySQL, Hostinger): root `*.php`, `inc/` (logic; `bootstrap.php` loads all), `admin/`, `pilot/`, `api/app.php` (app API), `assets/js/i18n.js` (Tamil).
- DB: `sql/schema.sql` + `inc/migrate.php` (`SCHEMA_VERSION`, now 19 — bump when adding columns/tables).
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

## Last change (2026-12-25)
UTT home page redesigned: `utt/assets/css/home.css` (classes `hm-*`, search card `bk-*`), order in `utt/index.php`: slides, search card, running ads, welcome + facts, popular routes, holidays, UniGo, visa, Umrah, how it works, one call, reel, about, contact; phone bottom bar. Popular routes = `TRIP_ROUTES` (`utt/inc/bus.php`), shared with the ticket pages. New admin switches `routes_show`, `steps_show`. Never add made-up reviews or numbers.
Slides: `SLIDES`/`slides()` (`utt/inc/content.php`), photos `utt/assets/img/slides/<key>.webp`. UTT logo is painted on the plane and bus (`utt/tools/slide_livery.py`) + badge `utt-badge.webp`; UniGo logo on the car.
Rule: UTT is independent. No partner names (Israh etc.) and no "concierge" label; UniGo is the only brand advertised on UTT. Saved partner wording is cleared once by `independent_fix`.
Before that: `docs/reels/UniGo-Ad-Kit.pdf` for Gemini; user rejected all our photo-style ads.
Office address (both sites): Office No. 3, Chidambaram Main Road, Lalpet – 608303 (NOT 608301), map https://maps.app.goo.gl/JLDq3cTwjpsMPdGt6. UTT: `office_address` + contact card; UniGo: contact card "address | map link" (`inc/migrate.php` v19) + `app_page_contact()`.
UTT deploy job often fails with "Timeout (control socket)": rerun failed jobs.
Station list is an older public one with renamed stations fixed by hand (`RN` in build_places.py); add newer stations in `XJ`.
User's Planner app = repo `Planner`, to-dos are `todos` in `hub.json` on its `data` branch ({t,due,repo:"Travels",done,at,u}; ms times; raise `u` on every change).

## Ads (rules from user)
NO women (photo, character or voice), realistic not cartoon, talk like a person (not reading), spoken Tamil spelling, loud voice, user will not record people.
Done: `docs/reels/UniGo-real-{travel,pilot,airport,stand}.mp4`. Tools: `tools/reels/real/`, how-to in `tools/reels/README.md`.

## Next
- LATER (user will say when): harness for real bus booking on UTT (search, seats, hold, pay, ticket, cancel behind one provider interface + a test provider), so the user's bus API can be plugged in.
- User makes the clips in Gemini and sends them; we join them and add real app screens, captions, logo, end card, loud sound. Do not make more photo-style ads.
- User: set UPI ID in UTT admin; ask AbhiBus for B2B API; choose rail/flight partners for live fares.
- User: Play Console → UniGo Pilot privacy URL = /pilot-privacy.php; check phones get alerts.
