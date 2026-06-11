USE carwash;

-- =========================
-- Users Table
-- =========================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff'
);

-- Insert default admin user (admin / 1234)
INSERT IGNORE INTO users (username, password_hash, role)
VALUES ('admin', '$2y$10$lBUoZoNptlHuqO4mWFZPGuClXdNg4Tya3j4K7iRvSeLLvwKeZ.3AK', 'admin');

-- =========================
-- Services Table
-- =========================
CREATE TABLE IF NOT EXISTS services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL
);

-- Insert services
INSERT INTO services (service_name, price) VALUES
('Basic Wash', 1300.00),
('Detailing', 3250.00),
('Full Service', 5200.00),
('Interior Vacuum', 800.00),
('Engine Cleaning', 2000.00),
('Wax & Polish', 2500.00),
('Underbody Wash', 1800.00),
('Headlight Restoration', 1200.00),
('Odor Removal', 1000.00);

-- =========================
-- Bookings Table
-- =========================
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_name VARCHAR(100) NOT NULL,
    car_brand VARCHAR(100) NOT NULL,
    car_model VARCHAR(100) NOT NULL,
    plate_number VARCHAR(50) NOT NULL,
    service_id INT NOT NULL,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(service_id)
);

-- =========================
-- Settings Table
-- =========================
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY DEFAULT 1,
    company_name VARCHAR(100) NOT NULL DEFAULT 'Elitewash',
    company_slogan VARCHAR(200) NOT NULL DEFAULT 'Premium Car Care',
    logo_filename VARCHAR(100) NOT NULL DEFAULT 'assets/logo.jpg'
);

INSERT INTO settings (id, company_name, company_slogan, logo_filename) 
VALUES (1, 'Elitewash', 'Premium Car Care', 'assets/logo.jpg')
ON DUPLICATE KEY UPDATE id = 1;
