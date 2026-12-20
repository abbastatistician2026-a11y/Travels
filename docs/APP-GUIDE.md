# UniGo apps on Google Play: setup guide

There are **two apps** built from one codebase (`mobile/`). This is the same approach Uber and Ola use:

| App | Who uses it | Play Store package |
|---|---|---|
| **UniGo** | Passengers: book seats or cabs, pay, track and rate | `com.unicorntravelandtourism.unigo` |
| **UniGo Pilot** | Drivers: go online, share location, quote, run trips | `com.unicorntravelandtourism.unigo.pilot` |

Why two apps:
- Passengers never see driver screens.
- Only the Pilot app asks for the "location while online" permission, which Google reviews strictly. Keeping it out of the passenger app makes approval of the passenger app easier.
- Each app gets its own Play listing and reviews.

Both apps use the website's database through `api/app.php`, so a booking made in the app appears in Admin straight away. The business flow is the same as on the website:
1. The passenger requests a trip.
2. Pilots send prices.
3. You assign a Pilot in Admin.
4. The passenger pays, and the Pilot drives.

---

## 1. Login: email code and Google

**Email code login works now.** No setup is needed: it uses the website's email settings.

To enable the **Sign in with Google** button, set it up once (about 15 minutes):

1. Open **console.cloud.google.com** and create a project called "UniGo".
2. Go to **APIs & Services → OAuth consent screen**.
   - Choose External.
   - App name: UniGo. Add your support email.
   - Add the logo and the privacy link `https://unigo.unicorntravelandtourism.com/privacy.php`.
   - Publish it.
3. Go to **APIs & Services → Credentials → Create credentials → OAuth client ID**:
   - **Web application** (name it "UniGo server"). Copy its **Client ID**, which ends in `.apps.googleusercontent.com`.
   - **Android**: package `com.unicorntravelandtourism.unigo`, plus the **SHA-1** from step 4.
   - **Android** again: package `com.unicorntravelandtourism.unigo.pilot`, with the same SHA-1.
4. Get the SHA-1 values:
   - **Play Console → your app → Setup → App signing → "App signing key certificate" → SHA-1.** Use this for the live apps.
   - Also add the **upload key** SHA-1 from the same page, so that test APKs work too.
   - You can add several Android clients with the same package and different SHA-1s.
5. In the website, go to **Admin → Site settings → 📱 Mobile apps**. Paste the **Web** client ID and save.
   - The apps read it from the server, so **no app update is needed**.

Mobile number:
- The mobile number is **required for every booking** in the app. It is saved on the passenger's account.
- One number can belong to only one account. A number used earlier for website guest bookings is joined to the app account, and those bookings appear in the app.
- **Phone OTP later:** add an SMS provider in Admin. The app API is ready for an "OTP" step before saving the number.

---

## 2. Google Play developer account

1. Go to **play.google.com/console**. Sign up as an **Organisation** (needs a free D-U-N-S number) or as **Personal**.
2. Pay the US$25 one-time fee and verify your ID.
3. Personal accounts must run a **closed test with at least 12 testers for 14 days** before going public. Ask Pilots, friends and family.

## 3. Signing key (do this once, keep it safe)

Google signs the apps for users ("Play App Signing"). You keep only an **upload key**. If you lose it, Google can reset it, but that takes a few days.

On any computer with Java or Android Studio, run:

```bash
keytool -genkeypair -v -keystore unigo-upload.jks -keyalg RSA -keysize 2048 -validity 10000 -alias unigo
```

Then:
- Keep `unigo-upload.jks` and the password somewhere safe, for example a password manager plus a USB backup.
- **Never** email it, put it in chat, or commit it to GitHub.

Add the key to GitHub yourself, under **repository → Settings → Secrets and variables → Actions → New repository secret**:

