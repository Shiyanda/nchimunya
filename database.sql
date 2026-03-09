-- E-Governance System Database Schema
-- MySQL Database for Local Council Services

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('citizen', 'admin', 'staff') DEFAULT 'citizen',
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    password_reset_token VARCHAR(255),
    password_reset_expires DATETIME
);

-- ============================================
-- SERVICE CATEGORIES TABLE
-- ============================================
CREATE TABLE service_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    category_description TEXT,
    category_type ENUM('permit', 'certificate') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- PERMIT TYPES TABLE
-- ============================================
CREATE TABLE permit_types (
    permit_id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    permit_name VARCHAR(100) NOT NULL,
    permit_description TEXT,
    requirements TEXT,
    fee DECIMAL(10, 2),
    processing_days INT,
    FOREIGN KEY (category_id) REFERENCES service_categories(category_id)
);

-- ============================================
-- CERTIFICATE TYPES TABLE
-- ============================================
CREATE TABLE certificate_types (
    certificate_id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    certificate_name VARCHAR(100) NOT NULL,
    certificate_description TEXT,
    requirements TEXT,
    fee DECIMAL(10, 2),
    processing_days INT,
    FOREIGN KEY (category_id) REFERENCES service_categories(category_id)
);

-- ============================================
-- APPLICATIONS TABLE
-- ============================================
CREATE TABLE applications (
    application_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    service_type ENUM('permit', 'certificate') NOT NULL,
    service_id INT NOT NULL,
    application_number VARCHAR(50) UNIQUE NOT NULL,
    status ENUM('pending', 'under_review', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    assigned_to INT,
    review_notes TEXT,
    rejection_reason TEXT,
    completion_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (assigned_to) REFERENCES users(user_id)
);

-- ============================================
-- APPLICATION DOCUMENTS TABLE
-- ============================================
CREATE TABLE application_documents (
    document_id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    document_type VARCHAR(50),
    file_name VARCHAR(255),
    file_path VARCHAR(500),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(application_id)
);

-- ============================================
-- NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    application_id INT,
    notification_type ENUM('email', 'sms', 'in_app') NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (application_id) REFERENCES applications(application_id)
);

-- ============================================
-- SYSTEM SETTINGS TABLE
-- ============================================
CREATE TABLE system_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- AUDIT LOG TABLE
-- ============================================
CREATE TABLE audit_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- ============================================
-- INSERT DEFAULT DATA
-- ============================================

-- Insert default service categories
INSERT INTO service_categories (category_name, category_description, category_type) VALUES
('Business Permits', 'Permits for starting and operating businesses', 'permit'),
('Construction Permits', 'Permits for building and construction projects', 'permit'),
('Event Permits', 'Permits for organizing public events', 'permit'),
('Birth Certificates', 'Registration and issuance of birth certificates', 'certificate'),
('Death Certificates', 'Registration and issuance of death certificates', 'certificate'),
('Residency Certificates', 'Proof of residency certificates', 'certificate'),
('Marriage Certificates', 'Marriage registration and certificates', 'certificate'),
('Business Registrations', 'Business name and entity registrations', 'certificate');

-- Insert default permit types
INSERT INTO permit_types (category_id, permit_name, permit_description, requirements, fee, processing_days) VALUES
(1, 'Business License', 'General business operating license', 'ID, Business Plan, Location Proof', 150.00, 14),
(1, 'Food Handling License', 'License for food-related businesses', 'Health Certificate, Food Safety Plan', 200.00, 10),
(2, 'Building Construction Permit', 'Permit for new construction', 'Architectural Plans, Land Title', 500.00, 30),
(2, 'Renovation Permit', 'Permit for building renovations', 'Renovation Plans, Owner Consent', 250.00, 14),
(3, 'Public Event Permit', 'Permit for public gatherings', 'Event Plan, Security Plan', 300.00, 21),
(3, 'Street Fair Permit', 'Permit for street fairs and markets', 'Vendor List, Layout Plan', 200.00, 14);

-- Insert default certificate types
INSERT INTO certificate_types (category_id, certificate_name, certificate_description, requirements, fee, processing_days) VALUES
(4, 'Birth Certificate', 'Official birth registration certificate', 'Parent IDs, Hospital Record', 50.00, 7),
(5, 'Death Certificate', 'Official death registration certificate', 'Medical Certificate, ID', 50.00, 5),
(6, 'Residency Certificate', 'Proof of residence in the council area', 'Utility Bill, ID', 30.00, 3),
(7, 'Marriage Certificate', 'Official marriage registration', 'Marriage ID, Witness IDs', 100.00, 10),
(8, 'Business Registration', 'Business name and entity registration', 'Business Name, Owner Details', 150.00, 7);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('site_name', 'E-Governance Portal'),
('site_email', 'support@council.gov'),
('sms_api_key', ''),
('email_from', 'noreply@council.gov'),
('admin_email', 'admin@council.gov');

