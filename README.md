# UniGo — Shared taxi website (by Unicorn Travel & Tourism)

Static, bilingual (English / தமிழ்) website for the UniGo shared-taxi service:
Lalpet · Chidambaram · Kattumannarkoil and nearby towns ⇄ Chennai, airport drops/pickups and tour packages.
Drivers are called **Pilots** throughout.

## Pages
| File | Purpose |
|---|---|
| `index.html` | Home: booking widget, services, routes, how it works, tour packages, pilot recruitment, FAQ |
| `login.html` | One login screen with **Customer / Pilot** switch, mobile + OTP (`?role=pilot` preselects Pilot) |
| `pilot-register.html` | "Become a Pilot" application form |
| `dashboard.html` | Customer view (my rides) or Pilot view (assigned trips, online toggle) based on who logged in |

## Run locally
Open `index.html` in a browser, or serve the folder:

    python3 -m http.server 8080

## Before going live (TODO)
- `assets/js/app.js` → `CONFIG.whatsapp`: set the real WhatsApp number (bookings and enquiries open WhatsApp with a prefilled message).
- `CONFIG.fares` and the route cards in `index.html`: the fares are **sample values**.
- Footer phone/email placeholders.
- Login is a **demo** (OTP `1234`, session in `localStorage`). Connect a real OTP provider (e.g. Firebase Auth, which the Android app can share) and a backend for bookings/pilots.
- Dashboard numbers are demo data.

## Translations
English text lives in the HTML. Tamil lives in `assets/js/i18n.js`. To add text: give the element
`data-i18n="some.key"` and add `"some.key": "தமிழ் உரை"` to the file. The chosen language is remembered.

## Brand
- Name: **UniGo**, "Uni" from Unicorn, "Go" for travel
- Tagline: *Share the ride. Arrive in comfort.* / *பகிர்ந்து பயணியுங்கள். சௌகரியமாகச் சேருங்கள்.*
- Colours: Navy `#14213D` / `#0A1128`, Gold `#D4A23A` / `#F6D47A`, Cream `#FBF8F1`
- Logo: `assets/img/logo.svg` (full) and `assets/img/logo-mark.svg` (icon, also the favicon and a good start for the app icon). The mark is a gold U-shaped road with a unicorn-horn spark.
