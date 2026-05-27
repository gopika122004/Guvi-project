<?php
/* config.php — database connections (MySQL, MongoDB, Redis) */

// ── MySQL ──────────────────────────────────────────────
define('MYSQL_HOST', 'localhost');
define('MYSQL_USER', 'root');
define('MYSQL_PASS', '');
define('MYSQL_DB',   'internship_app');

function getMysqlConnection(): mysqli {
    $conn = new mysqli(MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_DB);
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'MySQL connection failed.']);
        exit;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// ── MongoDB ────────────────────────────────────────────
define('MONGO_URI', 'mongodb://localhost:27017');
define('MONGO_DB',  'internship_app');

function getMongoCollection(string $collectionName): MongoDB\Collection {
    $client = new MongoDB\Client(MONGO_URI);
    return $client->selectDatabase(MONGO_DB)->selectCollection($collectionName);
}

// ── Redis ──────────────────────────────────────────────
define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', 6379);
define('SESSION_TTL', 3600); // 1 hour

function getRedis(): Redis {
    $redis = new Redis();
    $redis->connect(REDIS_HOST, REDIS_PORT);
    return $redis;
}
