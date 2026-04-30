-- ============================================================
-- BML Cars — Cars Table Migration
-- Adds mileage, transmission, and color columns
-- Run this once against your 'users_db' database
-- ============================================================

ALTER TABLE cars
    ADD COLUMN IF NOT EXISTS mileage       INT UNSIGNED                                          NULL DEFAULT NULL    COMMENT 'Odometer reading in kilometres'        AFTER fuel_type,
    ADD COLUMN IF NOT EXISTS transmission  ENUM('Manual','Automatic','Semi-Automatic')  NOT NULL DEFAULT 'Manual'    COMMENT 'Gearbox type'                          AFTER mileage,
    ADD COLUMN IF NOT EXISTS color         VARCHAR(60)                                           NULL DEFAULT NULL    COMMENT 'Exterior colour'                       AFTER transmission;

-- Verify the result
-- SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
-- FROM   INFORMATION_SCHEMA.COLUMNS
-- WHERE  TABLE_SCHEMA = 'users_db'
--   AND  TABLE_NAME   = 'cars'
-- ORDER  BY ORDINAL_POSITION;
