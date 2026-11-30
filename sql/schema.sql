-- TESLA / MariaDB 11.x, utf8mb4, InnoDB. Se ejecuta con bin/setup.php.
CREATE TABLE IF NOT EXISTS roles (
  id SMALLINT UNSIGNED PRIMARY KEY,
  name VARCHAR(24) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id SMALLINT UNSIGNED NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS routes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  origin VARCHAR(110) NOT NULL,
  destination VARCHAR(110) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_route (origin,destination),
  CONSTRAINT ck_route_different CHECK (origin <> destination)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS vehicles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(90) NOT NULL,
  plate VARCHAR(30) NOT NULL UNIQUE,
  capacity SMALLINT UNSIGNED NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT ck_capacity CHECK (capacity BETWEEN 1 AND 70)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS seats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  number SMALLINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_vehicle_seat (vehicle_id,number),
  CONSTRAINT fk_seat_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS departures (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  departure_at DATETIME NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  status ENUM('PUBLISHED','CANCELLED') NOT NULL DEFAULT 'PUBLISHED',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_price CHECK (price >= 0),
  CONSTRAINT fk_departure_route FOREIGN KEY (route_id) REFERENCES routes(id),
  CONSTRAINT fk_departure_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
  INDEX ix_departure_time (departure_at,status),
  UNIQUE KEY uq_vehicle_time (vehicle_id,departure_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS departure_seats (
  departure_id BIGINT UNSIGNED NOT NULL,
  seat_id BIGINT UNSIGNED NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (departure_id,seat_id),
  CONSTRAINT fk_ds_departure FOREIGN KEY (departure_id) REFERENCES departures(id),
  CONSTRAINT fk_ds_seat FOREIGN KEY (seat_id) REFERENCES seats(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS passengers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  document_no VARCHAR(40) DEFAULT NULL,
  contact VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reservations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(28) NOT NULL UNIQUE,
  passenger_id BIGINT UNSIGNED NOT NULL,
  departure_id BIGINT UNSIGNED NOT NULL,
  seat_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('CASH','BANK_QR') NOT NULL,
  status ENUM('PENDING','CONFIRMED','CANCELLED','EXPIRED') NOT NULL DEFAULT 'PENDING',
  access_hash CHAR(64) NOT NULL,
  expires_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  confirmed_at DATETIME DEFAULT NULL,
  source ENUM('WEB','COUNTER') NOT NULL DEFAULT 'WEB',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  CONSTRAINT ck_amount CHECK (amount >= 0),
  CONSTRAINT fk_res_passenger FOREIGN KEY (passenger_id) REFERENCES passengers(id),
  CONSTRAINT fk_res_depseat FOREIGN KEY (departure_id,seat_id) REFERENCES departure_seats(departure_id,seat_id),
  CONSTRAINT fk_res_creator FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX ix_status_expiry (status,expires_at),
  INDEX ix_departure_status (departure_id,status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS active_occupancy (
  departure_id BIGINT UNSIGNED NOT NULL,
  seat_id BIGINT UNSIGNED NOT NULL,
  reservation_id BIGINT UNSIGNED NOT NULL UNIQUE,
  PRIMARY KEY (departure_id,seat_id),
  CONSTRAINT fk_occupancy_depseat FOREIGN KEY (departure_id,seat_id) REFERENCES departure_seats(departure_id,seat_id),
  CONSTRAINT fk_occupancy_res FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id BIGINT UNSIGNED NOT NULL UNIQUE,
  method ENUM('CASH','BANK_QR') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  reference VARCHAR(100) NOT NULL,
  confirmed_by BIGINT UNSIGNED NOT NULL,
  confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_payment_amount CHECK (amount > 0),
  CONSTRAINT fk_pay_res FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_pay_staff FOREIGN KEY (confirmed_by) REFERENCES users(id),
  UNIQUE KEY uq_payment_reference (method,reference)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id BIGINT UNSIGNED NOT NULL UNIQUE,
  code VARCHAR(36) NOT NULL UNIQUE,
  verify_hash CHAR(64) NOT NULL,
  used_at DATETIME DEFAULT NULL,
  used_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ticket_res FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_ticket_user FOREIGN KEY (used_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  entity VARCHAR(40) NOT NULL,
  entity_id BIGINT UNSIGNED DEFAULT NULL,
  action VARCHAR(48) NOT NULL,
  details JSON DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_event_actor FOREIGN KEY (actor_user_id) REFERENCES users(id),
  INDEX ix_audit_time (created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS idempotency (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(70) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  request_hash CHAR(64) NOT NULL,
  response_json JSON DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_idem (scope,key_hash)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS auth_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  remote_hash CHAR(64) NOT NULL,
  successful TINYINT(1) NOT NULL,
  at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX ix_attempts (remote_hash,at)
) ENGINE=InnoDB;
