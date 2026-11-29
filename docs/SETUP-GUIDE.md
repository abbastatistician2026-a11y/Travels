# UniGo — Setup guide (Hostinger + messages + email + OTP + payments)

This guide takes you from the code in GitHub to a live, secure UniGo website on your
Hostinger account. Do the steps in order. Total time: about 1–2 hours for the free setup,
plus a few days of waiting for Meta / Razorpay approvals if you add those later.

> **Prices and screens change.** Costs below are approximate, written in late 2026.
> Always check the provider's current pricing page before you sign up.

---

## 0. What you get, and what it costs

| Part | Free way (start here) | Paid upgrade (later) |
|---|---|---|
| Website + database | Included in your Hostinger plan | — |
| Email to owner, customers, Pilots | **Automatic**, through a Hostinger mailbox (included with most plans) | — |
| WhatsApp messages | **One-tap sending** from the owner's *Messages* page (opens WhatsApp with the text ready) | **Automatic** via WhatsApp Cloud API (a few paise per message) |
| Login OTP | **Email OTP** (to the email saved on the account) | WhatsApp OTP (a few paise each) or SMS via MSG91 (needs DLT) |
| Payments | **Direct UPI** to your UPI ID — zero fees; owner checks the transaction ID | **Razorpay** — automatic confirmation; ~2% fee per payment |

Customers **do not need to log in to book**. They type their name and mobile number,
and they get a private link to their booking. So OTP is only needed for *My bookings* and the Pilot app.

---

## 1. Before you start — checklist

- Hostinger **web hosting** plan with PHP and MySQL (Premium, Business or Cloud). A plain "Website Builder" plan will not work.
- A domain connected to Hostinger (for example `unigo.in` or `book.unicorntravelandtourism.com`).
- The owner's email address and WhatsApp number.
- A UPI ID for the business (best: a **business/merchant** UPI ID from your bank, PhonePe Business or Google Pay for Business, so large payments are not limited).

---

## 2. Download the code

1. Open the GitHub repository → branch `claude/upbeat-maxwell-3u9v4o` (or `main` after you merge it).
2. Click **Code → Download ZIP**.
3. Unzip it on your computer. You will see folders like `admin`, `assets`, `inc`, `pilot` and files like `index.php`.

> Later you can deploy straight from GitHub (step 13), so you don't upload by hand each time.

---

## 3. Create the database (Hostinger hPanel)

1. hPanel → **Websites → Manage** (your site) → **Databases → MySQL Databases**.
2. Create a database: name `unigo`, user `unigo`, and a **strong password** (use the generator).
3. Write down the full names Hostinger shows. They look like `u123456789_unigo`. You need:
   - database name, database user, password, host (usually `localhost`).

---

## 4. Create the email mailbox (free, for automatic emails)

