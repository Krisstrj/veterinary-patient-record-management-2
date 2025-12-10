-- ============================================================
-- VETERINARY CLINIC MANAGEMENT SYSTEM - SEED DATA
-- ============================================================

USE dbms-pet-record-management;

-- ============================================================
-- 1. INSERT TEST OWNERS
-- ============================================================

INSERT INTO owners (first_name, last_name, email, phone, address, city, state, zip_code) VALUES
('John', 'Smith', 'john.smith@email.com', '555-0101', '123 Main St', 'Springfield', 'IL', '62701'),
('Sarah', 'Johnson', 'sarah.johnson@email.com', '555-0102', '456 Oak Ave', 'Springfield', 'IL', '62702'),
('Michael', 'Williams', 'michael.williams@email.com', '555-0103', '789 Pine Rd', 'Springfield', 'IL', '62703'),
('Emily', 'Brown', 'emily.brown@email.com', '555-0104', '321 Elm St', 'Springfield', 'IL', '62704'),
('David', 'Davis', 'david.davis@email.com', '555-0105', '654 Maple Dr', 'Springfield', 'IL', '62705');

-- ============================================================
-- 2. INSERT TEST ANIMALS
-- ============================================================

INSERT INTO animals (owner_id, name, species, breed, date_of_birth, weight_kg, microchip_id) VALUES
(1, 'Buddy', 'Dog', 'Golden Retriever', '2020-03-15', 28.5, 'MC001'),
(1, 'Whiskers', 'Cat', 'Siamese', '2019-07-22', 4.2, 'MC002'),
(2, 'Max', 'Dog', 'German Shepherd', '2021-01-10', 32.0, 'MC003'),
(2, 'Luna', 'Cat', 'Persian', '2018-11-30', 3.8, 'MC004'),
(3, 'Charlie', 'Dog', 'Labrador', '2020-06-05', 30.5, 'MC005'),
(4, 'Mittens', 'Cat', 'Tabby', '2019-02-14', 5.1, 'MC006'),
(5, 'Rocky', 'Dog', 'Bulldog', '2021-09-20', 25.3, 'MC007');

-- ============================================================
-- 3. INSERT TEST VETERINARIANS
-- ============================================================

INSERT INTO veterinarians (first_name, last_name, license_number, specialization, phone, email) VALUES
('Dr. Robert', 'Patterson', 'VET001234', 'Small Animal Medicine', '555-1001', 'dr.patterson@clinic.com'),
('Dr. Jennifer', 'Martinez', 'VET001235', 'Surgery', '555-1002', 'dr.martinez@clinic.com'),
('Dr. James', 'Taylor', 'VET001236', 'Orthopedics', '555-1003', 'dr.taylor@clinic.com'),
('Dr. Lisa', 'Anderson', 'VET001237', 'Dermatology', '555-1004', 'dr.anderson@clinic.com');

-- ============================================================
-- 4. INSERT TEST APPOINTMENTS
-- ============================================================

INSERT INTO appointments (animal_id, vet_id, appointment_date, reason_for_visit, status, notes) VALUES
(1, 1, '2024-12-15 10:00:00', 'Annual Checkup', 'completed', 'All vitals normal'),
(2, 1, '2024-12-16 14:30:00', 'Vaccination', 'completed', 'Rabies vaccine administered'),
(3, 2, '2024-12-17 09:00:00', 'Dental Cleaning', 'scheduled', 'Needs cleaning'),
(4, 1, '2024-12-18 15:00:00', 'Weight Management', 'scheduled', 'Overweight - discuss diet'),
(5, 3, '2024-12-19 11:00:00', 'Lameness Evaluation', 'completed', 'Left hind leg - mild inflammation'),
(6, 4, '2024-12-20 13:30:00', 'Skin Issues', 'scheduled', 'Itching and hair loss'),
(7, 2, '2024-12-21 10:30:00', 'Pre-surgery Exam', 'scheduled', 'ACL repair');

-- ============================================================
-- 5. INSERT TEST TREATMENTS
-- ============================================================

