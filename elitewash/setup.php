<?php
header('Content-Type: text/html; charset=utf-8');

$host = 'localhost';
$dbname = 'carwash';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$dbname' created or already exists<br>";
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin','staff') NOT NULL DEFAULT 'staff'
    )");
    echo "✓ Users table created<br>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (
        service_id INT AUTO_INCREMENT PRIMARY KEY,
        service_name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL
    )");
    echo "✓ Services table created<br>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        booking_id INT AUTO_INCREMENT PRIMARY KEY,
        owner_name VARCHAR(100) NOT NULL,
        car_brand VARCHAR(100) NOT NULL,
        car_model VARCHAR(100) NOT NULL,
        plate_number VARCHAR(50) NOT NULL,
        service_id INT NOT NULL,
        booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (service_id) REFERENCES services(service_id)
    )");
    echo "✓ Bookings table created<br>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY DEFAULT 1,
        company_name VARCHAR(100) NOT NULL DEFAULT 'Elitewash',
        company_slogan VARCHAR(200) NOT NULL DEFAULT 'Premium Car Care',
        logo_filename VARCHAR(100) NOT NULL DEFAULT 'assets/logo.jpg'
    )");
    echo "✓ Settings table created<br>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS auth_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (token)
    )");
    echo "✓ Auth tokens table created<br>";
    
    $hash = password_hash('1234', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password_hash, role) VALUES (?, ?, ?)");
    $stmt->execute(['admin', $hash, 'admin']);
    echo "✓ Admin user created (password: 1234)<br>";
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO services (service_name, price) VALUES (?, ?)");
    $services = [
        ['Basic Wash', 1300.00],
        ['Detailing', 3250.00],
        ['Full Service', 5200.00],
        ['Interior Vacuum', 800.00],
        ['Engine Cleaning', 2000.00],
        ['Wax & Polish', 2500.00],
        ['Underbody Wash', 1800.00],
        ['Headlight Restoration', 1200.00],
        ['Odor Removal', 1000.00]
    ];
    foreach ($services as $s) {
        $stmt->execute($s);
    }
    echo "✓ Default services inserted<br>";
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (id, company_name, company_slogan, logo_filename) VALUES (?, ?, ?, ?)");
    $stmt->execute([1, 'Elitewash', 'Premium Car Care', 'assets/logo.jpg']);
    echo "✓ Default settings inserted<br>";
    
    echo "<br><strong>Setup complete! You can now use the admin panel.</strong>";
    
} catch (PDOException $e) {
    echo "<strong>Error:</strong> " . $e->getMessage();
    echo "<br><br>Make sure MySQL is running in XAMPP Control Panel!";
}
?>
