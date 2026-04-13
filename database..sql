-- ============================================================
--  Subhodaya Clinic - Complete Database Schema
--  Run this file in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS subhodaya_clinic
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE subhodaya_clinic;

-- ── 1. USERS (patients, receptionist, dentist) ──────────────
CREATE TABLE IF NOT EXISTS users (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  full_name    VARCHAR(150)        NOT NULL,
  phone        VARCHAR(15)         NOT NULL UNIQUE,
  password     VARCHAR(255)        NOT NULL,   -- hashed with password_hash()
  role         ENUM('patient','receptionist','dentist') NOT NULL DEFAULT 'patient',
  created_at   TIMESTAMP           DEFAULT CURRENT_TIMESTAMP
);

-- Demo accounts (passwords stored as plain bcrypt hashes for "receptionist" and "dentist")
-- Receptionist: 9999999999 / receptionist
-- Dentist:      8888888888 / dentist
INSERT INTO users (full_name, phone, password, role) VALUES
  ('Receptionist', '9999999999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'receptionist'),
  ('Dr. Smith',    '8888888888', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dentist')
ON DUPLICATE KEY UPDATE id=id;
-- NOTE: above hash = bcrypt of "password" (Laravel default).
-- After import, update with correct hashes via PHP:
--   UPDATE users SET password=PASSWORD_HASH('receptionist') WHERE phone='9999999999';

-- ── 2. APPOINTMENTS ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS appointments (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  token_number   VARCHAR(20)        NOT NULL UNIQUE,
  patient_id     INT                NOT NULL,
  patient_name   VARCHAR(150)       NOT NULL,          -- denormalized for speed
  patient_phone  VARCHAR(15)        NOT NULL,
  appt_date      DATE               NOT NULL,
  time_slot      VARCHAR(20)        NOT NULL,          -- e.g. "09:00 AM"
  issue          TEXT               DEFAULT NULL,
  appt_type      ENUM('online','walk-in') NOT NULL DEFAULT 'online',
  status         ENUM('waiting','arrived','in-consultation','completed','cancelled')
                                    NOT NULL DEFAULT 'waiting',
  queue_position INT                DEFAULT NULL,
  created_at     TIMESTAMP          DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 3. CONSULTATIONS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS consultations (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id  INT          NOT NULL UNIQUE,
  dentist_id      INT          NOT NULL,
  symptoms        TEXT         DEFAULT NULL,
  diagnosis       TEXT         DEFAULT NULL,
  medicines       TEXT         DEFAULT NULL,
  notes           TEXT         DEFAULT NULL,
  treatment_cost  DECIMAL(10,2) DEFAULT NULL,
  completed_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  FOREIGN KEY (dentist_id)     REFERENCES users(id)
);

-- ── INDEXES ─────────────────────────────────────────────────
CREATE INDEX idx_appt_date   ON appointments(appt_date);
CREATE INDEX idx_appt_status ON appointments(status);
CREATE INDEX idx_appt_token  ON appointments(token_number);
CREATE INDEX idx_appt_phone  ON appointments(patient_phone);