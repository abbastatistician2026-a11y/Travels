# Google Play listing: copy and paste

All the text Play Console asks for, for both apps. Images are in this folder (`passenger/`, `pilot/`).
Replace anything in **[square brackets]**.

---

## App 1: UniGo (passengers)

| Field | Value |
|---|---|
| App name (max 30) | `UniGo – Share Taxi & Airport Cab` |
| Package | `com.unicorntravelandtourism.unigo` |
| Category | Travel & Local |
| Tags | Taxi, Carpool, Airport transfer, Travel |
| Contact email | [support email] |
| Contact phone | [support phone] |
| Website | https://unigo.unicorntravelandtourism.com |
| Privacy policy | https://unigo.unicorntravelandtourism.com/privacy.php |

**Short description (max 80):**
```
Share a taxi seat or book a cab: town to town and airport trips in Tamil Nadu.
```

**Full description:**
```
UniGo – Namma ooru share taxi.

Travel between towns and to the airport the easy way. Book one seat in a shared taxi and pay only for your seat, or book the full cab for your family. Every ride is driven by a verified UniGo Pilot.

WHAT YOU CAN BOOK
• Shared seat – town to town, pay per seat
• Airport drop and pickup – Chennai and other airports, fixed seat fares
• Full cab – Sedan or SUV, one way or return
• Tour packages – temples, hill stations and more
• Pilot rides – seats offered by Pilots already going your way

WHY UNIGO
• Verified Pilots – licence and vehicle checked by our team
• See the fare before you book – no surge pricing
• Name your own price – Pilots reply with theirs, and you decide
• Live tracking of your Pilot once your trip is confirmed
• SOS button on every trip – call 112 or UniGo in one tap
• Share your trip with family
• Pay online (UPI/cards) or cash, as offered for your trip
• Easy cancellation with clear refund rules
• Tamil and English

HOW IT WORKS
1. Log in with your email or Google account
2. Choose your trip, date and seats, and enter your mobile number
3. UniGo finds a Pilot and confirms your trip
4. Pay, get your e-ticket, and track your Pilot on the day

All over Tamil Nadu, Puducherry and neighbouring states.
A service of Unicorn Travel and Tourism.
```

**Tamil (ta-IN) short description:**
```
ஷேர் டாக்ஸி சீட் அல்லது முழு கேப் – ஊருக்கு ஊர், ஏர்போர்ட் பயணம்.
```

**Tamil full description:**
```
UniGo – நம்ம ஊரு ஷேர் டாக்ஸி.

ஒரு சீட் மட்டும் புக் பண்ணி உங்க சீட்டுக்கு மட்டும் பணம் கட்டுங்க, அல்லது குடும்பத்துக்கு முழு கேப் புக் பண்ணுங்க. ஒவ்வொரு பயணமும் சரிபார்க்கப்பட்ட UniGo பைலட் ஓட்டுவார்.

• ஷேர் சீட் – ஊருக்கு ஊர்
• ஏர்போர்ட் டிராப் & பிக்கப் – நிலையான கட்டணம்
• முழு கேப் – செடான் அல்லது SUV
• டூர் பேக்கேஜ்கள்
• லைவ் டிராக்கிங், SOS பட்டன், குடும்பத்துடன் பயணத்தை பகிருங்க
• ஆன்லைன் அல்லது கேஷ் பேமெண்ட்
• தமிழ் & ஆங்கிலம்

தமிழ்நாடு, புதுச்சேரி மற்றும் அருகிலுள்ள மாநிலங்கள் முழுவதும்.
```

---

## App 2: UniGo Pilot (drivers)

| Field | Value |
|---|---|
| App name (max 30) | `UniGo Pilot – Drive & Earn` |
| Package | `com.unicorntravelandtourism.unigo.pilot` |
| Category | Travel & Local |
| Privacy policy | https://unigo.unicorntravelandtourism.com/privacy.php |

**Short description (max 80):**
```
For UniGo Pilots: get trips, send your price, share live location and earn.
```

**Full description:**
```
UniGo Pilot is the driver app for UniGo, the shared taxi and airport cab service in Tamil Nadu and Puducherry.

• Register as a Pilot with your licence and vehicle details
• See what passengers offer and reply with your own price
• Get confirmed trips with passenger name, pickup point and phone
• One-tap call and Google Maps navigation to the pickup
• Go Online to share your live location with your paid passengers
• Offer your empty seats as a ride on your route
• See your completed trips and earnings
• Tamil and English

Live location is shared only while you switch Online, and a notification is always shown while it is on. Go Offline at any time to stop.

New Pilots are approved by the UniGo team before they can take trips.
```

---

## App content (both apps)

**App access** → "All or some functionality is restricted" → add instructions:
```
Log in with email. Enter the email below, tap "Send login code", then enter the code below.
Passenger app – Email: [passenger test email]   Code: [code from Admin]
Pilot app – Email: [pilot test email]   Code: [code from Admin]
On first Pilot login a short registration form appears; any test details are fine and the test account is approved at once.
```
Set these in website Admin → Site settings → 📱 Mobile apps → "Google Play review login".

**Ads:** No ads.

**Content rating questionnaire:** Category "All other app types". Answer *No* to violence, sexual content, language, controlled substances and gambling. Answer **Yes** to "Users can interact or exchange information" (passengers and Pilots get each other's phone numbers) and **Yes** to "Shares user's location with other users" (Pilot app).

**Target audience:** 18 and over. Not designed for children.

**News app:** No. **Government app:** No. **Financial features:** No (payments open the website's Razorpay page).

**Data safety** (same for both apps unless noted):

| Data type | Collected | Shared | Why | Optional? |
|---|---|---|---|---|
| Name | Yes | Yes (with the trip's Pilot/passenger) | App functionality, account | Required |
| Email address | Yes | No | Account, login, booking emails | Required |
| Phone number | Yes | Yes (with the trip's Pilot/passenger) | App functionality | Required |
| Precise location | Yes | Yes (Pilot app: with that trip's passengers) | App functionality | Optional (passenger app); required to go Online (Pilot app) |
| Purchase history (bookings) | Yes | No | App functionality | Required |
| User IDs | Yes (Google account ID if Google login is used) | No | Account | Optional |

- Data is encrypted in transit: **Yes**.
- Users can request that data is deleted: **Yes**. Deletion URL: https://unigo.unicorntravelandtourism.com/delete-account.php
- No data is sold. No advertising or analytics SDKs.

**Pilot app only: Foreground service permission (location)**
```
UniGo Pilot uses a location foreground service only while the Pilot switches "Online". It sends the Pilot's location about every 20 seconds so passengers of the Pilot's paid trip can see the car approaching on a map. A persistent notification ("UniGo Pilot is online") is shown the whole time, and sharing stops when the Pilot switches Offline. The app does not request background location permission.
```
Attach a short video (screen recording) of: Pilot app → switch Online → notification appears → switch Offline.

**Pilot app only: Location permission (if asked):** foreground location only, used for live trip tracking as above.
