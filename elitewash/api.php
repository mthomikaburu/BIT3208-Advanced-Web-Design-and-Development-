<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config.php';

function getAuthToken() {
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        return trim(str_replace('Bearer ', '', $headers['Authorization']));
    }
    return null;
}

function getAuthUser($pdo) {
    $token = getAuthToken();
    if (!$token) return null;
    try {
        $stmt = $pdo->prepare('SELECT at.user_id, at.expires_at, u.username, u.role FROM auth_tokens at JOIN users u ON at.user_id = u.id WHERE at.token = ?');
        $stmt->execute([$token]);
        $auth = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($auth && strtotime($auth['expires_at']) > time()) {
            return $auth;
        }
    } catch (Exception $e) {}
    return null;
}

$action = $_REQUEST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function getPostData() {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
        return $json;
    }
    return $_POST;
}

try {
    if ($action !== 'login' && $action !== 'get_services' && $action !== 'get_settings') {
        try {
            $pdo->exec("DELETE FROM auth_tokens WHERE expires_at < NOW()");
        } catch (Exception $e) {}
    }
    
    switch ($action) {

        case 'login':
            $input = getPostData();
            $username_input = $input['username'] ?? '';
            $password_input = $input['password'] ?? '';
            
            try {
                $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
                $stmt->execute([$username_input]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
                exit;
            }
            
            if ($user && password_verify($password_input, $user['password_hash'])) {
                $token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', time() + 86400 * 7);
                try {
                    $stmt = $pdo->prepare('INSERT INTO auth_tokens (token, user_id, expires_at) VALUES (?, ?, ?)');
                    $stmt->execute([$token, $user['id'], $expires_at]);
                    echo json_encode(['success' => true, 'token' => $token, 'username' => $user['username'], 'role' => $user['role']]);
                } catch (Exception $e) {
                    echo json_encode(['success' => true, 'token' => $token, 'username' => $user['username'], 'role' => $user['role'], 'note' => 'Token not stored - DB not ready']);
                }
            } else {
                http_response_code(401);
                echo json_encode(['error' => 'Invalid credentials']);
            }
            break;

        case 'logout':
            try {
                $token = getAuthToken();
                if ($token) {
                    $stmt = $pdo->prepare('DELETE FROM auth_tokens WHERE token = ?');
                    $stmt->execute([$token]);
                }
            } catch (Exception $e) {}
            echo json_encode(['success' => true]);
            break;

        case 'check_auth':
            try {
                $user = getAuthUser($pdo);
                if ($user) {
                    echo json_encode(['authenticated' => true, 'username' => $user['username'], 'role' => $user['role']]);
                } else {
                    echo json_encode(['authenticated' => false]);
                }
            } catch (Exception $e) {
                echo json_encode(['authenticated' => false]);
            }
            break;

        case 'get_settings':
            try {
                $stmt = $pdo->query('SELECT * FROM settings WHERE id = 1');
                $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $settings = false;
            }
            if (!$settings) {
                $settings = [
                    'company_name' => 'Elitewash',
                    'company_slogan' => 'Premium Car Care',
                    'logo_filename' => 'assets/logo.jpg'
                ];
            }
            echo json_encode($settings);
            break;

        case 'save_settings':
            $user = getAuthUser($pdo);
            if (!$user) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                break;
            }

            $data = getPostData();
            $name = $data['company_name'] ?? $data['companyName'] ?? 'Elitewash';
            $slogan = $data['company_slogan'] ?? $data['companySlogan'] ?? 'Premium Car Care';
            $logoFilename = $data['logo_filename'] ?? $data['logoFilename'] ?? 'assets/logo.jpg';

            try {
                if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
                    $uploadsDir = __DIR__ . '/uploads/';
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    $ext = pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION);
                    $filename = 'logo_' . time() . '.' . $ext;
                    move_uploaded_file($_FILES['logo_file']['tmp_name'], $uploadsDir . $filename);
                    $logoFilename = 'uploads/' . $filename;
                }

                $stmt = $pdo->prepare('INSERT INTO settings (id, company_name, company_slogan, logo_filename) VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE company_name = ?, company_slogan = ?, logo_filename = ?');
                $stmt->execute([$name, $slogan, $logoFilename, $name, $slogan, $logoFilename]);
                echo json_encode(['success' => true, 'companyName' => $name, 'companySlogan' => $slogan, 'logoFilename' => $logoFilename]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
            }
            break;

        case 'get_services':
            try {
                $stmt = $pdo->query('SELECT service_id as id, service_name as name, price FROM services ORDER BY price ASC');
                $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($services);
            } catch (Exception $e) {
                echo json_encode([]);
            }
            break;

        case 'create_service':
            $user = getAuthUser($pdo);
            if (!$user) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                break;
            }
            $data = getPostData();
            $name = $data['name'] ?? '';
            $price = floatval($data['price'] ?? 0);
            if ($name && $price > 0) {
                try {
                    $stmt = $pdo->prepare('INSERT INTO services (service_name, price) VALUES (?, ?)');
                    $stmt->execute([$name, $price]);
                    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
            }
            break;

        case 'update_service':
            $user = getAuthUser($pdo);
            if (!$user) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                break;
            }
            $data = getPostData();
            $id = intval($data['id'] ?? 0);
            $name = $data['name'] ?? '';
            $price = floatval($data['price'] ?? 0);
            error_log("update_service: id=$id, name=$name, price=$price");
            if ($id && $name && $price > 0) {
                try {
                    $stmt = $pdo->prepare('UPDATE services SET service_name = ?, price = ? WHERE service_id = ?');
                    $stmt->execute([$name, $price, $id]);
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data: missing id, name, or price']);
            }
            break;

        case 'delete_service':
            $user = getAuthUser($pdo);
            if (!$user) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                break;
            }
            $id = intval($_GET['id'] ?? 0);
            if ($id) {
                try {
                    $stmt = $pdo->prepare('DELETE FROM services WHERE service_id = ?');
                    $stmt->execute([$id]);
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid ID']);
            }
            break;

        case 'get_bookings':
            try {
                $stmt = $pdo->query('SELECT b.booking_id as id, b.owner_name as ownerName, b.car_brand as carBrand, b.car_model as carModel, b.plate_number as plateNumber, b.service_id, s.service_name as serviceName, s.price, b.booking_date as bookingDate FROM bookings b JOIN services s ON b.service_id = s.service_id ORDER BY b.booking_date DESC');
                $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($bookings);
            } catch (Exception $e) {
                echo json_encode([]);
            }
            break;

        case 'create_booking':
            $data = getPostData();
            $ownerName = $data['owner_name'] ?? $data['ownerName'] ?? '';
            $carBrand = $data['car_brand'] ?? $data['carBrand'] ?? '';
            $carModel = $data['car_model'] ?? $data['carModel'] ?? '';
            $plateNumber = $data['plate_number'] ?? $data['plateNumber'] ?? '';
            $serviceSlug = $data['service'] ?? $data['serviceSlug'] ?? '';

            if (!$ownerName || !$carBrand || !$carModel || !$plateNumber || !$serviceSlug) {
                http_response_code(400);
                $raw = file_get_contents('php://input');
                error_log("Booking validation failed: ownerName='$ownerName' carBrand='$carBrand' carModel='$carModel' plateNumber='$plateNumber' serviceSlug='$serviceSlug' raw_input='$raw'");
                echo json_encode(['error' => 'All fields required']);
                break;
            }

            try {
                $stmt = $pdo->prepare('SELECT service_id, service_name, price FROM services WHERE service_name = ?');
                $stmt->execute([$serviceSlug]);
                $service = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $service = false;
            }

            if (!$service) {
                try {
                    $stmt = $pdo->prepare('SELECT service_id, service_name, price FROM services WHERE LOWER(REPLACE(service_name, " ", "-")) = ?');
                    $stmt->execute([strtolower($serviceSlug)]);
                    $service = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $service = false;
                }
            }

            if (!$service) {
                http_response_code(400);
                echo json_encode(['error' => 'Service not found. Please run setup.php or add services in the admin panel.']);
                break;
            }

            try {
                $stmt = $pdo->prepare('INSERT INTO bookings (owner_name, car_brand, car_model, plate_number, service_id, booking_date) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$ownerName, $carBrand, $carModel, $plateNumber, $service['service_id']]);

                $bookingId = $pdo->lastInsertId();

                echo json_encode([
                    'success' => true,
                    'id' => $bookingId,
                    'ownerName' => $ownerName,
                    'carBrand' => $carBrand,
                    'carModel' => $carModel,
                    'plateNumber' => $plateNumber,
                    'serviceName' => $service['service_name'],
                    'price' => $service['price'],
                    'bookingDate' => date('c')
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
            }
            break;

        case 'get_booking':
            $id = intval($_REQUEST['id'] ?? 0);
            try {
                $stmt = $pdo->prepare('SELECT b.booking_id as id, b.owner_name as ownerName, b.car_brand as carBrand, b.car_model as carModel, b.plate_number as plateNumber, b.service_id, s.service_name as serviceName, s.price, b.booking_date as bookingDate FROM bookings b JOIN services s ON b.service_id = s.service_id WHERE b.booking_id = ?');
                $stmt->execute([$id]);
                $booking = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($booking) {
                    echo json_encode($booking);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'Booking not found']);
                }
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
            }
            break;

        case 'update_booking':
            $user = getAuthUser($pdo);
            if (!$user) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                break;
            }
            $data = getPostData();
            $id = intval($data['id'] ?? 0);
            $ownerName = $data['owner_name'] ?? $data['ownerName'] ?? '';
            $carBrand = $data['car_brand'] ?? $data['carBrand'] ?? '';
            $carModel = $data['car_model'] ?? $data['carModel'] ?? '';
            $plateNumber = $data['plate_number'] ?? $data['plateNumber'] ?? '';
            $serviceId = intval($data['service_id'] ?? $data['serviceId'] ?? 0);
            error_log("update_booking: id=$id, ownerName=$ownerName, carBrand=$carBrand, carModel=$carModel, plateNumber=$plateNumber, serviceId=$serviceId");
            if ($id && $ownerName && $carBrand && $carModel && $plateNumber && $serviceId) {
                try {
                    $stmt = $pdo->prepare('UPDATE bookings SET owner_name = ?, car_brand = ?, car_model = ?, plate_number = ?, service_id = ? WHERE booking_id = ?');
                    $stmt->execute([$ownerName, $carBrand, $carModel, $plateNumber, $serviceId, $id]);
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data: missing fields']);
            }
            break;

        case 'delete_booking':
            $user = getAuthUser($pdo);
            if (!$user) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                break;
            }
            $id = intval($_GET['id'] ?? 0);
            if ($id) {
                try {
                    $stmt = $pdo->prepare('DELETE FROM bookings WHERE booking_id = ?');
                    $stmt->execute([$id]);
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid ID']);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
