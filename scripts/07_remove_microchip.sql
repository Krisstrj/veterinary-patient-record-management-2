-- ============================================================
-- Migration: Remove Microchip ID Column
-- ============================================================

USE vet_clinic;

-- Remove the microchip_id column from Animals table
ALTER TABLE Animals DROP COLUMN microchip_id;

-- Verify the column was removed
SHOW COLUMNS FROM Animals;

COMMIT;
