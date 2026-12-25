<?php
set_time_limit(300);

function parseCardIds(string $input): array
{
    $lines = preg_split('/\r\n|\n|\r/', $input);
    $parsedIds = [];

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }

        if (strpos($line, '#') !== false) {
            $line = trim(explode('#', $line, 2)[0]);
        }

        if ($line === '') {
            continue;
        }

        $normalized = strtoupper($line);

        if (preg_match('/^0X([0-9A-F]+)$/', $normalized, $matches)) {
            $value = hexdec($matches[1]);
        } elseif (preg_match('/^[0-9A-F]+$/', $normalized)) {
            $value = hexdec($normalized);
        } elseif (preg_match('/^-?\d+$/', $line)) {
            $value = (int)$line;
        } else {
            continue;
        }

        $parsedIds[] = $value;
    }

    return array_values(array_unique($parsedIds));
}

function buildImageIndex(): array
{
    $index = [];
    $folders = [
        __DIR__ . '/cards',
        __DIR__ . '/added_cards',
    ];

    foreach ($folders as $folder) {
        if (!is_dir($folder)) {
            continue;
        }

        $files = glob($folder . '/*');
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }

            $filename = basename($file);
            if (preg_match('/(\d+)/', $filename, $matches)) {
                $relativePath = str_replace('\\', '/', str_replace(__DIR__ . '/', '', $file));
                $index[(int)$matches[1]] = $relativePath;
            }
        }
    }

    return $index;
}

function getCacheFilePath(): string
{
    return __DIR__ . '/.card_name_cache.json';
}

function loadCache(): array
{
    $path = getCacheFilePath();
    if (!is_file($path)) {
        return [];
    }

    $data = @file_get_contents($path);
    if ($data === false || trim($data) === '') {
        return [];
    }

    $decoded = json_decode($data, true);
    return is_array($decoded) ? $decoded : [];
}

function saveCache(array $cache): void
{
    $path = getCacheFilePath();
    $tmpPath = $path . '.tmp';
    file_put_contents($tmpPath, json_encode($cache, JSON_PRETTY_PRINT));
    rename($tmpPath, $path);
}

function fetchCardName(int $id, array $imageIndex = [], array &$cache = []): array
{
    if (isset($cache[$id])) {
        return $cache[$id];
    }

    $url = 'https://db.ygoprodeck.com/api/v7/cardinfo.php?konami_id=' . urlencode((string)$id) . '&misc=yes';

    $response = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        $response = curl_exec($ch);
        curl_close($ch);
    }

    if ($response === false || $response === null) {
        $response = @file_get_contents($url);
    }

    $result = [
        'name' => 'Unknown',
        'image' => $imageIndex[$id] ?? null,
    ];

    if ($response === false || $response === null || $response === '') {
        $cache[$id] = $result;
        return $result;
    }

    $decoded = json_decode($response, true);
    $cards = $decoded['data'] ?? [];

    if (!empty($cards) && isset($cards[0]['name'])) {
        $result['name'] = (string)$cards[0]['name'];
    }

    $cache[$id] = $result;
    return $result;
}

if (PHP_SAPI === 'cli') {
    $inputFile = $argv[1] ?? null;

    if ($inputFile === null || $inputFile === '--help' || $inputFile === '-h') {
        echo "Usage: php get_card_names.php <input-file>\n";
        echo "The input file should contain one card ID per line.\n";
        echo "Hex values such as 31A8 are supported, and duplicate entries are removed.\n";
        exit(0);
    }

    if (!is_file($inputFile)) {
        fwrite(STDERR, "File not found: $inputFile\n");
        exit(1);
    }

    $inputText = file_get_contents($inputFile);
    $uniqueIds = parseCardIds((string)$inputText);

    if (empty($uniqueIds)) {
        echo "No valid card IDs found.\n";
        exit(0);
    }

    foreach ($uniqueIds as $id) {
        $result = fetchCardName($id);
        $display = $result['name'] === 'Unknown' ? $result['name'] . ' (' . $id . ')' : $result['name'];
        echo $display . PHP_EOL;
    }

    exit(0);
}

$inputText = '';
$results = [];
$error = '';
$imageIndex = buildImageIndex();
$cache = loadCache();

if ($_SERVER['REQUEST_METHOD'] ?? 'GET' === 'POST') {
    if (($_POST['action'] ?? '') === 'prepare') {
        if (!empty($_FILES['listFile']['tmp_name']) && is_uploaded_file($_FILES['listFile']['tmp_name'])) {
            $inputText = file_get_contents($_FILES['listFile']['tmp_name']);
        } else {
            $inputText = trim((string)($_POST['cardList'] ?? ''));
        }

        $uniqueIds = parseCardIds($inputText);

        header('Content-Type: application/json');
        echo json_encode([
            'ids' => $uniqueIds,
            'count' => count($uniqueIds),
        ]);
        exit;
    }

    if (($_POST['action'] ?? '') === 'lookupBatch') {
        $batchIds = $_POST['ids'] ?? [];
        $batchResults = [];

        foreach ($batchIds as $id) {
            $numericId = (int)$id;
            if ($numericId > 0) {
                $result = fetchCardName($numericId, $imageIndex, $cache);
                $batchResults[] = [
                    'id' => $numericId,
                    'name' => $result['name'] === 'Unknown' ? $result['name'] . ' (' . $numericId . ')' : $result['name'],
                    'image' => $result['image'],
                ];
            }
        }

        if (count($cache) > 2000) {
            $cache = array_slice($cache, -2000, 2000, true);
        }

        saveCache($cache);

        header('Content-Type: application/json');
        echo json_encode(['results' => $batchResults]);
        exit;
    }

    if (!empty($_FILES['listFile']['tmp_name']) && is_uploaded_file($_FILES['listFile']['tmp_name'])) {
        $inputText = file_get_contents($_FILES['listFile']['tmp_name']);
    } else {
        $inputText = trim((string)($_POST['cardList'] ?? ''));
    }

    if ($inputText === '') {
        $error = 'Please paste card IDs or upload a text file.';
    } else {
        $uniqueIds = parseCardIds($inputText);

        if (empty($uniqueIds)) {
            $error = 'No valid card IDs were found.';
        } else {
            foreach ($uniqueIds as $id) {
                $result = fetchCardName($id, $imageIndex, $cache, $cache);
                $results[] = [
                    'id' => $id,
                    'name' => $result['name'] === 'Unknown' ? $result['name'] . ' (' . $id . ')' : $result['name'],
                    'image' => $result['image'],
                ];
            }
        }
    }
}

