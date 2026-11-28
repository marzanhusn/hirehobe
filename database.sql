-- HireHobe database (5 tables). Import: mysql -u root -p < database.sql
-- All demo accounts use the password:  password
CREATE DATABASE IF NOT EXISTS hirehobe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hirehobe;

DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS emergencies;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','helper','seeker') NOT NULL DEFAULT 'seeker',
  location VARCHAR(100) NOT NULL,
  photo VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  helper_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  availability_status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
  INDEX idx_title (title),
  CONSTRAINT fk_service_helper FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  booking_date DATETIME NOT NULL,
  status ENUM('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  INDEX idx_slot (service_id, booking_date),
  CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_seeker FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE emergencies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT UNSIGNED NOT NULL,
  blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  location VARCHAR(150) NOT NULL,
  details TEXT NULL,
  status ENUM('open','fulfilled','cancelled') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_emergency_seeker FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE responses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  emergency_id INT UNSIGNED NOT NULL,
  volunteer_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_one_reply (emergency_id, volunteer_id),
  CONSTRAINT fk_resp_emergency FOREIGN KEY (emergency_id) REFERENCES emergencies(id) ON DELETE CASCADE,
  CONSTRAINT fk_resp_volunteer FOREIGN KEY (volunteer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (name,email,password,role,location) VALUES
('Site Admin','admin@hirehobe.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','Dhaka'),
('Rafiq Plumber','rafiq@hirehobe.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','helper','Mirpur'),
('Nadia Tutor','nadia@hirehobe.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','helper','Dhanmondi'),
('Karim Electrician','karim@hirehobe.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','helper','Uttara'),
('Sara Seeker','sara@hirehobe.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','seeker','Mirpur'),
('Tanvir Seeker','tanvir@hirehobe.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','seeker','Banani');

INSERT INTO services (helper_id,title,description,price,availability_status) VALUES
(2,'Home plumbing repair','Leaks, taps and pipe fixing at your home.',25.00,'available'),
(2,'Water tank cleaning','Full cleaning and disinfection of overhead tanks.',40.00,'available'),
(2,'Bathroom fitting installation','New basin, commode and shower fitting.',55.00,'unavailable'),
(3,'Math tutoring (grades 6-10)','One-to-one lessons at your home or online.',15.00,'available'),
(3,'English conversation practice','Speaking practice for students and job seekers.',12.00,'available'),
(3,'Exam preparation coaching','Revision plans and mock tests.',20.00,'available'),
(4,'Electrical wiring check','Safety inspection of home wiring.',30.00,'available'),
(4,'Ceiling fan installation','Fast and tidy fan fitting.',18.00,'available'),
(4,'Generator maintenance','Service and repair for small generators.',45.00,'available'),
(4,'Emergency power fault repair','Same-day help for power cuts inside your home.',35.00,'available'),
(3,'Homework help for kids','Friendly help for primary school students.',10.00,'available'),
(2,'Kitchen sink unblocking','Quick drain clearing.',22.00,'available');

INSERT INTO bookings (service_id,seeker_id,booking_date,status) VALUES
(1,5,DATE_ADD(NOW(), INTERVAL 2 DAY),'confirmed'),
(4,5,DATE_ADD(NOW(), INTERVAL 3 DAY),'pending'),
(7,6,DATE_ADD(NOW(), INTERVAL 4 DAY),'pending'),
(5,6,DATE_SUB(NOW(), INTERVAL 5 DAY),'completed'),
(8,5,DATE_SUB(NOW(), INTERVAL 2 DAY),'cancelled');

INSERT INTO emergencies (seeker_id,blood_group,location,details,status) VALUES
(5,'O-','Square Hospital, Dhaka','Needed within 24 hours for surgery.','open'),
(6,'B+','Dhaka Medical College','Two donors needed for a family member.','open'),
(5,'A+','Labaid Hospital','Thank you everyone!','fulfilled');

INSERT INTO responses (emergency_id,volunteer_id,message) VALUES
(1,2,'I am O- and can come to Square Hospital at 5 pm.'),
(1,3,'I can help find donors in Dhanmondi, calling friends now.'),
(3,4,'I am A+ and available this evening.');
