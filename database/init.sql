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

-- Enquiries table
CREATE TABLE IF NOT EXISTS tblenquiry (
    id INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(255) NOT NULL,
    EmailId VARCHAR(255) NOT NULL,
    contactNumber VARCHAR(20) NOT NULL,
    Subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    PostingDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_email (EmailId)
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

-- Car wash booking table
CREATE TABLE IF NOT EXISTS tblcarwashbooking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bookingId BIGINT(10),
    packageType VARCHAR(120),
    carWashPoint INT(11) COMMENT '1=Kathmandu, 2=Bhaktpur, 3=Lalitpur, 4=Nayabazar, 5=Khushibhun',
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
    expiryDate DATETIME NULL DEFAULT NULL,
    FOREIGN KEY (carWashPoint) REFERENCES tblwashingpoints(id) ON DELETE SET NULL,
    FOREIGN KEY (serviceId) REFERENCES tblwashingpointservices(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_expiry_date (expiryDate)
) ENGINE=InnoDB; 