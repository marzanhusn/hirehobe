CREATE DATABASE IF NOT EXISTS hirehobe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hirehobe;

DROP TABLE IF EXISTS urgent_replies;
DROP TABLE IF EXISTS urgent_requests;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('seeker', 'helper', 'admin') NOT NULL DEFAULT 'seeker',
  phone VARCHAR(30) NULL,
  area VARCHAR(100) NOT NULL DEFAULT 'Sylhet',
  avatar_path VARCHAR(255) NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_time (email, attempted_at),
  INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  helper_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('available', 'busy') NOT NULL DEFAULT 'available',
  certification_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_category (category),
  INDEX idx_status (status),
  INDEX idx_helper (helper_id),
  CONSTRAINT fk_service_helper FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  booking_date DATE NOT NULL,
  time_slot VARCHAR(20) NOT NULL,
  notes VARCHAR(200) NULL,
  status ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_slot (service_id, booking_date, time_slot),
  INDEX idx_seeker_slot (seeker_id, booking_date, time_slot),
  CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_seeker FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL UNIQUE,
  service_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  helper_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(300) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_review_service (service_id),
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_review_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_seeker FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_helper FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE urgent_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category VARCHAR(60) NOT NULL,
  title VARCHAR(150) NOT NULL,
  location VARCHAR(180) NOT NULL,
  budget DECIMAL(10,2) NOT NULL,
  needed_by VARCHAR(60) NOT NULL,
  contact_phone VARCHAR(30) NULL,
  description TEXT NOT NULL,
  urgency ENUM('normal', 'high', 'critical') NOT NULL DEFAULT 'high',
  status ENUM('open', 'hired') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_urgent_status (status, urgency),
  CONSTRAINT fk_urgent_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE urgent_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  offer_price DECIMAL(10,2) NULL,
  message VARCHAR(250) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_one_offer (request_id, user_id),
  CONSTRAINT fk_reply_request FOREIGN KEY (request_id) REFERENCES urgent_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_reply_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (full_name, email, password_hash, role, phone, area, is_verified) VALUES
('Site Admin', 'admin@hirehobe.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '01700000001', 'Zindabazar', 1),
('Rafiq Plumber', 'rafiq@hirehobe.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'helper', '01700000002', 'Amberkhana', 1),
('Nadia Tutor', 'nadia@hirehobe.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'helper', '01700000003', 'Upashahar', 0),
('Karim Electrician', 'karim@hirehobe.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'helper', '01700000004', 'Tilagarh', 1),
('Sara Seeker', 'sara@hirehobe.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seeker', '01700000005', 'Subid Bazar', 0),
('Tanvir Seeker', 'tanvir@hirehobe.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seeker', '01700000006', 'Mirabazar', 0);

INSERT INTO services (helper_id, title, category, description, price, status) VALUES
(2, 'Home plumbing repair', 'Plumbing', 'Leaks, taps and pipe fixing at your home.', 500, 'available'),
(2, 'Water tank cleaning', 'Cleaning', 'Full cleaning and disinfection of overhead tanks.', 1200, 'available'),
(2, 'Kitchen sink unblocking', 'Plumbing', 'Quick drain clearing.', 400, 'available'),
(3, 'Math tutoring (grades 6-10)', 'Tutoring', 'One-to-one lessons at your home or online.', 600, 'available'),
(3, 'English conversation practice', 'Tutoring', 'Speaking practice for students and job seekers.', 500, 'available'),
(3, 'Homework help for kids', 'Tutoring', 'Friendly help for primary school students.', 350, 'busy'),
(4, 'Electrical wiring check', 'Electrical', 'Safety inspection of home wiring.', 700, 'available'),
(4, 'Ceiling fan installation', 'Electrical', 'Fast and tidy fan fitting.', 450, 'available'),
(4, 'Generator maintenance', 'Appliance Repair', 'Service and repair for small generators.', 1500, 'available'),
(4, 'Emergency power fault repair', 'Electrical', 'Same-day help for power cuts inside your home.', 900, 'available');

INSERT INTO bookings (service_id, seeker_id, booking_date, time_slot, notes, status) VALUES
(1, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00 - 11:00', 'Flat 2A, Subid Bazar', 'confirmed'),
(4, 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '16:00 - 18:00', NULL, 'pending'),
(7, 6, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '11:00 - 13:00', 'Mirabazar, Road 3', 'pending'),
(5, 6, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '14:00 - 16:00', NULL, 'completed'),
(8, 5, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '18:00 - 20:00', NULL, 'cancelled');

INSERT INTO reviews (booking_id, service_id, seeker_id, helper_id, rating, comment) VALUES
(4, 5, 6, 3, 5, 'Patient and very helpful.');

INSERT INTO urgent_requests (user_id, category, title, location, budget, needed_by, contact_phone, description, urgency, status) VALUES
(5, 'Plumbing', 'Burst pipe leaking fast', 'Subid Bazar, House 12, Sylhet', 800, 'Within 2 hours', '01700000005', 'Kitchen pipe burst, water on the floor. Need someone now.', 'critical', 'open'),
(6, 'Electrical', 'Power fault in one room', 'Mirabazar, Road 3', 600, 'Today', '01700000006', 'Sockets in the bedroom have no power.', 'high', 'open');

INSERT INTO urgent_replies (request_id, user_id, offer_price, message) VALUES
(1, 2, 700, 'I can arrive in 30 minutes.'),
(2, 4, 550, 'Available this afternoon.');
