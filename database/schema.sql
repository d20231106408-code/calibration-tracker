-- =====================================================================
-- Laboratory Equipment Calibration Tracking System
-- Database schema + seed data (MySQL 5.7+ / MariaDB 10.3+)
--
-- Import with phpMyAdmin (Import tab) or the command line:
--   mysql -u root -p < database/schema.sql
--
-- Re-running this file DROPS and recreates the database (clean reset).
-- =====================================================================

DROP DATABASE IF EXISTS calibration_tracker;
CREATE DATABASE calibration_tracker
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE calibration_tracker;

-- ---------------------------------------------------------------------
-- Table 1: Users
-- ---------------------------------------------------------------------
CREATE TABLE Users (
    user_id   INT          NOT NULL AUTO_INCREMENT,
    name      VARCHAR(100) NOT NULL,
    email     VARCHAR(100) NOT NULL,
    password  VARCHAR(255) NOT NULL,              -- bcrypt hash (password_hash)
    role      ENUM('Staff', 'Admin') NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 2: Calibration_Records
-- ---------------------------------------------------------------------
CREATE TABLE Calibration_Records (
    calibration_id     INT          NOT NULL AUTO_INCREMENT,
    user_id            INT          NOT NULL,
    equipment_name     VARCHAR(100) NOT NULL,
    equipment_id       VARCHAR(50)  NOT NULL,
    calibration_date   DATE         NOT NULL,
    calibration_result VARCHAR(255) NOT NULL,     -- 'Pass' or 'Fail'
    status             ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (calibration_id),
    KEY idx_records_user (user_id),
    KEY idx_records_status (status),
    CONSTRAINT fk_records_user
        FOREIGN KEY (user_id) REFERENCES Users (user_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Seed: demo accounts (passwords are bcrypt-hashed)
--   farhan@example.com    / farhan1432   (Staff)
--   staff@university.edu  / password123  (Staff)
--   admin@university.edu  / admin123     (Admin)
-- ---------------------------------------------------------------------
INSERT INTO Users (user_id, name, email, password, role) VALUES
(1, 'Farhan',        'farhan@example.com',   '$2y$10$WU/OlNtbyXvt7Z9gx4lQROI7L2XuQqGUDrOu37iLvon8ixwgahnMi', 'Staff'),
(2, 'Ahmad',         'staff@university.edu', '$2y$10$T9DAb22gl0BzSaVwC2cW9OdwlvjqTjzgHfJcHWjr7o/SLFjz2cIWO', 'Staff'),
(3, 'Administrator', 'admin@university.edu', '$2y$10$ElpJYbBtjfC4tZub7kNtius82zphvCmAKIrF22vJoAkyUMjjLaYFe', 'Admin');

-- ---------------------------------------------------------------------
-- Seed: sample calibration records (mix of Pending / Approved / Rejected)
-- ---------------------------------------------------------------------
INSERT INTO Calibration_Records
    (user_id, equipment_name, equipment_id, calibration_date, calibration_result, status, created_at) VALUES
(1, 'Digital Multimeter',      'EQ-0012', '2026-11-18', 'Pass', 'Pending',  '2026-11-18 09:15:00'),
(1, 'Analytical Balance',      'EQ-0034', '2026-10-22', 'Pass', 'Approved', '2026-10-22 14:02:00'),
(1, 'Benchtop Centrifuge',     'EQ-0078', '2026-11-25', 'Fail', 'Pending',  '2026-11-25 11:40:00'),
(1, 'Fume Hood Anemometer',    'EQ-0045', '2026-09-30', 'Fail', 'Rejected', '2026-09-30 16:20:00'),
(2, 'pH Meter',                'EQ-0051', '2026-10-05', 'Fail', 'Rejected', '2026-10-05 10:30:00'),
(2, 'Oscilloscope',            'EQ-0067', '2026-11-20', 'Pass', 'Pending',  '2026-11-20 13:45:00'),
(2, 'Micropipette 100-1000uL', 'EQ-0089', '2026-10-14', 'Pass', 'Approved', '2026-10-14 08:55:00'),
(2, 'Digital Thermometer',     'EQ-0023', '2026-11-28', 'Pass', 'Pending',  '2026-11-28 15:10:00');
