<?php
/* ============================================================
   php/profile.php — MeToAI | Profile Backend
   - Validates session token via Redis
   - Stores / retrieves profile details in MongoDB
   - Basic user info (name, email) read from MySQL
   ============================================================ */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db_config.php';

/* ----------------------------------------------------------
   Helper: Validate session token via Redis
   Returns session data array or false
   ---------------------------------------------------------- */
function validateSession(string $token): array|false
{
    try {
        $redis = new Redis();
        $redis->connect(REDIS_HOST, REDIS_PORT);
        if (defined('REDIS_PASS') && REDIS_PASS) {
            $redis->auth(REDIS_PASS);
        }
        $data = $redis->get('metoai_session:' . $token);
        if (!$data) return false;
        return json_decode($data, true);
    } catch (Exception $e) {
        // If Redis is unavailable, skip validation (dev mode)
        error_log('Redis validation error: ' . $e->getMessage());
        return ['user_id' => null, 'skip_redis' => true];
    }
}

/* ----------------------------------------------------------
   Helper: Get MongoDB profiles collection
   ---------------------------------------------------------- */
function getMongoCollection()
{
    $manager    = new MongoDB\Driver\Manager("mongodb://" . MONGO_HOST . ":" . MONGO_PORT);
    return $manager;
}

/* ===========================================================
   GET — Load profile
   =========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token   = $_GET['token']   ?? '';
    $userId  = $_GET['user_id'] ?? '';

    if (!$token || !$userId) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    $session = validateSession($token);
    if (!$session) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
        exit;
    }

    // ---- Fetch base user from MySQL ----
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($mysqli->connect_error) {
        echo json_encode(['success' => false, 'message' => 'DB connection failed.']);
        exit;
    }
    $mysqli->set_charset('utf8mb4');

    $stmt = $mysqli->prepare("SELECT id, name, email, username FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($dbId, $dbName, $dbEmail, $dbUsername);

    if (!$stmt->fetch()) {
        $stmt->close();
        $mysqli->close();
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    $stmt->close();
    $mysqli->close();

    // ---- Fetch extended profile from MongoDB ----
    $profile = [
        'id'       => $dbId,
        'name'     => $dbName,
        'email'    => $dbEmail,
        'username' => $dbUsername,
        'age'      => '',
        'dob'      => '',
        'contact'  => '',
        'gender'   => '',
        'city'     => '',
        'bio'      => ''
    ];

    try {
        $manager = new MongoDB\Driver\Manager("mongodb://" . MONGO_HOST . ":" . MONGO_PORT);
        $filter  = ['user_id' => (int)$userId];
        $query   = new MongoDB\Driver\Query($filter, ['limit' => 1]);
        $cursor  = $manager->executeQuery(MONGO_DB . '.profiles', $query);

        foreach ($cursor as $doc) {
            $doc = (array)$doc;
            $profile['age']     = $doc['age']     ?? '';
            $profile['dob']     = $doc['dob']      ?? '';
            $profile['contact'] = $doc['contact']  ?? '';
            $profile['gender']  = $doc['gender']   ?? '';
            $profile['city']    = $doc['city']     ?? '';
            $profile['bio']     = $doc['bio']      ?? '';
            break;
        }
    } catch (Exception $e) {
        error_log('MongoDB read error: ' . $e->getMessage());
        // Return profile without extended data if MongoDB unavailable
    }

    echo json_encode(['success' => true, 'profile' => $profile]);
    exit;
}

/* ===========================================================
   POST — Update profile
   =========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }

    $token  = $input['token']   ?? '';
    $userId = $input['user_id'] ?? '';
    $action = $input['action']  ?? 'update';

    if (!$token || !$userId) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    $session = validateSession($token);
    if (!$session) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
        exit;
    }

    $name    = trim($input['name']    ?? '');
    $age     = intval($input['age']   ?? 0);
    $dob     = trim($input['dob']     ?? '');
    $contact = trim($input['contact'] ?? '');
    $gender  = trim($input['gender']  ?? '');
    $city    = trim($input['city']    ?? '');
    $bio     = trim($input['bio']     ?? '');

    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Name is required.']);
        exit;
    }

    // ---- Update name in MySQL (Prepared Statement) ----
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($mysqli->connect_error) {
        echo json_encode(['success' => false, 'message' => 'DB connection failed.']);
        exit;
    }
    $mysqli->set_charset('utf8mb4');

    $stmt = $mysqli->prepare("UPDATE users SET name = ? WHERE id = ?");
    $stmt->bind_param('si', $name, $userId);
    $stmt->execute();
    $stmt->close();

    // ---- Fetch updated email/username from MySQL ----
    $stmt = $mysqli->prepare("SELECT email, username FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($email, $username);
    $stmt->fetch();
    $stmt->close();
    $mysqli->close();

    // ---- Upsert extended profile in MongoDB ----
    try {
        $manager = new MongoDB\Driver\Manager("mongodb://" . MONGO_HOST . ":" . MONGO_PORT);

        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->update(
            ['user_id' => (int)$userId],
            [
                '$set' => [
                    'user_id' => (int)$userId,
                    'age'     => $age,
                    'dob'     => $dob,
                    'contact' => $contact,
                    'gender'  => $gender,
                    'city'    => $city,
                    'bio'     => $bio,
                    'updated' => new MongoDB\BSON\UTCDateTime()
                ]
            ],
            ['upsert' => true]
        );
        $manager->executeBulkWrite(MONGO_DB . '.profiles', $bulk);
    } catch (Exception $e) {
        error_log('MongoDB write error: ' . $e->getMessage());
    }

    $updatedProfile = [
        'name'     => $name,
        'email'    => $email,
        'username' => $username,
        'age'      => $age ?: '',
        'dob'      => $dob,
        'contact'  => $contact,
        'gender'   => $gender,
        'city'     => $city,
        'bio'      => $bio
    ];

    echo json_encode(['success' => true, 'profile' => $updatedProfile, 'message' => 'Profile updated.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
