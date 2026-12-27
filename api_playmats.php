<?php
/**
 * api_playmats.php
 *
 * Read-only JSON API for the playmat gallery.
 * Deploy this on your existing PHP host (same place as upload_playmats.php),
 * NOT on GitHub Pages — GitHub Pages can only serve static files.
 *
 * The static gallery (index.html) on GitHub Pages fetches this endpoint.
 */

// ---- CORS ----
// Replace '*' with your actual GitHub Pages origin once live, e.g.
// header('Access-Control-Allow-Origin: https://yourusername.github.io');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Content-Type: application/json; charset=utf-8');

// ---- LOAD .ENV ----
if (file_exists(__DIR__ . '/.env')) {
    $env_lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value, '"\'');
        }
    }
}

$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_user = $_ENV['DB_USER'] ?? 'root';
$db_pass = $_ENV['DB_PASSWORD'] ?? '';
$db_name = $_ENV['DB_NAME'] ?? 'cards_db';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
$conn->set_charset('utf8mb4');

// ---- FETCH PLAYMATS ----
$playmats = [];
$result = $conn->query("
    SELECT playmat_id, playmat_name, playmat_type, image_url, uploaded_at, playmat_name_customized,
           COALESCE(playmat_date, DATE(uploaded_at)) AS playmat_date
    FROM playmats
    WHERE is_active = 1
    ORDER BY playmat_id ASC
");

while ($row = $result->fetch_assoc()) {
    $playmats[$row['playmat_id']] = [
        'id'     => (int)$row['playmat_id'],
        'name'   => $row['playmat_name'],
        'nameUpdated' => (bool)$row['playmat_name_customized'],
        'type'       => $row['playmat_type'], // 'animated' | 'static'
        'image'      => $row['image_url'],
        'uploadedAt' => $row['uploaded_at'],
        'playmatDate' => $row['playmat_date'],
        'frames'     => [],
    ];
}

// ---- FETCH FRAMES FOR ANIMATED PLAYMATS ----
$frameResult = $conn->query("
    SELECT playmat_id, frame_order, image_url
    FROM playmat_frames
    ORDER BY playmat_id ASC, frame_order ASC
");

while ($row = $frameResult->fetch_assoc()) {
    $pid = (int)$row['playmat_id'];
    if (isset($playmats[$pid])) {
        $playmats[$pid]['frames'][] = $row['image_url'];
    }
}

$conn->close();

echo json_encode(array_values($playmats), JSON_UNESCAPED_SLASHES);