-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2021 at 07:01 PM
-- Server version: 10.3.15-MariaDB
-- PHP Version: 7.2.19

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cwmsdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `UserName` varchar(120) DEFAULT NULL,
  `Password` varchar(120) DEFAULT NULL,
  `updationDate` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `UserName`, `Password`, `updationDate`) VALUES
(1, 'admin', '21232f297a57a5a743894a0e4a801fc3', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `tblwashingpoints`
--

CREATE TABLE `tblwashingpoints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `washingPointName` varchar(255) NOT NULL,
  `washingPointAddress` varchar(255) NOT NULL,
  `contactNumber` varchar(20) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `creationDate` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `tblwashingpoints`
--

INSERT INTO `tblwashingpoints` (`washingPointName`, `washingPointAddress`, `contactNumber`, `latitude`, `longitude`, `status`) VALUES
('Kathmandu Washing Point', 'Kathmandu Mall, New Road, Kathmandu', '01-4444444', 27.709092, 85.306131, 1),
('Bhaktapur Washing Point', 'Suryabinayak, Bhaktapur', '01-6666666', 27.672968, 85.429291, 1),
('Lalitpur Washing Point', 'Patan Dhoka, Lalitpur', '01-5555555', 27.678225, 85.318357, 1);

-- --------------------------------------------------------

--
-- Table structure for table `tblwashingpointservices`
--

CREATE TABLE `tblwashingpointservices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `washingPointId` int(11) NOT NULL,
  `serviceName` varchar(255) NOT NULL,
  `serviceDescription` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration` int(11) NOT NULL COMMENT 'Duration in minutes',
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `washingPointId` (`washingPointId`),
  CONSTRAINT `tblwashingpointservices_ibfk_1` FOREIGN KEY (`washingPointId`) REFERENCES `tblwashingpoints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `tblwashingpointservices`
--

INSERT INTO `tblwashingpointservices` (`washingPointId`, `serviceName`, `serviceDescription`, `price`, `duration`, `status`) VALUES
(1, 'Basic Cleaning', 'Exterior wash and dry', 1000.00, 30, 1),
(1, 'Premium Cleaning', 'Exterior wash, dry, and interior vacuum', 2000.00, 45, 1),
(1, 'Complex Cleaning', 'Full exterior wash, dry, interior vacuum, and window cleaning', 3000.00, 60, 1),
(2, 'Basic Cleaning', 'Exterior wash and dry', 1000.00, 30, 1),
(2, 'Premium Cleaning', 'Exterior wash, dry, and interior vacuum', 2000.00, 45, 1),
(2, 'Complex Cleaning', 'Full exterior wash, dry, interior vacuum, and window cleaning', 3000.00, 60, 1),
(3, 'Basic Cleaning', 'Exterior wash and dry', 1000.00, 30, 1),
(3, 'Premium Cleaning', 'Exterior wash, dry, and interior vacuum', 2000.00, 45, 1),
(3, 'Complex Cleaning', 'Full exterior wash, dry, interior vacuum, and window cleaning', 3000.00, 60, 1);

-- --------------------------------------------------------

--
-- Table structure for table `tblcarwashbooking`
--

CREATE TABLE `tblcarwashbooking` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bookingId` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `serviceId` int(11) NOT NULL,
  `carWashPoint` int(11) NOT NULL,
  `fullName` varchar(150) NOT NULL,
  `mobileNumber` varchar(20) NOT NULL,
  `washDate` date NOT NULL,
  `washTime` time NOT NULL,
  `message` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `price` decimal(10,2) NOT NULL,
  `duration` int(11) NOT NULL,
  `carNumber` varchar(20) NOT NULL,
  `carModel` varchar(100) NOT NULL,
  `paymentMode` varchar(50) DEFAULT NULL,
  `txnNumber` varchar(50) DEFAULT NULL,
  `postingDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `lastUpdationDate` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `packageType` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `serviceId` (`serviceId`),
  KEY `carWashPoint` (`carWashPoint`),
  CONSTRAINT `tblcarwashbooking_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tblcarwashbooking_ibfk_2` FOREIGN KEY (`serviceId`) REFERENCES `tblwashingpointservices` (`id`),
  CONSTRAINT `tblcarwashbooking_ibfk_3` FOREIGN KEY (`carWashPoint`) REFERENCES `tblwashingpoints` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `tblcarwashbooking`
--

INSERT INTO `tblcarwashbooking` (`id`, `bookingId`, `user_id`, `serviceId`, `carWashPoint`, `fullName`, `mobileNumber`, `washDate`, `washTime`, `message`, `status`, `price`, `duration`, `carNumber`, `carModel`, `paymentMode`, `txnNumber`, `postingDate`, `lastUpdationDate`, `packageType`) VALUES
(1, '316460298', 1, 1, 1, 'ANuj kumar', '1234567890', '2021-12-16', '11:45:00', 'NA', 'Completed', 10000.00, 30, 'ABC123', 'Toyota Corolla', 'e-Wallet', '345345345', '2021-12-13 19:14:22', '2021-12-14 18:04:52', 'Standard'),
(2, '647869499', 1, 3, 2, 'Anuj kumar', '1234567890', '2021-12-30', '15:47:00', 'na', 'New', 10000.00, 30, 'XYZ123', 'Honda Civic', NULL, NULL, '2021-12-13 19:14:47', '2021-12-14 17:20:56', NULL),
(3, '215755984', 1, 2, 3, 'AMit', '9874563210', '2021-12-19', '15:05:00', 'NA', 'New', 10000.00, 30, 'DEF456', 'Ford Fiesta', NULL, NULL, '2021-12-13 19:16:19', NULL, NULL),
(4, '440337019', 1, 1, 2, 'Sarita', '6987412360', '2022-01-01', '19:37:00', 'NA', 'New', 10000.00, 30, 'GHI789', 'Hyundai Creta', NULL, NULL, '2021-12-14 17:01:55', NULL, NULL),
(5, '783971257', 1, 2, 2, 'John Doe', '1234567890', '2021-12-25', '13:31:00', 'NA', 'New', 10000.00, 30, 'JKL012', 'Volkswagen Polo', NULL, NULL, '2021-12-14 19:00:44', NULL, NULL),
(6, '328979472', 1, 3, 3, 'Rahul Yadav', '1234567890', '2021-12-18', '10:15:00', 'NA', 'New', 10000.00, 30, 'MNO345', 'Tata Nexon', NULL, NULL, '2021-12-14 19:12:37', NULL, NULL),
(7, '151983398', 1, 1, 2, 'Sanjeev', '1234569870', '2021-12-15', '19:50:00', 'Car wash', 'Completed', 'Car Wash Completed', 10000.00, 30, 'PQR678', 'Maruti Suzuki Swift', 'Debit/Credit Card', 'DSGFS72342834', '2021-12-14 19:15:28', '2021-12-14 19:15:55', 'Premium');

-- --------------------------------------------------------

--
-- Table structure for table `tblenquiry`
--

CREATE TABLE `tblenquiry` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `FullName` VARCHAR(100) NOT NULL,
  `EmailId` VARCHAR(100) NOT NULL,
  `Subject` VARCHAR(255) NOT NULL,
  `Description` TEXT NOT NULL,
  `PostingDate` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Status` TINYINT(1) NOT NULL DEFAULT 0,
  `adminResponse` TEXT
);

--
-- Dumping data for table `tblenquiry`
--

INSERT INTO `tblenquiry` (`id`, `FullName`, `EmailId`, `Subject`, `Description`, `PostingDate`, `Status`) VALUES
(4, 'Anuj kumar', 'anuj@gmail.com', 'General Enquiry', 'I want to know the price of car wash', '2021-12-13 18:27:53', 1),
(5, 'Amit', 'amit@gmail.com', 'Test', 'Test', '2021-12-14 19:14:22', 1);

-- --------------------------------------------------------

--
-- Table structure for table `tblpages`
--

CREATE TABLE `tblpages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(255) DEFAULT '',
  `detail` longtext DEFAULT NULL,
  `openignHrs` varchar(255) DEFAULT NULL,
  `phoneNumber` bigint(20) DEFAULT NULL,
  `emailId` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `tblpages`
--

INSERT INTO `tblpages` (`id`, `type`, `detail`, `openignHrs`, `phoneNumber`, `emailId`) VALUES
(1, 'aboutus', '<div style=\"text-align: justify;\"><span style=\"color: rgb(0, 0, 0); font-family: Georgia; font-size: 15px;\">Car Wash Management System is a brand which is literally going to change the way people think about car cleaning. It is a unique mechanized car cleaning concept where cars are getting pampered by the latest equipment including high pressure cleaning machines, spray injection and extraction machines, high powered vacuum cleaners, steam cleaners and so on.</span></div>', NULL, NULL, NULL),
(2, 'contact', '123 Street, New York, USA', 'Mon - Fri, 8:00 AM - 9:00 PM', 1234567890, 'info@example.com');

-- --------------------------------------------------------

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tblcarwashbooking`
--
ALTER TABLE `tblcarwashbooking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `carWashPoint` (`carWashPoint`);

--
-- Indexes for table `tblenquiry`
--
ALTER TABLE `tblenquiry`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tblpages`
--
ALTER TABLE `tblpages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tblwashingpoints`
--
ALTER TABLE `tblwashingpoints`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tblcarwashbooking`
--
ALTER TABLE `tblcarwashbooking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tblenquiry`
--
ALTER TABLE `tblenquiry`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tblpages`
--
ALTER TABLE `tblpages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `tblwashingpoints`
--
ALTER TABLE `tblwashingpoints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tblcarwashbooking`
--
ALTER TABLE `tblcarwashbooking`
  ADD CONSTRAINT `washingpointid` FOREIGN KEY (`carWashPoint`) REFERENCES `tblwashingpoints` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
DROP DATABASE IF EXISTS cwmsdb;
CREATE DATABASE cwmsdb;
USE cwmsdb;

-- Drop existing admin table if it exists
DROP TABLE IF EXISTS `admin`;

-- Create admin table with correct structure
CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `UserName` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `updationDate` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `UserName` (`UserName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user
INSERT INTO `admin` (`UserName`, `Password`) VALUES
('admin', '$2y$10$rS/EwNbYyGgVGGQOQj6a7.jEr3urI4.UOKzj8lB.cHHwCJwKWBnhK'); 

-- Add user_id column to tblcarwashbooking table
ALTER TABLE `tblcarwashbooking` 
ADD COLUMN `user_id` int(11) DEFAULT NULL AFTER `status`,
ADD CONSTRAINT `fk_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE; 

-- Create users table
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4; 

-- Add role column with default value 'user'
ALTER TABLE `users` ADD COLUMN `role` varchar(20) NOT NULL DEFAULT 'user' AFTER `password`;

-- Add status column with default value 1 (active)
ALTER TABLE `users` ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1 AFTER `role`;

-- Update existing users to have appropriate roles
UPDATE `users` SET `role` = 'user' WHERE `role` IS NULL;

-- Make the first user an admin (optional, you can change the email)
UPDATE `users` SET `role` = 'admin' WHERE `id` = 1; 

-- Add packageType column to tblcarwashbooking table
ALTER TABLE `tblcarwashbooking` ADD COLUMN `packageType` VARCHAR(100) DEFAULT NULL; 

-- Add serviceId column to tblcarwashbooking table
ALTER TABLE tblcarwashbooking MODIFY serviceId INT NULL DEFAULT NULL; 

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS cwmsdb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cwmsdb;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_phone (phone)
) ENGINE=InnoDB;

-- Admin table
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    UserName VARCHAR(255) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NOT NULL UNIQUE,
    FullName VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (UserName),
    INDEX idx_email (Email)
) ENGINE=InnoDB;

