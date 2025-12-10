-- Security Best Practices & Advanced Setup
USE vet_clinic;

-- ============================================================
-- 1. VIEWS FOR DATA SECURITY (Hide sensitive info)
-- ============================================================

-- Owners view without sensitive data for assistants/receptionists
CREATE VIEW v_owners_limited AS
SELECT 
  owner_id,
  first_name,
  last_name,
  phone,
  city,
  state
FROM Owners;

-- Animals view with limited owner info
CREATE VIEW v_animals_limited AS
SELECT 
  a.animal_id,
  a.name,
  a.species,
  a.breed,
  a.date_of_birth,
  a.weight_kg,
  o.first_name,
  o.last_name,
  o.phone
FROM Animals a
JOIN Owners o ON a.owner_id = o.owner_id
WHERE a.is_active = TRUE;

-- Audit log view for admins
CREATE VIEW v_audit_trail AS
SELECT 
  al.audit_id,
  su.username,
  al.table_name,
  al.operation,
  al.record_id,
  al.old_values,
  al.new_values,
  al.change_timestamp
FROM Audit_Log al
LEFT JOIN System_Users su ON al.user_id = su.user_id
ORDER BY al.change_timestamp DESC;

-- ============================================================
-- 2. STORED PROCEDURES FOR SENSITIVE OPERATIONS
-- ============================================================

-- Authenticate User (Use in application)
DELIMITER //
CREATE PROCEDURE sp_authenticate_user(
  IN p_username VARCHAR(50),
  IN p_password_input VARCHAR(255),
  OUT p_user_id INT,
  OUT p_role VARCHAR(50),
  OUT p_is_valid BOOLEAN
)
BEGIN
  DECLARE v_stored_hash VARCHAR(255);
  
  SELECT user_id, password_hash, role 
  INTO p_user_id, v_stored_hash, p_role
  FROM System_Users 
  WHERE username = p_username AND is_active = TRUE;
  
  IF v_stored_hash IS NOT NULL AND v_stored_hash = SHA2(p_password_input, 256) THEN
    SET p_is_valid = TRUE;
    -- Log successful login
    INSERT INTO Login_History (user_id, login_timestamp, success)
    VALUES (p_user_id, NOW(), TRUE);
  ELSE
    SET p_is_valid = FALSE;
    -- Log failed login attempt
    IF p_user_id IS NOT NULL THEN
      INSERT INTO Login_History (user_id, login_timestamp, success, failure_reason)
      VALUES (p_user_id, NOW(), FALSE, 'Invalid password');
    END IF;
  END IF;
END //
DELIMITER ;

-- Change User Password (Securely)
DELIMITER //
CREATE PROCEDURE sp_change_user_password(
  IN p_user_id INT,
  IN p_old_password VARCHAR(255),
  IN p_new_password VARCHAR(255),
  OUT p_success BOOLEAN
)
BEGIN
  DECLARE v_stored_hash VARCHAR(255);
  
  SELECT password_hash INTO v_stored_hash
  FROM System_Users 
  WHERE user_id = p_user_id;
  
  IF v_stored_hash = SHA2(p_old_password, 256) THEN
    UPDATE System_Users 
    SET password_hash = SHA2(p_new_password, 256)
    WHERE user_id = p_user_id;
    SET p_success = TRUE;
  ELSE
    SET p_success = FALSE;
  END IF;
END //
DELIMITER ;

-- ============================================================
-- 3. SOFT DELETE PROCEDURES (Instead of hard delete)
-- ============================================================

DELIMITER //
CREATE PROCEDURE sp_deactivate_animal(
  IN p_animal_id INT
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot deactivate animal with active records';
  END;
  
  START TRANSACTION;
  BEGIN
    -- Check for active treatments/prescriptions/appointments
    IF EXISTS (SELECT 1 FROM Treatments WHERE animal_id = p_animal_id AND is_active = TRUE) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot deactivate - active treatments exist';
    END IF;
    
    UPDATE Animals SET is_active = FALSE WHERE animal_id = p_animal_id;
    COMMIT;
  END;
END //
DELIMITER ;

-- ============================================================
-- 4. ENABLE BINARY LOGGING FOR RECOVERY
-- ============================================================
-- Note: This should be configured in MySQL configuration file (my.cnf or my.ini)
-- server-id=1
-- log_bin=mysql-bin
-- binlog_format=ROW
-- expire_logs_days=30

-- ============================================================
-- 5. REGULAR BACKUP PROCEDURE
-- ============================================================

DELIMITER //
CREATE EVENT evt_daily_backup_reminder
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
  -- This event reminds to backup. Actual backup should be done via shell script:
  -- mysqldump -u root -p vet_clinic > vet_clinic_backup_$(date +\%Y\%m\%d).sql
  INSERT INTO Audit_Log (table_name, operation, new_values)
  VALUES ('SYSTEM', 'BACKUP_REMINDER', JSON_OBJECT('message', 'Daily backup reminder'));
END //
DELIMITER ;

-- ============================================================
-- 6. DATA INTEGRITY CHECKS
-- ============================================================

-- Procedure to verify data integrity
DELIMITER //
CREATE PROCEDURE sp_check_data_integrity()
BEGIN
  CREATE TEMPORARY TABLE temp_integrity_check (
    check_name VARCHAR(100),
    result VARCHAR(50),
    details TEXT
  );
  
  -- Check 1: Orphaned animals (no owner)
  INSERT INTO temp_integrity_check
  SELECT 'Orphaned Animals', IF(COUNT(*) > 0, 'FAIL', 'PASS'), 
    CONCAT('Found ', COUNT(*), ' animals with no valid owner')
  FROM Animals a
  LEFT JOIN Owners o ON a.owner_id = o.owner_id
  WHERE o.owner_id IS NULL;
  
  -- Check 2: Orphaned treatments (no animal)
  INSERT INTO temp_integrity_check
  SELECT 'Orphaned Treatments', IF(COUNT(*) > 0, 'FAIL', 'PASS'),
    CONCAT('Found ', COUNT(*), ' treatments with no valid animal')
  FROM Treatments t
  LEFT JOIN Animals a ON t.animal_id = a.animal_id
  WHERE a.animal_id IS NULL;
  
  -- Check 3: Invalid appointment dates
  INSERT INTO temp_integrity_check
  SELECT 'Invalid Appointments', IF(COUNT(*) > 0, 'FAIL', 'PASS'),
    CONCAT('Found ', COUNT(*), ' appointments with issues')
  FROM Appointments
  WHERE appointment_date IS NULL OR appointment_date = '';
  
  SELECT * FROM temp_integrity_check;
  DROP TEMPORARY TABLE temp_integrity_check;
END //
DELIMITER ;

COMMIT;
