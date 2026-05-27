<?php
/* profile.php
   GET  — fetch profile details from MongoDB
   POST — create/update profile details in MongoDB
   Session validated against Redis on every request.
*/

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/config.php';

// ── Helper: validate session via Redis ────────────────
function validateSession(string $token, string $userId): bool {
    if (!$token || !$userId) return false;
    $redis   = getRedis();
    $payload = $redis->get('session:' . $token);
    if (!$payload) return false;
    $data = json_decode($payload, true);
    return isset($data['user_id']) && (string)$data['user_id'] === (string)$userId;
}

// ── Helper: get MySQL user name+email by ID ───────────
function getMysqlUser(string $userId): ?array {
    $conn = getMysqlConnection();
    $stmt = $conn->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row    = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $row ?: null;
}

$method = $_SERVER['REQUEST_METHOD'];

// ─────────────────────────────────────────────────────
// GET — load profile
// ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $token  = $_GET['session_token'] ?? '';
    $userId = $_GET['user_id']       ?? '';

    if (!validateSession($token, $userId)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    // Base data from MySQL
    $mysqlUser = getMysqlUser($userId);
    if (!$mysqlUser) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }

    // Extra profile details from MongoDB
    $collection = getMongoCollection('profiles');
    $doc = $collection->findOne(['user_id' => $userId]);

    $profile = [
        'name'    => $mysqlUser['name'],
        'email'   => $mysqlUser['email'],
        'age'     => $doc['age']     ?? '',
        'dob'     => $doc['dob']     ?? '',
        'contact' => $doc['contact'] ?? '',
        'address' => $doc['address'] ?? '',
        'gender'  => $doc['gender']  ?? '',
    ];

    echo json_encode(['success' => true, 'data' => $profile]);
    exit;
}

// ─────────────────────────────────────────────────────
// POST — save / update profile
// ─────────────────────────────────────────────────────
if ($method === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $token  = $body['session_token'] ?? '';
    $userId = $body['user_id']       ?? '';

    if (!validateSession($token, $userId)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $name    = trim($body['name']    ?? '');
    $age     = trim($body['age']     ?? '');
    $dob     = trim($body['dob']     ?? '');
    $contact = trim($body['contact'] ?? '');
    $address = trim($body['address'] ?? '');
    $gender  = trim($body['gender']  ?? '');

    if (!$name) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name is required.']);
        exit;
    }

    // Update name in MySQL (prepared statement)
    $conn = getMysqlConnection();
    $stmt = $conn->prepare('UPDATE users SET name = ? WHERE id = ?');
    $stmt->bind_param('si', $name, $userId);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    // Upsert profile details in MongoDB
    $collection = getMongoCollection('profiles');
    $collection->updateOne(
        ['user_id' => $userId],
        ['$set' => [
            'user_id'    => $userId,
            'age'        => $age,
            'dob'        => $dob,
            'contact'    => $contact,
            'address'    => $address,
            'gender'     => $gender,
            'updated_at' => new MongoDB\BSON\UTCDateTime(),
        ]],
        ['upsert' => true]
    );

    echo json_encode(['success' => true, 'message' => 'Profile updated.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