-- Washing points table
CREATE TABLE IF NOT EXISTS tblwashingpoints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    washingPointName VARCHAR(255) NOT NULL,
    washingPointAddress TEXT NOT NULL,
    contactNumber VARCHAR(20) NOT NULL,
    latitude DECIMAL(10,8) DEFAULT NULL,
    longitude DECIMAL(11,8) DEFAULT NULL,
    description TEXT NULL,
    capacity INT DEFAULT 5,
    status TINYINT DEFAULT 1,
    creationDate TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (washingPointName),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Washing point services table
CREATE TABLE IF NOT EXISTS tblwashingpointservices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    washingPointId INT NOT NULL,
    serviceName VARCHAR(255) NOT NULL,
    serviceDescription TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in minutes',
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (washingPointId) REFERENCES tblwashingpoints(id) ON DELETE CASCADE,
    INDEX idx_washing_point (washingPointId),
    INDEX idx_service_name (serviceName)
) ENGINE=InnoDB;

-- Car wash booking table (legacy table)
CREATE TABLE IF NOT EXISTS tblcarwashbooking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bookingId BIGINT(10),
    packageType VARCHAR(120),
    carWashPoint INT(11) COMMENT '1=Kathmandu, 2=Bhaktpur, 3=Lalitpur',
    fullName VARCHAR(150),
    mobileNumber BIGINT(12),
    washDate DATE,
    washTime VARCHAR(20),
    message MEDIUMTEXT,
    status VARCHAR(120) DEFAULT 'New',
    adminRemark MEDIUMTEXT,
    paymentMode VARCHAR(120),
    txnNumber VARCHAR(120),
    serviceId INT NULL,
    price DECIMAL(10,2) NULL,
    duration INT NULL,
    carNumber VARCHAR(50) NULL,
    carModel VARCHAR(100) NULL,
    user_id INT NULL,
    postingDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lastUpdationDate TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (carWashPoint) REFERENCES tblwashingpoints(id) ON DELETE SET NULL,
    FOREIGN KEY (serviceId) REFERENCES tblwashingpointservices(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Enquiries table
CREATE TABLE IF NOT EXISTS tblenquiry (
    id INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(255) NOT NULL,
    EmailId VARCHAR(255) NOT NULL,
    contactNumber VARCHAR(20) NOT NULL,
    Subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'read', 'replied') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Pages table
CREATE TABLE IF NOT EXISTS tblpages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    detail TEXT NOT NULL,
    emailId VARCHAR(255),
    phoneNumber VARCHAR(20),
    openignHrs VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type (type)
) ENGINE=InnoDB;

