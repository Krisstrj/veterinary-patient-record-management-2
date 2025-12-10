-- Sample data for testing

-- Insert sample owners
INSERT INTO owners (first_name, last_name, email, phone, address, city) VALUES
('John', 'Smith', 'john.smith@email.com', '555-0001', '123 Main St', 'New York'),
('Sarah', 'Johnson', 'sarah.j@email.com', '555-0002', '456 Oak Ave', 'Los Angeles'),
('Michael', 'Brown', 'michael.b@email.com', '555-0003', '789 Pine Rd', 'Chicago');

-- Insert sample veterinarians
INSERT INTO veterinarians (first_name, last_name, license_num, specialization, phone, email) VALUES
('Dr. Emily', 'Davis', 'LIC-001', 'Small Animals', '555-1001', 'emily@vet.com'),
('Dr. James', 'Wilson', 'LIC-002', 'Exotic Animals', '555-1002', 'james@vet.com');

-- Insert sample animals
INSERT INTO animals (owner_id, name, species, breed, date_of_birth, weight_kg) VALUES
(1, 'Max', 'Dog', 'Golden Retriever', '2020-03-15', 28.5),
(1, 'Bella', 'Cat', 'Persian', '2021-07-22', 4.2),
(2, 'Charlie', 'Dog', 'Labrador', '2019-05-10', 32.1),
(3, 'Whiskers', 'Cat', 'Siamese', '2022-01-05', 3.8);

-- Insert system users
-- Admin user (admin/admin123)
INSERT INTO system_users (username, email, password_hash, role, first_name, last_name) VALUES
('admin', 'admin@vet.com', '$2y$12$hashed_admin_password', 'admin', 'Admin', 'User');

-- Veterinarian user (vet1/vet123)
INSERT INTO system_users (username, email, password_hash, role, first_name, last_name) VALUES
('vet1', 'vet1@vet.com', '$2y$12$hashed_vet_password', 'veterinarian', 'Dr. Emily', 'Davis');

-- Pet owner users
-- owner1/owner123
INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name) VALUES
(1, 'owner1', 'john.smith@email.com', '$2y$12$hashed_owner1_password', 'pet_owner', 'John', 'Smith');

-- owner2/owner123
INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name) VALUES
(2, 'owner2', 'sarah.j@email.com', '$2y$12$hashed_owner2_password', 'pet_owner', 'Sarah', 'Johnson');

-- owner3/owner123
INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name) VALUES
(3, 'owner3', 'michael.b@email.com', '$2y$12$hashed_owner3_password', 'pet_owner', 'Michael', 'Brown');

-- Insert sample appointments
INSERT INTO appointments (animal_id, vet_id, appointment_date, reason_for_visit, status, notes) VALUES
(1, 1, '2025-01-15 10:00:00', 'Regular Checkup', 'scheduled', 'Annual wellness check'),
(2, 1, '2025-01-16 14:30:00', 'Vaccination', 'scheduled', 'Booster shots'),
(3, 2, '2025-01-20 09:00:00', 'Dental Cleaning', 'completed', 'Professional cleaning done');
