CREATE DATABASE floodrelief;
USE floodrelief;
CREATE TABLE Admin (
    adminId INT PRIMARY KEY AUTO_INCREMENT,
    fullName VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);
CREATE TABLE AffectedPerson (
    personId INT PRIMARY KEY AUTO_INCREMENT,
    fullName VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);
CREATE TABLE ReliefRequest (
    requestId INT PRIMARY KEY AUTO_INCREMENT,
    personId INT NOT NULL,
    reliefType VARCHAR(50) NOT NULL,
    district VARCHAR(100) NOT NULL,
    divisionalSecretariat VARCHAR(100) NOT NULL,
    gnDivision VARCHAR(100) NOT NULL,
    contactPersonName VARCHAR(150) NOT NULL,
    contactNumber VARCHAR(20) NOT NULL,
    address VARCHAR(150) NOT NULL,
    familyMemberCount INT NOT NULL,
    floodSeverityLevel VARCHAR(50) NOT NULL,
    description TEXT,
    requestStatus VARCHAR(50) DEFAULT 'Pending',
    submissionDateTime DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (personId) REFERENCES AffectedPerson(personId) ON DELETE CASCADE
);

/* Insert a default admin user with hashed password (password: 'password') */
INSERT INTO Admin (fullName, email, password) VALUES (
    'Admin',
    'admin@fms.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);
