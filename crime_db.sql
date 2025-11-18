-- Crime Management Database System
-- Database Schema with Sample Data

CREATE DATABASE IF NOT EXISTS crime_db;
USE crime_db;

-- Officer Table
CREATE TABLE officer (
    officer_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    badge_number VARCHAR(50) UNIQUE NOT NULL,
    rank VARCHAR(50) NOT NULL,
    department VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    email VARCHAR(100) UNIQUE,
    status ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
    assigned_cases INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Crime Table
CREATE TABLE crime (
    crime_id INT PRIMARY KEY AUTO_INCREMENT,
    crime_type VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
    date_occurred DATETIME NOT NULL,
    date_reported DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('reported', 'investigating', 'solved', 'closed', 'cold_case') DEFAULT 'reported',
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    officer_id INT,
    evidence_file VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (officer_id) REFERENCES officer(officer_id) ON DELETE SET NULL
);

-- Suspect Table
CREATE TABLE suspect (
    suspect_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    alias VARCHAR(100),
    age INT,
    gender ENUM('male', 'female', 'other') NOT NULL,
    address TEXT,
    phone VARCHAR(15),
    physical_description TEXT,
    criminal_history TEXT,
    photo VARCHAR(255),
    status ENUM('at_large', 'in_custody', 'cleared') DEFAULT 'at_large',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Victim Table
CREATE TABLE victim (
    victim_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    age INT,
    gender ENUM('male', 'female', 'other') NOT NULL,
    address TEXT,
    phone VARCHAR(15),
    email VARCHAR(100),
    injury_description TEXT,
    status ENUM('hospitalized', 'recovered', 'deceased') DEFAULT 'recovered',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Case Details Table
CREATE TABLE case_details (
    case_id INT PRIMARY KEY AUTO_INCREMENT,
    crime_id INT UNIQUE NOT NULL,
    case_number VARCHAR(50) UNIQUE NOT NULL,
    court_name VARCHAR(100),
    judge_name VARCHAR(100),
    prosecutor VARCHAR(100),
    defense_attorney VARCHAR(100),
    hearing_date DATE,
    verdict ENUM('pending', 'guilty', 'not_guilty', 'dismissed') DEFAULT 'pending',
    sentence TEXT,
    court_documents VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (crime_id) REFERENCES crime(crime_id) ON DELETE CASCADE
);

-- Crime Participants Bridge Table (Many-to-Many)
CREATE TABLE crime_participants (
    participant_id INT PRIMARY KEY AUTO_INCREMENT,
    crime_id INT NOT NULL,
    suspect_id INT,
    victim_id INT,
    role ENUM('suspect', 'victim') NOT NULL,
    involvement_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (crime_id) REFERENCES crime(crime_id) ON DELETE CASCADE,
    FOREIGN KEY (suspect_id) REFERENCES suspect(suspect_id) ON DELETE CASCADE,
    FOREIGN KEY (victim_id) REFERENCES victim(victim_id) ON DELETE CASCADE
);

-- Audit Log Table
CREATE TABLE audit_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_role VARCHAR(50),
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Feedback Table
CREATE TABLE feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(15),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'reviewed', 'resolved') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users Table for Authentication
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'officer', 'public') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    officer_id INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (officer_id) REFERENCES officer(officer_id) ON DELETE SET NULL
);

-- Insert Sample Officers
INSERT INTO officer (name, badge_number, rank, department, phone, email, status, assigned_cases) VALUES
('Sarah Johnson', 'BD-001', 'Detective', 'Criminal Investigation', '555-0101', 'sarah.j@police.gov', 'active', 3),
('Michael Chen', 'BD-002', 'Sergeant', 'Patrol Division', '555-0102', 'michael.c@police.gov', 'active', 2),
('Emily Rodriguez', 'BD-003', 'Lieutenant', 'Special Victims Unit', '555-0103', 'emily.r@police.gov', 'active', 4),
('David Thompson', 'BD-004', 'Officer', 'Traffic Division', '555-0104', 'david.t@police.gov', 'active', 1),
('Jessica Williams', 'BD-005', 'Detective', 'Narcotics', '555-0105', 'jessica.w@police.gov', 'on_leave', 0);

