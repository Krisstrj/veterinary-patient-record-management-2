-- Triggers for Audit Logging & Data Integrity
USE vet_clinic;

-- ============================================================
-- 1. AUDIT LOGGING TRIGGERS
-- ============================================================

-- Animals Table - Audit Trigger for INSERT
DELIMITER //
CREATE TRIGGER tr_animals_insert_audit
AFTER INSERT ON Animals
FOR EACH ROW
BEGIN
  INSERT INTO Audit_Log (table_name, operation, record_id, new_values, user_id)
  VALUES ('Animals', 'INSERT', NEW.animal_id, 
    JSON_OBJECT('animal_id', NEW.animal_id, 'owner_id', NEW.owner_id, 'name', NEW.name, 
                 'species', NEW.species, 'breed', NEW.breed),
    (SELECT user_id FROM System_Users WHERE username = CURRENT_USER() LIMIT 1));
END //
DELIMITER ;

-- Animals Table - Audit Trigger for UPDATE
DELIMITER //
CREATE TRIGGER tr_animals_update_audit
AFTER UPDATE ON Animals
FOR EACH ROW
BEGIN
  INSERT INTO Audit_Log (table_name, operation, record_id, old_values, new_values, user_id)
  VALUES ('Animals', 'UPDATE', NEW.animal_id,
    JSON_OBJECT('name', OLD.name, 'weight_kg', OLD.weight_kg, 'is_active', OLD.is_active),
    JSON_OBJECT('name', NEW.name, 'weight_kg', NEW.weight_kg, 'is_active', NEW.is_active),
    (SELECT user_id FROM System_Users WHERE username = CURRENT_USER() LIMIT 1));
END //
DELIMITER ;

-- Treatments Table - Audit Trigger for INSERT
DELIMITER //
CREATE TRIGGER tr_treatments_insert_audit
AFTER INSERT ON Treatments
FOR EACH ROW
BEGIN
  INSERT INTO Audit_Log (table_name, operation, record_id, new_values, user_id)
  VALUES ('Treatments', 'INSERT', NEW.treatment_id,
    JSON_OBJECT('animal_id', NEW.animal_id, 'treatment_type', NEW.treatment_type, 
                 'cost', NEW.cost, 'status', NEW.status),
    (SELECT user_id FROM System_Users WHERE username = CURRENT_USER() LIMIT 1));
END //
DELIMITER ;

-- Prescriptions Table - Audit Trigger for INSERT
DELIMITER //
CREATE TRIGGER tr_prescriptions_insert_audit
AFTER INSERT ON Prescriptions
FOR EACH ROW
BEGIN
  INSERT INTO Audit_Log (table_name, operation, record_id, new_values, user_id)
  VALUES ('Prescriptions', 'INSERT', NEW.prescription_id,
    JSON_OBJECT('animal_id', NEW.animal_id, 'medication_name', NEW.medication_name, 
                 'dosage', NEW.dosage, 'frequency', NEW.frequency),
    (SELECT user_id FROM System_Users WHERE username = CURRENT_USER() LIMIT 1));
END //
DELIMITER ;

-- Appointments Table - Audit Trigger for UPDATE
DELIMITER //
CREATE TRIGGER tr_appointments_update_audit
AFTER UPDATE ON Appointments
FOR EACH ROW
BEGIN
  INSERT INTO Audit_Log (table_name, operation, record_id, old_values, new_values, user_id)
  VALUES ('Appointments', 'UPDATE', NEW.appointment_id,
    JSON_OBJECT('status', OLD.status, 'appointment_date', OLD.appointment_date),
    JSON_OBJECT('status', NEW.status, 'appointment_date', NEW.appointment_date),
    (SELECT user_id FROM System_Users WHERE username = CURRENT_USER() LIMIT 1));
END //
DELIMITER ;

-- ============================================================
-- 2. DATA INTEGRITY TRIGGERS
-- ============================================================

-- Prevent deletion of animals with active treatments
DELIMITER //
CREATE TRIGGER tr_prevent_delete_animal_with_active_treatment
BEFORE DELETE ON Animals
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM Treatments WHERE animal_id = OLD.animal_id AND is_active = TRUE) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Cannot delete animal with active treatments';
  END IF;
END //
DELIMITER ;

-- Prevent deletion of animals with active prescriptions
DELIMITER //
CREATE TRIGGER tr_prevent_delete_animal_with_active_prescription
BEFORE DELETE ON Animals
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM Prescriptions WHERE animal_id = OLD.animal_id AND is_active = TRUE) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Cannot delete animal with active prescriptions';
  END IF;
END //
DELIMITER ;

-- Prevent deletion of animals with scheduled appointments
DELIMITER //
CREATE TRIGGER tr_prevent_delete_animal_with_appointments
BEFORE DELETE ON Animals
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM Appointments WHERE animal_id = OLD.animal_id AND status != 'cancelled') THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Cannot delete animal with active appointments';
  END IF;
END //
DELIMITER ;

-- Automatically mark treatments as inactive if cancelled
DELIMITER //
CREATE TRIGGER tr_update_treatment_active_on_cancel
AFTER UPDATE ON Treatments
FOR EACH ROW
BEGIN
  IF NEW.status = 'cancelled' AND OLD.status != 'cancelled' THEN
    UPDATE Treatments SET is_active = FALSE WHERE treatment_id = NEW.treatment_id;
  END IF;
END //
DELIMITER ;

-- Automatically mark prescriptions as inactive if animal is deactivated
DELIMITER //
CREATE TRIGGER tr_deactivate_prescriptions_on_animal_inactive
AFTER UPDATE ON Animals
FOR EACH ROW
BEGIN
  IF NEW.is_active = FALSE AND OLD.is_active = TRUE THEN
    UPDATE Prescriptions SET is_active = FALSE WHERE animal_id = NEW.animal_id AND is_active = TRUE;
  END IF;
END //
DELIMITER ;

COMMIT;
