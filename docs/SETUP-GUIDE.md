# UniGo — Complete setup guide for Hostinger Business

This guide walks you through every click, from the code on GitHub to a live and secure UniGo website,
using your **Hostinger Business web hosting** plan.

**How to use this guide**
- Do the parts **in order**. Each step says **Where** to go, **Do** what, what **you should see**, and **if not**, what to fix.
- Keep a notebook or a password manager open. You will create several passwords. Write each one down as you create it.
- Hostinger sometimes renames menus. If a menu name here doesn't match, type the name into the **search box at the top of hPanel** (for example "MySQL", "Git", "SSL").
- Prices are approximate (late 2026). Check each provider's pricing page before you pay.

**Time needed:** about 2 hours for Parts A–H (the free setup). Automatic WhatsApp (Part J) and Razorpay (Part L)
need a few days of approval by Meta and Razorpay. You can add them later; the website works without them.

---

## Contents

- [Part A — What your Business plan gives you](#part-a--what-your-business-plan-gives-you)
- [Part B — Choose UniGo's web address](#part-b--choose-unigos-web-address)
- [Part C — Prepare Hostinger (website, SSL, PHP, database, mailbox)](#part-c--prepare-hostinger)
- [Part D — Put the code on the server](#part-d--put-the-code-on-the-server)
- [Part E — Create the secret config file](#part-e--create-the-secret-config-file)
- [Part F — Install UniGo and log in as owner](#part-f--install-unigo-and-log-in-as-owner)
- [Part G — Set your fares and commission](#part-g--set-your-fares-and-commission)
- [Part H — Go-live test](#part-h--go-live-test)
- [Part I — Messages: free mode](#part-i--messages-free-mode)
- [Part J — Messages: automatic WhatsApp (optional)](#part-j--messages-automatic-whatsapp-optional)
- [Part K — Login OTP options](#part-k--login-otp-options)
- [Part L — Payments: UPI and Razorpay](#part-l--payments-upi-and-razorpay)
- [Part M — Security checklist](#part-m--security-checklist)
- [Part N — Backups and updates](#part-n--backups-and-updates)
- [Part O — Everyday use for the owner](#part-o--everyday-use-for-the-owner)
- [Part P — Changing things later](#part-p--changing-things-later)
- [Part Q — Troubleshooting](#part-q--troubleshooting)
- [Part R — The Unicorn Travel & Tourism website (utt folder)](#part-r--the-unicorn-travel--tourism-website-utt-folder)
- [Part S — December update: what's new & what to do next](#part-s--december-update-whats-new--what-to-do-next)
- [Part T — Replacing the old UniGo site already online](#part-t--replacing-the-old-unigo-site-already-online)
- [Part U — Automatic updates from GitHub (no more copy-pasting)](#part-u--automatic-updates-from-github-no-more-copy-pasting)
- [Part V — Update 3: e-ticket, tracking links, 3 booking types, Excel, app](#part-v--update-3-e-ticket-tracking-links-3-booking-types-excel-app)
- [Appendix — Test UniGo on your laptop first](#appendix--test-unigo-on-your-laptop-first)

---

## Part A — What your Business plan gives you

Your Hostinger **Business** web hosting plan already includes everything UniGo needs:

| UniGo needs | Business plan has it | Used in |
|---|---|---|
| PHP 8.2 or newer | ✅ PHP version selector | C3 |
| MySQL database | ✅ multiple databases | C4 |
| Free SSL (https) | ✅ unlimited free SSL | C2 |
| Email mailbox for sending emails | ✅ email accounts (if hPanel offers a "free" or "included" email option, choose it) | C5 |
| Git deployment from GitHub | ✅ | D1 |
| SSH access (optional) | ✅ | N |
| Daily backups | ✅ | N |
| Several websites in one plan | ✅ UniGo can live next to your UTT site | B |

**What costs money (all optional):**

| Item | Free way (default) | Paid upgrade |
|---|---|---|
| Emails to owner / customers / Pilots | Automatic, through your Hostinger mailbox | — |
| WhatsApp messages | Owner sends each one with **one tap** from the admin *Messages* page | Fully automatic via Meta's WhatsApp Cloud API, about ₹0.1–0.2 per message |
| Login OTP | Sent by **email** | WhatsApp OTP (a few paise each) or SMS (needs DLT registration) |
| Online payment | **Direct UPI** to your UPI ID — no fees; owner checks the transaction ID | **Razorpay** — automatic; about 2% per payment |
| Web address | A subdomain of your UTT domain (free) | A new domain such as `unigo.in` (about ₹800–1,200/year) |

> Customers **don't need to log in to book**. They type their name and mobile number and get a private link to
> their booking. OTP is only used for *My bookings* and for the Pilot app.

---

## Part B — Choose UniGo's web address

Pick **one** option. Write down your choice; you'll use it many times.

| Option | Example address | Cost | Good when |
|---|---|---|---|
| **1. Subdomain of UTT** (recommended to start) | `unigo.unicorntravelandtourism.com` | Free | Your UTT domain is in this Hostinger account (or you can edit its DNS) |
| **2. New domain** | `unigo.in`, `unigocabs.com` | Yearly domain fee | You want a short, separate brand |
| **3. Folder on the UTT site** | `unicorntravelandtourism.com/unigo` | Free | **Not recommended.** It mixes with the UTT website files. |

The rest of this guide calls your address **`YOUR-ADDRESS`** (for example `unigo.unicorntravelandtourism.com`).

---

## Part C — Prepare Hostinger

Log in at **hpanel.hostinger.com**.

### C1. Create the subdomain (or website)

**First, check where your UTT domain lives**

1. Log in at **hpanel.hostinger.com**.
2. Click **Websites** in the top menu (or left menu).
3. Look at the list:
   - ✅ You see **unicorntravelandtourism.com** → your domain is in Hostinger. Follow **"Create the subdomain"** below.
   - ❌ You don't see it → the UTT website is hosted somewhere else. Either ask whoever manages the UTT website to add the
     DNS record in step 9 below, or use **Option 2 (new domain)**.
4. Also click **Domains** (top menu) → if `unicorntravelandtourism.com` is listed there, its DNS is managed by Hostinger and
   the subdomain will work automatically.

**Create the subdomain `unigo.unicorntravelandtourism.com`**

1. hPanel → **Websites** → next to **unicorntravelandtourism.com**, click **Dashboard** (some accounts show **Manage**).
2. You are now inside the UTT site's settings. In the **left sidebar**, click **Domains** to open it, then click **Subdomains**.
   (Can't find it? Click the search box at the top of hPanel, type **subdomain**, and pick **Subdomains**.)
3. You'll see a box **"Create a New Subdomain"**:
   - In the text box type only: `unigo` (the `.unicorntravelandtourism.com` part is already shown next to it).
   - Leave **"Custom folder for subdomain"** **unticked**.
   - Click **Create**.
4. Wait for the green message *"Subdomain created"*. Below, in **List of current subdomains**, you'll see:
   `unigo.unicorntravelandtourism.com` → folder `/public_html/unigo` (the folder name may differ slightly).
5. **Write the folder down.** This is your **SITE FOLDER**. In File Manager its full path is
   `/domains/unicorntravelandtourism.com/public_html/unigo` (older accounts: `/public_html/unigo`).
6. Open **File Manager** (left sidebar → **Files → File Manager**) → `public_html` → you should now see a new empty folder **`unigo`**.
   UniGo's files go in there — **not** among the UTT website's own files.
7. Wait 5–15 minutes, then open `http://unigo.unicorntravelandtourism.com` in your browser. You'll see an empty page, a
   Hostinger placeholder or "Index of /". That's correct: the subdomain works, it's just empty.
8. If it says *"This site can't be reached"*, wait up to 1 hour (new addresses take time to spread).
9. **Only if the UTT domain's DNS is NOT in Hostinger** (step 4 above showed it isn't): the person who manages the domain
   must add this DNS record at their provider (GoDaddy, BigRock, etc.):

   | Type | Name / Host | Value / Points to | TTL |
   |---|---|---|---|
   | A | `unigo` | your Hostinger IP address | default |

   Find your Hostinger IP: hPanel → Websites → UTT site → **Dashboard** → right side panel *"Website details"* /
   *"Plan details"* → **IP address** (looks like `153.92.xxx.xxx`).

> Newer hPanel accounts sometimes make a subdomain a **separate website** in the Websites list, with its own `public_html`.
> That's fine too — then the SITE FOLDER is `/domains/unigo.unicorntravelandtourism.com/public_html`.
> Just use the folder hPanel shows you.

**Option 2 — a new domain instead**

1. hPanel → **Domains → Get a new domain** → search e.g. `unigocabs.in` → buy it (it's added to your account automatically).
2. hPanel → **Websites → Add website** (or **+ Create or migrate a website**) → choose **Empty website / Custom PHP / HTML**
   (**not** WordPress, **not** Website Builder) → select the new domain → finish.
3. Its SITE FOLDER is `/domains/YOUR-DOMAIN/public_html`.

### C2. Turn on SSL (https)

1. **Where:** hPanel → Websites → *your UniGo site* (or the UTT site, for a subdomain) → **Security → SSL**.
2. **Do:** find `YOUR-ADDRESS` in the list → **Install SSL** (free Lifetime SSL). Wait until the status is **Active** (5–30 minutes).
3. **Do:** switch on **Force HTTPS** for that address (in the SSL page, or under **Domains → … → Force HTTPS**).
4. **You should see:** opening `http://YOUR-ADDRESS` automatically goes to `https://YOUR-ADDRESS` with a padlock 🔒.
5. **If not:** SSL can only be issued once the address points to Hostinger (C1 step 5). Wait and press **Install SSL** again.

### C3. Set the PHP version

1. **Where:** hPanel → Websites → *the UniGo site / UTT site* → **Advanced → PHP Configuration**.
2. **Do:** tab **PHP version** → choose **8.2** or **8.3** → **Update**.
3. **Do:** tab **PHP extensions** → make sure these are ticked: `pdo_mysql`, `mysqli`, `curl`, `mbstring`, `openssl`, `json`. (They normally are.) → **Save**.
4. **Note:** for a subdomain this setting is shared with the UTT site. PHP 8.2+ is fine for normal websites; if your UTT site is WordPress, it supports 8.2 too.

### C4. Create the MySQL database

1. **Where:** hPanel → Websites → *site* → **Databases → Management** (older menus: **MySQL Databases**).
2. **Do:** under *Create a new MySQL database and database user*:
   - **Database name:** `unigo`
   - **Username:** `unigo`
   - **Password:** click the **generate** icon to make a strong password → **copy it into your notebook**.
   - Click **Create**.
3. **You should see:** the new database in the list. Hostinger adds a prefix. Write down the exact values:

| Write down | Example |
|---|---|
| Database name | `u123456789_unigo` |
| Database user | `u123456789_unigo` |
| Database password | (the one you generated) |
| Host | `localhost` |

### C5. Create the email mailbox (for automatic emails)

UniGo sends emails from this mailbox to the owner, customers and Pilots.

1. **Where:** hPanel → **Emails** → choose the domain (`unicorntravelandtourism.com` for a subdomain, or your new domain).
   - If hPanel asks you to choose an email plan, choose the **free / included** option that comes with hosting.
2. **Do:** **Create email account** → name `bookings` (so the address is `bookings@unicorntravelandtourism.com`) → strong password → **Create**.
   **Write down** the address and password.
3. **Do:** in the Emails area, open **Configuration settings / Connect apps & devices** (or **Manual configuration**) and confirm:
   - SMTP (outgoing) server: `smtp.hostinger.com`
   - Port: `465`, Security: **SSL/TLS**
4. **Do (important for not landing in spam):** in the Emails area find **Email deliverability / DNS records** and make sure
   **SPF**, **DKIM** and **DMARC** show as **active / connected**. If any is missing, click **Fix / Add record**.
   (If the domain's DNS is outside Hostinger, copy the records shown into your DNS provider.)
5. **Test:** open **Webmail**, send an email from `bookings@…` to your Gmail. It should arrive in the **Inbox**, not Spam.

---

## Part D — Put the code on the server

Choose **D1 (Git, recommended)** or **D2 (ZIP upload)**.

### D1. Deploy from GitHub (recommended — updates become one click)

**Step 1 — Decide the branch.** The code is on branch `claude/upbeat-maxwell-3u9v4o`. You can deploy that branch
directly, or first merge it into `main` on GitHub (Pull request → Merge) and deploy `main`.

**Step 2 — The deploy folder must be empty.**
- hPanel → **Files → File Manager** → open your **SITE FOLDER**.
- If it contains `default.php`, `index.html` or other default files, **delete them** (select → Delete).
  ⚠️ For a subdomain inside the UTT site, only touch the `unigo` folder — never delete files in the UTT site's own `public_html`.

**Step 3 — Private repository? Add Hostinger's key to GitHub.**
1. hPanel → Websites → *site* → **Advanced → Git**.
2. At **Private Git Repository**, click **Generate SSH key** → **copy** the key.
3. In GitHub: open the repository → **Settings → Deploy keys → Add deploy key** → title `Hostinger` → paste → leave
   *Allow write access* **unticked** → **Add key**.

**Step 4 — Create the deployment.**
1. hPanel → **Advanced → Git** → **Create a New Repository**:
   - **Repository:** `git@github.com:abbastatistician2026-a11y/travels.git` (private) or `https://github.com/abbastatistician2026-a11y/travels.git` (public)
   - **Branch:** `claude/upbeat-maxwell-3u9v4o` (or `main`)
   - **Directory:** the part of SITE FOLDER after `public_html/`:
     - SITE FOLDER `…/public_html` (new domain, or a subdomain with its own public_html) → leave **empty**
     - SITE FOLDER `…/public_html/unigo` (subdomain inside the UTT site) → type `unigo`
2. Click **Create**, then **Deploy**.
3. **You should see:** in File Manager, your SITE FOLDER now contains `index.php`, `book.php`, folders `admin`, `assets`, `inc`, `pilot`…

### D2. Upload a ZIP (if you don't use Git)

1. On GitHub: repository → switch to the branch → **Code → Download ZIP**. Save it to your computer.
2. **Unzip** it on your computer. Open the folder; inside is a folder like `travels-claude-upbeat-maxwell-3u9v4o`.
   Open that folder, select **everything inside** and zip **those files** again as `unigo.zip`.
   (So `index.php` is at the top of the ZIP, not inside a sub-folder.)
3. hPanel → **Files → File Manager** → open your **SITE FOLDER** → delete default files → **Upload** → `unigo.zip`.
4. Right-click `unigo.zip` → **Extract** → extract **here** (into the current folder) → then delete `unigo.zip`.

### D3. Check the files (both methods)

In File Manager, turn on **Settings → Show hidden files** (the gear icon). In your SITE FOLDER you should see:

```
.htaccess          ← must be there (hidden file)
index.php  book.php  booking.php  login.php  install.php  …
admin/   api/   assets/   docs/   inc/   pilot/   sql/   storage/
```

and inside `inc/`, `sql/` and `storage/` a hidden `.htaccess` file each. If `.htaccess` files are missing, the upload
skipped hidden files: upload them again from the ZIP.

**Make the `storage` folder writable:** right-click `storage` → **Permissions** → `755`. (Usually already correct.)

---

## Part E — Create the secret config file

This file holds your passwords. It must sit **outside** any public folder so nobody can download it.

### E1. Find the right folder

| Your setup | SITE FOLDER | Put `unigo-config.php` in |
|---|---|---|
| New domain (Option 2) | `/domains/YOUR-DOMAIN/public_html` | `/domains/YOUR-DOMAIN/` (one folder **up**) |
| Subdomain that has its own `public_html` | `/domains/unigo.unicorntravelandtourism.com/public_html` | `/domains/unigo.unicorntravelandtourism.com/` (one folder **up**) |
| Subdomain inside `public_html` (e.g. `/domains/unicorntravelandtourism.com/public_html/unigo`) | as shown | `/domains/unicorntravelandtourism.com/` (**two** folders up — not inside `public_html`) |

UniGo looks in all of these places automatically.

### E2. Create the file

1. File Manager → open `SITE FOLDER/inc/` → right-click `config.sample.php` → **Copy** → paste it into the folder from E1.
2. **Rename** the copy to `unigo-config.php`.
3. Right-click → **Edit**.

### E3. Fill in each setting

Replace the example values. Keep the quotes `' '` and the commas exactly as they are.

| Setting | What to put | Example |
|---|---|---|
| `app_url` | Your full address with `https://`, **no slash at the end** | `'https://unigo.unicorntravelandtourism.com'` |
| `env` | Always `production` on Hostinger | `'production'` |
| `app_secret` | 40–64 random letters and numbers. Use your password manager's generator. Never share it. | `'k8Jd02…'` |
| `db.driver` | `mysql` | `'mysql'` |
| `db.host` | `localhost` | `'localhost'` |
| `db.name`, `db.user`, `db.pass` | From C4 | `'u123456789_unigo'` |
| `owner.name` | Owner's name | `'Abbas'` |
| `owner.email` | Where booking emails go (can be Gmail) | `'owner@gmail.com'` |
| `owner.phone` | Owner's WhatsApp: **91 + 10 digits**, no + or spaces | `'919876543210'` |
| `mail.from_email` / `smtp_user` | The mailbox from C5 | `'bookings@unicorntravelandtourism.com'` |
| `mail.smtp_pass` | Mailbox password from C5 | |
| `mail.smtp_host`, `smtp_port` | `smtp.hostinger.com`, `465` | |
| `otp.provider` | `email` (free) — see Part K | `'email'` |
| `upi.vpa` | Your business UPI ID — see Part L | `'unigo@okaxis'` |
| `razorpay.enabled` | `false` for now | `false` |
| `whatsapp.enabled` | `false` for now | `false` |
| `cancellation` | Refund rules (hours before pickup, %). Default: 48h+ = 100%, 24–48h = 50%, under 24h = 0% | |
| `default_commission` | Your default commission % for new routes | `10` |
| `promo.ride_reward_until` | Last date for automatic "thank-you" coupons | `'2027-01-31'` |
| `utt_coupon` | Discount for UTT flight customers | 10% up to ₹200, valid 60 days |
| `utt_url` | Your UTT website | `'https://unicorntravelandtourism.com/'` |
| `airports` | Airports customers can pick | MAA, TRZ, PNY, IXM, CJB, BLR |

4. Click **Save**.

### E4. Check it

Open `https://YOUR-ADDRESS/` in your browser.
- **You should see:** the UniGo home page (the routes list is empty until Part F). An error such as "Table not found" is **normal** at this point.
- **If you see** *"UniGo is not configured yet"*: the file name or folder is wrong (E1). The file must be called exactly `unigo-config.php`.
- **If you see** *"Access denied for user"*: the database name/user/password in the file doesn't match C4.
- **If the page is blank / error 500:** see [Part Q](#part-q--troubleshooting).

---

## Part F — Install UniGo and log in as owner

1. Open `https://YOUR-ADDRESS/install.php`.
2. **Do:** enter **Owner name**, **Owner email** (this is your admin login) and a **password of at least 10 characters**
   (store it in your password manager) → **Install**.
3. **You should see:** "✅ UniGo is installed".
4. **Do immediately:** File Manager → SITE FOLDER → right-click **`install.php` → Delete**.
5. Open `https://YOUR-ADDRESS/admin/` → log in with the owner email and password.
6. **You should see:** the owner panel with the menu *Bookings · Messages · Pilot rides · Pilots · Routes & fares · Coupons · Feedback*.
7. Bookmark `https://YOUR-ADDRESS/admin/` on the owner's phone (in Chrome: ⋮ → **Add to Home screen**). It then works like an app.

The installer adds starting routes:
- **Airport (Chennai MAA) ⇄** Lalpet, Chidambaram, Kattumannarkoil, Sethiathope, Bhuvanagiri, Srimushnam:
  **Pilot fare ₹3,000 per person + 10% = ₹3,300 customer fare**
- Sample routes to Chennai and Puducherry. Change or delete them in Part G.

---

## Part G — Set your fares and commission

**Where:** owner panel → **Routes & fares**.

### G1. How fares work

- **Pilot fare** — what the Pilot receives **per person** (e.g. ₹3,000 for the airport).
- **Commission %** — your margin.
- **Customer fare** — what the customer pays = Pilot fare + commission, **rounded up to the next ₹10**.
- **Profit / seat** — your earning per person on that route.
- **Full cab** — price for booking the whole car. Leave empty and UniGo uses customer fare × 4.
- **Home** ticked = the route is shown on the home page. **On** unticked = the route is switched off.
- A route works **in both directions** (Lalpet → Airport is also Airport → Lalpet).

### G2. Edit a route

1. Change the **Pilot fare** or **Commission %** — the **Customer fare** and **Profit** update instantly.
   Or type a **Customer fare** and the commission % is worked out for you.
2. Click **Save** on that row.

### G3. Add a route

1. Use the last row: **From**, **To** (pick from the suggestions), Pilot fare, Commission %, Time (e.g. `~5 hrs`).
2. Click **+ Add**.
3. Airport names must be typed exactly as the site uses them:
   `Chennai Airport (MAA)`, `Tiruchirappalli Airport (TRZ)`, `Puducherry Airport (PNY)`, `Madurai Airport (IXM)`,
   `Coimbatore Airport (CJB)`, `Bengaluru Airport (BLR)`.

### G4. Use the profit calculator (right side)

1. **Pilot fare per person:** e.g. `3000`.
2. **Seats sold per trip:** e.g. `4`. **Trips per month:** e.g. `20`.
3. Move the **Commission** slider. You see: customer price, profit per person, profit per trip and **profit per month**,
   plus a table comparing 5% to 30%.
4. **Target price:** type the customer price you want (e.g. `3500`) to see what commission that means.
5. When happy, set that commission on the route(s). **Apply to all** sets one commission for every route.

### G5. Trips that have no route

Customers can still book **any** place. If no route exists, they choose:
- **Request a price** — Pilots send you quotes; you pick one and add your commission; or
- **Offer my price** — the customer names a price to book quickly.

---

### G6. Rides, prices & privacy switches (Admin → Site settings)

These work on the website **and** in both apps at once. Defaults are in brackets.

| Switch | What it does |
|---|---|
| **UniGo commission** (₹0) | ₹ per seat or % of the Pilot's price, added on top of Pilot rides and Pilot quotes. Passengers never see the word "commission" — only one price. |
| **Launch offer** (on) | Waives the commission. If a commission is set, passengers see the regular price crossed out next to the offer price. Off = only the full price, no breakdown. |
| **Auto-confirm bookings on Pilot rides** (off) | A booking on a Pilot's ride is matched to that Pilot at once, and both get each other's trip details. |
| **Show the Pilot's mobile number** (off) | Off = passengers see "Call UniGo" everywhere (site, app, e-ticket, emails, WhatsApp). |
| **Seat selection** (off) | Pilots can set a price per seat; passengers pick their seats. |

Other ride rules: Sedan rides take up to 4 passengers, SUV up to 7. Passengers can join a Pilot's ride **on the way**
(e.g. a town between Lalpet and Chennai Airport): the price is per km in the same proportion as the full ride,
and the Pilot accepts or changes it (Pilot app → My rides, or you can do it on the booking page in admin).

## Part H — Go-live test

Do this once with real phones before announcing UniGo. Use **two phone numbers** (one as Pilot, one as customer)
and **email addresses you can open**.

| # | Do | Check |
|---|---|---|
| 1 | Open `https://YOUR-ADDRESS/pilot-register.php`, register a test Pilot **with an email** | Owner gets "New Pilot application" email |
| 2 | Owner panel → **Pilots** → **Approve** | Pilot appears as approved |
| 3 | `https://YOUR-ADDRESS/login.php?role=pilot` → Pilot's mobile → **Send OTP** | OTP arrives by email → Pilot app opens |
| 4 | Pilot app → switch **online** → **Offer a ride** (Lalpet → Chennai, tomorrow, ₹800, 3 seats) | Owner gets the "ride offered" email |
| 5 | Owner → **Pilot rides** → set commission → **Approve & publish** | Ride shows on the home page under *Available rides* |
| 6 | As a customer (another phone), book **a seat on that ride**, add **+₹50** | Booking page appears with status *Requested*; owner gets email with customer's number |
| 7 | Book an **Airport → Drop** from Chidambaram to Chennai (MAA), with flight details and a UTT ref | Pickup time is suggested; fare ₹3,300 |
| 8 | Book an unknown route (e.g. Srimushnam → Tirupati) with **Offer my price** | Pilot sees it under **Price requests** and can quote |
| 9 | Owner → **Bookings** → open the airport booking → **Call customer** → **Confirm booking** → **Assign Pilot** | Customer gets Pilot details + payment link; Pilot gets customer details; owner gets email with both |
| 10 | Customer pays a **small test amount** by UPI (temporarily set the fare to ₹1 in *Edit details*) → enters UTR | Owner sees *Payment being verified* |
| 11 | Owner → **Payment received — confirm travel** | Customer and Pilot get "Travel confirmed" |
| 12 | Pilot app → **Trip completed** (after pickup time) or owner → **Mark ride completed** | Customer gets the **feedback link** and a **coupon** |
| 13 | Customer gives 2 stars + a complaint | Owner gets a complaint alert; shows in **Feedback** |
| 14 | Cancel another booking from the customer's booking page | Refund message per the policy |
| 15 | Switch the site to **தமிழ்** on a phone and go through the booking form | All labels in Tamil |
| 16 | Owner → **Messages** | Every message is listed |

If everything works, the site is ready. Share `https://YOUR-ADDRESS` and `https://YOUR-ADDRESS/pilot-register.php`.

---

### G7. Own prices, Pilot money, "Guide me" and themes

**Prices both ways.** Passengers can name their own price for **any** trip (also fixed fares and Pilot rides). Pilots see every price **in their hand** — UniGo's share (Site settings → Rides, prices & privacy) is taken off first. When a Pilot sends a price, the passenger sees it **with** the share added. During the launch offer both amounts are the same. Both sides always see the **normal price** as a guide: passengers see the total payable, Pilots see the in-hand amount. An own price on a Pilot ride waits for that Pilot to accept or change it (Pilot app → My rides).

**Passenger privacy.** Pilots never see the passenger's name or number unless you tick **Show the passenger's name and number to Pilots** (off by default). Pilots get the pickup / drop points and a "Call UniGo" button instead. WhatsApp texts to Pilots follow the same switch.

**Pilot money (Pilot app → My money, website Pilot panel → My money).** Rides done, passengers picked, total earned and the overall rating (never per passenger). After a trip a Pilot can add costs (diesel, service, toll, food, other) — optional — to see the profit for this month and all time. Only the Pilot sees these numbers.

**Rating passengers.** After a trip the Pilot can give the passenger 1–5 stars. Only you see it: on the booking page ("Pilot rated passenger") and as "⭐ x from Pilots" next to the customer. A rating of 1–2 stars also sends you a WhatsApp alert.

**Saved prices.** When a Pilot offers a ride on a route they used before, their last price per seat (and seat prices) are filled in; they can change them.

**"Guide me" (hidden).** Tick **"Guide me" price tips for Pilots** in Site settings → Rides, prices & privacy when enough trips and costs are recorded. Pilots then get a suggested price per seat from what similar trips were done for and the normal price, never below their own cost per km plus a profit.

**Theme.** The website and both apps follow the phone's light / dark setting by default. People can switch: website — the 🌓 button at the top; apps — Account → Theme (Same as phone / Light / Dark). The admin pages stay light.

## Part I — Messages: free mode

This is how UniGo works out of the box.


### I1. What gets sent automatically

| Event | Customer | Pilot | Owner |
|---|---|---|---|
| New booking | "Received, we'll call you" + link | — | **Email** with all details + WhatsApp alert |
| Owner confirms | "Confirmed, matching a Pilot" | — | — |
| Pilot matched | Pilot name, number, car + **payment link** | Customer name, number, pickup, flight | **Email with both** |
| UPI transaction ID submitted | — | — | "Verify payment" alert |
| Paid | "Travel confirmed" | "Payment received" | Email |
| Ride completed | **Feedback link** + **reward coupon** (until the promo date) | — | — |
| Complaint / low rating | — | — | Email + WhatsApp alert |
| Cancelled | Refund amount | "Trip cancelled" | Email |
| New Pilot / ride offer | — | Approval message | Email + WhatsApp alert |

- **Emails** go out automatically (to the customer only if they typed an email).
- **WhatsApp messages** wait in the owner panel → **Messages** (the menu shows a count).

### I2. Sending WhatsApp messages with one tap

1. Owner panel → **Messages** → tab **WhatsApp to send**.
2. Tap **Send on WhatsApp** → WhatsApp opens with the number and text ready → tap **Send** in WhatsApp.
3. Come back → tap **Done**.

Tip: use **WhatsApp Business** (free app) on the owner's phone, with the UniGo business name and logo, so messages look official.

---

## Part J — Messages: automatic WhatsApp (optional)

Do this when sending by hand takes too much time. You need: a phone number **not** registered on the WhatsApp app,
your business documents (GST or Udyam certificate, PAN, address proof), and about 1–3 days for Meta's approvals.

### J1. Meta Business account
1. Go to **business.facebook.com** → **Create account** → business name `UniGo` (or `Unicorn Travel & Tourism`), your name, business email.
2. **Business settings → Business info**: fill in address, phone and website (`https://YOUR-ADDRESS`).

### J2. Create the app
1. Go to **developers.facebook.com** → log in with the same Facebook account → **My Apps → Create App**.
2. Use case: **Other** → app type **Business** → name `UniGo Messages` → connect your business account → **Create**.
3. On the app dashboard, find **WhatsApp** → **Set up**.

### J3. Add the UniGo phone number
1. **WhatsApp → API Setup → Add phone number**.
2. Display name: `UniGo` (must match your business; Meta reviews it). Category: **Travel and transportation**.
3. Enter the number → verify by SMS or call.
   - The number **must not be active** on the WhatsApp or WhatsApp Business app. Use a new SIM, or delete the
     WhatsApp account on that number first (WhatsApp → Settings → Account → Delete account).
4. Copy the **Phone number ID** shown on API Setup (a long number) into your notebook.

### J4. Verify the business
1. **Business settings → Security Center → Start verification** → upload GST/Udyam/registration + address proof.
2. Wait for approval (often 1–3 days). Until then you can send to a few test numbers only.

### J5. Permanent access token
1. **Business settings → Users → System users → Add** → name `unigo-server`, role **Admin**.
2. **Assign assets** → **Apps** → `UniGo Messages` → full control. Also assign your **WhatsApp account**.
3. **Generate new token** → app `UniGo Messages` → expiry **Never** → permissions
   `whatsapp_business_messaging` and `whatsapp_business_management` → **Generate** → copy it into your notebook (it is shown only once).

### J6. Message templates
1. Go to **WhatsApp Manager** (business.facebook.com → WhatsApp accounts → *Manage templates*) → **Create template**.
2. Template 1 (booking updates):
   - Category **Utility**, name `unigo_update`, language **English**.
   - Body: `UniGo booking {{1}}: {{2}}`
   - Sample for {{1}}: `UG-AB12CD`; sample for {{2}}: `Your Pilot is Ravi, TN31AB1234. Please pay to confirm your travel.`
   - **Submit**.
3. Template 2 (only if you want WhatsApp OTP): Category **Authentication**, name `unigo_otp`, language English,
   code delivery **Copy code** → **Submit**.
4. Wait until both show **Active / Approved** (minutes to a day). If rejected, read the reason, edit and resubmit.

### J7. Switch it on in UniGo
Edit `unigo-config.php`:

```php
'whatsapp' => [
    'enabled'         => true,
    'phone_number_id' => 'PASTE PHONE NUMBER ID',
    'access_token'    => 'PASTE PERMANENT TOKEN',
    'api_version'     => 'v21.0',
    'template'        => 'unigo_update',
    'template_lang'   => 'en',
    'otp_template'    => 'unigo_otp',
],
```

### J8. Test
Make a test booking → owner panel → **Messages** → tab **WhatsApp sent**: status should be **sent**.
If **failed**, the red error text says why (wrong token, template not approved, number not verified…).

### J9. Payment to Meta
WhatsApp Manager → **Payment settings** → add a card. Meta charges per template message (roughly ₹0.1–0.2 each in
India; check Meta's current rate card). Replies inside 24 hours after a customer writes to you are free.

---

## Part K — Login OTP options

Set in the config: `'otp' => ['provider' => '...']`.

| Provider | Cost | Who receives it | Setup |
|---|---|---|---|
| `email` (default) | Free | The email saved on that Pilot / customer | Nothing more. Pilots enter an email when registering. Customers have one if they gave it while booking. |
| `whatsapp` | A few paise per OTP | Anyone with WhatsApp | Part J + approved `unigo_otp` template |
| `msg91` | Paid per SMS | Any mobile | MSG91 account + **DLT registration** (company, sender ID, OTP template) → put `authkey` and `template_id` in the config |

**Recommendation:** start with `email` (Pilots), and move to `whatsapp` once Part J is done (best for customers).

Built-in protection: 6-digit code, stored hashed, valid 5 minutes, maximum 5 tries, maximum 3 OTPs per number per
15 minutes and 10 per device per hour. Never set `dev` on the live site (it is refused anyway).

---

## Part L — Payments: UPI and Razorpay

### L1. Direct UPI (free — works from day one)

**Set up**
1. Get a **business/merchant UPI ID** (better limits and a business name on the payment screen):
   - your bank's current account UPI, **or** the **PhonePe Business** / **Google Pay for Business** / **Paytm for Business** app.
2. Put it in the config: `'upi' => ['enabled' => true, 'vpa' => 'yourid@bank', 'payee' => 'UniGo'],`

**How it works**
1. After a Pilot is matched, the customer's booking page shows **Open UPI app to pay** (opens GPay/PhonePe with the
   amount filled) and your UPI ID.
2. After paying, the customer types the **12-digit UTR / transaction ID** → **I have paid**.
3. You get a "verify payment" alert → check your bank/UPI app for the amount and UTR →
   owner panel → booking → **Payment received — confirm travel**. If you can't find it → **Ask customer to pay again**.
4. Refunds: send the money back by UPI → booking → **Refund done** (the customer is told).

### L2. Razorpay (automatic confirmation and refunds)

**1. Account and KYC**
1. Sign up at **razorpay.com** → *Sign up* → business type (Proprietorship / Partnership / Pvt Ltd).
2. Complete KYC: PAN, business proof (GST/Udyam/shop licence), bank account, owner's Aadhaar/PAN.
3. Website details: enter `https://YOUR-ADDRESS`. Razorpay checks your site has these pages — UniGo already has them:
   - Terms: `https://YOUR-ADDRESS/terms.php`
   - Privacy: `https://YOUR-ADDRESS/privacy.php`
   - Refund / cancellation: `https://YOUR-ADDRESS/policy.php`
   - Contact: shown in the footer (from your config)
   Have the Terms and Privacy text reviewed for your business first.

**2. Test keys**
1. Razorpay Dashboard → switch to **Test mode** → **Account & Settings → API Keys → Generate key**.
2. Copy **Key ID** (`rzp_test_…`) and **Key Secret**.

**3. Webhook** (confirms the booking even if the customer closes the browser after paying)
1. Dashboard → **Account & Settings → Webhooks → Add new webhook**.
2. URL: `https://YOUR-ADDRESS/api/razorpay-webhook.php`
3. Secret: make up a long random text → copy it.
4. Events: tick **payment.captured** and **order.paid** → **Create**.

**4. Config**
```php
'razorpay' => [
    'enabled'        => true,
    'key_id'         => 'rzp_test_…',
    'key_secret'     => '…',
    'webhook_secret' => 'the webhook secret',
],
```

**5. Test**
Repeat test 9–11 from Part H. On the booking page tap **Pay online** → use Razorpay's **test card or test UPI**
(listed in Razorpay docs under "Test card details") → the booking becomes **Travel confirmed** by itself.
Cancel a paid test booking → the refund is created automatically in Razorpay.

**6. Go live**
Once KYC is approved: Dashboard → **Live mode** → generate **live keys** (`rzp_live_…`) → create the webhook again in
Live mode → update the config. Keep UPI enabled as a second option, or set `upi.enabled` to `false`.

**Cost:** no setup or yearly fee; about 2% per successful payment (check Razorpay's pricing; it differs by payment method).
UniGo never sees card numbers or UPI PINs — Razorpay handles them.

---

## Part M — Security checklist

Tick each one. Open the links in a private/incognito window.

| ✔ | Check | How |
|---|---|---|
| ☐ | `install.php` is deleted | `https://YOUR-ADDRESS/install.php` shows "Not found" |
| ☐ | Config is outside public folders | `https://YOUR-ADDRESS/unigo-config.php` shows "Not found" |
| ☐ | Private folders are blocked | `https://YOUR-ADDRESS/inc/config.sample.php`, `/sql/schema.sql`, `/storage/` and `/docs/SETUP-GUIDE.md` all show **403 Forbidden** |
| ☐ | HTTPS is forced | `http://YOUR-ADDRESS` jumps to `https://` |
| ☐ | Live settings | config: `env` = `production`, `otp.provider` ≠ `dev` |
| ☐ | Strong, unique passwords | owner login, database, mailbox, `app_secret` — all different, 12+ characters |
| ☐ | Two-step login on | Hostinger (Account → Security → **Two-factor authentication**), GitHub, Meta, Razorpay, the owner's email |
| ☐ | Secrets never on GitHub | never upload `unigo-config.php` or `inc/config.php` to GitHub |
| ☐ | Only the owner knows the admin login | create a separate login per staff member if needed (ask a developer) |

Built in: protection against SQL injection, cross-site scripting and form forgery (CSRF); secure cookies; rate limits
on bookings, OTPs, logins and coupons; hashed passwords and OTPs; unguessable private booking links; a spam-bot trap on forms;
security headers; server-side checking of every Razorpay payment.

---

## Part N — Backups and updates

### N1. Backups (Business plan = daily backups)
1. hPanel → **Files → Backups**: daily automatic backups of files and databases are kept for you.
2. **Extra copy weekly:** Backups → **Databases** → choose `u123456789_unigo` → **Download**. Keep it on Google Drive.
3. Also keep a copy of `unigo-config.php` somewhere safe (password manager or encrypted drive).
4. **Restore:** Backups → choose a date → **Restore** files or database.

### N2. Update the website to a new version
1. Get the new code onto the deployed branch on GitHub (merge the pull request).
2. hPanel → **Advanced → Git** → **Deploy** (or turn on **Auto deployment** and add the webhook it shows to GitHub → Settings → Webhooks).
3. Your config file (outside the site folder) and your database are **not** touched.
4. If the release notes say *"new database tables"*: put `install.php` back (it comes with the deploy), log in at `/admin/`,
   open `/install.php` → **Update database** (your data is kept) → delete `install.php` again.

### N3. SSH (optional, for developers)
hPanel → **Advanced → SSH Access** → enable → connect with the shown command. Useful for `git pull` or checking logs.

---

## Part O — Everyday use for the owner

**Morning (5 minutes)**
1. **Bookings** → **Requested**: call each customer with 📞 → **Confirm booking** (adjust fare / Pilot fare / seats if needed).
2. **Match a Pilot**: 🟢 = online, ⭐ = rating. For *request a price* bookings, Pilot quotes appear → **Accept & assign**.
3. **Pilot rides**: approve or edit new ride offers.
4. **Pilots**: call new applicants, check their documents (licence, RC, insurance, permit, police verification) → **Approve**.

**During the day**
5. **Payments to verify** (UPI): check the bank app → **Payment received**.
6. **Messages** (free mode): send pending WhatsApp messages.

**After trips**
7. Make sure trips are marked **completed** (Pilots can do it; you can too) → customers get the feedback link and coupon.
8. **Feedback**: read complaints and call the customer/Pilot when needed.

**For UTT flight customers**
9. When a booking shows a UTT flight reference (blue box), or UTT sends you a customer: **Coupons → UTT flight customer coupon**
   → mobile + UTT ref → **Create & send coupon**.

**Profit:** the Bookings page shows **Profit this month**; each booking shows **UniGo profit** (customer total − Pilot fare).

---

## Part P — Changing things later

| What | Where |
|---|---|
| Fares, commission, routes on the home page | Owner panel → Routes & fares |
| Contact cards (WhatsApp, phone, Instagram, Facebook…), announcement bar, home headline, footer text, flight-ticket ad | Owner panel → **Website** |
| Pilot ride prices | Owner panel → Pilot rides |
| Coupons (festival offers etc.) | Owner panel → Coupons → Create a coupon |
| Airports list | config `airports` |
| Refund rules | config `cancellation` |
| End date of reward coupons | config `promo.ride_reward_until` |
| UTT coupon value | config `utt_coupon` |
| UTT advert image | replace `assets/img/utt-ad.svg` (same name; a `.jpg` needs a one-line change in `inc/layout.php`) |
| Town suggestions, tour package names | `PLACES`, `PACKAGES` in `inc/bookings.php` |
| Tamil wording | `assets/js/i18n.js` |
| Colours, fonts | `assets/css/style.css` |
| Contact number / email in the footer | config `owner.phone`, `mail.from_email` |

After editing a file in File Manager, simply reload the page. (If you deploy with Git, make the change on GitHub
instead, otherwise the next deploy overwrites it.)

---

## Part Q — Troubleshooting

| You see | Cause and fix |
|---|---|
| "UniGo is not configured yet" | `unigo-config.php` is missing, misnamed or in the wrong folder (Part E1). |
| White page or "500 Internal Server Error" | 1) PHP version below 8.2 → C3. 2) A typo in the config (missing quote or comma) → open it and compare with `config.sample.php`. 3) See the exact error: File Manager → SITE FOLDER → `error_log`, or hPanel → **Advanced → Error logs**. |
| "Access denied for user" / "Unknown database" | Database name, user or password in the config doesn't match C4. Copy them again (with the `u123456789_` prefix). |
| "Table … doesn't exist" | `install.php` hasn't been run yet (Part F). |
| Page looks unstyled (no colours) | `app_url` is wrong (must be exactly `https://YOUR-ADDRESS`, no slash at the end). |
| Emails not arriving | Owner panel → Messages → **Emails** tab shows the error → check the mailbox password / `smtp_user`; press **Retry**. |
| Emails go to Spam | Turn on SPF, DKIM, DMARC (C5 step 4). Send a few test emails and mark them **Not spam**. |
| "Session expired" after submitting a form | The page was open a long time. Go back, refresh, submit again. |
| OTP: "No email is saved for this number" | That Pilot/customer has no email. Add one (ask a developer), or switch OTP to WhatsApp (Part K). |
| WhatsApp status "failed" | Read the error: expired token → make a permanent System-user token (J5); template not approved → J6. |
| Razorpay paid but booking not confirmed | Check the webhook URL and secret (L2 step 3). You can confirm by hand: booking → **Mark as paid** with the Razorpay payment ID. |
| Customer says the booking link doesn't open | Links are private; ask them to use the latest WhatsApp/email message, or find the booking in the owner panel and send the link from there. |
| Site is slow | hPanel → **Performance → Cache manager**: keep cache **off** for UniGo pages (they are live data), or exclude `/admin/`, `/pilot/`, `/booking.php`. |

---

## Part R — The Unicorn Travel & Tourism website (utt folder)

The `utt/` folder in the repository is your **main website** (`unicorntravelandtourism.com`), rebuilt from your
old `index.html` with the same design, plus:

- Every enquiry (booking desk: flights, holidays, visa, train, bus, Umrah · "Book now" buttons · callback form) is
  **saved** and **emailed** to your Holidays@ inbox (visa enquiries to Visas@), and the customer gets an automatic reply
  with a reference number like `UT-AB12CD`. (The old site showed *made-up* flight results and didn't really send emails. Both are fixed.)
- An **admin panel** at `/admin/` to manage enquiries and **edit everything**: texts, contacts & social media, packages,
  visa cards, Umrah packages, photos, logo, video, and the UniGo ad.
- **UniGo cross-promotion:** a "🚖 UniGo Taxi" menu item and ad. After a flight or Umrah enquiry, the customer gets a
  link to book their airport taxi on UniGo with the UTT reference filled in (for the coupon).
- Your new logo, and the site loads faster (pre-built styles instead of the Tailwind CDN script).

UniGo stays on `unigo.unicorntravelandtourism.com` (Parts C–H). Both sites can use **the same database**. UTT's
tables all start with `utt_`.

### R1. Back up the current website (5 minutes — do this first!)
1. hPanel → Websites → **unicorntravelandtourism.com** → **Files → File Manager** → open `public_html`.
2. Select the old site files (`index.html`, `logo.png`, `tab_icon.png`, `video.mp4`, anything else that's yours, but **not**
   the `unigo` folder) → right-click → **Compress** → `old-site-backup.zip` → right-click it → **Download**.
3. Keep **`video.mp4`** where it is. The new site plays `video.mp4` from this same folder.
4. Rename the old `index.html` to `index-old.html` (right-click → Rename). The new site uses `index.php`.

### R2. Upload the new site
1. GitHub → repository → branch `claude/upbeat-maxwell-3u9v4o` → **Code → Download ZIP** → unzip on your computer.
2. Open the unzipped folder → open the **`utt`** folder → select **everything inside it** (including the hidden
   `.htaccess`: on Windows turn on *View → Hidden items*; on Mac press **Cmd + Shift + .**) → compress to `utt-site.zip`.
3. File Manager → `public_html` → **Upload** `utt-site.zip` → right-click → **Extract** here → delete the ZIP.
4. You should now see in `public_html`: `index.php`, `enquire.php`, `install.php`, `.htaccess`, folders `admin`, `assets`,
   `inc`, `sql`, `storage`, `tools`, `uploads`, next to your `unigo` folder and `video.mp4`.

> Why not Git here? Hostinger's Git tool deploys the whole repository, and UTT is one folder of it. The ZIP way keeps it simple.
> (When you deploy UniGo with Git, its copy of `utt/` is blocked automatically and does nothing.)

### R3. Create the UTT config file
1. File Manager → go **up** from `public_html` to `/domains/unicorntravelandtourism.com/` (the same folder where
   `unigo-config.php` is, if you followed Part E).
2. Copy `public_html/inc/config.sample.php` there and rename it **`utt-config.php`**. Edit it:

| Setting | Put |
|---|---|
| `app_url` | `https://unicorntravelandtourism.com` (no slash at the end) |
| `app_secret` | a new long random text (different from UniGo's) |
| `db` | **the same** database name / user / password as UniGo (from Part C4), or a new database if you prefer |
| `owner.email`, `owner.phone` | fallback contact, e.g. `Holidays@unicorntravelandtourism.com`, `919677740015` |
| `mail.*` | your **Holidays@** mailbox: `smtp_user` = `Holidays@unicorntravelandtourism.com`, `smtp_pass` = its password (hPanel → Emails). If the mailbox doesn't exist yet, create it as in C5. |

### R4. Install and log in
1. Open `https://unicorntravelandtourism.com/install.php` → enter your name, admin email and a password (10+ characters) → **Install**.
   This copies your old site's packages, visa cards, Umrah packages and contacts into the database.
2. **Delete `install.php`** (File Manager).
3. Go to `https://unicorntravelandtourism.com/admin/` and log in **with your UniGo owner email and password** (one login for both sites). Bookmark it (or add it to your phone's home screen).
   Forgot it? Click **Forgot password?**: a reset link goes to the owner email, and the new password works on both sites.

### R5. Check your content in the admin
- **Contacts**: WhatsApp +91 96777 40015, phone, Holidays@ and Visas@ emails, Instagram and the Lalpet address are already
  there. Add Facebook, YouTube etc. with **Add a contact**. Untick **Show** to hide one, or **Remove** to delete it.
  The first WhatsApp entry is used for the green WhatsApp button, and the first two emails show in the top bar.
- **Website texts**: open each group, change what you like, then **Save all changes**. Empty boxes use the original text.
  Here you can also set the **enquiry inboxes**, turn sections on/off (partner strip, video, Umrah, UniGo ad, currency
  switcher), add an **announcement bar**, and upload a new **logo**, video cover or about-us photo.
- **Packages & visas**: tabs for *Holiday packages*, *Visa cards* and *Umrah packages*. Click an item to edit it
  (title, description, category = filter button, duration, price, highlights one per line, photo upload or link),
  untick **Show on website** to hide it, or add a new one at the bottom. **Order** decides the position (lower = first).
- **Video**: the site plays `video.mp4` in the website folder. To change it, upload a new `video.mp4` with File Manager
  (replacing the old one), or use *Website texts → Video reel* (small videos can be uploaded there).
- **UniGo ad**: *Website texts → UniGo taxi ad*. Set **UniGo website address** to your UniGo address
  (e.g. `https://unigo.unicorntravelandtourism.com/`).

### R6. Test it (10 minutes)
1. On the website, Booking Desk → Flights → enter a destination → **Get Flight Fares** → fill in name and phone (use your
   own email) → **Send Enquiry**. You should see a reference like `UT-AB12CD` and a UniGo taxi box.
2. Check that the **Holidays@** inbox received the enquiry email and your own email received the automatic reply.
3. Admin → **Enquiries** → open it → try the **WhatsApp** / **Call** buttons, change **Status**, add a **Quoted price** and a note,
   and try the **Quick WhatsApp messages**.
4. Try a **Visa** enquiry. It should arrive in the **Visas@** inbox.
5. Phone check: open the site on your phone, switch dark mode (moon icon) and try the currency selector.
6. Security check (each should show **403 Forbidden**): `/inc/config.sample.php`, `/sql/schema.sql`, `/storage/`, `/tools/`.

### R7. Daily use
- New enquiries show a number on **Enquiries**. Open one → call/WhatsApp → set the status *Contacted → Quote sent → Booked*.
- When a **flight is booked**, add the PNR in **Booking ref / PNR**, then use **🚖 open UniGo admin → Coupons** to give
  the customer their UniGo airport-taxi coupon, and send them the **UniGo taxi** quick message.
- Enquiry emails go to the inboxes set in *Website texts → Enquiry inboxes*. If an email fails, the enquiry still
  appears in the admin with a red "email failed" badge, so nothing is lost.

### R8. Changing the design later (developers)
The page styles are pre-built into `assets/css/tailwind.css`. Text, photo and price changes **don't** need a rebuild.
Only if someone changes the HTML classes in `index.php`, rebuild from the `utt` folder:

```bash
npx tailwindcss@3 -c tools/tailwind.config.js -i tools/tailwind.in.css -o assets/css/tailwind.css --minify
```

---

## Part S — December update: what's new & what to do next

### S1. What changed
| Area | What's new |
|---|---|
| **Logo** | The UNIGO logo from your poster (header, footer with Tamil tagline, browser icon). Sharing the site on WhatsApp shows your poster. |
| **Fares** | Your 30 Chennai Airport (MAA) fares are built in (Pondy ₹2,500+150 … Lalpet ₹3,000+150 … Trichy ₹5,500+300). The public site shows **no price list**, only a "from ~₹X/km per seat · minimum charge may apply" card. The exact fare appears when a customer picks their town. |
| **Launch promotion** | Commission is waived: customers see the regular fare crossed out (~~₹3,150~~) and pay the Pilot fare ending in 9 (**₹2,999**). Switch this off any time in **Routes & fares**. Note: ending in 9 means the customer pays ₹1 less than the Pilot fare per seat during the promotion. |
| **Airport bookings** | Flight number is optional. Flight date & time are required. Pickup must be **before departure** (drop) / **after arrival** (pickup), checked on the page and on the server. A "pickup time may vary by about ±1 hour" notice is on the form, the booking page and in messages. |
| **Map** | Customers can pin the pickup and drop on a map (tap, drag, search, or "My location"). Pilots get Google Maps "Navigate" links. The owner sees a map on each booking. Free: OpenStreetMap, no API key. |
| **Live tracking** | Pilot app → **Share live location** while driving. The customer sees the car on the booking page on the travel day (for paid trips). The owner sees it on the booking. |
| **Login** | Mobile number, email **or** username + password. "Forgot password" sends a code and clearly says where (e.g. "sent to your email p•••@gmail.com"). Usernames are unique across customers and Pilots. New pages: **Create account** and **My account**. |
| **Pilots** | Owner → Pilots → **+ Add Pilot**: enter any details you have (all optional): login (mobile/email/username + password), car (type, model, colour, number, seats), licence, RC, insurance and permit dates (warns when expiring). Pilot self-sign-up now asks for a password. |
| **Passengers ⇄ Pilots** | Pilots: **Request passengers** (post trip, seats, price per seat; you approve). Customers: request a price or offer their own (as before). |
| **Offers** | Customers can tick "Send me offers". Owner: **🎁 Apply an offer** (₹ or %) on any booking before payment; **Coupons → Send an offer** to everyone who opted in; **Customers** page shows who opted in. |
| **Owner forms** | Confirming and assigning a Pilot no longer require a fare. You can add it later in "Edit details" and the customer is then sent the payment link. |
| **Fixes** | Location was blocked by a security header (the map's "My location" and live sharing would not have worked); a booking could overwrite the name/email of an existing account; Pilots without a phone could crash messages; flight details vanished when no flight number was given; "Pondy" / "Trichy" spellings didn't match fares. |

### S2. What to do next (in this order)
1. **Upload the new version** (Part D or N2). The database upgrades **automatically** on the first page visit. Don't run `install.php` again.
2. **Owner panel → Routes & fares** → check the 30 fares. If the list is empty or old, click **Load / reset standard fares**. Keep **Launch promotion** and **Prices end in 9** ticked for now.
3. **Owner panel → Website** → set your real **contact cards** (WhatsApp, phone, Instagram, Facebook).
4. **Add your Pilots** (Owner → Pilots → + Add Pilot) with a username/mobile + password, and send them the link `https://YOUR-ADDRESS/login.php?role=pilot`.
5. **Test on your phone** (Part H). Book an airport drop, pin the pickup on the map, assign a Pilot, open the Pilot app on another phone → **Share live location** → watch the car on the customer's booking page.
6. **Login codes:** keep `'otp' => ['provider' => 'email']` in the config (free). Customers and Pilots need an **email** on their account to use "Forgot password". Add WhatsApp codes later (Part J/K).
7. **Decide about full-cab prices:** the standard fares are per seat; a full cab is priced at 4 × seat by default. If you want a lower full-cab price for some routes, type it in the **Full cab** column.
8. **Before launch:** have the Tamil text, Terms and Privacy pages read by someone you trust; then share the website and your poster on WhatsApp/Instagram.

### S3. About the free map
The map uses **OpenStreetMap** (free, no key). Their rule is "light use": fine for a growing local service. If you later get very busy, or want Google's map look, switch to Google Maps (it needs a Google Cloud account with billing; it has a monthly free allowance). Ask a developer: only `assets/js/map.js` needs changing.

Live tracking works through the browser: the Pilot must keep the Pilot app page **open with the screen on** while driving. The Play Store app (later) can track in the background.

---

## Part T — Replacing the old UniGo site already online

Use this if `unigo.unicorntravelandtourism.com` already shows an older UniGo version.

### T1. Find out which old version you have (1 minute)
hPanel → Websites → *unicorntravelandtourism.com* → **Files → File Manager** → open the subdomain's folder
(usually `public_html/unigo`). Look at the files:

| You see | You have | Follow |
|---|---|---|
| `index.html`, `login.html`, `dashboard.html`, **no** `index.php` | the first design-only version (no database) | **T2 → T3 → T4 → T5 (first-time setup)** |
| `index.php`, `install.php`/`admin/`, `inc/` folders | an earlier PHP version | **T2 → T3 → T6 (quick update)** |

### T2. Back up the old site (2 minutes)
1. In File Manager, open the **folder above** the subdomain folder. Right-click the subdomain folder (e.g. `unigo`) → **Compress** → ZIP → then right-click the ZIP → **Download**.
2. If you had the PHP version: hPanel → **Databases → phpMyAdmin** → select the UniGo database → **Export** → **Go** (downloads a `.sql` backup).

### T3. Put the new files in place
1. GitHub → repository → branch **`claude/upbeat-maxwell-3u9v4o`** → **Code → Download ZIP** → unzip on your computer.
2. In the unzipped folder you see `index.php`, `book.php`, `admin`, `assets`, `inc`, `utt`… Select **everything except the `utt` folder**
   (UTT is your main website, Part R) — include hidden `.htaccess` (Windows: View → Hidden items; Mac: Cmd+Shift+.) → compress to `unigo-new.zip`.
3. File Manager → open the subdomain folder (`public_html/unigo`):
   - **Design-only version:** select all old files → **Delete** (you have the backup).
   - **PHP version:** delete everything **except** `inc/config.php` **if** your settings file is there (if your settings file is
     `unigo-config.php` one folder up, it's outside this folder and safe — delete everything here).
4. **Upload** `unigo-new.zip` → right-click → **Extract** here → delete the ZIP.
5. Check you now see `index.php`, `.htaccess`, `admin/`, `api/`, `assets/`, `inc/`, `pilot/`… and **no** `index.html`.

> **Using Hostinger Git instead?** hPanel → Advanced → Git: if the repository is already connected, make sure the **branch** is
> `claude/upbeat-maxwell-3u9v4o` (or merge it into `main` on GitHub first), then click **Deploy**. Git copies the `utt` folder too —
> that's fine, it's blocked and does nothing inside UniGo.

### T4. First-time setup (only if the old site was design-only)
Do **Part C4** (database), **C5** (mailbox), **Part E** (settings file `unigo-config.php` one folder above the subdomain folder —
the website itself shows the exact path if it can't find it), then **Part F** (`/install.php`, then delete it).
In the settings file use `'otp' => ['provider' => 'email']`.

### T5. After first-time setup
Continue with **Part S2 steps 2–8** (check fares, contacts, add Pilots, test with two phones).

### T6. Quick update (old PHP version)
1. Open `https://unigo.unicorntravelandtourism.com` once — the database **upgrades itself** (new fields for maps, login, offers…).
2. If you see “not installed”/“not configured”: your settings file was deleted or moved — put it back from the backup (T2) as described in Part E.
3. In your settings file change `'otp' => ['provider' => 'dev']` to `'email'` if it still says `dev`.
4. Owner panel → **Routes & fares** → click **Load / reset standard fares** (adds your 30 airport fares; your other routes stay).
5. Delete `install.php` if it was uploaded again.
6. Continue with **Part S2 steps 3–8**.

**Tip:** if a page still looks old, press **Ctrl + F5** (phone: close and reopen the browser tab).

---

## Part U — Automatic updates from GitHub (no more copy-pasting)

Yes, you can, and it's free. After this one-time setup, every time code is pushed to GitHub, both websites update by
themselves in about 1–2 minutes. Your private repository stays private.

There are two free ways. **Use U1 (GitHub Actions)**: it updates **both** sites (UniGo + UTT) correctly.
Hostinger's own Git button (Part D1) is fine for the **UniGo subdomain only**: it copies the whole repository, so it must
never point at the main website's `public_html`, or UniGo's files would appear on unicorntravelandtourism.com.

### U1. One-time setup with GitHub Actions + FTP (about 15 minutes)

**Step 1 — Find your FTP details in Hostinger.**
1. hPanel → Websites → *unicorntravelandtourism.com* → **Files → FTP Accounts**.
2. Note: **FTP IP / hostname** (e.g. `ftp.unicorntravelandtourism.com` or an IP), **FTP username** (e.g. `u123456789.unicorntravelandtourism.com`),
   and the **Directory** of that account (usually `public_html`). If you don't know the password, click **Change FTP password** and set a new, long one.
3. Work out the two folders **relative to that FTP Directory**:

| Your setup | `UTT_DIR` | `UNIGO_DIR` |
|---|---|---|
| FTP Directory is `public_html`, subdomain folder is `public_html/unigo` | `./` | `./unigo/` |
| Subdomain has its own folder `domains/unigo.unicorntravelandtourism.com/public_html` | `./` (for the main site) | use a second FTP account created **for the subdomain website** and put its folder as `./`. Ask me to split the workflow, or use Hostinger Git (D1) for UniGo |

   Check it in **File Manager**: the subdomain's folder is the one that contains UniGo's `index.php` and `admin/` folder.

**Step 2 — Put the details into GitHub (they stay secret).**
1. GitHub → repository **travels** → **Settings → Secrets and variables → Actions**.
2. Tab **Secrets** → **New repository secret**, three times:
   - `FTP_SERVER` = the FTP hostname/IP
   - `FTP_USERNAME` = the FTP username
   - `FTP_PASSWORD` = the FTP password
3. Tab **Variables** → **New repository variable**:
   - `UTT_DIR` = e.g. `./`
   - `UNIGO_DIR` = e.g. `./unigo/`
   - `DEPLOY_BRANCH` = `main` (or `claude/upbeat-maxwell-3u9v4o` if you deploy that branch directly)
   - `DEPLOY_ENABLED` = `true` (set to `false` any time to pause automatic updates)

**Step 3 — First run.**
1. GitHub → **Actions** tab → **Deploy to Hostinger** → **Run workflow** → choose the branch → **Run**.
2. Wait for two green ticks (UniGo, UTT). The first run uploads everything (a few minutes); later runs upload only changed files.
3. Red cross? Click it → read the failing step:
   - *"FTPS"/TLS error*: add variable `FTP_PROTOCOL` = `ftp` and run again.
   - *"Login authentication failed"*: wrong username/password → fix the secrets.
   - *"No such file or directory"*: fix `UTT_DIR` / `UNIGO_DIR`.

**What's protected:** your settings files (`unigo-config.php`, `utt-config.php`) are outside these folders and are never
touched. The database is not touched (it upgrades itself on the next visit). Uploaded photos/videos on the server are not deleted.

**From now on:** to update the websites, merge the changes into the deploy branch on GitHub (Pull request → Merge). That's all.

> The `.github/workflows/deploy.yml` file in the repository does this. It does nothing until `DEPLOY_ENABLED` is `true`.
> If the file isn't in your repository yet (GitHub can block automated uploads of workflow files), create it on GitHub: **Add file → Create new file**,
> name it `.github/workflows/deploy.yml`, and paste the content I gave you.

---

## Part V — Update 3: e-ticket, tracking links, 3 booking types, Excel, app

### V1. What's new on UniGo
| Area | What's new |
|---|---|
| **Booking types** | Only three tabs: **Share**, **Full cab**, **Package**. Airport drop and pickup are inside **Share**, because they are for shared passengers only. |
| **Automatic fare** | Customers pin pickup and drop on the map, and the fare is worked out from **minimum fare + per-km charge**, with "This is an estimate, the final fare may vary". Set the rates in **Owner → Routes & fares → 📏 Estimated fares from the map**. Fixed route fares (your 30 airport fares) are still used when the towns match. |
| **Full cab & packages** | No guessed prices. Type the price in **Routes & fares (Full cab column)** or **Owner → Packages**. With no price, customers see **Enquire for price** and you get their details by email/WhatsApp to call them. |
| **Offer prices** | Shown everywhere as ~~₹3,200~~ **₹2,999** (regular price rounded up to ₹100, struck through; offer price ends in 9). |
| **Running ads** | A moving strip on the home page: best airport prices (Lalpet, Chidambaram, Kattumannarkoil first) + a UTT ad. Add your own lines in **Owner → Website → Extra running ads**. |
| **Landline** | **+91 4144 454653** added as a contact card with "9 AM – 7 PM; email after hours" on the home page, footer, help page and e-ticket. Change the text in **Owner → Website → Working-hours note**. |
| **Terms tick** | Customers must tick **Terms & Conditions, passenger rules and cancellation policy** before booking. A short "no alcohol, drugs or violence" note sits above the tick. |
| **E-ticket (PDF)** | When a booking is paid, the passenger gets an email with the **PDF e-ticket attached**. It has the trip, Pilot and car details and the **passenger rules**: no alcohol or drugs, no violence, and the Pilot may de-board such passengers without refund. Download it any time from the booking page. |
| **Live tracking** | When the Pilot presses **Share live location**, every passenger of that day's trips **automatically gets a WhatsApp/email with a tracking link**, so it works even if they closed the browser. The link opens a read-only map (no phone numbers shown) that they can share with family. Booking page also has 🆘 **112**, **Call UniGo** and **WhatsApp** buttons. |
| **Excel** | **Owner → ⬇ Excel**: one click downloads bookings, customers, Pilots, feedback, rides, routes and coupons as one Excel file. Passwords and secret links are never included. |
| **App** | The site is now an installable app (📲 **Install app** button on Android). Native apps **UniGo** + **UniGo Pilot** (`mobile/`): setup and Play Store steps in `docs/APP-GUIDE.md`. |
| **Security** | Owner login ends after 45 minutes without activity. Tracking links are signed and show no personal details. E-tickets open only with the secret booking link or for the logged-in owner/customer. |

### V2. What's new on the UTT website
- **"One call — we book it all"** section: call **+91 4144 454653 (9 AM – 7 PM)**, email after hours, for **cab & share cab, flights, hotels, trains, buses,
  visa (Europe/Schengen, New Zealand, Gulf), passport services, Hajj & Umrah**.
- Booking desk tabs: **Flights, Hotels, Cab / Share cab, Train, Bus, Visa & Passport, Hajj & Umrah, Holidays**.
- New visa cards are added automatically: **New Zealand, Gulf Countries (GCC), Passport Services, Hajj & Umrah Visa**. Edit them in **Admin → Packages & visas**.
- Landline contact card added automatically. Running ads strip at the top (edit in **Admin → Website texts**).
- **Admin → ⬇ Excel**: all enquiries in one click.

### V3. How each person registers and logs in
(Also on the website: **Help: register & log in** link in the footer, `/help.php`.)

| Who | Register | Log in | Forgot password |
|---|---|---|---|
| **Passenger** | Not needed to book. Optional: **Create account** (`/register.php`): name, mobile, email, optional username, password | `/login.php`: mobile **or** email **or** username + password | "Log in with a one-time code" → 6-digit code by email |
| **Pilot** | Self sign-up at `/pilot-register.php` (owner approves) **or** owner adds them in **Owner → Pilots → + Add Pilot** | `/login.php?role=pilot`: mobile / email / username + password | Same code login (needs an email on the account) or the owner sets a new password in **Pilots → Edit** |
| **Owner** | Created once on `/install.php` during setup | `/admin/`: email + password | **Forgot password?** on the login page emails a reset link (valid 30 min) to the owner email |
| **UTT admin** | **Same email + password as the UniGo owner** | `unicorntravelandtourism.com/admin/` | **Forgot password?** on either login page. One new password works on both sites |

### V4. What to do now
1. **Deploy**: set up Part U once (or upload as in Part T3). The databases upgrade themselves on the first visit.
2. **Owner → Routes & fares → 📏 Estimated fares from the map**: check the **minimum fare** and **₹ per km** for Share and Full cab. These drive the automatic estimate.
3. **Owner → Packages**: type prices for packages you want to sell at a fixed price; leave empty to show "Enquire for price".
4. **Owner → Website**: check the working-hours note and add running-ad lines if you like.
5. **Test with two phones** (Part H): book an airport drop (Share tab), mark it paid → check the email has the **PDF e-ticket**;
   on the Pilot phone press **Share live location** → the passenger phone gets the **tracking link**.
6. **Check your mailbox settings** (Part C5/E): the e-ticket email needs working SMTP. Look at **Owner → Messages** for any failed emails.
7. **Play Store**: follow `docs/APP-GUIDE.md` (Google login, signing key, two Play listings).

---

## Part W — Update 4: simpler booking, place list with PIN codes, estimates, re-request

**Nothing to set up** — after Hostinger pulls the update, the database upgrades itself on the first page visit.

### What customers see
- The booking box is the **first thing on the home page** (top on phones, right side on laptops).
- **Place list with PIN codes:** typing 2 letters in From / To / Your town / Pickup point shows matching towns and areas
  from all over South India (Tamil Nadu, Pondy, Kerala, Karnataka, Andhra, Telangana — about 43,000 post-office areas)
  with district and PIN code. Typing a PIN code works too.
- **Share, town to town:** no price is shown until both places are chosen. Then the site works out the distance and shows an
  **estimated fare** with the note *"final price will be quoted by your Pilot"*.
- **Full cab:** choose **Sedan / SUV** and **One way / Return**. If you have entered that route, your price is shown
  (with the waiting-charge rule). Otherwise an estimate is shown **only after you have entered at least one full-cab route**
  for that car type; before that, customers send a request and you call them with the price.
- No town names in the headings any more: *"All over Tamil Nadu, Pondy & neighbouring states"*.
  The promotion text now simply says *"Launch offer prices"* (nothing about commission).
- The *Install app* button is hidden for now.

### Admin → Routes & prices
1. **Add a route:** type From and To (pick from the list — the map pin and distance fill in by themselves, or use 📍 Map).
2. Fill any of: **share price per person** (Pilot fare + your commission), **Sedan one way / return**, **SUV one way / return**,
   **waiting charge ₹ per hour** and **free waiting hours**. Leave a box empty if you don't offer it.
3. The **Automatic rates** table at the top shows the ₹/km the site has learned from your routes (share per person, Sedan,
   SUV, one way and return). These rates make the estimates for routes you have not entered.
4. **Minimum fares** (share / Sedan / SUV): no estimate goes below these.
5. **Edit / On-Off / Delete** each route in the list.

### When a Pilot can't take a trip
- In the Pilot app, an assigned (not yet paid) trip has **"Can't do this trip?" → Decline trip** with a reason.
- The booking goes back to *Confirmed — needs a Pilot*; you get WhatsApp + email; the customer gets a message with a link.
- On their booking page the customer can tap **+₹100 / +₹200 / +₹300 / +₹500** to raise the fare and ask again. You get a
  message with the new total. Pilots see the extra in green in **Price requests**.
- Admin dashboard shows **📞 To call**, **🧑‍✈️ Need a Pilot**, **🛣 Pilot rides to approve** and **💳 Payments to verify** at the top;
  bookings that a Pilot declined have a red *Pilot declined* tag.

## Part X — Update 5: cash or online payment, photos, email check, new look

**After this update goes live**, open the website once. The database upgrades itself (new columns for payment choice, photos and verified emails).

### 1. Choose how customers pay
Admin → **Site settings → 💳 Payments & car photos**:
- **Cash to Pilot or online in advance**: the customer chooses when booking. A cash trip is confirmed as soon as you assign a Pilot and the fare is known. The Pilot collects the money and the e-ticket says "Pay in cash to Pilot".
- **Online payment only**: as before. The trip is confirmed after payment.
- **Advance-payment offer**: for example "5 % off, max ₹150". Customers who pay online in advance get this discount compared with cash. Set 0 for no offer. The home page shows an offer card automatically while an offer is set.
- Customers can switch between cash and online on their booking page until the trip is paid.

### 2. Photos (all optional)
- **Car-type photos**: same settings panel. Upload one Sedan photo and one SUV photo. Customers see them when choosing a car. These are marked "sample photo".
- **Pilot photo and car photo**: Admin → Pilots → Edit. Customers see them on the booking page and the live-tracking page once the Pilot is assigned.
- Photos are resized and saved safely in the `uploads/` folder. That folder is never overwritten by GitHub deploys. Back it up with your files.

### 3. See which Pilots are online
Admin → **Pilots → 🟢 Online now**. The *Live status* column shows: 📡 sharing location on a trip, 🟢 online since …, or ⚪ offline (last seen …). The dashboard also shows how many Pilots are online now.

### 4. Email check before booking
Before sending a booking, the customer taps **Send code**, gets a 6-digit code by email and enters it. Booking is blocked until the email is verified. A logged-in customer who has verified once is not asked again.
- This uses the same email sending as login codes (Part on email / SMTP). **Make sure your email settings work.** Otherwise nobody can book. Test it yourself once after deploying.
- Limits against misuse: 3 codes per email every 15 minutes, 5 wrong tries per code, and the code expires after 10 minutes.

### 5. Messages in English + Tamil
All customer and Pilot emails and WhatsApp messages now have simple English first, then simple Tamil. Alerts sent to you (the owner) stay in English.

### 6. New Terms & Conditions
The Terms page was rewritten the way cab and bus booking apps do it: booking, fares (toll / parking / permit extra), payment, cancellation and refunds, waiting time, passenger rules, luggage, Pilots, liability, offers, privacy, complaints.
**Please read it once and change anything that does not match how you work.** The policy choices to check are: 60-minute late arrival gives a full refund, 30-minute no-show (15 on share trips), 10-minute wait on share trips, and courts of Tamil Nadu. To edit it, change `terms.php`.

### 7. Look and feel
- UniGo on mobile now has an app-style bottom bar (Home, Book, My trips, Help, Call) and a "why book with us" strip on the home page.
- The running-ads line is no longer covered by the Unicorn Travel ad card.
- The Unicorn Travel & Tourism website now uses the same navy and gold colours as UniGo.

## Appendix — Test UniGo on your laptop first

You can try the whole website on your own laptop **before** putting it on Hostinger. Nobody else can see it, nothing
is really sent (OTPs appear on screen, WhatsApp messages and emails are saved to text files), and you can't break anything.

### Windows laptop

**1. Install XAMPP (one time, about 10 minutes)**
1. Go to **apachefriends.org** → download **XAMPP for Windows** with **PHP 8.2** or newer.
2. Run the installer → keep the default components → install to **`C:\xampp`** (the default) → Finish.
   - If Windows asks to allow "Apache" through the firewall, you can click **Cancel** — UniGo doesn't use Apache.
   - You **don't** need to open the XAMPP Control Panel or start anything in it.

**2. Download UniGo from GitHub**
1. Open the repository on GitHub → click the branch selector (shows `main`) → choose **`claude/upbeat-maxwell-3u9v4o`**.
2. Click the green **Code** button → **Download ZIP**.
3. Open your **Downloads** folder → right-click the ZIP → **Extract All…** → choose a simple place such as
   `C:\UniGo` → **Extract**.
4. Open the extracted folder until you see files like `index.php`, `book.php` and **`start-local.bat`**.

**3. Start it**
1. **Double-click `start-local.bat`.** It starts **both** websites: UniGo on `http://127.0.0.1:8080/` and the
   Unicorn Travel & Tourism site on `http://127.0.0.1:8081/` (run `/install.php` once on each).
   - If Windows shows *"Windows protected your PC"* → click **More info** → **Run anyway** (it's the file from your own repository).
2. A black window opens and says *"UniGo — local test setup … Open in your browser: http://127.0.0.1:8080/"*.
   Your browser opens automatically. **Keep the black window open** while you test.
3. The first time, the browser says *"UniGo is not installed yet"* → click **install.php** → enter an owner name, an email
   (anything, e.g. `owner@test.com`) and a password (10+ characters) → **Install**.
4. Done. Use these addresses:

| Page | Address |
|---|---|
| Website (customer) | http://127.0.0.1:8080/ |
| Owner panel | http://127.0.0.1:8080/admin/ |
| Pilot sign-up | http://127.0.0.1:8080/pilot-register.php |
| Pilot / customer login | http://127.0.0.1:8080/login.php |

**4. Try things**
- Follow the go-live test in **Part H**, but on `http://127.0.0.1:8080`. Use any 10-digit number starting with 6–9.
- When you log in, the **OTP is shown on the screen** in a green box (test mode only).
- Messages that would go to WhatsApp/email are written to `storage\whatsapp.log` and `storage\mail.log` in the UniGo
  folder — open them with Notepad to see exactly what customers, Pilots and the owner would receive.
- Owner panel → **Messages** also shows them, with the one-tap WhatsApp buttons.
- Want to see the site on your phone? Not with this simple setup (it only works on the laptop itself). Use your
  browser's phone view: press **F12** → click the phone/tablet icon at the top.

**5. Stop and start again**
- To stop: close the black window (or press **Ctrl + C** in it).
- To start again later: double-click `start-local.bat` again. Your test bookings are kept.
- To start from zero: stop it, delete the file `storage\unigo.sqlite`, start again and run `install.php` again.

**If it doesn't start**

| Message in the black window | Fix |
|---|---|
| *PHP was not found* | XAMPP isn't installed in `C:\xampp`. Install it there (step 1). |
| *PHP is missing these extensions: pdo_sqlite …* | Open `C:\xampp\php\php.ini` in Notepad, search for each name shown (e.g. `;extension=pdo_sqlite`), delete the `;` at the start of that line, save, and double-click `start-local.bat` again. |
| *Failed to listen on 127.0.0.1:8080* | Another program uses port 8080 (or UniGo is already running in another black window). Close the other window and try again. |
| Browser shows *"This site can't be reached"* | The black window was closed. Double-click `start-local.bat` again. |

### Mac laptop

1. Install **Homebrew** (copy the one-line command from **brew.sh** into the **Terminal** app), then install PHP:

```bash
brew install php
```

2. Download and unzip UniGo from GitHub (same as Windows step 2).
3. In Terminal, go to the UniGo folder (type `cd `, a space, then drag the folder onto the Terminal window and press Enter) and run:

```bash
sh start-local.sh
```

4. The browser opens `http://127.0.0.1:8080/` — continue from Windows step 3.3 (install.php).

### Notes
- The laptop version uses a small file database (SQLite) and **test mode**. The real website on Hostinger uses MySQL and
  sends real messages — that's set in its own config file (Part E). Nothing from your laptop goes to Hostinger.
- `start-local.bat` creates `inc\config.php` for test mode. **Never upload `inc\config.php` from your laptop to Hostinger.**
  (If you deploy with Git it is never included.)