-- Insert Sample Crimes
INSERT INTO crime (crime_type, description, location, date_occurred, status, severity, officer_id) VALUES
('Robbery', 'Armed robbery at convenience store. Two suspects fled in black sedan.', '123 Main Street, Downtown', '2024-11-05 22:30:00', 'investigating', 'high', 1),
('Burglary', 'Residential break-in. Electronics and jewelry stolen.', '456 Oak Avenue, Suburbs', '2024-11-04 14:00:00', 'investigating', 'medium', 2),
('Assault', 'Physical altercation outside nightclub. Victim hospitalized.', '789 Club District, City Center', '2024-11-06 01:15:00', 'reported', 'high', 3),
('Vandalism', 'Graffiti on public property and broken windows.', '321 Park Lane, East Side', '2024-11-03 03:00:00', 'solved', 'low', 4),
('Drug Trafficking', 'Large-scale narcotics operation discovered.', '555 Industrial Road, Port Area', '2024-11-01 18:00:00', 'investigating', 'critical', 1),
('Theft', 'Vehicle theft from parking lot.', '888 Shopping Mall, West End', '2024-11-02 10:30:00', 'cold_case', 'medium', 2),
('Fraud', 'Identity theft and credit card fraud scheme.', 'Online/Multiple Locations', '2024-10-28 09:00:00', 'investigating', 'medium', 3),
('Homicide', 'Suspicious death under investigation.', '999 Riverside Drive, North District', '2024-10-30 23:45:00', 'investigating', 'critical', 1);

-- Insert Sample Suspects
INSERT INTO suspect (name, alias, age, gender, address, phone, physical_description, criminal_history, status) VALUES
('John Doe', 'Johnny', 28, 'male', '123 Unknown St', '555-1001', 'Height: 6ft, Build: Athletic, Hair: Brown', 'Prior arrests for theft', 'at_large'),
('Maria Santos', 'Mari', 32, 'female', '456 Shadow Lane', '555-1002', 'Height: 5ft 6in, Build: Slim, Hair: Black', 'No prior record', 'in_custody'),
('Robert Miller', 'Rob', 45, 'male', '789 Dark Alley', '555-1003', 'Height: 5ft 10in, Build: Heavy, Hair: Bald', 'Multiple drug offenses', 'at_large'),
('Lisa Anderson', NULL, 25, 'female', '321 Elm Street', '555-1004', 'Height: 5ft 4in, Build: Average, Hair: Blonde', 'First offense', 'cleared'),
('Carlos Mendez', 'El Gato', 38, 'male', 'Unknown', NULL, 'Height: 5ft 8in, Build: Muscular, Tattoos on arms', 'Armed robbery, assault', 'at_large');

-- Insert Sample Victims
INSERT INTO victim (name, age, gender, address, phone, email, injury_description, status) VALUES
('Jennifer Smith', 34, 'female', '111 Maple Drive', '555-2001', 'jennifer.s@email.com', 'Minor cuts and bruises', 'recovered'),
('Thomas Brown', 52, 'male', '222 Pine Street', '555-2002', 'thomas.b@email.com', 'Broken arm, head trauma', 'hospitalized'),
('Amanda Lee', 29, 'female', '333 Cedar Road', '555-2003', 'amanda.l@email.com', 'Psychological trauma, no physical injuries', 'recovered'),
('Richard Davis', 41, 'male', '444 Birch Avenue', '555-2004', 'richard.d@email.com', 'Property damage only', 'recovered'),
('Michelle Garcia', 36, 'female', '555 Willow Lane', '555-2005', 'michelle.g@email.com', 'Fatal injuries', 'deceased');

-- Insert Crime Participants
INSERT INTO crime_participants (crime_id, suspect_id, victim_id, role, involvement_description) VALUES
(1, 1, 1, 'suspect', 'Primary suspect in armed robbery'),
(1, NULL, 1, 'victim', 'Store clerk during robbery'),
(2, 2, 4, 'suspect', 'Arrested at scene with stolen goods'),
(2, NULL, 4, 'victim', 'Homeowner'),
(3, 5, 2, 'suspect', 'Identified by witnesses'),
(3, NULL, 2, 'victim', 'Assault victim'),
(5, 3, NULL, 'suspect', 'Leader of trafficking ring'),
(8, NULL, 5, 'victim', 'Deceased victim');

