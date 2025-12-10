-- Veterinary Patient Record Management System
-- Core Database Schema with Security Features

-- Drop existing database and create fresh one with consistent naming
DROP DATABASE IF EXISTS vet_clinic;
CREATE DATABASE vet_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vet_clinic;

-- ============================================================
-- 1. CORE TABLES
-- ============================================================

-- Owners Table
CREATE TABLE Owners (
  owner_id INT PRIMARY KEY AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  address VARCHAR(255),
  city VARCHAR(100),
  state VARCHAR(50),
  zip_code VARCHAR(10),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_owner_name (last_name, first_name)
);

-- Animals Table
CREATE TABLE Animals (
  animal_id INT PRIMARY KEY AUTO_INCREMENT,
  owner_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  species VARCHAR(50) NOT NULL,
  breed VARCHAR(100),
  date_of_birth DATE,
  weight_kg DECIMAL(10, 2),
  microchip_id VARCHAR(50),
  medical_notes TEXT,
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES Owners(owner_id) ON DELETE RESTRICT,
  INDEX idx_owner_id (owner_id),
  INDEX idx_name (name),
  INDEX idx_active (is_active)
);

-- Veterinarians Table
CREATE TABLE Veterinarians (
  vet_id INT PRIMARY KEY AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  license_number VARCHAR(50) NOT NULL UNIQUE,
  specialization VARCHAR(100),
  phone VARCHAR(20),
  email VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_license (license_number)
);

-- Appointments Table
CREATE TABLE Appointments (
  appointment_id INT PRIMARY KEY AUTO_INCREMENT,
  animal_id INT NOT NULL,
  vet_id INT NOT NULL,
  appointment_date DATETIME NOT NULL,
  reason_for_visit VARCHAR(255) NOT NULL,
  status ENUM('scheduled', 'completed', 'cancelled', 'no-show') DEFAULT 'scheduled',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES Animals(animal_id) ON DELETE RESTRICT,
  FOREIGN KEY (vet_id) REFERENCES Veterinarians(vet_id) ON DELETE RESTRICT,
  INDEX idx_animal_id (animal_id),
  INDEX idx_vet_id (vet_id),
  INDEX idx_date (appointment_date),
  INDEX idx_status (status)
);

-- Treatments Table
CREATE TABLE Treatments (
  treatment_id INT PRIMARY KEY AUTO_INCREMENT,
  animal_id INT NOT NULL,
  vet_id INT NOT NULL,
  appointment_id INT,
  treatment_type VARCHAR(100) NOT NULL,
  treatment_description TEXT,
  treatment_date DATE NOT NULL,
  cost DECIMAL(10, 2),
  status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES Animals(animal_id) ON DELETE RESTRICT,
  FOREIGN KEY (vet_id) REFERENCES Veterinarians(vet_id) ON DELETE RESTRICT,
  FOREIGN KEY (appointment_id) REFERENCES Appointments(appointment_id) ON DELETE SET NULL,
  INDEX idx_animal_id (animal_id),
  INDEX idx_status (status),
  INDEX idx_active (is_active)
);

-- Prescriptions Table
CREATE TABLE Prescriptions (
  prescription_id INT PRIMARY KEY AUTO_INCREMENT,
  animal_id INT NOT NULL,
  vet_id INT NOT NULL,
  treatment_id INT,
  medication_name VARCHAR(100) NOT NULL,
  dosage VARCHAR(50) NOT NULL,
  frequency VARCHAR(50) NOT NULL,
  duration_days INT,
  refills_remaining INT DEFAULT 0,
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES Animals(animal_id) ON DELETE RESTRICT,
  FOREIGN KEY (vet_id) REFERENCES Veterinarians(vet_id) ON DELETE RESTRICT,
  FOREIGN KEY (treatment_id) REFERENCES Treatments(treatment_id) ON DELETE SET NULL,
  INDEX idx_animal_id (animal_id),
  INDEX idx_active (is_active)
);

-- ============================================================
-- 2. SECURITY & AUDIT TABLES
-- ============================================================

-- System Users Table (for application access)
CREATE TABLE System_Users (
  user_id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'vet', 'assistant', 'receptionist') NOT NULL,
  first_name VARCHAR(100),
  last_name VARCHAR(100),
  is_active BOOLEAN DEFAULT TRUE,
  last_login DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username),
  INDEX idx_role (role)
);

-- Audit Log Table
CREATE TABLE Audit_Log (
  audit_id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  table_name VARCHAR(100) NOT NULL,
  operation ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
  record_id INT,
  old_values JSON,
  new_values JSON,
  change_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ip_address VARCHAR(45),
  FOREIGN KEY (user_id) REFERENCES System_Users(user_id) ON DELETE SET NULL,
  INDEX idx_timestamp (change_timestamp),
  INDEX idx_user (user_id),
  INDEX idx_table (table_name),
  INDEX idx_operation (operation)
);

-- Login History Table
CREATE TABLE Login_History (
  login_id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  login_timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
  ip_address VARCHAR(45),
  success BOOLEAN DEFAULT TRUE,
  failure_reason VARCHAR(255),
  FOREIGN KEY (user_id) REFERENCES System_Users(user_id) ON DELETE CASCADE,
  INDEX idx_user_id (user_id),
  INDEX idx_timestamp (login_timestamp)
);

-- ============================================================
-- 3. CONSTRAINT CHECKS & VALIDATION
-- ============================================================

ALTER TABLE Animals
ADD CONSTRAINT chk_valid_weight CHECK (weight_kg > 0 OR weight_kg IS NULL);

ALTER TABLE Treatments
ADD CONSTRAINT chk_valid_cost CHECK (cost >= 0 OR cost IS NULL);

ALTER TABLE Prescriptions
ADD CONSTRAINT chk_valid_refills CHECK (refills_remaining >= 0);

COMMIT;