| Secret name | Value |
|---|---|
| `UNIGO_KEYSTORE_BASE64` | Output of `base64 -w0 unigo-upload.jks` (Mac: `base64 -i unigo-upload.jks`) |
| `UNIGO_KEYSTORE_PASSWORD` | Keystore password |
| `UNIGO_KEY_ALIAS` | `unigo` |
| `UNIGO_KEY_PASSWORD` | Key password (usually the same) |

## 4. Build the apps (automatic)

GitHub builds both apps whenever `mobile/` changes. To build by hand: **GitHub → Actions → "Android apps" → Run workflow**.

When the build finishes, open the run and download **unigo-apps-N-signed-yes**. It contains:
- `UniGo-N.aab` and `UniGo-Pilot-N.aab`: upload these to Play.
- `…-test.apk`: install these directly on a phone to try the apps.

If the name ends in `signed-no`, the secrets are missing. Those files are fine for testing but Play will refuse them.

Each build gets a higher version number automatically. To force everyone onto a new version (for example after an API change), go to **Admin → Site settings → Mobile apps → "Oldest app build allowed"** and enter that build number. Older apps will show "Please update".

## 5. Create the two Play listings

Do these steps for **each** app. **Everything to copy and paste is ready in `docs/play-store/`:**
- `LISTING.md`: names, short and full descriptions (English and Tamil), data safety, content rating, app access and foreground-service answers.
- `passenger/` and `pilot/`: icon (512×512), feature graphic (1024×500) and phone screenshots (1080×1920).

1. **Create app.**
   - Name: "UniGo – Share Taxi" or "UniGo Pilot".
   - Type: App. Free.
2. **Main store listing.**
   - Short and full description: from `docs/play-store/LISTING.md`.
   - Icon, feature graphic and screenshots: from `docs/play-store/passenger/` or `docs/play-store/pilot/`.
