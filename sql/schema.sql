-- UniGo database schema (MySQL / MariaDB on Hostinger).
-- install.php runs this automatically. It is also SQLite-compatible after
-- install.php's small dialect conversion (used for local testing).

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(15) NULL UNIQUE,
  name VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(150) NOT NULL DEFAULT '',
  username VARCHAR(40) NULL,
  password_hash VARCHAR(255) NULL,
  offers_optin TINYINT NOT NULL DEFAULT 0,
  late_cancels INT NOT NULL DEFAULT 0,
  verified_email VARCHAR(150) NULL,
  google_sub VARCHAR(40) NULL,
  deleted_at DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE UNIQUE INDEX idx_customers_username ON customers (username);

CREATE TABLE IF NOT EXISTS pilots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(15) NULL UNIQUE,
  name VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(150) NOT NULL DEFAULT '',
  username VARCHAR(40) NULL,
  password_hash VARCHAR(255) NULL,
  address VARCHAR(255) NOT NULL DEFAULT '',
  town VARCHAR(80) NOT NULL DEFAULT '',
  vehicle_type VARCHAR(40) NOT NULL DEFAULT '',
  vehicle_no VARCHAR(20) NOT NULL DEFAULT '',
  vehicle_model VARCHAR(60) NOT NULL DEFAULT '',
  vehicle_color VARCHAR(30) NOT NULL DEFAULT '',
  seats INT NULL,
  licence_no VARCHAR(30) NOT NULL DEFAULT '',
  licence_expiry DATE NULL,
  rc_no VARCHAR(30) NOT NULL DEFAULT '',
  insurance_expiry DATE NULL,
  permit_expiry DATE NULL,
  experience INT NOT NULL DEFAULT 0,
  notes VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  online TINYINT NOT NULL DEFAULT 0,
  last_lat DECIMAL(10,7) NULL,
  last_lng DECIMAL(10,7) NULL,
  last_loc_at DATETIME NULL,
  online_at DATETIME NULL,
  photo VARCHAR(120) NULL,
  car_photo VARCHAR(120) NULL,
  google_sub VARCHAR(40) NULL,
  pay_upi TEXT NULL,
  pay_bank TEXT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE UNIQUE INDEX idx_pilots_username ON pilots (username);

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS otps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(40) NOT NULL,
  role VARCHAR(10) NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_otps_phone ON otps (phone, role);

CREATE TABLE IF NOT EXISTS rate_limits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rkey VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_rate_key ON rate_limits (rkey, created_at);

CREATE TABLE IF NOT EXISTS routes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_place VARCHAR(80) NOT NULL,
  to_place VARCHAR(80) NOT NULL,
  pilot_fare INT NULL,
  commission_pct DECIMAL(5,2) NULL,
  commission_amt INT NULL,
  distance_km INT NULL,
  fare_per_seat INT NOT NULL,
  full_cab_fare INT NULL,
  from_lat DECIMAL(10,7) NULL,
  from_lng DECIMAL(10,7) NULL,
  to_lat DECIMAL(10,7) NULL,
  to_lng DECIMAL(10,7) NULL,
  sedan_fare INT NULL,
  sedan_return INT NULL,
  suv_fare INT NULL,
  suv_return INT NULL,
  wait_per_hour INT NULL,
  free_wait_hours DECIMAL(4,1) NULL,
  duration VARCHAR(30) NOT NULL DEFAULT '',
  featured TINYINT NOT NULL DEFAULT 1,
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  kind VARCHAR(10) NOT NULL DEFAULT 'percent',
  value INT NOT NULL,
  max_discount INT NULL,
  min_amount INT NOT NULL DEFAULT 0,
  uses_left INT NULL,
  phone VARCHAR(15) NULL,
  source VARCHAR(20) NOT NULL DEFAULT 'promo',
  note VARCHAR(150) NOT NULL DEFAULT '',
  expires_at DATETIME NULL,
  active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref VARCHAR(12) NOT NULL UNIQUE,
  token VARCHAR(64) NOT NULL,
  customer_id INT NOT NULL,
  trip_type VARCHAR(10) NOT NULL,
  airport_code VARCHAR(5) NULL,
  airport_dir VARCHAR(10) NULL,
  flight_no VARCHAR(12) NULL,
  flight_date DATE NULL,
  flight_time VARCHAR(5) NULL,
  utt_ref VARCHAR(30) NULL,
  from_place VARCHAR(120) NOT NULL,
  to_place VARCHAR(120) NOT NULL,
  pickup_address VARCHAR(255) NOT NULL DEFAULT '',
  pickup_lat DECIMAL(10,7) NULL,
  pickup_lng DECIMAL(10,7) NULL,
  drop_address VARCHAR(255) NOT NULL DEFAULT '',
  drop_lat DECIMAL(10,7) NULL,
  drop_lng DECIMAL(10,7) NULL,
  travel_date DATE NOT NULL,
  travel_time VARCHAR(5) NOT NULL,
  seats INT NOT NULL DEFAULT 1,
  fare_mode VARCHAR(10) NOT NULL,
  fare_per_seat INT NULL,
  list_fare INT NULL,
  pilot_fare INT NULL,
  extra_per_seat INT NOT NULL DEFAULT 0,
  coupon_code VARCHAR(30) NULL,
  discount INT NOT NULL DEFAULT 0,
  offer_discount INT NOT NULL DEFAULT 0,
  pay_choice VARCHAR(8) NOT NULL DEFAULT 'online',
  adv_discount INT NOT NULL DEFAULT 0,
  offer_note VARCHAR(150) NOT NULL DEFAULT '',
  total_amount INT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'requested',
  pilot_id INT NULL,
  ride_id INT NULL,
  notes VARCHAR(500) NOT NULL DEFAULT '',
  payment_method VARCHAR(12) NULL,
  payment_ref VARCHAR(80) NULL,
  rzp_order_id VARCHAR(40) NULL,
  paid_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  cancelled_by VARCHAR(10) NULL,
  cancel_reason VARCHAR(255) NULL,
  refund_percent INT NULL,
  refund_amount INT NULL,
  refund_status VARCHAR(12) NULL,
  completed_at DATETIME NULL,
  reward_coupon VARCHAR(30) NULL,
  tracking_notified TINYINT NOT NULL DEFAULT 0,
  reminded TINYINT NOT NULL DEFAULT 0,
  est_km INT NULL,
  vehicle VARCHAR(10) NULL,
  round_trip TINYINT NOT NULL DEFAULT 0,
  declined_count INT NOT NULL DEFAULT 0,
  declined_at DATETIME NULL,
  pilot_cancel_reason VARCHAR(255) NULL,
  pilot_cancel_at DATETIME NULL,
  seg_status VARCHAR(10) NULL,
  seg_km INT NULL,
  seat_codes VARCHAR(60) NULL,
  seats_fare INT NULL,
  seats_pilot INT NULL,
  ref_fare INT NULL,
  passenger_rating INT NULL,
  passenger_note VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_bookings_status ON bookings (status);