-- Insert default admin user
INSERT INTO admin (UserName, Password, Email, FullName) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@carwash.com', 'System Administrator')
ON DUPLICATE KEY UPDATE id=id;

-- Insert default pages
INSERT INTO tblpages (type, detail, emailId, phoneNumber, openignHrs) VALUES
('contact', '123 Street, New York, USA', 'info@carwash.com', '1234567890', 'Mon-Sat: 9:00 AM - 6:00 PM'),
('aboutus', 'Welcome to Car Wash Management System', NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE id=id; 

echo '<pre>'; print_r($washingPoints); echo '</pre>'; 

// Only active points with valid coordinates for the map
$washingPointsWithCoords = [];
foreach ($washingPoints as $point) {
    if (
        ($point['status'] ?? 0) == 1 &&
        !empty($point['latitude']) && !empty($point['longitude'])
    ) {
        $point['lat'] = $point['latitude'];
        $point['lng'] = $point['longitude'];
        $point['contactNo'] = $point['contactNumber'];
        $point['openingHours'] = '8:00 AM - 9:00 PM'; // Default business hours
        $washingPointsWithCoords[] = $point;
    }
} 

-- Create missing table for washing point services
CREATE TABLE IF NOT EXISTS tblwashingpointservices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    washingPointId INT NOT NULL,
    serviceName VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (washingPointId) REFERENCES tblwashingpoints(id)
);

