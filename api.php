<?php
// api.php - REST API for Sundaram A to Z Service Booking App
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$allowedServices = [
    'Basic Checkup (₹499)',
    'Full Electrical Service (₹1,499)',
    'Complete Plumbing Care (₹1,299)',
    'Switch & Socket Repair (₹349)',
    'DB Box & Wiring Setup (₹6,000 onwards)',
    'Leak Repair & Drainage (₹500 onwards)'
];

$allowedStatuses = ['Pending', 'Confirmed', 'Completed'];

function getRequestData() {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    return is_array($json) ? $json : $_POST;
}

// 1. LIST BOOKINGS (GET api.php?action=list)
if ($method === 'GET' && ($action === 'list' || $action === '')) {
    try {
        $stmt = $pdo->query("SELECT id, customer_name, email, service_type, preferred_date, notes, status, created_at FROM bookings ORDER BY id DESC");
        $bookings = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $bookings]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to fetch bookings.']);
    }
    exit;
}

// 2. CREATE BOOKING (POST api.php?action=create)
if ($method === 'POST' && $action === 'create') {
    $input = getRequestData();

    $name    = trim($input['customer_name'] ?? '');
    $email   = trim($input['email'] ?? '');
    $service = trim($input['service_type'] ?? '');
    $date    = trim($input['preferred_date'] ?? '');
    $notes   = trim($input['notes'] ?? '');

    $errors = [];

    if ($name === '') {
        $errors[] = 'Customer name is required.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($service === '' || !in_array($service, $allowedServices, true)) {
        $errors[] = 'Please select a valid service type.';
    }
    if ($date === '') {
        $errors[] = 'Preferred date is required.';
    } else {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        $today = new DateTime('today');
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = 'Invalid date format (YYYY-MM-DD expected).';
        } elseif ($d < $today) {
            $errors[] = 'Preferred date cannot be in the past.';
        }
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => implode(' ', $errors), 'errors' => $errors]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO bookings (customer_name, email, service_type, preferred_date, notes, status)
            VALUES (:name, :email, :service, :date, :notes, 'Pending')
        ");
        $stmt->execute([
            ':name'    => $name,
            ':email'   => $email,
            ':service' => $service,
            ':date'    => $date,
            ':notes'   => $notes
        ]);

        $newId = (int)$pdo->lastInsertId();
        $fetch = $pdo->prepare("SELECT * FROM bookings WHERE id = :id");
        $fetch->execute([':id' => $newId]);
        $created = $fetch->fetch();

        http_response_code(201);
        echo json_encode(['success' => true, 'message' => 'Booking submitted successfully!', 'data' => $created]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save booking.']);
    }
    exit;
}

// 3. UPDATE STATUS (POST/PATCH api.php?action=update_status)
if (($method === 'POST' || $method === 'PATCH') && $action === 'update_status') {
    $input = getRequestData();

    $id     = isset($input['id']) ? (int)$input['id'] : 0;
    $status = trim($input['status'] ?? '');

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid booking ID.']);
        exit;
    }
    if (!in_array($status, $allowedStatuses, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Unsupported status. Allowed: Pending, Confirmed, Completed.']);
        exit;
    }

    try {
        $check = $pdo->prepare("SELECT id FROM bookings WHERE id = :id");
        $check->execute([':id' => $id]);
        if (!$check->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Booking not found.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE bookings SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Status updated successfully.', 'id' => $id, 'status' => $status]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to update status.']);
    }
    exit;
}

http_response_code(404);
echo json_encode(['success' => false, 'error' => 'Endpoint not found.']);