1. hPanel → **Emails → Email Accounts** → create `bookings@yourdomain` with a strong password.
2. Note the SMTP settings Hostinger shows: host `smtp.hostinger.com`, port `465` (SSL).
3. hPanel → **Emails → Email deliverability / DNS**: make sure **SPF, DKIM and DMARC** are enabled (Hostinger adds them automatically when the domain's DNS is on Hostinger). This stops your emails landing in spam.

---

## 5. Set PHP version and SSL

1. hPanel → **Advanced → PHP Configuration** → choose **PHP 8.2 or newer**. Make sure the extensions `pdo_mysql`, `curl`, `mbstring` and `openssl` are ticked (they are on by default).
2. hPanel → **Security → SSL** → install the free SSL certificate, then turn on **Force HTTPS**.

---

## 6. Upload the website

1. hPanel → **Files → File Manager** → open `public_html`.
2. Delete the default `default.php` / `index.html` if they exist.
3. Upload the ZIP, right-click → **Extract** into `public_html`. The file `index.php` must be directly inside `public_html` (not inside a sub-folder).
4. Check that these hidden files were uploaded: `.htaccess` (root), `inc/.htaccess`, `sql/.htaccess`, `storage/.htaccess`. (In File Manager, turn on "Show hidden files".)

---

## 7. Create the secret config file (outside the public folder)

The config file holds your passwords. Keep it **one level above `public_html`** so nobody can download it.

1. In File Manager, go **up one folder** from `public_html` (e.g. `/home/u123456789/domains/yourdomain.com/`).
2. Create a new file named **`unigo-config.php`**.
3. Copy everything from `public_html/inc/config.sample.php` into it, then fill in:

```php
'app_url'    => 'https://yourdomain.com',      // no slash at the end
'env'        => 'production',
'app_secret' => '...a long random text, 40+ characters...',
'db' => [ 'driver' => 'mysql', 'host' => 'localhost',
          'name' => 'u123456789_unigo', 'user' => 'u123456789_unigo', 'pass' => 'DB PASSWORD' ],
'owner' => [ 'name' => 'Your name', 'email' => 'you@gmail.com', 'phone' => '9198XXXXXXXX' ],
'mail'  => [ 'from_email' => 'bookings@yourdomain.com', 'from_name' => 'UniGo',
             'smtp_host' => 'smtp.hostinger.com', 'smtp_port' => 465,
             'smtp_user' => 'bookings@yourdomain.com', 'smtp_pass' => 'MAILBOX PASSWORD' ],
'otp'   => [ 'provider' => 'email' ],
'upi'   => [ 'enabled' => true, 'vpa' => 'yourbusiness@okaxis', 'payee' => 'UniGo' ],
```

Phone numbers are written as **country code + number, no + or spaces** (e.g. `919876543210`).

> Can't create files above `public_html`? Save it as `public_html/inc/config.php` instead — the `inc/.htaccess` file blocks it from the web. Outside `public_html` is still safer.

---

## 8. Install (creates tables + your owner login)

1. Open `https://yourdomain.com/install.php`.
2. Enter the owner name, email and a password of 10+ characters → **Install**.
3. **Delete `install.php`** from File Manager straight away.
4. Log in at `https://yourdomain.com/admin/`.

The installer adds sample routes. The airport drop/pickup routes from Lalpet, Chidambaram,
Kattumannarkoil, Sethiathope, Bhuvanagiri and Srimushnam ⇄ Chennai Airport are set to a
**Pilot fare of ₹3,000 per person + 10% commission = ₹3,300 for the customer**. Change any
of them in **Admin → Routes & fares**.

---

## 9. Set your prices (Admin → Routes & fares)

- **Pilot fare** = what the Pilot gets per person. **Commission %** = your margin.
  **Customer fare** = Pilot fare + commission, rounded up to the next ₹10. Edit any of the three and the others update; then **Save**.
- **Profit / seat** shows your earning on each route.
- The **Profit calculator** on the right: type the Pilot fare, seats per trip and trips per month, then
  slide the commission to see customer price, profit per person, per trip and per month, with a 5–30% comparison table.
  You can also type a target customer price to see what commission it means.
- **Apply to all** sets one commission on every route.
- Any trip **without** a route here is not blocked: the customer chooses *Request a price* (Pilots quote, you pick)
  or *Offer my price* (customer names the price to book quickly).
- "Full cab" left empty = customer fare × 4 seats.
- Airports offered to customers are in the config (`airports`). Airport routes must be written exactly like
  `Chennai Airport (MAA)`, `Tiruchirappalli Airport (TRZ)` and so on.

Then **test the whole flow** yourself with your own phone number before you announce it (step 14).

---

## 10. Messages — how they work and how to make them automatic

### What is sent, and to whom

| Event | Customer | Pilot | Owner |
|---|---|---|---|
| New booking | WhatsApp + email: "received, we'll call you" | — | Email with full details + WhatsApp alert |
| Owner confirms | "Confirmed, matching a Pilot" | — | — |
| Pilot matched | Pilot name, number, car + **payment link** | Customer name, number, pickup address, flight | Email with **both** customer and Pilot details |
| Customer submits UPI ID | — | — | "Verify payment" alert |
| Paid | "Travel confirmed" | "Payment received, trip confirmed" | Email |
| Ride completed | **Feedback link** + random **reward coupon** (launch period) | — | — |
| Complaint / low rating | — | — | Email + WhatsApp alert |
| Cancelled | Refund amount per policy | "Trip cancelled" | Email |
| Pilot offers a ride / new Pilot signs up | — | Approval message | Email + WhatsApp alert |

Every message is also saved in **Admin → Messages**.

### Free mode (default)

- **Emails are sent automatically** through your Hostinger mailbox (step 4).
- **WhatsApp messages wait in Admin → Messages.** Tap **Send on WhatsApp** → WhatsApp opens with the
  text and number ready → press send → tap **Done**. It works from the owner's phone browser.

### Automatic WhatsApp (WhatsApp Cloud API by Meta)

1. Create a **Meta Business Portfolio** at business.facebook.com (business name, your details).
2. Go to developers.facebook.com → **My Apps → Create App** → type **Business** → add the **WhatsApp** product.
3. **Add a phone number** for UniGo. It must **not** be in use on the normal WhatsApp app (use a new SIM, or
   delete WhatsApp from that number first). Verify it by SMS/call.
4. **Verify your business** in Business Settings → Security Center (GST/PAN/trade licence). This raises your
   daily message limit.
5. Create a **permanent token**: Business Settings → **System users** → add → give it the WhatsApp app with
   `whatsapp_business_messaging` and `whatsapp_business_management` → **Generate token** (no expiry).
6. In **WhatsApp Manager → Message templates**, create:
   - `unigo_update` — Category **Utility**, language English. Body:
     `UniGo booking {{1}}: {{2}}` (sample values: `UG-AB12CD`, `Your Pilot is Ravi, TN31AB1234. Please pay to confirm.`)
   - `unigo_otp` — Category **Authentication**, with a **Copy code** button. (Only needed for WhatsApp OTP.)
   Wait until both show **Approved**.
7. In `unigo-config.php` fill:
   ```php
   'whatsapp' => [ 'enabled' => true, 'phone_number_id' => '1234567890', 'access_token' => 'EAAG...',
                   'api_version' => 'v21.0', 'template' => 'unigo_update', 'template_lang' => 'en', 'otp_template' => 'unigo_otp' ],
   ```
   (`phone_number_id` is on the app's WhatsApp → API Setup page.)
8. Make a test booking. In Admin → Messages the status should show **sent**. If it shows **failed**, the error
   text tells you why (wrong token, template not approved, etc.).

**Cost:** Meta charges per *template* message. In India, utility and authentication messages cost roughly
₹0.1–0.2 each (check Meta's current rate card). Replies inside 24 hours after a customer messages you are free.
Messages that fail don't cost anything.

### SMS (optional)

Business SMS in India requires **DLT registration** (TRAI) of your company, sender ID and every message
template. Providers like MSG91 handle it. Expect around ₹0.15–0.25 per SMS. WhatsApp is usually cheaper
and better for your customers, so start with WhatsApp.

---

## 11. Login OTP options

Set `'otp' => ['provider' => '...']` in the config:

| Provider | Cost | How |
|---|---|---|
| `email` (default) | Free | OTP goes to the email saved on that Pilot / customer. Pilots enter an email when they register. |
| `whatsapp` | A few paise per OTP | Needs step 10 and the approved `unigo_otp` authentication template. Best for customers. |
| `msg91` | Paid per SMS | Create an OTP template in MSG91 (after DLT), put `authkey` and `template_id` in the config. |

Security built in: 6-digit code, stored encrypted (hashed), valid 5 minutes, max 5 tries, max 3 OTPs per number
per 15 minutes and 10 per device per hour.

---

## 12. Payments

### A. Direct UPI (free — default)

1. Put your business UPI ID in `upi.vpa`.
2. When a Pilot is matched, the customer's booking page shows **Open UPI app to pay** (on phones) and your
   UPI ID. After paying they enter the **12-digit UTR / transaction ID**.
3. You get a "Verify payment" alert. Check your bank/UPI app for that amount and UTR → open the booking →
   **Payment received — confirm travel**. If you can't find it → **Ask customer to pay again**.

### B. Razorpay (automatic — recommended once bookings grow)

1. Sign up at razorpay.com and complete **KYC** (PAN, bank account, business proof, website URL).
   Razorpay checks your site has Terms, Privacy, Refund/Cancellation and Contact details. UniGo
   includes `terms.php`, `privacy.php` and `policy.php`. Have them reviewed for your business.
2. Dashboard → **Account & Settings → API Keys** → generate **Test** keys first.
3. Config:
   ```php
   'razorpay' => [ 'enabled' => true, 'key_id' => 'rzp_test_...', 'key_secret' => '...', 'webhook_secret' => 'make-up-a-long-secret' ],
   ```
4. Dashboard → **Webhooks → Add**: URL `https://yourdomain.com/api/razorpay-webhook.php`, secret = the
   same `webhook_secret`, events **payment.captured** and **order.paid**. (The webhook confirms the booking even
   if the customer closes the browser after paying.)
5. Test with Razorpay's test cards/UPI. When it works, switch to **Live** keys (`rzp_live_...`).
6. Refunds: when a paid Razorpay booking is cancelled, UniGo **refunds automatically** according to the policy.
   UPI refunds are done by you (send the money back, then press **Refund done**).

Security: the amount always comes from the database (never from the browser), the payment signature is
checked with your secret key, and UniGo never sees card numbers or UPI PINs.

**Cost:** no setup or annual fee; around 2% per successful payment (check Razorpay's pricing page; rates differ by method).

---

## 13. Deploy updates from GitHub (optional, recommended)

1. hPanel → **Advanced → Git** → repository URL `https://github.com/<you>/travels.git`, branch, install path `public_html`.
   For a private repository, add the **deploy key** Hostinger shows to GitHub → repo → Settings → Deploy keys.
2. Click **Deploy** whenever you update the code. Your `unigo-config.php` (outside `public_html`) and the
   database are not touched.
3. If a new version adds database tables: upload `install.php` again, log in at `/admin/`, open `/install.php`
   → **Update database** (your data is kept), then delete `install.php` again.

---

## 14. Go-live test (15 minutes)

1. Register a test Pilot at `/pilot-register.php` (use a second phone number + an email you can read).
2. Admin → **Pilots → Approve**. Pilot logs in at `/login.php?role=pilot` with the emailed OTP and turns **online**.
3. Pilot → **Offer a ride** → Admin → **Pilot rides** → set commission → **Approve & publish**. Check it appears on the home page under *Available rides*.
4. As a customer, book: (a) a seat on that ride with **+₹50 extra**, (b) an **airport drop** with a flight number, (c) an unknown route with **Offer my price**.
5. Admin → Bookings → open each → **Confirm** → **Assign Pilot**. Check the emails, and the WhatsApp messages in *Messages*.
6. Pay ₹1–10 by UPI with a test fare (or Razorpay test mode) → verify → **Mark ride completed** → open the customer's
   feedback link → leave a 2-star rating with a complaint → check Admin → **Feedback**.
7. Cancel another booking to see the refund message.
8. Switch the language to **தமிழ்** on a phone and go through the booking form once.

---

## 15. Security checklist

- [ ] `install.php` deleted.
- [ ] `unigo-config.php` is **outside** `public_html` (or in `inc/` with `inc/.htaccess` present).
- [ ] `env` is `production`, `otp.provider` is **not** `dev`.
- [ ] `app_secret`, database, mailbox and owner passwords are long and unique.
- [ ] Force HTTPS is on. Visiting `https://yourdomain.com/inc/config.php` or `/sql/schema.sql` shows **403 Forbidden**.
- [ ] Two-factor login turned on for Hostinger, GitHub, Meta and Razorpay.
- [ ] Hostinger **backups** enabled (hPanel → Files → Backups). Download a database backup weekly.
- [ ] Never commit `unigo-config.php` or `inc/config.php` to GitHub (`.gitignore` already excludes `inc/config.php`).

Already built in: prepared SQL statements (no SQL injection), escaping of everything shown on pages (no XSS),
CSRF tokens on every form, secure session cookies, rate limits on bookings/OTP/logins/coupons, hashed passwords
and OTPs, private random links for each booking, spam-bot trap on forms, security headers.

---

## 16. Everyday use for the owner (main head)

1. **Bookings** page → filter **Requested** → call each customer (📞 button) → **Confirm** (set or adjust fare and Pilot fare).
2. **Match a Pilot** (online Pilots 🟢 and ratings ⭐ are shown; for *request a price* bookings, Pilot **quotes** appear — **Accept & assign**).
3. Customer pays → for UPI, **verify** it. Travel is confirmed automatically for both sides.
4. After the trip, the Pilot (or you) taps **Trip completed** → the customer gets the feedback link and a coupon.
5. Check **Messages** (if WhatsApp is in free mode), **Pilot rides** (approve offers), **Pilots** (approve new drivers) and **Feedback**.
6. **Coupons → UTT flight customer coupon**: when someone booked their flight with UTT, enter their mobile and UTT ref → a one-time coupon is created and sent to them. Bookings where the customer typed a UTT ref show a blue reminder with a shortcut.

---

## 17. Customising

| What | Where |
|---|---|
| Fares, commission, featured routes | Admin → Routes & fares |
| Airports list | config `airports` |
| Cancellation refund tiers (48h 100%, 24–48h 50%, <24h 0%) | config `cancellation` |
| Launch reward coupons end date | config `promo.ride_reward_until` |
| UTT coupon value/validity | config `utt_coupon` |
| UTT ad image / link | replace `assets/img/utt-ad.svg` (same name), link = config `utt_url` |
| Town suggestions, tour packages | `PLACES` and `PACKAGES` in `inc/bookings.php` |
| Tamil text | `assets/js/i18n.js` |
| Colours / layout | `assets/css/style.css` |

---

## 18. Troubleshooting

| Problem | Fix |
|---|---|
| "UniGo is not configured yet" | The config file is missing or in the wrong folder (step 7). |
| White page / error 500 | hPanel → Advanced → PHP Configuration → PHP 8.2+; check `public_html/error_log` or hPanel error logs. Check DB name/user/password. |
| Emails not arriving / in spam | Check mailbox password and SMTP settings; check SPF/DKIM (step 4); see *Admin → Messages → Emails* for the error and **Retry**. |
| "Session expired" when submitting | The page was open too long. Refresh and submit again. |
| OTP "No email is saved" | Add the email to that Pilot/customer, or switch OTP to WhatsApp (step 11). |
| WhatsApp status **failed** | The error shows the reason: token expired → create a permanent System-user token; template not approved → wait/resubmit. |
| Razorpay payment done but booking not paid | Check the webhook URL/secret (step 12-B-4); you can also **Mark as paid** manually with the payment ID. |

---

## 19. Run it on your own computer (optional, for testing)

```bash
cp inc/config.sample.php inc/config.php   # then set env 'local', db driver 'sqlite', app_url 'http://127.0.0.1:8080'
php -S 127.0.0.1:8080
```

Open `http://127.0.0.1:8080/install.php`. In local mode OTPs are shown on screen and messages are written to
`storage/mail.log` and `storage/whatsapp.log` instead of being sent.
