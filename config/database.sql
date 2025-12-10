-- MySQL Veterinary Management System Database Schema
-- Follows ERD with proper relationships and security

-- Create database
CREATE DATABASE IF NOT EXISTS vet_management;
USE dbms-pet-record-management;

-- ===== CORE BUSINESS ENTITIES =====

-- OWNERS table - Pet owners/customers
CREATE TABLE owners (
  owner_id INT PRIMARY KEY AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) UNIQUE NOT NULL,
  phone VARCHAR(15),
  address VARCHAR(255),
  city VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ANIMALS table - Pets owned by owners
CREATE TABLE animals (
  animal_id INT PRIMARY KEY AUTO_INCREMENT,
  owner_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  species VARCHAR(50) NOT NULL,
  breed VARCHAR(100),
  date_of_birth DATE,
  weight_kg DECIMAL(6, 2),
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES owners(owner_id) ON DELETE CASCADE,
  INDEX idx_owner_id (owner_id),
  INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VETERINARIANS table
CREATE TABLE veterinarians (
  vet_id INT PRIMARY KEY AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  license_num VARCHAR(50) UNIQUE NOT NULL,
  specialization VARCHAR(100),
  phone VARCHAR(15),
  email VARCHAR(120),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- APPOINTMENTS table
CREATE TABLE appointments (
  appointment_id INT PRIMARY KEY AUTO_INCREMENT,
  animal_id INT NOT NULL,
  vet_id INT NOT NULL,
  appointment_date DATETIME NOT NULL,
  reason_for_visit VARCHAR(255),
  status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES animals(animal_id) ON DELETE CASCADE,
  FOREIGN KEY (vet_id) REFERENCES veterinarians(vet_id),
  INDEX idx_animal_id (animal_id),
  INDEX idx_vet_id (vet_id),
  INDEX idx_appointment_date (appointment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TREATMENTS table
CREATE TABLE treatments (
  treatment_id INT PRIMARY KEY AUTO_INCREMENT,
  animal_id INT NOT NULL,
  vet_id INT NOT NULL,
  appointment_id INT,
  treatment_type VARCHAR(100),
  treatment_date DATE NOT NULL,
  cost DECIMAL(10, 2),
  status ENUM('ongoing', 'completed', 'pending') DEFAULT 'pending',
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES animals(animal_id) ON DELETE CASCADE,
  FOREIGN KEY (vet_id) REFERENCES veterinarians(vet_id),
  FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE SET NULL,
  INDEX idx_animal_id (animal_id),
  INDEX idx_vet_id (vet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PRESCRIPTIONS table
CREATE TABLE prescriptions (
  prescription_id INT PRIMARY KEY AUTO_INCREMENT,
  animal_id INT NOT NULL,
  vet_id INT NOT NULL,
  treatment_id INT NOT NULL,
  medication_name VARCHAR(150) NOT NULL,
  dosage VARCHAR(100),
  frequency VARCHAR(100),
  duration_days INT,
  refills_remaining INT DEFAULT 0,
  is_active BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES animals(animal_id) ON DELETE CASCADE,
  FOREIGN KEY (vet_id) REFERENCES veterinarians(vet_id),
  FOREIGN KEY (treatment_id) REFERENCES treatments(treatment_id) ON DELETE CASCADE,
  INDEX idx_animal_id (animal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== SECURITY & AUDIT ENTITIES =====

-- SYSTEM_USERS table - Authentication users (merged owners with user data)
CREATE TABLE system_users (
  user_id INT PRIMARY KEY AUTO_INCREMENT,
  owner_id INT,
  username VARCHAR(80) UNIQUE NOT NULL,
  email VARCHAR(120) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'veterinarian', 'pet_owner') NOT NULL DEFAULT 'pet_owner',
  first_name VARCHAR(100),
  last_name VARCHAR(100),
  is_active BOOLEAN DEFAULT TRUE,
  last_login DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES owners(owner_id) ON DELETE SET NULL,
  INDEX idx_username (username),
  INDEX idx_role (role),
  INDEX idx_owner_id (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AUDIT_LOG table - Track all changes for security
CREATE TABLE audit_log (
  audit_id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  table_name VARCHAR(100),
  operation ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
  record_id INT,
  old_values JSON,
  new_values JSON,
  timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ip_address VARCHAR(45),
  FOREIGN KEY (user_id) REFERENCES system_users(user_id),
  INDEX idx_user_id (user_id),
  INDEX idx_timestamp (timestamp),
  INDEX idx_table_name (table_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- LOGIN_HISTORY table - Track login attempts
CREATE TABLE login_history (
  login_id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  username VARCHAR(80),
  login_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ip_address VARCHAR(45),
  success BOOLEAN DEFAULT FALSE,
  failure_reason VARCHAR(255),
  INDEX idx_user_id (user_id),
  INDEX idx_login_timestamp (login_timestamp),
  FOREIGN KEY (user_id) REFERENCES system_users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create indexes for common queries
CREATE INDEX idx_animal_owner ON animals(owner_id);
CREATE INDEX idx_appointment_animal ON appointments(animal_id);
CREATE INDEX idx_treatment_animal ON treatments(animal_id);
CREATE INDEX idx_prescription_animal ON prescriptions(animal_id);