-- Insert Case Details
INSERT INTO case_details (crime_id, case_number, court_name, judge_name, prosecutor, hearing_date, verdict, notes) VALUES
(1, 'CR-2024-001', 'District Court', 'Hon. Patricia Williams', 'ADA James Cooper', '2024-12-15', 'pending', 'Awaiting suspect apprehension'),
(2, 'CR-2024-002', 'Municipal Court', 'Hon. Robert Chang', 'ADA Sarah Mitchell', '2024-11-20', 'guilty', 'Suspect pleaded guilty'),
(4, 'CR-2024-004', 'Municipal Court', 'Hon. Linda Martinez', 'ADA Kevin Brown', '2024-11-10', 'guilty', 'Community service sentence'),
(8, 'CR-2024-008', 'Superior Court', 'Hon. Michael Stevens', 'DA Elizabeth Turner', '2025-01-05', 'pending', 'Homicide investigation ongoing');

-- Insert Sample Users with NEW passwords
-- Passwords: admin=admin123, officer1=officer123, officer2=officer123, public=public123
INSERT INTO users (username, password, role, full_name, email, officer_id) VALUES
('admin', '$2y$10$rX5LkZYJc7qBvXQKGHGKZOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO', 'admin', 'System Administrator', 'admin@crimedb.com', NULL),
('officer1', '$2y$10$rX5LkZYJc7qBvXQKGHGKZOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO', 'officer', 'Sarah Johnson', 'sarah.j@police.gov', 1),
('officer2', '$2y$10$rX5LkZYJc7qBvXQKGHGKZOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO', 'officer', 'Michael Chen', 'michael.c@police.gov', 2),
('public', '$2y$10$rX5LkZYJc7qBvXQKGHGKZOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO', 'public', 'Public User', 'public@email.com', NULL);

-- Insert Sample Feedback
INSERT INTO feedback (name, email, phone, subject, message, status) VALUES
('John Public', 'john@email.com', '555-3001', 'Website Suggestion', 'Great system! Would love to see a mobile app version.', 'reviewed'),
('Mary Citizen', 'mary@email.com', '555-3002', 'Report Issue', 'I witnessed a crime and want to report it anonymously.', 'new');

-- Insert Sample Audit Logs
INSERT INTO audit_log (user_role, action, table_name, record_id, description, ip_address) VALUES
('admin', 'CREATE', 'crime', 1, 'New crime reported: Armed robbery', '127.0.0.1'),
('officer', 'UPDATE', 'crime', 2, 'Crime status updated to investigating', '127.0.0.1'),
('admin', 'CREATE', 'suspect', 1, 'New suspect added to database', '127.0.0.1'),
('officer', 'UPDATE', 'case_details', 2, 'Case verdict updated to guilty', '127.0.0.1');

-- Create indexes for better performance
CREATE INDEX idx_crime_status ON crime(status);
CREATE INDEX idx_crime_type ON crime(crime_type);
CREATE INDEX idx_crime_date ON crime(date_occurred);
CREATE INDEX idx_officer_status ON officer(status);
CREATE INDEX idx_suspect_status ON suspect(status);
CREATE INDEX idx_audit_created ON audit_log(created_at);

-- Create view for dashboard statistics
CREATE VIEW dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM crime) as total_crimes,
    (SELECT COUNT(*) FROM crime WHERE status = 'investigating') as active_cases,
    (SELECT COUNT(*) FROM crime WHERE status = 'solved') as solved_cases,
    (SELECT COUNT(*) FROM officer WHERE status = 'active') as active_officers,
    (SELECT COUNT(*) FROM suspect WHERE status = 'at_large') as suspects_at_large,
    (SELECT COUNT(*) FROM suspect WHERE status = 'in_custody') as suspects_in_custody;
