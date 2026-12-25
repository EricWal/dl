<?php
/**
 * Upload Playmats to ImgBB (max 100 unique playmats)
 * Supports both static + animated (all frames)
 */

// Try to lift PHP-level time/memory caps (won't override a hosting/proxy
// hard limit, hence the batching + auto-refresh approach below).
set_time_limit(0);
ini_set('max_execution_time', '0');
ini_set('memory_limit', '512M');

// Stream output as it happens instead of buffering the whole response.
while (ob_get_level() > 0) { ob_end_flush(); }
ob_implicit_flush(true);
header('X-Accel-Buffering: no'); // disable Nginx buffering, if applicable

// ====================== LOAD .ENV ======================
if (file_exists(__DIR__ . '/.env')) {
    $env_lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, '"\'');
            $_ENV[$key] = $value;
        }
    }
}

$db_host     = $_ENV['DB_HOST'] ?? 'localhost';
$db_user     = $_ENV['DB_USER'] ?? 'root';
$db_password = $_ENV['DB_PASSWORD'] ?? '';
$db_name     = $_ENV['DB_NAME'] ?? 'cards_db';
$apiKey      = $_ENV['UPLOAD_API_KEY'] ?? '';

if (empty($apiKey)) {
    die("Error: UPLOAD_API_KEY is missing in .env\n");
}

// ====================== DATABASE ======================
$conn = new mysqli($db_host, $db_user, $db_password, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// ====================== CONFIG ======================
$MAX_UPLOADS = 1000;           // overall target across all requests
$BATCH_SIZE  = (int)($_GET['batch'] ?? 8); // items processed THIS request before auto-refresh
$assetRoot   = __DIR__ . '/playmats/m/';

if (!is_dir($assetRoot)) {
    die("Playmat assets folder not found: $assetRoot\n");
}

// ====================== HELPER ======================
function uploadToImgBB(string $filePath, string $apiKey): ?array
{
    if (!file_exists($filePath)) {
        echo "  ✗ File not found: $filePath\n";
        return null;
    }

    $data = [
        'key'   => $apiKey,
        'image' => base64_encode(file_get_contents($filePath)),
        'name'  => pathinfo($filePath, PATHINFO_FILENAME)
    ];

    $ch = curl_init('https://api.imgbb.com/1/upload');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $data,
        CURLOPT_TIMEOUT        => 90,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode === 0) {
        echo "  ✗ cURL Error: $curlError\n";
        return null;
    }

    if ($httpCode !== 200) {
        echo "  ✗ Upload failed (HTTP $httpCode)\n";
        return null;
    }

    $json = json_decode($response, true);

    if (empty($json['success']) || empty($json['data']['url'])) {
        echo "  ✗ ImgBB error: " . ($json['error']['message'] ?? 'Unknown') . "\n";
        return null;
    }

    return [
        'url'        => $json['data']['url'],
        'delete_url' => $json['data']['delete_url'] ?? null,
    ];
}

/**
 * Best-effort cleanup: visit each ImgBB delete_url to remove
 * images that were uploaded but never got saved to the DB
 * (e.g. because a later frame in the same playmat failed).
 */
function rollbackUploads(array $uploads): void
{
    foreach ($uploads as $upload) {
        if (empty($upload['delete_url'])) {
            continue;
        }

        $ch = curl_init($upload['delete_url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0'
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
    echo "  ↺ Rolled back " . count($uploads) . " orphaned image(s)\n";
}

// ====================== MAIN ======================
$items    = scandir($assetRoot);
$uploaded = 0;
$skipped  = 0;
$batchLimitHit = false;

echo "Starting upload (limit: $MAX_UPLOADS unique playmats)...\n\n";

foreach ($items as $item) {

    if ($uploaded >= $MAX_UPLOADS) {
        echo "\nReached overall limit of $MAX_UPLOADS playmats.\n";
        break;
    }

    if ($uploaded >= $BATCH_SIZE) {
        echo "\nBatch limit of $BATCH_SIZE reached for this request.\n";
        $batchLimitHit = true;
        break;
    }

    if ($item === '.' || $item === '..') {
        continue;
    }

    $fullPath = $assetRoot . '/' . $item;

    if (!preg_match('/(\d+)/', $item, $m)) {
        continue;
    }

    $playmatId = (int)$m[1];

    // Skip if already exists
    $check = $conn->prepare("SELECT playmat_id FROM playmats WHERE playmat_id = ? LIMIT 1");

    if (!$check) {
        echo "Prepare failed: {$conn->error}\n";
        continue;
    }

    $check->bind_param("i", $playmatId);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "Already exists → ID {$playmatId} - skipped\n";
        $check->close();
        $skipped++;
        continue;
    }

    $check->close();

    // Determine type
    if (is_dir($fullPath)) {

        $framesToUpload = glob($fullPath . '/*.png');
        sort($framesToUpload);

        if (empty($framesToUpload)) {
            echo "Empty folder {$item}\n";
            $skipped++;
            continue;
        }

        $type = "animated";

    } elseif (is_file($fullPath) && strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) === "png") {

        $framesToUpload = [$fullPath];
        $type = "static";

    } else {
        continue;
    }

    echo "Uploading {$playmatId}...\n";

    $uploads = [];

    foreach ($framesToUpload as $frame) {

        $result = uploadToImgBB($frame, $apiKey);

        if (!$result) {
            echo "Upload failed for {$playmatId} - rolling back previously uploaded frame(s)\n";
            rollbackUploads($uploads);
            $skipped++;
            continue 2;
        }

        $uploads[] = $result;

        usleep(250000);
    }

    $uploadedUrls = array_column($uploads, 'url');
    $previewUrl   = $uploadedUrls[0];

    $stmt = $conn->prepare("
        INSERT INTO playmats
        (playmat_id, playmat_name, playmat_type, image_url)
        VALUES (?, ?, ?, ?)
    ");

    if (!$stmt) {
        echo "Prepare failed: {$conn->error}\n";
        rollbackUploads($uploads);
        $skipped++;
        continue;
    }

    $stmt->bind_param(
        "isss",
        $playmatId,
        $item,
        $type,
        $previewUrl
    );

    if (!$stmt->execute()) {
        echo "Insert failed for {$playmatId}: {$stmt->error}\n";
        $stmt->close();
        rollbackUploads($uploads);
        $skipped++;
        continue;
    }

    $stmt->close();

    if ($type === "animated") {

        $frameStmt = $conn->prepare("
            INSERT INTO playmat_frames
            (playmat_id, frame_order, image_url)
            VALUES (?, ?, ?)
        ");

        if ($frameStmt) {

            foreach ($uploadedUrls as $order => $url) {

                $frameStmt->bind_param(
                    "iis",
                    $playmatId,
                    $order,
                    $url
                );

                $frameStmt->execute();
            }

            $frameStmt->close();
        }
    }

    echo "Saved {$playmatId}\n\n";

    $uploaded++;
}

$conn->close();

echo "==============================\n";
echo "Batch done!\n";
echo "Uploaded this batch : $uploaded\n";
echo "Skipped this batch  : $skipped\n";
echo "==============================\n";

// Only keep auto-refreshing if we stopped because we hit the per-request
// batch cap — meaning items are still left unscanned further down the list.
// If we made it through the entire folder listing without hitting the cap,
// there's genuinely nothing left, regardless of how many were skipped.
if ($batchLimitHit) {
    echo "<p>Continuing in 2 seconds… (leave this tab open)</p>\n";
    echo '<meta http-equiv="refresh" content="2">';
} else {
    echo "<p><strong>Nothing left to process. Done.</strong></p>\n";
}