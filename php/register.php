<?php
/* ============================================================
   php/register.php — MeToAI | Registration Backend
   - Stores credentials in MySQL (prepared statements)
   - Returns JSON response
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

// ---- Read JSON body ----
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request body.']);
    exit;
}

$name     = trim($input['name']     ?? '');
$email    = trim($input['email']    ?? '');
$username = trim($input['username'] ?? '');
$password = $input['password']      ?? '';

// ---- Validate ----
if (!$name || !$email || !$username || !$password) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}

// ---- DB Config ----
require_once 'db_config.php';

// ---- MySQL Connection ----
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}
$mysqli->set_charset('utf8mb4');

// ---- Create table if not exists ----
$mysqli->query("
    CREATE TABLE IF NOT EXISTS users (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        name       VARCHAR(120)  NOT NULL,
        email      VARCHAR(180)  NOT NULL UNIQUE,
        username   VARCHAR(60)   NOT NULL UNIQUE,
        password   VARCHAR(255)  NOT NULL,
        created_at DATETIME      DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// ---- Check duplicate email / username (Prepared Statement) ----
$stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
$stmt->bind_param('ss', $email, $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $mysqli->close();
    echo json_encode(['success' => false, 'message' => 'Email or username already taken.']);
    exit;
}
$stmt->close();

// ---- Hash password ----
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// ---- Insert user (Prepared Statement) ----
$stmt = $mysqli->prepare("INSERT INTO users (name, email, username, password) VALUES (?, ?, ?, ?)");
$stmt->bind_param('ssss', $name, $email, $username, $hashedPassword);

if ($stmt->execute()) {
    $stmt->close();
    $mysqli->close();
    echo json_encode(['success' => true, 'message' => 'Account created successfully.']);
} else {
    $stmt->close();
    $mysqli->close();
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
}
