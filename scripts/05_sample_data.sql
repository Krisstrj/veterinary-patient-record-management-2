-- Sample Data for Testing
USE vet_clinic;

-- ============================================================
-- 1. INSERT SYSTEM USERS (application users)
-- ============================================================

INSERT INTO System_Users (username, email, password_hash, role, first_name, last_name, is_active)
VALUES 
  ('admin_app', 'admin@vetclinic.com', SHA2('admin_secure_123', 256), 'admin', 'Admin', 'User', TRUE),
  ('dr_smith', 'smith@vetclinic.com', SHA2('vet_secure_456', 256), 'vet', 'Dr. John', 'Smith', TRUE),
  ('dr_johnson', 'johnson@vetclinic.com', SHA2('vet_secure_789', 256), 'vet', 'Dr. Sarah', 'Johnson', TRUE),
  ('nurse_marie', 'marie@vetclinic.com', SHA2('assist_secure_123', 256), 'assistant', 'Marie', 'Davis', TRUE),
  ('receptionist_tom', 'tom@vetclinic.com', SHA2('recept_secure_456', 256), 'receptionist', 'Tom', 'Wilson', TRUE);

-- ============================================================
-- 2. INSERT OWNERS
-- ============================================================

INSERT INTO Owners (first_name, last_name, phone, email, address, city, state, zip_code)
VALUES 
  ('John', 'Doe', '555-0101', 'john.doe@email.com', '123 Main St', 'Springfield', 'IL', '62701'),
  ('Jane', 'Smith', '555-0102', 'jane.smith@email.com', '456 Oak Ave', 'Springfield', 'IL', '62702'),
  ('Michael', 'Brown', '555-0103', 'michael.brown@email.com', '789 Pine Rd', 'Springfield', 'IL', '62703'),
  ('Emily', 'Johnson', '555-0104', 'emily.johnson@email.com', '321 Elm St', 'Springfield', 'IL', '62704'),
  ('Robert', 'Williams', '555-0105', 'robert.williams@email.com', '654 Maple Dr', 'Springfield', 'IL', '62705');

-- ============================================================
-- 3. INSERT VETERINARIANS
-- ============================================================

INSERT INTO Veterinarians (first_name, last_name, license_number, specialization, phone, email)
VALUES 
  ('John', 'Smith', 'VET001234', 'General Practice', '555-1001', 'john.smith@vetclinic.com'),
  ('Sarah', 'Johnson', 'VET002345', 'Surgery', '555-1002', 'sarah.johnson@vetclinic.com'),
  ('David', 'Lee', 'VET003456', 'Exotic Animals', '555-1003', 'david.lee@vetclinic.com'),
  ('Jennifer', 'Miller', 'VET004567', 'Dentistry', '555-1004', 'jennifer.miller@vetclinic.com');

-- ============================================================
-- 4. INSERT ANIMALS
-- ============================================================

INSERT INTO Animals (owner_id, name, species, breed, date_of_birth, weight_kg, microchip_id, is_active)
VALUES 
  (1, 'Max', 'Dog', 'Golden Retriever', '2019-05-15', 32.5, 'MC001', TRUE),
  (1, 'Whiskers', 'Cat', 'Siamese', '2020-03-22', 4.2, 'MC002', TRUE),
  (2, 'Luna', 'Dog', 'German Shepherd', '2018-11-10', 28.0, 'MC003', TRUE),
  (3, 'Rocky', 'Dog', 'Bulldog', '2021-07-08', 24.5, 'MC004', TRUE),
  (4, 'Mittens', 'Cat', 'Persian', '2019-12-01', 5.8, 'MC005', TRUE),
  (5, 'Charlie', 'Dog', 'Labrador', '2017-02-14', 35.0, 'MC006', TRUE);

-- ============================================================
-- 5. INSERT APPOINTMENTS
-- ============================================================

INSERT INTO Appointments (animal_id, vet_id, appointment_date, reason_for_visit, status, notes)
VALUES 
  (1, 1, DATE_ADD(NOW(), INTERVAL 3 DAY), 'Annual checkup', 'scheduled', 'Regular wellness visit'),
  (2, 1, DATE_ADD(NOW(), INTERVAL 5 DAY), 'Vaccination', 'scheduled', 'Annual vaccines needed'),
  (3, 2, DATE_ADD(NOW(), INTERVAL 7 DAY), 'Surgical consultation', 'scheduled', 'Pre-surgical evaluation'),
  (4, 1, DATE_ADD(NOW(), INTERVAL 10 DAY), 'Dental cleaning', 'scheduled', 'Teeth cleaning needed'),
  (5, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Checkup', 'completed', 'All good');

-- ============================================================
-- 6. INSERT TREATMENTS
-- ============================================================

INSERT INTO Treatments (animal_id, vet_id, appointment_id, treatment_type, treatment_description, treatment_date, cost, status, is_active)
VALUES 
  (1, 1, 5, 'Vaccination', 'Annual booster vaccines administered', CURDATE(), 150.00, 'completed', TRUE),
  (2, 1, NULL, 'Ear cleaning', 'Routine ear cleaning and inspection', CURDATE(), 75.00, 'completed', TRUE),
  (3, 2, NULL, 'Pre-surgical exam', 'Full examination before planned surgery', CURDATE(), 200.00, 'completed', TRUE),
  (6, 1, NULL, 'Dental scaling', 'Professional dental scaling and polishing', CURDATE(), 300.00, 'completed', TRUE);

-- ============================================================
-- 7. INSERT PRESCRIPTIONS
-- ============================================================

INSERT INTO Prescriptions (animal_id, vet_id, treatment_id, medication_name, dosage, frequency, duration_days, refills_remaining, is_active)
VALUES 
  (1, 1, 1, 'Rimadyl', '100mg', 'Twice daily', 10, 2, TRUE),
  (2, 1, 2, 'Mometamax', '10 drops', 'Twice daily', 7, 1, TRUE),
  (3, 2, 3, 'Cerenia', '1mg/kg', 'Once daily', 5, 0, TRUE),
  (6, 1, 4, 'Doxycycline', '250mg', 'Twice daily', 14, 1, TRUE),
  (4, 1, NULL, 'Amoxicillin', '125mg', 'Three times daily', 10, 0, TRUE);

-- ============================================================
-- 8. INSERT SAMPLE AUDIT LOG (for demonstration)
-- ============================================================

INSERT INTO Audit_Log (table_name, operation, record_id, old_values, new_values, user_id)
VALUES 
  ('Animals', 'INSERT', 1, NULL, JSON_OBJECT('animal_id', 1, 'name', 'Max', 'species', 'Dog'), 1),
  ('Appointments', 'INSERT', 1, NULL, JSON_OBJECT('appointment_id', 1, 'status', 'scheduled'), 5),
  ('Treatments', 'INSERT', 1, NULL, JSON_OBJECT('treatment_id', 1, 'treatment_type', 'Vaccination'), 2);

COMMIT;
