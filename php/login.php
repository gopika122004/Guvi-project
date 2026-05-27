<?php
/* login.php — POST: authenticate & create session | DELETE: destroy session */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$body   = json_decode(file_get_contents('php://input'), true);

// ── DELETE — logout ────────────────────────────────────
if ($method === 'DELETE') {
    $token = $body['session_token'] ?? '';
    if ($token) {
        $redis = getRedis();
        $redis->del('session:' . $token);
    }
    echo json_encode(['success' => true, 'message' => 'Logged out.']);
    exit;
}

// ── POST — login ───────────────────────────────────────
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$email    = trim($body['email']    ?? '');
$password =      $body['password'] ?? '';

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

$conn = getMysqlConnection();

// Fetch user by email (prepared statement)
$stmt = $conn->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    exit;
}

// ── Create session token & store in Redis ──────────────
$token = bin2hex(random_bytes(32)); // 64-char secure token
$redis = getRedis();
$redis->setEx(
    'session:' . $token,
    SESSION_TTL,
    json_encode(['user_id' => $user['id'], 'email' => $user['email']])
);

echo json_encode([
    'success'       => true,
    'session_token' => $token,
    'user_id'       => $user['id'],
    'name'          => $user['name'],
    'email'         => $user['email'],
]);