3. **Policy forms:**
   - **Privacy policy**: `https://unigo.unicorntravelandtourism.com/privacy.php`
   - **App access**: Google's reviewers need a login.
     - In the website go to **Admin → Site settings → 📱 Mobile apps → Google Play review login**.
     - Enter one passenger test email and one Pilot test email (any address you own, not a real customer's), tick "Review login on" and save. A 6-digit test code appears.
     - Only those two emails accept that code; everyone else still gets an emailed code.
     - Paste the emails and code into Play Console using the text in `LISTING.md`. The Pilot test account is approved automatically the first time it registers.
   - **Ads**: No.
   - **Content rating**: answer the questionnaire. The app shares location between users, so declare it.
   - **Target audience**: 18+.
   - **Data safety**:
     - Collected: name, email, phone number, approximate and precise location, purchase history (bookings).
     - Encrypted in transit: yes.
     - Users can request deletion: yes.
   - **Account deletion URL**: `https://unigo.unicorntravelandtourism.com/delete-account.php`. The apps also have Account → Delete my account.
   - **UniGo Pilot only, foreground service, location**: explain:
     > "Pilots switch Online to share live location with passengers of their paid trips; an ongoing notification is shown while active, and sharing stops when they go Offline."
     - Attach a short screen recording of switching Online.
   - **Government / financial features**: none.
4. **Testing → Closed testing.**
   - Upload the `.aab` and add the testers' emails.
   - Run the test for 14 days, then **Production → Create release**.

## 6. What the apps do

**UniGo (passengers):**
- Log in with an email code or Google.
- Home screen with popular routes, packages and Pilot rides.
- Booking for a shared seat, airport drop or pickup, full cab or tour package. It shows a live fare, and the mobile number is required.
- My trips: pay online (opens the secure payment page), Pilot details and a call button, live map of the Pilot, share tracking with family, SOS (112 / UniGo), e-ticket, change seats, add extra, cancel with refund, and rating.
- Account: name and phone, offers, Tamil/English, help and policies, log out, delete account.

**UniGo Pilot:**
- New Pilots register in the app. You approve them in Admin → Pilots.
- Online/Offline switch. While Online, the app shares location every ~20 s with a visible notification, and passengers see the Pilot on their map.
- Trips: passenger name and number, call, Google Maps navigation, cash to collect, "Trip done", and "Can't do this trip".
- Requests: send a price, which goes to Admin.
- My rides: offer empty seats. Admin approves them.
- Earnings, account, and delete account.

## 7. App notifications (phone alerts) — Firebase, one time, about 15 minutes
Without this, the apps still show pop-ups while they are open (they check for news every 25 seconds),
and an **online** Pilot also gets alerts in the background. With Firebase, every phone gets alerts even when the app is closed:
Pilots for **every new ride request**, passengers when a Pilot **accepts**, sends a **price**, the trip is **confirmed** or **cancelled**.

1. Open **console.firebase.google.com** → **Create a project** (name: UniGo). Google Analytics is not needed.
2. In the project: **Add app → Android**, package name `com.unicorntravelandtourism.unigo` (nickname UniGo) → Register.
3. Again **Add app → Android**, package name `com.unicorntravelandtourism.unigo.pilot` (nickname UniGo Pilot) → Register.
4. ⚙️ **Project settings → General → Your apps** → download **google-services.json** (one file holds both apps).
5. ⚙️ **Project settings → Service accounts → Generate new private key** → a second `.json` file downloads.
6. Website: **Admin → Site settings → 🔔 App notifications** → upload **each file** (one at a time, either order) → **Save**.
   Both lines turn ✅. The private key is stored encrypted; delete both files from your computer afterwards.
7. Install the newest app build (build 31 or later) on the phones and log in once. No GitHub settings are needed —
   the apps read the IDs from the website. (Optional: the old GitHub variables `FB_*` still work if set.)

When a user opens the new app, Android asks "Allow UniGo to send notifications?" — they tap **Allow**.

## 7b. Automatic Play upload (no more .aab uploads by hand) — one time, about 15 minutes
After this, every app change pushed to GitHub is built, tested on the emulator, and sent to your
**closed-testing track** as a new release for both apps. Testers' phones update from Play as usual
(Play may still review each release before testers get it).

1. **console.cloud.google.com** → select the Firebase project **unigo-41265** (or any project you own).
2. **APIs & Services → Library** → search **Google Play Android Developer API** → **Enable**.
3. **IAM & Admin → Service accounts → Create service account** → name `github-play-upload` → Done (no roles needed here).
4. Open it → **Keys → Add key → Create new key → JSON** → a `.json` file downloads. Keep it private.
5. **Play Console → Users and permissions → Invite new users** → paste the service account's email
   (`github-play-upload@….iam.gserviceaccount.com`) → **App permissions → Add app** → add **UniGo** and **UniGo Pilot** →
   tick **Release apps to testing tracks** (and *View app information*) → **Invite user**.
6. GitHub → repository → **Settings → Secrets and variables → Actions → Secrets → New repository secret**:
   name `PLAY_SERVICE_ACCOUNT_JSON`, value = paste the whole contents of the `.json` file → **Add secret**.
   Then delete the file from your computer.
7. (Only if your closed-testing track is not the default one) **Variables** tab → `PLAY_TRACK` = the track's name.
8. GitHub → **Actions → Android apps → Run workflow**. When it finishes, Play Console shows a new release
   "Build N" in closed testing for both apps.

If the "publish" step fails with *"The caller does not have permission"*, wait up to 24 hours after step 5 (Google takes time to apply new access) and run it again.

## 8. Not included yet (later)
- **Phone OTP** at booking (see section 1).
- **Card payments inside the app.** UPI payment now happens inside the app (opens the phone's UPI app, then the 12-digit UTR is entered). Card / net banking still opens the secure website page (Razorpay).
- **iPhone apps.** The code supports iOS, but it needs a Mac and an Apple Developer account (US$99/year).
