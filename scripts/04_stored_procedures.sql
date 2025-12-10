-- Stored Procedures for Common Operations
USE vet_clinic;

-- ============================================================
-- 1. OWNER MANAGEMENT PROCEDURES
-- ============================================================

DELIMITER //
CREATE PROCEDURE sp_add_owner(
  IN p_first_name VARCHAR(100),
  IN p_last_name VARCHAR(100),
  IN p_phone VARCHAR(20),
  IN p_email VARCHAR(100),
  IN p_address VARCHAR(255),
  IN p_city VARCHAR(100),
  IN p_state VARCHAR(50),
  IN p_zip_code VARCHAR(10),
  OUT p_owner_id INT
)
BEGIN
  START TRANSACTION;
  BEGIN
    INSERT INTO Owners (first_name, last_name, phone, email, address, city, state, zip_code)
    VALUES (p_first_name, p_last_name, p_phone, p_email, p_address, p_city, p_state, p_zip_code);
    
    SET p_owner_id = LAST_INSERT_ID();
    COMMIT;
  END;
END //
DELIMITER ;

-- ============================================================
-- 2. ANIMAL MANAGEMENT PROCEDURES
-- ============================================================

DELIMITER //
CREATE PROCEDURE sp_add_animal(
  IN p_owner_id INT,
  IN p_name VARCHAR(100),
  IN p_species VARCHAR(50),
  IN p_breed VARCHAR(100),
  IN p_date_of_birth DATE,
  IN p_weight_kg DECIMAL(10, 2),
  IN p_microchip_id VARCHAR(50),
  OUT p_animal_id INT
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error adding animal record';
  END;
  
  START TRANSACTION;
  BEGIN
    -- Verify owner exists
    IF NOT EXISTS (SELECT 1 FROM Owners WHERE owner_id = p_owner_id) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Owner not found';
    END IF;
    
    INSERT INTO Animals (owner_id, name, species, breed, date_of_birth, weight_kg, microchip_id)
    VALUES (p_owner_id, p_name, p_species, p_breed, p_date_of_birth, p_weight_kg, p_microchip_id);
    
    SET p_animal_id = LAST_INSERT_ID();
    COMMIT;
  END;
END //
DELIMITER ;

-- Get Animal Medical History
DELIMITER //
CREATE PROCEDURE sp_get_animal_history(
  IN p_animal_id INT
)
BEGIN
  SELECT 
    a.animal_id,
    a.name,
    a.species,
    a.breed,
    o.first_name,
    o.last_name,
    o.phone,
    o.email
  FROM Animals a
  JOIN Owners o ON a.owner_id = o.owner_id
  WHERE a.animal_id = p_animal_id;
  
  -- Appointments
  SELECT 
    appointment_id,
    appointment_date,
    reason_for_visit,
    status,
    notes
  FROM Appointments
  WHERE animal_id = p_animal_id
  ORDER BY appointment_date DESC;
  
  -- Treatments
  SELECT 
    treatment_id,
    treatment_type,
    treatment_date,
    cost,
    status
  FROM Treatments
  WHERE animal_id = p_animal_id
  ORDER BY treatment_date DESC;
  
  -- Prescriptions
  SELECT 
    prescription_id,
    medication_name,
    dosage,
    frequency,
    duration_days,
    refills_remaining,
    is_active
  FROM Prescriptions
  WHERE animal_id = p_animal_id
  ORDER BY created_at DESC;
END //
DELIMITER ;

-- ============================================================
-- 3. APPOINTMENT MANAGEMENT PROCEDURES
-- ============================================================

DELIMITER //
CREATE PROCEDURE sp_schedule_appointment(
  IN p_animal_id INT,
  IN p_vet_id INT,
  IN p_appointment_date DATETIME,
  IN p_reason_for_visit VARCHAR(255),
  OUT p_appointment_id INT
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error scheduling appointment';
  END;
  
  START TRANSACTION;
  BEGIN
    -- Validate inputs
    IF NOT EXISTS (SELECT 1 FROM Animals WHERE animal_id = p_animal_id) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Animal not found';
    END IF;
    
    IF NOT EXISTS (SELECT 1 FROM Veterinarians WHERE vet_id = p_vet_id) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Veterinarian not found';
    END IF;
    
    IF p_appointment_date <= NOW() THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment date must be in the future';
    END IF;
    
    INSERT INTO Appointments (animal_id, vet_id, appointment_date, reason_for_visit, status)
    VALUES (p_animal_id, p_vet_id, p_appointment_date, p_reason_for_visit, 'scheduled');
    
    SET p_appointment_id = LAST_INSERT_ID();
    COMMIT;
  END;
END //
DELIMITER ;

-- Update Appointment Status
DELIMITER //
CREATE PROCEDURE sp_update_appointment(
  IN p_appointment_id INT,
  IN p_new_status ENUM('scheduled', 'completed', 'cancelled', 'no-show')
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error updating appointment';
  END;
  
  START TRANSACTION;
  BEGIN
    UPDATE Appointments
    SET status = p_new_status
    WHERE appointment_id = p_appointment_id;
    
    COMMIT;
  END;
END //
DELIMITER ;

-- ============================================================
-- 4. TREATMENT & PRESCRIPTION PROCEDURES
-- ============================================================

DELIMITER //
CREATE PROCEDURE sp_add_treatment_with_prescription(
  IN p_animal_id INT,
  IN p_vet_id INT,
  IN p_appointment_id INT,
  IN p_treatment_type VARCHAR(100),
  IN p_treatment_description TEXT,
  IN p_cost DECIMAL(10, 2),
  IN p_medication_name VARCHAR(100),
  IN p_dosage VARCHAR(50),
  IN p_frequency VARCHAR(50),
  IN p_duration_days INT,
  OUT p_treatment_id INT,
  OUT p_prescription_id INT
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error adding treatment and prescription';
  END;
  
  START TRANSACTION;
  BEGIN
    -- Add treatment
    INSERT INTO Treatments (animal_id, vet_id, appointment_id, treatment_type, treatment_description, treatment_date, cost, status)
    VALUES (p_animal_id, p_vet_id, p_appointment_id, p_treatment_type, p_treatment_description, CURDATE(), p_cost, 'completed');
    
    SET p_treatment_id = LAST_INSERT_ID();
    
    -- Add prescription
    INSERT INTO Prescriptions (animal_id, vet_id, treatment_id, medication_name, dosage, frequency, duration_days, is_active)
    VALUES (p_animal_id, p_vet_id, p_treatment_id, p_medication_name, p_dosage, p_frequency, p_duration_days, TRUE);
    
    SET p_prescription_id = LAST_INSERT_ID();
    COMMIT;
  END;
END //
DELIMITER ;

-- Get Active Prescriptions for an Animal
DELIMITER //
CREATE PROCEDURE sp_get_active_prescriptions(
  IN p_animal_id INT
)
BEGIN
  SELECT 
    prescription_id,
    medication_name,
    dosage,
    frequency,
    duration_days,
    refills_remaining,
    created_at
  FROM Prescriptions
  WHERE animal_id = p_animal_id AND is_active = TRUE
  ORDER BY created_at DESC;
END //
DELIMITER ;

-- ============================================================
-- 5. REPORTING & ANALYTICS PROCEDURES
-- ============================================================

-- Get Upcoming Appointments
DELIMITER //
CREATE PROCEDURE sp_get_upcoming_appointments(
  IN p_days_ahead INT
)
BEGIN
  SELECT 
    app.appointment_id,
    app.appointment_date,
    app.reason_for_visit,
    app.status,
    a.name AS animal_name,
    a.species,
    CONCAT(o.first_name, ' ', o.last_name) AS owner_name,
    o.phone,
    CONCAT(v.first_name, ' ', v.last_name) AS vet_name
  FROM Appointments app
  JOIN Animals a ON app.animal_id = a.animal_id
  JOIN Owners o ON a.owner_id = o.owner_id
  JOIN Veterinarians v ON app.vet_id = v.vet_id
  WHERE app.appointment_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL p_days_ahead DAY)
    AND app.status IN ('scheduled', 'completed')
  ORDER BY app.appointment_date ASC;
END //
DELIMITER ;

-- Get Treatment Cost Summary by Vet
DELIMITER //
CREATE PROCEDURE sp_get_vet_treatment_summary(
  IN p_vet_id INT,
  IN p_start_date DATE,
  IN p_end_date DATE
)
BEGIN
  SELECT 
    CONCAT(v.first_name, ' ', v.last_name) AS vet_name,
    v.specialization,
    COUNT(DISTINCT t.treatment_id) AS total_treatments,
    SUM(t.cost) AS total_cost,
    AVG(t.cost) AS average_cost,
    COUNT(DISTINCT a.animal_id) AS unique_animals
  FROM Treatments t
  JOIN Veterinarians v ON t.vet_id = v.vet_id
  LEFT JOIN Animals a ON t.animal_id = a.animal_id
  WHERE t.vet_id = p_vet_id
    AND t.treatment_date BETWEEN p_start_date AND p_end_date
  GROUP BY v.vet_id;
END //
DELIMITER ;

-- Get Audit Log for a Specific Record
DELIMITER //
CREATE PROCEDURE sp_get_audit_trail(
  IN p_table_name VARCHAR(100),
  IN p_record_id INT
)
BEGIN
  SELECT 
    audit_id,
    user_id,
    operation,
    old_values,
    new_values,
    change_timestamp
  FROM Audit_Log
  WHERE table_name = p_table_name AND record_id = p_record_id
  ORDER BY change_timestamp DESC;
END //
DELIMITER ;

-- ============================================================
-- 6. GRANT PROCEDURE PERMISSIONS TO ROLES
-- ============================================================
-- Added procedure permissions after all procedures are created

-- VET ROLE: Execute all procedures
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_add_owner TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_add_animal TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_animal_history TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_schedule_appointment TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_update_appointment TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_add_treatment_with_prescription TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_active_prescriptions TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_upcoming_appointments TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_vet_treatment_summary TO vet_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_audit_trail TO vet_role;

-- ASSISTANT ROLE: Limited procedure access
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_schedule_appointment TO assistant_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_update_appointment TO assistant_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_upcoming_appointments TO assistant_role;

-- RECEPTIONIST ROLE: Appointment scheduling only
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_schedule_appointment TO receptionist_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_update_appointment TO receptionist_role;
GRANT EXECUTE ON PROCEDURE vet_clinic.sp_get_upcoming_appointments TO receptionist_role;

FLUSH PRIVILEGES;
