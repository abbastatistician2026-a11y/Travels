-- Unicorn Travel & Tourism website tables (prefix utt_ so they can share UniGo's database).
CREATE TABLE IF NOT EXISTS utt_admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS utt_rate_limits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rkey VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_utt_rate ON utt_rate_limits (rkey, created_at);

CREATE TABLE IF NOT EXISTS utt_settings (
  skey VARCHAR(60) NOT NULL PRIMARY KEY,
  svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS utt_contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(20) NOT NULL,
  label VARCHAR(80) NOT NULL DEFAULT '',
  value VARCHAR(255) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Holiday packages, visa cards and Umrah packages shown on the website.
CREATE TABLE IF NOT EXISTS utt_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  section VARCHAR(12) NOT NULL,
  category VARCHAR(60) NOT NULL DEFAULT '',
  badge VARCHAR(80) NOT NULL DEFAULT '',
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  icon VARCHAR(60) NOT NULL DEFAULT '',
  duration VARCHAR(60) NOT NULL DEFAULT '',
  price INT NULL,
  price_note VARCHAR(40) NOT NULL DEFAULT '/ person',
  features TEXT NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every enquiry from the website (booking desk, callback form, "Book now").
CREATE TABLE IF NOT EXISTS utt_enquiries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref VARCHAR(12) NOT NULL UNIQUE,
  service VARCHAR(20) NOT NULL,
  title VARCHAR(200) NOT NULL,
  details TEXT NOT NULL,
  travel_date DATE NULL,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(150) NOT NULL DEFAULT '',
  message VARCHAR(1000) NOT NULL DEFAULT '',
  status VARCHAR(12) NOT NULL DEFAULT 'new',
  quote_amount INT NULL,
  booking_ref VARCHAR(60) NOT NULL DEFAULT '',
  notes TEXT NOT NULL,
  email_status VARCHAR(10) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_utt_enq_status ON utt_enquiries (status);
