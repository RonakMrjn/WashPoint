-- Patch: patch_schema.sql
-- Purpose: add missing tables/columns expected by the Car-wash PHP app.
-- IMPORTANT: BACKUP your database before running this script.
-- Run:
--   mysql -u root -p cwmsdb < "C:/laragon/www/Car-wash/SQL File/patch_schema.sql"

SET FOREIGN_KEY_CHECKS = 0;

-- Create tblpages if missing (minimal set)
CREATE TABLE IF NOT EXISTS `tblpages` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `type` VARCHAR(50) NOT NULL,
  `detail` TEXT NULL,
  `emailId` VARCHAR(255) NULL,
  `phoneNumber` VARCHAR(20) NULL,
  `openignHrs` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create tblenquiry (modernized) if missing
CREATE TABLE IF NOT EXISTS `tblenquiry` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `FullName` VARCHAR(150) NULL,
  `fullName` VARCHAR(150) NULL,
  `EmailId` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `contactNumber` VARCHAR(50) NULL,
  `Subject` VARCHAR(255) NULL,
  `subject` VARCHAR(255) NULL,
  `Description` TEXT NULL,
  `message` TEXT NULL,
  `PostingDate` DATETIME NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `Status` TINYINT(1) DEFAULT 0,
  `status` ENUM('pending','read','replied') DEFAULT 'pending',
  `adminResponse` TEXT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create tblwashingpointservices if missing
CREATE TABLE IF NOT EXISTS `tblwashingpointservices` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `washingPointId` INT NULL,
  `serviceName` VARCHAR(255) NULL,
  `serviceDescription` TEXT NULL,
  `price` DECIMAL(10,2) NULL,
  `duration` INT NULL,
  `status` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create bookings (newer table) if missing
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `washingPointId` INT NULL,
  `serviceId` INT NULL,
  `bookingDate` DATETIME NULL,
  `status` ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `totalAmount` DECIMAL(10,2) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ensure tblwashingpoints has expected columns
ALTER TABLE `tblwashingpoints`
  ADD COLUMN IF NOT EXISTS `washingPointAddress` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `address` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `contactNumber` VARCHAR(50) NULL,
  ADD COLUMN IF NOT EXISTS `latitude` DECIMAL(10,8) NULL,
  ADD COLUMN IF NOT EXISTS `longitude` DECIMAL(11,8) NULL,
  ADD COLUMN IF NOT EXISTS `status` TINYINT(1) DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `creationDate` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;

-- Ensure users table contains commonly expected columns
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `username` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `address` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `role` VARCHAR(20) NULL DEFAULT 'user',
  ADD COLUMN IF NOT EXISTS `status` TINYINT(1) NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Ensure tblcarwashbooking has expected columns
ALTER TABLE `tblcarwashbooking`
  ADD COLUMN IF NOT EXISTS `user_id` INT NULL,
  ADD COLUMN IF NOT EXISTS `serviceId` INT NULL,
  ADD COLUMN IF NOT EXISTS `carWashPoint` INT NULL,
  ADD COLUMN IF NOT EXISTS `postingDate` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `lastUpdationDate` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP;

-- Ensure tblwashingpointservices columns exist (additional ALTER to add any missing columns)
ALTER TABLE `tblwashingpointservices`
  ADD COLUMN IF NOT EXISTS `serviceDescription` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `duration` INT NULL;

-- Create minimal tblpages index if missing (no-op if table exists)
CREATE INDEX IF NOT EXISTS idx_type ON `tblpages` (`type`(20));

-- Add indexes used by code if missing
ALTER TABLE `tblwashingpointservices` ADD INDEX IF NOT EXISTS idx_washing_point (`washingPointId`);
ALTER TABLE `tblcarwashbooking` ADD INDEX IF NOT EXISTS idx_user_id (`user_id`);
ALTER TABLE `tblcarwashbooking` ADD INDEX IF NOT EXISTS idx_serviceId (`serviceId`);

SET FOREIGN_KEY_CHECKS = 1;

-- End of patch