-- Create missing table for bookings
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    washingPointId INT NOT NULL,
    bookingDate DATETIME NOT NULL,
    status VARCHAR(50) NOT NULL,
    FOREIGN KEY (userId) REFERENCES users(id),
    FOREIGN KEY (washingPointId) REFERENCES tblwashingpoints(id)
);

-- Add missing column 'status' to tblwashingpoints if it doesn't exist
ALTER TABLE tblwashingpoints ADD COLUMN IF NOT EXISTS status TINYINT DEFAULT 1;

-- Add missing column 'address' to tblwashingpoints if it doesn't exist
ALTER TABLE tblwashingpoints ADD COLUMN IF NOT EXISTS address VARCHAR(255) AFTER washingPointAddress; 

-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Database: `carwash`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `UserName` varchar(120) DEFAULT NULL,
  `Password` varchar(120) DEFAULT NULL,
  `updationDate` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `UserName`, `Password`, `updationDate`) VALUES
(1, 'admin', '21232f297a57a5a743894a0e4a801fc3', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblcarwashbooking`
--

CREATE TABLE `tblcarwashbooking` (
  `id` int(11) NOT NULL,
  `bookingId` bigint(10) DEFAULT NULL,
  `packageType` varchar(120) DEFAULT NULL,
  `carWashPoint` int(11) DEFAULT NULL COMMENT '1=Kathmandu, 2=Bhaktpur, 3=Lalitpur',
  `fullName` varchar(150) DEFAULT NULL,
  `mobileNumber` bigint(12) DEFAULT NULL,
  `washDate` date DEFAULT NULL,
  `washTime` time DEFAULT NULL,
  `message` mediumtext DEFAULT NULL,
  `status` varchar(120) DEFAULT NULL,
  `adminRemark` mediumtext DEFAULT NULL,
  `paymentMode` varchar(120) DEFAULT NULL,
  `txnNumber` varchar(120) DEFAULT NULL,
  `postingDate` timestamp NULL DEFAULT current_timestamp(),
  `lastUpdationDate` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tblcarwashbooking`
--
ALTER TABLE `tblcarwashbooking`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tblcarwashbooking`
--
ALTER TABLE `tblcarwashbooking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

COMMIT; 

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
); 