if (!empty($cache)) {
    if (count($cache) > 2000) {
        $cache = array_slice($cache, -2000, 2000, true);
    }
    saveCache($cache);
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Name Lookup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #111; color: #f5f5f5; margin: 0; padding: 24px; }
        .container { max-width: 800px; margin: 0 auto; background: #1d1d1d; padding: 24px; border-radius: 12px; }
        textarea, input[type="file"] { width: 100%; box-sizing: border-box; padding: 10px; margin-top: 8px; border-radius: 8px; border: 1px solid #444; background: #242424; color: #fff; }
        textarea { min-height: 180px; }
        button { margin-top: 12px; padding: 10px 16px; border: none; border-radius: 8px; background: #3b82f6; color: white; cursor: pointer; }
        .result { margin-top: 16px; padding: 12px; background: #2a2a2a; border-radius: 8px; }
        .muted { color: #aaa; font-size: 0.95rem; }
        ul { padding-left: 20px; }
        .status { margin-top: 12px; color: #93c5fd; }
        .thumb { max-width: 80px; max-height: 80px; margin-right: 10px; border-radius: 8px; vertical-align: middle; }
        .result-row { display: flex; align-items: center; margin-bottom: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Card Name Lookup</h1>
        <p class="muted">Paste card IDs, hex values like 31A8, or upload a text file. Duplicate entries are removed automatically.</p>

        <form id="lookupForm" method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="prepare">
            <label for="cardList">Paste card IDs</label>
            <textarea id="cardList" name="cardList" placeholder="31A8
31A8
12712"><?= htmlspecialchars($inputText, ENT_QUOTES, 'UTF-8') ?></textarea>

            <label for="listFile" style="display:block; margin-top:12px;">Or upload a text file</label>
            <input type="file" id="listFile" name="listFile" accept=".txt">

            <button type="submit">Lookup card names</button>
        </form>

        <div id="statusBox" class="status" aria-live="polite"></div>

        <?php if ($error !== ''): ?>
            <div class="result" style="border:1px solid #f87171;">
                <strong>Error:</strong> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($results)): ?>
            <div class="result">
                <strong>Results:</strong>
                <ul>
                    <?php foreach ($results as $row): ?>
                        <li>
                            <?php if (!empty($row['image'])): ?>
                                <div class="result-row">
                                    <img class="thumb" src="<?= htmlspecialchars(str_replace('\\', '/', $row['image']), ENT_QUOTES, 'UTF-8') ?>" alt="Card image">
                                    <span><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php else: ?>
                                <?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div id="resultsBox" class="result" style="display:none;"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('lookupForm');
            const statusBox = document.getElementById('statusBox');
            const resultsBox = document.getElementById('resultsBox');

            form.addEventListener('submit', async function (event) {
                event.preventDefault();

                const formData = new FormData(form);
                statusBox.textContent = 'Preparing card list...';
                resultsBox.style.display = 'none';

                try {
                    const prepareResponse = await fetch('get_card_names.php', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const prepareData = await prepareResponse.json();
                    const ids = prepareData.ids || [];

                    if (!ids.length) {
                        statusBox.textContent = 'No valid card IDs were found.';
                        return;
                    }

                    const chunkSize = 100;
                    const allResults = [];

                    for (let i = 0; i < ids.length; i += chunkSize) {
                        const chunk = ids.slice(i, i + chunkSize);
                        const progressText = `Looking up ${Math.min(i + chunkSize, ids.length)} of ${ids.length} cards...`;
                        statusBox.textContent = progressText;

                        const batchData = new FormData();
                        batchData.set('action', 'lookupBatch');
                        chunk.forEach(function (id) {
                            batchData.append('ids[]', id);
                        });

                        const batchResponse = await fetch('get_card_names.php', {
                            method: 'POST',
                            body: batchData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const batchJson = await batchResponse.json();
                        allResults.push(...(batchJson.results || []));
                    }

                    const listItems = allResults.map(function (item) {
                        const imageHtml = item.image ? '<div class="result-row"><img class="thumb" src="' + item.image.replace(/\\/g, '/') + '" alt="Card image"><span>' + item.name + '</span></div>' : item.name;
                        return '<li>' + imageHtml + '</li>';
                    }).join('');

                    resultsBox.innerHTML = '<strong>Results:</strong><ul>' + listItems + '</ul>';
                    resultsBox.style.display = 'block';
                    statusBox.textContent = 'Finished: ' + allResults.length + ' unique card name(s) loaded.';
                } catch (error) {
                    statusBox.textContent = 'Lookup failed: ' + error.message;
                }
            });
        });
    </script>
</body>
</html>
