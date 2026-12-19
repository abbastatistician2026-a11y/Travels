# CLAUDE.md — working notes (short; rewrite after every task)

**Start of each task:** read this file and `PRD.md` only. Open other files only as the task needs.
Don't re-read big docs or old chats. **End of each task:** rewrite both files (keep each under ~60 lines),
update "Last change" and "Next", then commit.

## Repo map
- Web (PHP 8 + MySQL, Hostinger): root `*.php`, `inc/` (logic; `bootstrap.php` loads all), `admin/`, `pilot/`, `api/app.php` (app API), `assets/js/i18n.js` (Tamil).
- DB: `sql/schema.sql` + `inc/migrate.php` (`SCHEMA_VERSION`, now 15 — bump when adding columns/tables).
- Apps (Flutter, `mobile/`): flavors `passenger` (UniGo) and `pilot` (UniGo Pilot). `lib/core` (api, session, alerts), `lib/ui` (theme, widgets), `lib/screens`.
- UTT site: `utt/` (bus tickets: `bus.php`, `bus-ticket.php`, `inc/bus.php`, admin card in `admin/enquiry.php`; table `utt_bus` auto-created). Reels: `tools/reels/`. Guides: `docs/`.

## Rules
- Branch `claude/upbeat-maxwell-3u9v4o`; push only there; no PR unless asked.
- Push = auto-deploy (`deploy.yml`, skips `mobile/`, `docs/`). Android build + emulator test = "Android apps" workflow (runs on `mobile/**` changes; JDK 21).
- Never commit `inc/config.php` / `utt/inc/config.php`. Never ask for keys/tokens in chat; user adds secrets (GitHub vars, admin upload).
- Sensitive data sealed with `seal()/unseal()` (`inc/push.php`). Keep user email private.
- Every text: English + Tamil (`context.tr(en, ta)` in app, `data-i18n` on web).
- Commit trailer: `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>` + `Claude-Session:` line. No model names in commits.

## Testing (cheap first)
- PHP: `php -l`; local sqlite copy + `php -S` (scratchpad `ci/`, `smoke4.py`, `smoke5.py`) if still present.
- App: `export PATH=/opt/flutter/bin:$PATH; cd mobile; flutter analyze; flutter test`. No Android SDK locally → rely on CI.

## Last change (2026-12-19)
Push alerts simplified: admin accepts **google-services.json** (setting `fcm_app`, plain) + service-account key (sealed); API `config.firebase`
gives IDs; app `Alerts.init(role)` builds FirebaseOptions from it (no GitHub vars needed). Key-upload errors explained, paste box, openssl fallback for seal().
smoke4 + smoke5 pass; flutter analyze clean.

## Next
- User: set UPI ID in UTT admin; ask AbhiBus for B2B API (then build live search/seat map/auto-booking).
- User: upload google-services.json + private key in UniGo admin (APP-GUIDE §7); install/upload app build 31 (closed testing).
