> **Update (Dec 2026):** this plan is replaced by real native apps: **UniGo** and **UniGo Pilot** (Flutter, `mobile/`).
> Follow **[APP-GUIDE.md](APP-GUIDE.md)**. The TWA notes below are kept only for reference.

# UniGo app on Google Play — plan

**Short version:** UniGo is already an installable web app (PWA). We wrap that same website into an Android app with
Google's official **Trusted Web Activity (TWA)**. Every change to the website appears in the app at once, with no
app update needed. Later, a small native Pilot app adds background location.

| Phase | What | Cost | Time |
|---|---|---|---|
| 0 | Website live on `https://unigo.unicorntravelandtourism.com` (done once you deploy) | – | – |
| 1 | Passenger + Pilot app on Play Store (TWA wrapper of the website) | US$25 one-time Play account | 1–2 days + Google review (usually 1–7 days) |
| 2 | Push notifications in the app (booking confirmed, Pilot on the way) | Free (Firebase Cloud Messaging) | 1 week of developer work |
| 3 | Pilot background location (tracking even when the screen is off) | Free (Capacitor) | 1–2 weeks of developer work |

---

## Phase 1 — Publish on Google Play (no coding)

### 1. What's already done in the website
- `manifest.webmanifest`: app name, icons (192/512 + maskable), colours, shortcuts (Book a seat, Airport drop, My bookings, Pilot app).
- `sw.js`: service worker, so the site works like an app: fast loading and an offline screen.
- The *Install app* button is switched off for now (the site still works as an installable app for PWABuilder).
- All pages work on phones; the Pilot app is at `/pilot/`.

### 2. Create a Google Play developer account
1. Go to **play.google.com/console** and sign in with the business Google account.
2. Choose **Organisation** if you have a registered business (needs a D-U-N-S number, free), otherwise **Personal**.
   - Personal accounts created after Nov 2023 must run a **closed test with 12 testers for 14 days** before going public.
     Ask 12 friends or Pilots to install the test version.
3. Pay the **US$25** one-time fee and verify your identity (ID + phone).

### 3. Build the app file with PWABuilder (free, in the browser)
1. Open **https://www.pwabuilder.com** → type `https://unigo.unicorntravelandtourism.com` → **Start**.
2. It checks the manifest and service worker (both are in place). Click **Package for stores → Android → Generate**.
3. Options:
   - **Package ID:** `com.unicorntravel.unigo` (cannot be changed later)
   - **App name:** `UniGo`, **Launcher name:** `UniGo`
   - **Version:** `1.0.0` (version code 1)
   - **Signing key:** *Create new*. **Download it and keep it safe** (Google Drive + a USB stick). You need it for every update.
4. Download the ZIP. It contains `app-release-bundle.aab` (upload this to Play) and `assetlinks.json`.

### 4. Prove that you own the website (removes the browser address bar)
1. Upload `assetlinks.json` to the UniGo site at **`/.well-known/assetlinks.json`**
   (File Manager → subdomain folder → create folder `.well-known` → upload the file).
2. Open `https://unigo.unicorntravelandtourism.com/.well-known/assetlinks.json` in a browser. You should see the JSON.
3. After the first upload to Play, copy the **SHA-256 of the app signing key** from Play Console → *Setup → App integrity*
   and add it to `assetlinks.json` as well (PWABuilder's guide shows the exact place).

### 5. Store listing (Play Console → Create app)
- **Short description (80 chars):** `Shared taxi, airport cabs & tours all over Tamil Nadu, Pondy & nearby states.`
- **Full description:** shared seats, airport drop & pickup (shared), full cab, tour packages; verified Pilots; live tracking;
  e-ticket; English & Tamil.
- **Graphics:** icon 512×512 (`assets/img/icon-512.png`), feature graphic 1024×500 (from your poster), 4–8 phone screenshots
  (home, booking, booking status with tracking, Pilot app).
- **Category:** Travel & Local. **Contact:** your email + landline.
- **Privacy policy URL:** `https://unigo.unicorntravelandtourism.com/privacy.php`
- **Data safety form:** collects name, phone, email, approximate & precise location (Pilots, while sharing), payment info is handled by Razorpay/UPI.
  Data is encrypted in transit (HTTPS), not sold, and users can ask for deletion by email.
- **Content rating:** fill the questionnaire (no violence etc.) → usually "Everyone".
- **Target audience:** 18+.

### 6. Release
1. **Testing → Closed testing** → create a track → upload the `.aab` → add tester emails → roll out.
2. After the test period → **Production** → **Create release** → upload the same `.aab` → **Send for review**.

### 7. Updating the app later
Website changes need **no** app update. Only when the icon/name changes, build a new `.aab` in PWABuilder with the **same
signing key** and a higher version code.

---

## Phase 2 — Push notifications (later)
- Add Firebase Cloud Messaging (free). The site asks "Allow notifications?" after a booking.
- Server sends: booking confirmed, Pilot assigned, "Pilot is on the way" + tracking link, payment reminders, offers (opted-in only).
- Until then, WhatsApp + email already deliver these messages, even when the app or browser is closed.

## Phase 3 — Pilot background location (later)
Browsers stop GPS when the phone screen is off. For tracking that never stops:
- Build a small **Pilot app** with **Capacitor** (wraps `/pilot/`) + the *background geolocation* plugin.
- It posts the location to the existing `api/pilot-location.php` every 20–30 s, with a "Trip in progress" notification.
- Google Play requires a **background location declaration** and a short video showing why it's needed (live tracking for passengers).

## How UniGo compares to the big cab apps — and where it's better for our area
| Feature | Big apps | UniGo |
|---|---|---|
| Shared seats on long routes (town → Chennai Airport) | Rare / not in small towns | Core service, fixed per-seat price |
| Price shown before booking | Yes, surge pricing | Fixed route fares, map estimate with "may vary" note, **no surge** |
| Local language | Partly | Full English + Tamil |
| Flight-aware pickup | No | Pickup checked against flight time |
| Pilots from our own towns | No | Verified local Pilots |
| E-ticket with clear rules | No | PDF e-ticket by email with passenger rules |
| Live tracking for family | Yes | Yes, a share link works without an app or login |
| Book flights / visa / Umrah too | No | Through Unicorn Travel & Tourism (same phone number) |
