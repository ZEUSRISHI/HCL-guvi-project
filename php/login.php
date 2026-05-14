<?php
/* ============================================================
   php/login.php — MeToAI | Login + Logout Backend
   - Validates against MySQL (prepared statements)
   - Session token stored in Redis
   - Returns JSON with token (stored in localStorage by JS)
   ============================================================ */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request body.']);
    exit;
}

// ---- Handle logout action ----
if (isset($input['action']) && $input['action'] === 'logout') {
    $token = $input['token'] ?? '';
    if ($token) {
        require_once 'db_config.php';
        try {
            $redis = new Redis();
            $redis->connect(REDIS_HOST, REDIS_PORT);
            if (defined('REDIS_PASS') && REDIS_PASS) {
                $redis->auth(REDIS_PASS);
            }
            $redis->del('metoai_session:' . $token);
        } catch (Exception $e) { /* fail silently on logout */ }
    }
    echo json_encode(['success' => true]);
    exit;
}

// ---- Login flow ----
$identifier = trim($input['identifier'] ?? '');
$password   = $input['password']        ?? '';

if (!$identifier || !$password) {
    echo json_encode(['success' => false, 'message' => 'Credentials required.']);
    exit;
}

require_once 'db_config.php';

// ---- MySQL ----
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}
$mysqli->set_charset('utf8mb4');

// ---- Fetch user by email OR username (Prepared Statement) ----
$stmt = $mysqli->prepare(
    "SELECT id, name, email, username, password FROM users WHERE email = ? OR username = ? LIMIT 1"
);
$stmt->bind_param('ss', $identifier, $identifier);
$stmt->execute();
$stmt->bind_result($userId, $name, $email, $username, $hashedPassword);

if (!$stmt->fetch()) {
    $stmt->close();
    $mysqli->close();
    echo json_encode(['success' => false, 'message' => 'No account found with those credentials.']);
    exit;
}
$stmt->close();
$mysqli->close();

// ---- Verify password ----
if (!password_verify($password, $hashedPassword)) {
    echo json_encode(['success' => false, 'message' => 'Incorrect password.']);
    exit;
}

// ---- Generate session token ----
$token = bin2hex(random_bytes(32));

// ---- Store in Redis (expires 24 hours) ----
try {
    $redis = new Redis();
    $redis->connect(REDIS_HOST, REDIS_PORT);
    if (defined('REDIS_PASS') && REDIS_PASS) {
        $redis->auth(REDIS_PASS);
    }

    $sessionData = json_encode([
        'user_id'  => $userId,
        'username' => $username,
        'email'    => $email,
        'name'     => $name,
        'created'  => time()
    ]);

    $redis->setex('metoai_session:' . $token, 86400, $sessionData);
} catch (Exception $e) {
    // Redis not available — return warning but still log in
    error_log('Redis error: ' . $e->getMessage());
}

echo json_encode([
    'success'  => true,
    'token'    => $token,
    'user_id'  => $userId,
    'username' => $username,
    'name'     => $name,
    'email'    => $email,
    'message'  => 'Login successful.'
]);