CREATE INDEX idx_bookings_customer ON bookings (customer_id);
CREATE INDEX idx_bookings_pilot ON bookings (pilot_id);

CREATE TABLE IF NOT EXISTS booking_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  status VARCHAR(16) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  actor VARCHAR(30) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_events_booking ON booking_events (booking_id);

CREATE TABLE IF NOT EXISTS quotes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  pilot_id INT NOT NULL,
  fare_per_seat INT NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_quotes_booking ON quotes (booking_id);

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL UNIQUE,
  pilot_id INT NULL,
  pilot_rating INT NOT NULL,
  car_rating INT NOT NULL,
  service_rating INT NOT NULL,
  complaint VARCHAR(30) NOT NULL DEFAULT '',
  comment VARCHAR(1000) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS outbox (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NULL,
  channel VARCHAR(10) NOT NULL,
  recipient VARCHAR(150) NOT NULL,
  recipient_label VARCHAR(30) NOT NULL DEFAULT '',
  subject VARCHAR(200) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  error VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_outbox_status ON outbox (status);

-- Trips a Pilot offers ("I am going Lalpet → Chennai on Friday, 3 seats, ₹900/person").
-- The owner approves/edits them; published rides appear on the home page.
CREATE TABLE IF NOT EXISTS rides (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pilot_id INT NOT NULL,
  from_place VARCHAR(120) NOT NULL,
  to_place VARCHAR(120) NOT NULL,
  ride_date DATE NOT NULL,
  ride_time VARCHAR(5) NULL,
  pilot_fare INT NOT NULL,
  fare_per_seat INT NULL,
  seats_total INT NOT NULL,
  seats_left INT NOT NULL,
  seat_prices VARCHAR(500) NULL,
  ride_km INT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NOT NULL DEFAULT '',
  cancel_reason VARCHAR(255) NULL,
  cancel_req_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_rides_status ON rides (status, ride_date);

-- Phones that get app notifications (Firebase Cloud Messaging tokens).
CREATE TABLE IF NOT EXISTS device_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  token VARCHAR(255) NOT NULL,
  tamil TINYINT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE UNIQUE INDEX idx_device_token ON device_tokens (token);
CREATE INDEX idx_device_user ON device_tokens (role, user_id);

-- A Pilot's own costs (diesel, maintenance, toll, ...) so the Pilot can see the profit. Optional.
CREATE TABLE IF NOT EXISTS pilot_expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pilot_id INT NOT NULL,
  booking_id INT NULL,
  kind VARCHAR(20) NOT NULL,
  amount INT NOT NULL,
  note VARCHAR(150) NOT NULL DEFAULT '',
  spent_on DATE NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_pexp_pilot ON pilot_expenses (pilot_id, spent_on);

-- Owner-editable website settings (texts, ad, toggles) and contact cards.
CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(60) NOT NULL PRIMARY KEY,
  svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(20) NOT NULL,
  label VARCHAR(80) NOT NULL DEFAULT '',
  value VARCHAR(255) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tour packages (price optional: empty = "Enquire for price").
CREATE TABLE IF NOT EXISTS packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  duration VARCHAR(40) NOT NULL DEFAULT '',
  icon VARCHAR(10) NOT NULL DEFAULT '',
  price INT NULL,
  price_note VARCHAR(40) NOT NULL DEFAULT 'per person',
  sort INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Logins of the mobile apps (UniGo + UniGo Pilot). Only a SHA-256 hash of each token is stored.
CREATE TABLE IF NOT EXISTS api_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,
  role VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  device VARCHAR(80) NOT NULL DEFAULT '',
  push_token VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  last_used_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_api_tokens_user ON api_tokens (role, user_id);
