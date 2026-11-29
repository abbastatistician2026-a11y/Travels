# UniGo — shared taxi booking (by Unicorn Travel & Tourism)

Bilingual (English / தமிழ்) booking website for UniGo: shared seats, full cabs, airport drops & pickups
and tour packages from Lalpet, Chidambaram, Kattumannarkoil and surrounding towns to Chennai and beyond.
Drivers are called **Pilots**. Built to run on ordinary Hostinger web hosting (PHP 8 + MySQL), with no build step.

**➡ Setup, messages, email, OTP, payments and hosting: [docs/SETUP-GUIDE.md](docs/SETUP-GUIDE.md)**

This repository has **two websites**:
- **UniGo** (repository root): shared taxi booking, on `unigo.unicorntravelandtourism.com`.
- **Unicorn Travel & Tourism** (`utt/` folder): the main travel-agency site, with enquiry emails and an admin to edit
  everything. Setup: Part R of the guide.

## How a booking flows

1. **Customer books** (no login needed): fixed route fare, **request a price**, or **offer my price**. They can add
   **extra** for faster matching, change the number of seats, use coupons, and must give **flight details** for airport trips.
2. **Owner is emailed and alerted** with the customer's contact → calls the customer → **confirms**.
3. Owner **matches a Pilot** (or accepts a Pilot's price quote). Pilot gets the customer's details; customer gets the
   Pilot's details and a **payment link**; owner gets an email with both.
4. Customer **pays online** (UPI or Razorpay) → **travel confirmed** for everyone.
5. After the ride → customer gets a **feedback link** (Pilot ⭐, car ⭐, UniGo ⭐, complaints) and a random **reward
   coupon** during the launch period.
6. **Cancellation**: 48h+ before pickup 100% refund, 24–48h 50%, under 24h none (configurable).

Also included:
- **Pilot rides**: Pilots post a trip (date, optional time, minimum fare per person, seats). The owner approves or
  edits it and sets the commission, and it appears on the home page for customers to book.
- **Owner panel**: Routes & fares with a commission/profit calculator, Pilot approval, coupons, feedback, and a
  message log with one-tap WhatsApp.
- **UTT ad banner** and **coupons for customers who booked their flights through UTT**.

## Structure

| Path | What |
|---|---|
| `index.php`, `book.php`, `booking.php`, `feedback.php`, `my-bookings.php`, `login.php`, `pilot-register.php`, `policy.php`, `terms.php`, `privacy.php` | Customer pages |
| `pilot/` | Pilot app: trips, offer a ride, price requests |
| `admin/` | Owner panel |
| `api/` | Fare & coupon lookups, Razorpay webhook |
| `inc/` | PHP core (config, DB, security, notifications, OTP, payments, booking rules). Blocked from the web. |
| `sql/schema.sql` | Database tables (created by `install.php`) |
| `assets/` | CSS, JS (`i18n.js` = Tamil text), logo, UTT ad |

## Run locally

**Windows:** install XAMPP (PHP 8.2+) to `C:\xampp`, then double-click **`start-local.bat`**.
**Mac:** `brew install php`, then `sh start-local.sh`. Step-by-step: appendix of the setup guide.

Manual way:

```bash
cp inc/config.sample.php inc/config.php   # set 'env' => 'local', db driver 'sqlite', app_url 'http://127.0.0.1:8080'
php -S 127.0.0.1:8080
# open http://127.0.0.1:8080/install.php
```

Local mode shows OTPs on screen and writes messages to `storage/*.log` instead of sending them.