INSERT INTO treatments (animal_id, appointment_id, vet_id, treatment_type, treatment_date, cost, status, notes) VALUES
(1, 1, 1, 'Physical Examination', '2024-12-15', 75.00, 'completed', 'Healthy dog, no issues found'),
(2, 2, 1, 'Vaccination', '2024-12-16', 50.00, 'completed', 'Rabies booster'),
(3, 3, 2, 'Dental Cleaning', '2024-12-17', 250.00, 'pending', 'Scheduled for next week'),
(4, 4, 1, 'Consultation', '2024-12-18', 60.00, 'pending', 'Dietary consultation needed'),
(5, 5, 3, 'X-ray', '2024-12-19', 150.00, 'completed', 'Confirmed inflammation'),
(6, 6, 4, 'Skin Scraping', '2024-12-20', 85.00, 'pending', 'Diagnostic test scheduled'),
(7, 7, 2, 'Pre-op Assessment', '2024-12-21', 100.00, 'pending', 'Surgery date: 12-28-2024');

-- ============================================================
-- 6. INSERT TEST PRESCRIPTIONS
-- ============================================================

INSERT INTO prescriptions (animal_id, vet_id, treatment_id, medication_name, dosage, frequency, duration_days, quantity, refills_remaining, instructions) VALUES
(1, 1, 1, 'Fish Oil Supplement', '500mg', 'Once daily', 30, 30, 2, 'Give with food'),
(2, 1, 2, 'Post-Vaccine Care', 'As needed', 'If needed', 7, 1, 0, 'Monitor for reactions'),
(3, 2, 3, 'Dental Pro Rinse', '5ml', 'Twice daily', 14, 1, 1, 'Rinse mouth after meals'),
(4, 1, 4, 'Diet Food - Low Calorie', '2 cups', 'Twice daily', 30, 30, 0, 'Weight reduction diet'),
(5, 3, 5, 'Carprofen', '100mg', 'Twice daily', 10, 20, 1, 'For inflammation'),
(6, 4, 6, 'Anti-fungal Cream', '2%', 'Twice daily', 14, 1, 2, 'Apply to affected areas'),
(7, 2, 7, 'Pre-op Antibiotics', '250mg', 'Three times daily', 5, 15, 0, 'Start 1 day before surgery');

-- ============================================================
-- 7. INSERT TEST SYSTEM USERS
-- ============================================================

-- Admin User (Password: admin123 - hashed as bcrypt $2y$10$ prefix required)
INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name) VALUES
(NULL, 'admin', 'admin@clinic.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'admin', 'Admin', 'User');

-- Veterinarian Users (Password: vet123 - same bcrypt hash for demo)
INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name) VALUES
(NULL, 'vet1', 'vet1@clinic.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'veterinarian', 'Dr. Robert', 'Patterson'),
(NULL, 'vet2', 'vet2@clinic.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'veterinarian', 'Dr. Jennifer', 'Martinez');

-- Pet Owner Users (Password: owner123 - same bcrypt hash for demo)
INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name) VALUES
(1, 'owner1', 'john.smith@email.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'pet_owner', 'John', 'Smith'),
(2, 'owner2', 'sarah.johnson@email.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'pet_owner', 'Sarah', 'Johnson'),
(3, 'owner3', 'michael.williams@email.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'pet_owner', 'Michael', 'Williams'),
(4, 'owner4', 'emily.brown@email.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'pet_owner', 'Emily', 'Brown'),
(5, 'owner5', 'david.davis@email.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVm', 'pet_owner', 'David', 'Davis');

-- ============================================================
-- 8. INSERT SAMPLE AUDIT LOG ENTRIES
-- ============================================================

INSERT INTO audit_log (user_id, action_type, table_name, record_id, timestamp, description) VALUES
(1, 'INSERT', 'animals', 1, NOW(), 'Created new animal record - Buddy'),
(1, 'INSERT', 'appointments', 1, NOW(), 'Scheduled appointment for Buddy'),
(2, 'UPDATE', 'treatments', 1, NOW(), 'Updated treatment status to completed'),
(1, 'VIEW', 'prescriptions', 1, NOW(), 'Admin viewed prescription record');

-- ============================================================
-- 9. INSERT SAMPLE LOGIN HISTORY
-- ============================================================

INSERT INTO login_history (user_id, ip_address, user_agent, success, login_timestamp) VALUES
(1, '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', TRUE, NOW()),
(4, '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0)', TRUE, NOW()),
(2, '192.168.1.102', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', TRUE, NOW());

-- ============================================================
-- SEED DATA IMPORT COMPLETE
-- ============================================================
-- 
-- Test Credentials:
-- Admin: admin@clinic.com / admin123
-- Vet: vet1@clinic.com / vet123
-- Owner: john.smith@email.com / owner123
--
-- ============================================================
