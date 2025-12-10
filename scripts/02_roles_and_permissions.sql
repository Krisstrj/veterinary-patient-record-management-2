-- Fixed database name consistency (vet_clinic instead of veterinary_clinic)
USE vet_clinic;

-- ============================================================
-- 1. DROP EXISTING ROLES & USERS (if any)
-- ============================================================
-- Removed @'%' from role names (MySQL roles don't use @host syntax)
DROP ROLE IF EXISTS admin_role;
DROP ROLE IF EXISTS vet_role;
DROP ROLE IF EXISTS assistant_role;
DROP ROLE IF EXISTS receptionist_role;

-- ============================================================
-- 2. CREATE ROLES
-- ============================================================
CREATE ROLE admin_role;
CREATE ROLE vet_role;
CREATE ROLE assistant_role;
CREATE ROLE receptionist_role;

-- ============================================================
-- 3. GRANT PERMISSIONS TO ROLES
-- ============================================================

-- ADMIN ROLE: Full access to all tables
GRANT ALL PRIVILEGES ON vet_clinic.* TO admin_role;
GRANT GRANT OPTION ON vet_clinic.* TO admin_role;

-- VET ROLE: Read/write animals, treatments, prescriptions
GRANT SELECT, INSERT, UPDATE ON vet_clinic.Animals TO vet_role;
GRANT SELECT, INSERT, UPDATE ON vet_clinic.Appointments TO vet_role;
GRANT SELECT, INSERT, UPDATE ON vet_clinic.Treatments TO vet_role;
GRANT SELECT, INSERT, UPDATE ON vet_clinic.Prescriptions TO vet_role;
GRANT SELECT ON vet_clinic.Owners TO vet_role;
GRANT SELECT ON vet_clinic.Veterinarians TO vet_role;
GRANT SELECT ON vet_clinic.Audit_Log TO vet_role;
GRANT EXECUTE ON vet_clinic.* TO vet_role;

-- ASSISTANT ROLE: Limited updates (appointments, vitals)
GRANT SELECT ON vet_clinic.Animals TO assistant_role;
GRANT SELECT, INSERT, UPDATE ON vet_clinic.Appointments TO assistant_role;
GRANT SELECT ON vet_clinic.Treatments TO assistant_role;
GRANT SELECT ON vet_clinic.Owners TO assistant_role;
GRANT SELECT ON vet_clinic.Veterinarians TO assistant_role;
-- Removed procedure grants - will be added after procedures are created in script 04

-- RECEPTIONIST ROLE: Appointment scheduling only
GRANT SELECT ON vet_clinic.Animals TO receptionist_role;
GRANT SELECT, INSERT ON vet_clinic.Appointments TO receptionist_role;
GRANT SELECT ON vet_clinic.Owners TO receptionist_role;
GRANT SELECT ON vet_clinic.Veterinarians TO receptionist_role;
-- Removed procedure grants - will be added after procedures are created in script 04

-- ============================================================
-- 4. CREATE DATABASE USERS & ASSIGN ROLES
-- ============================================================

-- Admin User
SQL query: Copy


CREATE USER IF NOT EXISTS 'admin_user'@'localhost' IDENTIFIED BY 'secure_admin_password_123';
MySQL said: Documentation

#144 - Table '.\mysql\roles_mapping' is marked as crashed and last (automatic?) repair failed

-- Vet User
CREATE USER IF NOT EXISTS 'vet_user'@'localhost' IDENTIFIED BY 'secure_vet_password_456';
GRANT vet_role TO 'vet_user'@'localhost';
ALTER USER 'vet_user'@'localhost' DEFAULT ROLE vet_role;

-- Assistant User
CREATE USER IF NOT EXISTS 'assistant_user'@'localhost' IDENTIFIED BY 'secure_assistant_password_789';
GRANT assistant_role TO 'assistant_user'@'localhost';
ALTER USER 'assistant_user'@'localhost' DEFAULT ROLE assistant_role;

-- Receptionist User
CREATE USER IF NOT EXISTS 'receptionist_user'@'localhost' IDENTIFIED BY 'secure_receptionist_password_012';
GRANT receptionist_role TO 'receptionist_user'@'localhost';
ALTER USER 'receptionist_user'@'localhost' DEFAULT ROLE receptionist_role;

-- ============================================================
-- 5. FLUSH PRIVILEGES
-- ============================================================
FLUSH PRIVILEGES;
