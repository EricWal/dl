<?php
function loadEnvironment($path)
{
    $keys = [
        'ADMIN_USERNAME',
        'ADMIN_PASSWORD_HASH',
        'DB_HOST',
        'DB_USER',
        'DB_PASSWORD',
        'DB_NAME',
    ];

    foreach ($keys as $key) {
        $value = getenv($key);
        if ($value !== false && !isset($_ENV[$key])) {
            $_ENV[$key] = $value;
        }
    }

    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim(trim($value), "\"'");
    }
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function cspNonce()
{
    static $nonce = null;
    return $nonce ?? ($nonce = base64_encode(random_bytes(16)));
}

function renderPageStart($title)
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'nonce-" . cspNonce() . "'; connect-src 'self' https://api.vxtwitter.com; img-src 'self' https:; style-src 'self' 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title><style>'
        . ':root{color-scheme:dark;--bg:#07111f;--panel:#121f35;--text:#f8fafc;--muted:#a9b5ca;--accent:#ffb703;--line:#34445c}'
        . '*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:16px/1.5 system-ui,sans-serif}'
        . 'main{width:min(980px,100%);margin:auto;padding:28px 18px 56px}h1,h2{line-height:1.2}h1{margin:0 0 8px}p{color:var(--muted)}'
        . 'a{color:#8fddff}.topbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:24px}'
        . 'form.panel{margin:0 0 16px;padding:18px;border:1px solid var(--line);border-radius:12px;background:var(--panel)}'
        . 'label{display:block;margin:12px 0 6px;font-weight:600}input,textarea{width:100%;margin-top:5px;border:1px solid var(--line);border-radius:7px;background:#091322;color:var(--text);padding:10px;font:inherit}'
        . 'textarea{min-height:84px;resize:vertical}.playmat{display:flex;align-items:center;gap:14px;margin-bottom:14px}.playmat img{width:96px;height:72px;object-fit:contain;background:#08101c;border-radius:6px}.playmat h2{margin:0;font-size:1.1rem}'
        . 'button{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 14px;border:0;border-radius:7px;background:var(--accent);color:#111;font:700 0.95rem system-ui,sans-serif;cursor:pointer}'
        . 'button:hover{filter:brightness(1.08)}.button-secondary{background:#26364d;color:var(--text)}.notice{padding:12px 14px;border:1px solid var(--line);border-radius:8px;background:#0d192a}.notice.error{border-color:#a54545;color:#ffc0c0}.muted{color:var(--muted);font-size:.92rem}'
        . '.tools{position:sticky;top:0;z-index:5;display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:8px;padding:12px 0;background:var(--bg)}.tools input,.tools select{margin:0}'
        . 'select{width:100%;border:1px solid var(--line);border-radius:7px;background:#091322;color:var(--text);padding:10px;font:inherit}'
        . '.bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 12px}.bar span{margin-right:auto}.pagination{justify-content:center}.pagination span{margin:0;min-width:110px;text-align:center}'
        . '.item{margin-bottom:10px;border:1px solid var(--line);border-radius:12px;background:var(--panel)}.item[hidden]{display:none}.item[open]{border-color:var(--accent)}'
        . '.item summary{display:flex;align-items:center;gap:14px;padding:12px;cursor:pointer}.item summary img{width:96px;height:72px;object-fit:contain;background:#08101c;border-radius:6px}.item summary b{flex:1;overflow-wrap:anywhere}'
        . '.item form{padding:0 16px 16px}.tag{padding:2px 9px;border-radius:99px;font-size:.78rem;background:#26364d;white-space:nowrap}.tag.ok{background:#14532d}.tag.no{background:#5c3b00}.tag.dirty{background:#8b1e1e}'
        . '.avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;margin-top:8px}.x-profile-preview{display:flex;align-items:center;gap:10px;margin-top:10px}.x-profile-avatar{width:42px;height:42px;border-radius:50%;object-fit:cover}.x-profile-name{overflow-wrap:anywhere}.actions{display:flex;gap:8px;margin-top:12px}'
        . '@media(max-width:700px){.tools{position:static;grid-template-columns:1fr 1fr}.item summary{flex-wrap:wrap}}'
        . 'main{width:min(1200px,100%)}[hidden]{display:none!important}'
        . '#work{display:grid;grid-template-columns:minmax(280px,360px) 1fr;gap:16px;align-items:start}'
        . '.row{display:flex;width:100%;justify-content:flex-start;gap:10px;padding:8px;background:none;color:var(--text);text-align:left}.row img{width:64px;height:48px;object-fit:contain;background:#08101c;border-radius:6px}.row b{flex:1;overflow-wrap:anywhere}'
        . '.item.on{border-color:var(--accent);background:#1d3050}'
        . '#pane{position:sticky;top:80px;max-height:calc(100vh - 96px);overflow:auto;padding:18px;border:1px solid var(--line);border-radius:12px;background:var(--panel)}#pane .big{width:100%;max-height:260px;object-fit:contain;background:#08101c;border-radius:8px}'
        . '#pane .actions{position:sticky;bottom:-18px;flex-wrap:wrap;padding:12px 0;background:var(--panel)}#back{display:none}'
        . '#toast{position:fixed;left:50%;bottom:20px;transform:translateX(-50%);z-index:30;padding:10px 18px;border-radius:8px;background:#14532d;box-shadow:0 8px 24px #0008}#toast.bad{background:#8b1e1e}'
        . '@media(max-width:800px){#work{display:block}#pane{display:none}#pane.show{display:block;position:fixed;inset:0;max-height:none;z-index:20;border-radius:0}#back{display:inline-flex;margin-bottom:10px}input,select,textarea{font-size:16px}}'
        . '.busy::before{content:"";display:inline-block;width:14px;height:14px;margin-right:8px;vertical-align:-2px;border:2px solid #fff4;border-top-color:var(--accent);border-radius:50%;animation:spin .7s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}'
        . 'button:disabled{opacity:.55;cursor:wait}'
        . '@media(max-width:560px){main{padding:20px 12px 40px}.topbar{align-items:flex-start;flex-direction:column}.playmat img{width:76px;height:60px}}'
        . '</style></head><body><main>';
}

function renderPageEnd()
{
    echo '</main></body></html>';
}

function readRequirements($path)
{
    if (!is_file($path)) {
        return ['requirements' => []];
    }

    $data = json_decode(file_get_contents($path), true);
    if (!is_array($data) || !isset($data['requirements']) || !is_array($data['requirements'])) {
        throw new RuntimeException('The requirements JSON is invalid; it was not changed.');
    }

    return $data;
}

function isXAvatarUrl($url)
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    return filter_var($url, FILTER_VALIDATE_URL)
        && strtolower((string)parse_url($url, PHP_URL_SCHEME)) === 'https'
        && in_array($host, ['pbs.twimg.com', 'abs.twimg.com'], true);
}

function saveRequirement($path, $playmatId, $message, $creditType, $discordName, $avatarUrl, $xUrl, $xName, $xAvatarUrl)
{
    $handle = fopen($path, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Cannot open the requirements file for writing.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Cannot lock the requirements file.');
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        $data = trim((string)$contents) === '' ? ['requirements' => []] : json_decode($contents, true);
        if (!is_array($data) || !isset($data['requirements']) || !is_array($data['requirements'])) {
            throw new RuntimeException('The requirements JSON is invalid; it was not changed.');
        }

        if ($message === '') {
            unset($data['requirements'][(string)$playmatId]);
        } else {
            $entry = ['message' => $message, 'creditType' => $creditType];
            if ($creditType === 'discord') {
                if ($discordName !== '') {
                    $entry['discordName'] = $discordName;
                }
                if ($avatarUrl !== '') {
                    $entry['avatarUrl'] = $avatarUrl;
                }
            } elseif ($xUrl !== '') {
                $entry['xUrl'] = $xUrl;
                if ($xName !== '') {
                    $entry['xName'] = $xName;
                }
                if ($xAvatarUrl !== '') {
                    $entry['xAvatarUrl'] = $xAvatarUrl;
                }
            }
            $data['requirements'][(string)$playmatId] = $entry;
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Could not encode the requirements data.');
        }

        rewind($handle);
        if (!ftruncate($handle, 0) || fwrite($handle, $json . PHP_EOL) === false || !fflush($handle)) {
            throw new RuntimeException('Could not write the requirements file.');
        }

        flock($handle, LOCK_UN);
    } finally {
        fclose($handle);
    }
}

function isAjax()
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function jsonReply($ok, $message, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $ok, 'message' => $message]);
    exit;
}

function redirectTo($url)
{
    header('Location: ' . $url, true, 303);
    exit;
}

loadEnvironment(__DIR__ . '/.env');

$username = $_ENV['ADMIN_USERNAME'] ?? '';
$passwordHash = $_ENV['ADMIN_PASSWORD_HASH'] ?? '';
$authConfigured = $username !== '' && $passwordHash !== '';
$requirementsPath = __DIR__ . '/playmat_unlock_requirements.json';
$secureCookie = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $loginTokenValid = hash_equals($_SESSION['login_csrf'], (string)($_POST['login_csrf'] ?? ''));
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'started' => time()];
    if (time() - (int)$attempts['started'] > 900) {
        $attempts = ['count' => 0, 'started' => time()];
    }

    if (!$loginTokenValid) {
        $message = 'Login form expired. Reload and try again.';
    } elseif (!$authConfigured) {
        $message = 'Set ADMIN_USERNAME and ADMIN_PASSWORD_HASH in .env first.';
    } elseif ((int)$attempts['count'] >= 5) {
        $message = 'Too many failed attempts. Wait 15 minutes and try again.';
    } else {
        $providedUsername = (string)($_POST['username'] ?? '');
        $providedPassword = (string)($_POST['password'] ?? '');
        $usernameMatches = hash_equals($username, $providedUsername);
        $passwordMatches = password_verify($providedPassword, $passwordHash);

        if ($usernameMatches && $passwordMatches) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            unset($_SESSION['login_attempts']);
            redirectTo('edit_playmats.php');
        }

        $attempts['count'] = (int)$attempts['count'] + 1;
        $_SESSION['login_attempts'] = $attempts;
        usleep(500000);
        $message = 'Invalid username or password.';
    }
}

if (!empty($_SESSION['admin']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(400);
        $message = 'Logout form expired. Reload and try again.';
    } else {
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
        redirectTo('edit_playmats.php');
    }
}

if (empty($_SESSION['admin'])) {
    if (isAjax()) {
        jsonReply(false, 'Your session expired. Reload the page and log in again.', 401);
    }
    renderPageStart('Playmat Admin Login');
    echo '<section class="panel"><h1>Playmat Admin</h1><p>Sign in with your admin username and password.</p>';
    if ($message !== '') {
        echo '<p class="notice error">' . e($message) . '</p>';
    }
    if (!$authConfigured) {
        echo '<p class="notice">Configure ADMIN_USERNAME and ADMIN_PASSWORD_HASH in the server .env file before logging in.</p>';
    } else {
        echo '<form method="post" autocomplete="on">'
            . '<input type="hidden" name="login_csrf" value="' . e($_SESSION['login_csrf']) . '">'
            . '<label>Username<input name="username" type="text" maxlength="128" autocomplete="username" required></label>'
            . '<label>Password<input name="password" type="password" autocomplete="current-password" required></label>'
            . '<button type="submit" name="login" value="1">Log in</button></form>';
    }
    echo '</section>';
    renderPageEnd();
    exit;
}

// Release the session lock so one slow request cannot hold up the others
if ($_SERVER['REQUEST_METHOD'] === 'GET' || isAjax()) {
    session_write_close();
}

$dbError = '';
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($_ENV['DB_HOST'] ?? 'localhost', $_ENV['DB_USER'] ?? 'root',
        $_ENV['DB_PASSWORD'] ?? '', $_ENV['DB_NAME'] ?? 'cards_db');
    $conn->set_charset('utf8mb4');
    $result = $conn->query('SELECT playmat_id, playmat_name, playmat_type, image_url, COALESCE(playmat_date, DATE(uploaded_at)) AS playmat_date FROM playmats WHERE is_active = 1 ORDER BY playmat_id');
    $playmats = $result->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $error) {
    $playmats = [];
    $dbError = 'Could not load active playmats. Check DB settings and the PHP error log.';
}

$messageMap = [];
foreach ($playmats as $playmat) {
    $messageMap[(string)$playmat['playmat_id']] = $playmat;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['save_action'] ?? '', ['metadata', 'requirement'], true)) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(400);
        $message = 'The form expired or could not be verified. Reload and try again.';
    } else {
        $playmatId = filter_var($_POST['playmat_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $saveAction = (string)$_POST['save_action'];

        if (!$playmatId || !isset($messageMap[(string)$playmatId])) {
            $message = 'That playmat was not found or is inactive.';
        } else {
            try {
                if ($saveAction === 'metadata') {
                    $playmatName = trim((string)($_POST['playmat_name'] ?? ''));
                    $playmatDate = (string)($_POST['playmat_date'] ?? '');
                    $dateParts = [];
                    if (preg_match('/^.{1,255}$/us', $playmatName) !== 1
                        || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $playmatDate, $dateParts)
                        || !checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1])) {
                        throw new InvalidArgumentException('Enter a name (up to 255 characters) and a valid date.');
                    }

                    $stmt = $conn->prepare('UPDATE playmats SET playmat_name_customized = IF(playmat_name <> ?, 1, playmat_name_customized), playmat_name = ?, playmat_date = ? WHERE playmat_id = ? AND is_active = 1');
                    $stmt->bind_param('sssi', $playmatName, $playmatName, $playmatDate, $playmatId);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['flash'] = 'Playmat name and date saved.';
                } else {
                    $requirementMessage = trim((string)($_POST['requirement'] ?? ''));
                    $creditType = trim((string)($_POST['credit_type'] ?? 'discord'));
                    if (!in_array($creditType, ['discord', 'x'], true)) {
                        throw new InvalidArgumentException('Choose Discord or X.com as the finder credit type.');
                    }
                    $discordName = $creditType === 'discord' ? trim((string)($_POST['discord_name'] ?? '')) : '';
                    $avatarUrl = $creditType === 'discord' ? trim((string)($_POST['avatar_url'] ?? '')) : '';
                    $xUrl = $creditType === 'x' ? trim((string)($_POST['x_url'] ?? '')) : '';
                    $xName = $creditType === 'x' ? trim((string)($_POST['x_name'] ?? '')) : '';
                    $xAvatarUrl = $creditType === 'x' ? trim((string)($_POST['x_avatar_url'] ?? '')) : '';
                    if (strlen($requirementMessage) > 4000 || strlen($discordName) > 256
                        || strlen($avatarUrl) > 1000 || strlen($xUrl) > 1000
                        || mb_strlen($xName, 'UTF-8') > 256 || strlen($xAvatarUrl) > 1000) {
                        throw new InvalidArgumentException('One or more fields exceed the allowed length.');
                    }
                    if ($creditType === 'x' && $requirementMessage !== '' && $xUrl === '') {
                        throw new InvalidArgumentException('Enter an X.com link when using X.com credit.');
                    }
                    if ($avatarUrl !== '' && (!filter_var($avatarUrl, FILTER_VALIDATE_URL)
                        || strtolower((string)parse_url($avatarUrl, PHP_URL_SCHEME)) !== 'https')) {
                        throw new InvalidArgumentException('Avatar URL must be a valid HTTPS URL.');
                    }
                    if ($xUrl !== '') {
                        $xHost = strtolower((string)parse_url($xUrl, PHP_URL_HOST));
                        if (!filter_var($xUrl, FILTER_VALIDATE_URL)
                            || strtolower((string)parse_url($xUrl, PHP_URL_SCHEME)) !== 'https'
                            || !in_array($xHost, ['x.com', 'www.x.com'], true)) {
                            throw new InvalidArgumentException('X.com credit must be a valid HTTPS link to x.com.');
                        }
                    }
                    if ($xAvatarUrl !== '' && !isXAvatarUrl($xAvatarUrl)) {
                        throw new InvalidArgumentException('Detected X avatar must be a valid HTTPS image from X.');
                    }

                    saveRequirement($requirementsPath, $playmatId, $requirementMessage, $creditType, $discordName, $avatarUrl, $xUrl, $xName, $xAvatarUrl);
                    $_SESSION['flash'] = $requirementMessage === ''
                        ? 'Unlock requirement and finder credit removed.'
                        : 'Unlock requirement saved.';
                }
                if (isAjax()) {
                    jsonReply(true, 'Saved.'); // no need to rebuild the whole page
                }
                redirectTo('edit_playmats.php#p' . $playmatId);
            } catch (Throwable $error) {
                $message = $error instanceof InvalidArgumentException
                    ? $error->getMessage()
                    : ($saveAction === 'metadata'
                        ? 'Could not save playmat metadata. Check the database connection and schema.'
                        : 'Could not save the requirements file. Check file permissions and JSON validity.');
            }
        }
    }
}

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    jsonReply(false, $dbError ?: $message ?: 'Nothing was saved.', 422);
}

try {
    $requirementsData = readRequirements($requirementsPath);
    $requirements = $requirementsData['requirements'];
} catch (Throwable $error) {
    $requirements = [];
    $message = $error->getMessage();
}

renderPageStart('Playmat Admin');
echo '<div class="topbar"><div><h1>Playmat Admin</h1><p class="muted">Signed in to the local admin panel.</p></div>'
    . '<form method="post"><input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">'
    . '<button class="button-secondary" type="submit" name="logout" value="1">Log out</button></form></div>';

if ($message !== '') {
    echo '<p class="notice">' . e($message) . '</p>';
}
if ($dbError !== '') {
    echo '<p class="notice error">' . e($dbError) . '</p>';
}
echo '<div class="tools">'
    . '<input type="search" id="q" placeholder="Search name, number or finder" aria-label="Search">'
    . '<select id="status" aria-label="Status"><option value="">All statuses</option><option value="set">Has requirement</option><option value="missing">Missing requirement</option></select>'
    . '<select id="type" aria-label="Type"><option value="">All types</option><option value="animated">Animated</option><option value="static">Static</option></select>'
    . '<select id="sort" aria-label="Sort"><option value="id">Sort by number</option><option value="name">Sort by name</option><option value="missing">Missing first</option></select></div>';
echo '<div class="bar"><span class="muted" id="count"></span>'
    . '<button type="button" id="saveAll" hidden></button>'
    . '<button type="button" class="button-secondary" id="reset">Reset filters</button></div>';
echo '<div class="bar pagination" aria-label="Playmat pages">'
    . '<button type="button" class="button-secondary" id="prevPage">‹ Previous</button>'
    . '<span class="muted" id="pageInfo"></span>'
    . '<button type="button" class="button-secondary" id="nextPage">Next ›</button></div>';
echo '<div id="work"><div id="list">';

foreach ($playmats as $playmat) {
    $playmatId = (string)$playmat['playmat_id'];
    $entry = $requirements[$playmatId] ?? [];
    $name = $playmat['playmat_name'] ?: 'Playmat ' . $playmatId;
    $isSet = ($entry['message'] ?? '') !== '';
    $creditType = in_array($entry['creditType'] ?? 'discord', ['discord', 'x'], true)
        ? ($entry['creditType'] ?? 'discord')
        : 'discord';
    $avatar = $creditType === 'discord' ? ($entry['avatarUrl'] ?? '') : '';
    $discordName = $creditType === 'discord' ? ($entry['discordName'] ?? '') : '';
    $xUrl = $creditType === 'x' ? ($entry['xUrl'] ?? '') : '';
    $xName = $creditType === 'x' ? ($entry['xName'] ?? '') : '';
    $xAvatarUrl = $creditType === 'x' ? ($entry['xAvatarUrl'] ?? '') : '';
    $creditSearch = $creditType === 'x' ? $xName . ' ' . $xUrl : $discordName;

    echo '<div class="item" id="p' . e($playmatId) . '" data-id="' . e($playmatId) . '" data-name="' . e($name) . '"'
        . ' data-type="' . e($playmat['playmat_type']) . '" data-status="' . ($isSet ? 'set' : 'missing') . '"'
        . ' data-search="' . e($name . ' #' . $playmatId . ' ' . $creditSearch) . '">';
    echo '<button type="button" class="row"><img src="' . e($playmat['image_url']) . '" alt="" loading="lazy" decoding="async"><b>' . e($name) . ' <span class="muted">#' . e($playmatId) . '</span></b>'
        . '<span class="tag ' . ($isSet ? 'ok">Set' : 'no">Missing') . '</span>'
        . '<span class="tag dirty" hidden>Unsaved</span></button>';
    echo '<form method="post" hidden>';
    echo '<h2>' . e($name) . ' <span class="muted">#' . e($playmatId) . ' · ' . e(ucfirst($playmat['playmat_type'])) . '</span></h2>';
    echo '<img class="big" src="' . e($playmat['image_url']) . '" alt="" loading="lazy" decoding="async">';
    echo '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
    echo '<input type="hidden" name="playmat_id" value="' . e($playmatId) . '">';
    echo '<input type="hidden" name="save_action" value="requirement">';
    echo '<h3>Playmat details</h3>';
    echo '<label>Playmat name<input type="text" name="playmat_name" maxlength="255" value="' . e($name) . '" required></label>';
    echo '<label>Gallery date<input type="date" name="playmat_date" value="' . e($playmat['playmat_date']) . '" required></label>';
    echo '<label>Unlock requirement<textarea name="requirement" maxlength="4000" placeholder="How do players get this playmat?">' . e($entry['message'] ?? '') . '</textarea></label>';
    echo '<label>Finder credit type<select name="credit_type" data-default-value="' . e($creditType) . '">'
        . '<option value="discord"' . ($creditType === 'discord' ? ' selected' : '') . '>Discord</option>'
        . '<option value="x"' . ($creditType === 'x' ? ' selected' : '') . '>X.com link</option></select></label>';
    echo '<div class="credit-fields" data-credit-fields="discord"' . ($creditType === 'discord' ? '' : ' hidden') . '>';
    echo '<label>Finder Discord name (optional)<input type="text" name="discord_name" maxlength="256" value="' . e($discordName) . '"' . ($creditType === 'discord' ? '' : ' disabled') . '></label>';
    echo '<label>Discord avatar image URL (optional)<input type="url" name="avatar_url" maxlength="1000" placeholder="https://" value="' . e($avatar) . '"' . ($creditType === 'discord' ? '' : ' disabled') . '></label>';
    echo '<img class="avatar" alt="Avatar preview"' . ($avatar !== '' ? ' src="' . e($avatar) . '"' : ' hidden') . '></div>';
    echo '<div class="credit-fields" data-credit-fields="x"' . ($creditType === 'x' ? '' : ' hidden') . '>';
    echo '<label>X.com credit link<input type="url" name="x_url" maxlength="1000" placeholder="https://x.com/username/status/123456789" value="' . e($xUrl) . '"' . ($creditType === 'x' ? '' : ' disabled') . ($creditType === 'x' && $isSet ? ' required' : '') . '></label>'
        . '<input type="hidden" name="x_name" value="' . e($xName) . '">'
        . '<input type="hidden" name="x_avatar_url" value="' . e($xAvatarUrl) . '">'
        . '<div class="x-profile-preview"' . ($xName === '' && $xAvatarUrl === '' ? ' hidden' : '') . '>'
        . '<img class="x-profile-avatar" alt=""' . ($xAvatarUrl !== '' ? ' src="' . e($xAvatarUrl) . '"' : ' hidden') . '>'
        . '<b class="x-profile-name">' . e($xName) . '</b></div>'
        . '<p class="muted x-profile-status" role="status" aria-live="polite" hidden></p>'
        . '<p class="muted">Required when an unlock requirement is set. Use a public X post link to detect the account name and avatar.</p></div>';
    echo '<p class="muted">Choose Discord or an X.com link for finder credit. To remove the requirement and any credit, empty the requirement and save.</p>';
    echo '<div class="actions"><button type="submit">Save all details</button>'
        . '<button type="reset" class="button-secondary">Undo</button><button type="button" class="button-secondary" data-step="-1">‹ Prev</button><button type="button" class="button-secondary" data-step="1">Next ›</button></div></form></div>';
}
echo '</div><section id="pane"><button type="button" class="button-secondary" id="back">‹ Back to list</button><p class="muted" id="hint">Pick a playmat to edit. Ctrl+S saves, Alt+↑/↓ moves between playmats.</p></section></div>';
echo '<div id="toast" role="status" hidden></div>';
echo '<script nonce="' . e(cspNonce()) . '">' . <<<'JS'
const $ = id => document.getElementById(id);
const list = $('list'), pane = $('pane');
const items = [...list.children];
const PAGE_SIZE = 30;
const dirty = new Set();
let current = null;
let page = 1;
let filteredItems = [];
const xLookupTimers = new WeakMap();
const xLookupVersions = new WeakMap();

// All editors live in the side panel; only the selected one is shown
items.forEach(item => {
  item.form = item.querySelector('form');
  pane.appendChild(item.form);
});

function select(item) {
  if (current) { current.form.hidden = true; current.classList.remove('on'); }
  current = item;
  $('hint').hidden = !!item;
  if (!item) return pane.classList.remove('show');
  item.classList.add('on');
  item.form.hidden = false;
  // Look up missing X details only for the playmat being edited
  const f = item.form.elements;
  if (f.credit_type.value === 'x' && (!f.x_name.value || !f.x_avatar_url.value)) scheduleXProfileLookup(item);
  pane.classList.add('show');
  pane.scrollTop = 0;
  item.scrollIntoView({ block: 'nearest' });
  history.replaceState(null, '', '#' + item.id);
}

function step(direction) {
  if (!filteredItems.length) return;
  const at = filteredItems.indexOf(current);
  const targetIndex = Math.max(0, Math.min(filteredItems.length - 1, at + direction));
  page = Math.floor(targetIndex / PAGE_SIZE) + 1;
  apply();
  select(filteredItems[targetIndex]);
}

function apply() {
  const q = $('q').value.trim().toLowerCase();
  const by = $('sort').value;
  filteredItems = [...items].filter(item => item.dataset.search.toLowerCase().includes(q)
    && (!$('status').value || item.dataset.status === $('status').value)
    && (!$('type').value || item.dataset.type === $('type').value));
  filteredItems.sort((a, b) => {
    if (by === 'name') return a.dataset.name.localeCompare(b.dataset.name, undefined, { numeric: true });
    if (by === 'missing' && a.dataset.status !== b.dataset.status) return a.dataset.status === 'missing' ? -1 : 1;
    return a.dataset.id - b.dataset.id;
  });

  const pageCount = Math.max(1, Math.ceil(filteredItems.length / PAGE_SIZE));
  page = Math.min(page, pageCount);
  const firstIndex = (page - 1) * PAGE_SIZE;
  const pageItems = filteredItems.slice(firstIndex, firstIndex + PAGE_SIZE);
  const pageSet = new Set(pageItems);
  items.forEach(item => { item.hidden = !pageSet.has(item); });
  pageItems.forEach(item => {
    list.appendChild(item);
  });
  const firstShown = filteredItems.length ? firstIndex + 1 : 0;
  const lastShown = Math.min(firstIndex + PAGE_SIZE, filteredItems.length);
  $('count').textContent = 'Showing ' + firstShown + '–' + lastShown + ' of ' + filteredItems.length + ' matching playmats';
  $('pageInfo').textContent = 'Page ' + page + ' of ' + pageCount;
  $('prevPage').disabled = page === 1;
  $('nextPage').disabled = page === pageCount;
}

const metadataFields = form => [form.elements.playmat_name, form.elements.playmat_date];
const creditFields = form => form.elements.credit_type.value === 'x'
  ? [form.elements.x_url, form.elements.x_name, form.elements.x_avatar_url]
  : [form.elements.discord_name, form.elements.avatar_url];
const allCreditFields = form => [form.elements.discord_name, form.elements.avatar_url, form.elements.x_url, form.elements.x_name, form.elements.x_avatar_url];
const requirementFields = form => [form.elements.requirement, form.elements.credit_type, ...creditFields(form)];
const editable = form => [...metadataFields(form), ...requirementFields(form)];
const fieldDefault = el => el.tagName === 'SELECT' ? el.dataset.defaultValue : el.defaultValue;

function setFieldDefault(el, value) {
  if (el.tagName === 'SELECT') {
    el.dataset.defaultValue = value;
    [...el.options].forEach(option => { option.defaultSelected = option.value === value; });
  } else {
    el.defaultValue = value;
  }
  el.value = value;
}

const creditSearchValue = form => form.elements.credit_type.value === 'x'
  ? form.elements.x_name.value + ' ' + form.elements.x_url.value
  : form.elements.discord_name.value;

function update(item) {
  const form = item.form;
  const changed = editable(form).some(el => el.value !== fieldDefault(el));
  item.querySelector('.dirty').hidden = !changed;
  changed ? dirty.add(item) : dirty.delete(item);
  $('saveAll').hidden = !dirty.size;
  $('saveAll').textContent = 'Save all changed playmats (' + dirty.size + ')';
  form.querySelectorAll('[data-credit-fields]').forEach(group => {
    const active = group.dataset.creditFields === form.elements.credit_type.value;
    group.hidden = !active;
    group.querySelectorAll('input').forEach(input => { input.disabled = !active; });
  });
  form.elements.x_url.required = form.elements.credit_type.value === 'x'
    && form.elements.requirement.value.trim() !== '';
  const avatar = form.querySelector('.avatar');
  const url = form.elements.credit_type.value === 'discord' ? form.elements.avatar_url.value : '';
  avatar.hidden = !url.startsWith('https://');
  if (!avatar.hidden) avatar.src = url;
}

function updateXProfilePreview(item) {
  const form = item.form;
  const name = form.elements.x_name.value;
  const avatarUrl = form.elements.x_avatar_url.value;
  const preview = form.querySelector('.x-profile-preview');
  const image = preview.querySelector('.x-profile-avatar');
  image.hidden = !avatarUrl;
  if (avatarUrl) image.src = avatarUrl;
  form.querySelector('.x-profile-name').textContent = name;
  preview.hidden = !name && !avatarUrl;
}

function scheduleXProfileLookup(item) {
  const form = item.form;
  const version = (xLookupVersions.get(item) || 0) + 1;
  xLookupVersions.set(item, version);
  clearTimeout(xLookupTimers.get(item));
  const url = form.elements.x_url.value.trim();
  const status = form.querySelector('.x-profile-status');

  if (form.elements.credit_type.value !== 'x' || !url) {
    form.dataset.xLookupPending = 'false';
    if (!url) {
      form.elements.x_name.value = '';
      form.elements.x_avatar_url.value = '';
      updateXProfilePreview(item);
      status.hidden = true;
      update(item);
    }
    return;
  }
  if (form.elements.x_name.value && form.elements.x_avatar_url.value) {
    form.dataset.xLookupPending = 'false';
    return;
  }

  form.dataset.xLookupPending = 'true';
  status.hidden = false;
  status.textContent = 'Waiting to look up X account…';
  xLookupTimers.set(item, setTimeout(() => lookupXProfile(item, url, version), 500));
}

async function lookupXProfile(item, url, version) {
  const form = item.form;
  const status = form.querySelector('.x-profile-status');
  status.hidden = false;
  status.textContent = 'Looking up X account…';

  try {
    const post = new URL(url);
    const statusMatch = post.protocol === 'https:'
      && ['x.com', 'www.x.com'].includes(post.hostname.toLowerCase())
      ? post.pathname.match(/^\/[A-Za-z0-9_]{1,15}\/status\/([0-9]{1,25})\/?$/i)
      : null;
    if (!statusMatch) throw new Error('Use a public X post link to detect its account name and avatar.');

    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    let response;
    try {
      response = await fetch('https://api.vxtwitter.com/Twitter/status/' + statusMatch[1], {
        signal: controller.signal
      });
    } finally {
      clearTimeout(timeout);
    }
    let data;
    try {
      data = await response.json();
    } catch (error) {
      throw new Error('X profile lookup returned an invalid response. Try again later.');
    }
    if (!response.ok) throw new Error(data.error || 'The X profile lookup service is unavailable for this post.');
    if (version !== xLookupVersions.get(item)
      || form.elements.credit_type.value !== 'x'
      || form.elements.x_url.value.trim() !== url) return;

    const name = String(data.user_name || '').trim() || (data.user_screen_name ? '@' + data.user_screen_name : '');
    const avatarUrl = getSafeXProfileAvatar(data.user_profile_image_url);
    if (!name || !avatarUrl) throw new Error('X profile lookup returned incomplete account details.');
    form.elements.x_name.value = name;
    form.elements.x_avatar_url.value = avatarUrl;
    form.dataset.xLookupPending = 'false';
    updateXProfilePreview(item);
    status.textContent = 'X account name and avatar detected. Save the playmat to publish them.';
    update(item);
  } catch (error) {
    if (version === xLookupVersions.get(item)
      && form.elements.credit_type.value === 'x'
      && form.elements.x_url.value.trim() === url) {
      form.dataset.xLookupPending = 'false';
      status.textContent = error.name === 'AbortError'
        ? 'X profile lookup timed out. Try again.'
        : error.message;
    }
  }
}

function getSafeXProfileAvatar(value) {
  try {
    const url = new URL(value);
    return url.protocol === 'https:' && ['pbs.twimg.com', 'abs.twimg.com'].includes(url.hostname.toLowerCase())
      ? url.href
      : '';
  } catch (error) {
    return '';
  }
}

let toastTimer;
function toast(text, bad) {
  $('toast').textContent = text;
  $('toast').className = bad ? 'bad' : '';
  $('toast').hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => $('toast').hidden = true, bad ? 6000 : 2500);
}

async function save(item, action) {
  const form = item.form;
  const fields = action === 'metadata' ? metadataFields(form) : requirementFields(form);
  const sent = fields.map(el => el.value);
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 15000);
  const notice = text => {
    toast(text);
    clearTimeout(toastTimer); // stays up until the save finishes
    $('toast').classList.add('busy');
  };
  notice('Saving ' + item.dataset.name + '… please wait');
  const slow = setTimeout(() => notice('Still saving… the server is slow. Please don’t close the page.'), 4000);
  try {
    form.elements.save_action.value = action;
    const response = await fetch('edit_playmats.php', {
      method: 'POST',
      headers: { 'X-Requested-With': 'fetch' },
      body: new URLSearchParams(new FormData(form)),
      signal: controller.signal
    });
    const result = await response.json().catch(() => null);
    if (!result?.ok) throw new Error(result?.message || 'The server sent an error (' + response.status + ').');
  } catch (error) {
    toast(item.dataset.name + ': ' + (error.name === 'AbortError'
      ? 'No reply after 15 seconds. Reload to check whether it saved.'
      : error.message), true);
    return false;
  } finally {
    clearTimeout(timeout);
    clearTimeout(slow);
  }
  fields.forEach((el, i) => setFieldDefault(el, sent[i]));
  if (action === 'metadata') {
    item.dataset.name = form.elements.playmat_name.value;
    item.dataset.search = item.dataset.name + ' #' + item.dataset.id + ' ' + creditSearchValue(form);
    item.querySelector('.row b').firstChild.nodeValue = item.dataset.name + ' ';
    form.querySelector('h2').firstChild.nodeValue = item.dataset.name + ' ';
  } else {
    const set = form.elements.requirement.value.trim() !== '';
    item.dataset.status = set ? 'set' : 'missing';
    item.dataset.search = item.dataset.name + ' #' + item.dataset.id + ' ' + (set ? creditSearchValue(form) : '');
    const tag = item.querySelector('.row .tag');
    tag.className = 'tag ' + (set ? 'ok' : 'no');
    tag.textContent = set ? 'Set' : 'Missing';
    if (set) {
      const inactiveFields = form.elements.credit_type.value === 'x'
        ? [form.elements.discord_name, form.elements.avatar_url]
        : [form.elements.x_url, form.elements.x_name, form.elements.x_avatar_url];
      inactiveFields.forEach(el => {
        el.value = '';
        setFieldDefault(el, '');
      });
    } else {
      [...requirementFields(form), ...allCreditFields(form)].forEach(el => {
        const value = el.name === 'credit_type' ? 'discord' : '';
        el.value = value;
        setFieldDefault(el, value);
      });
    }
  }
  apply();
  update(item);
  toast('Saved ' + item.dataset.name);
  return true;
}

// Ignores double clicks and shows that the save is running
async function saveChanges(item) {
  if (item.saving) return false;
  item.saving = true;
  const buttons = item.form.querySelectorAll('button[type="submit"]');
  const labels = [...buttons].map(b => b.textContent);
  buttons.forEach(b => { b.disabled = true; b.textContent = 'Saving…'; });
  try {
    return await runSave(item);
  } finally {
    item.saving = false;
    buttons.forEach((b, i) => { b.disabled = false; b.textContent = labels[i]; });
  }
}

async function runSave(item) {
  const form = item.form;
  if (form.elements.credit_type.value === 'x' && form.dataset.xLookupPending === 'true') {
    toast('Wait for X account detection before saving ' + item.dataset.name + '.');
    return false;
  }
  const metadataChanged = metadataFields(form).some(el => el.value !== el.defaultValue);
  const requirementChanged = requirementFields(form).some(el => el.value !== fieldDefault(el));
  if (!metadataChanged && !requirementChanged) {
    toast('No changes to save for ' + item.dataset.name);
    return true;
  }
  if (metadataChanged && !await save(item, 'metadata')) return false;
  if (requirementChanged && !await save(item, 'requirement')) return false;
  return true;
}

items.forEach(item => {
  const form = item.form;
  item.querySelector('.row').onclick = () => select(item);
  form.addEventListener('input', event => {
    if (event.target.name === 'x_url') {
      form.elements.x_name.value = '';
      form.elements.x_avatar_url.value = '';
      updateXProfilePreview(item);
      scheduleXProfileLookup(item);
    }
    update(item);
  });
  form.addEventListener('change', event => {
    if (event.target.name === 'credit_type' && form.elements.credit_type.value === 'x') {
      scheduleXProfileLookup(item);
    } else if (event.target.name === 'x_url') {
      scheduleXProfileLookup(item);
    }
    update(item);
  });
  form.addEventListener('reset', () => setTimeout(() => {
    clearTimeout(xLookupTimers.get(item));
    xLookupVersions.set(item, (xLookupVersions.get(item) || 0) + 1);
    form.dataset.xLookupPending = 'false';
    updateXProfilePreview(item);
    update(item);
  }));
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const next = event.submitter?.value === 'next';
    if (await saveChanges(item) && next && current === item) step(1);
  });
  // Say why nothing happens when a field is invalid
  form.addEventListener('invalid', event => {
    toast('Check this field: ' + (event.target.closest('label')?.firstChild.textContent || event.target.name), true);
  }, true);
  form.querySelectorAll('[data-step]').forEach(b => b.onclick = () => step(Number(b.dataset.step)));
});

// While an X account is being looked up: spinner, wait message, Save paused
items.forEach(item => {
  const form = item.form;
  const status = form.querySelector('.x-profile-status');
  const buttons = form.querySelectorAll('button[type="submit"]');
  let waiting = false, slowTimer;

  const refresh = () => {
    const now = form.dataset.xLookupPending === 'true' && form.elements.credit_type.value === 'x';
    if (now === waiting) return;
    waiting = now;
    clearTimeout(slowTimer);
    status.classList.toggle('busy', now);
    buttons.forEach(b => b.disabled = now);
    if (now) {
      status.hidden = false;
      status.textContent = 'Checking the X account… please wait a few seconds.';
      slowTimer = setTimeout(() => status.textContent = 'Still checking… X lookups can be slow.', 4000);
    }
  };
  new MutationObserver(refresh).observe(form, { attributes: true, attributeFilter: ['data-x-lookup-pending'] });
  form.addEventListener('change', refresh);
  refresh();
});

$('saveAll').onclick = async () => {
  $('saveAll').disabled = true;
  const queue = [...dirty];
  for (const [i, item] of queue.entries()) {
    $('saveAll').textContent = 'Saving ' + (i + 1) + ' of ' + queue.length + '…';
    if (!await saveChanges(item)) break;
  }
  $('saveAll').textContent = 'Save all changed playmats (' + dirty.size + ')';
  $('saveAll').disabled = false;
};
$('back').onclick = () => pane.classList.remove('show');
document.addEventListener('keydown', event => {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
    event.preventDefault();
    if (current) saveChanges(current);
  } else if (event.altKey && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
    event.preventDefault();
    step(event.key === 'ArrowDown' ? 1 : -1);
  }
});
const filterChanged = () => { page = 1; apply(); };
$('q').addEventListener('input', filterChanged);
['status', 'type', 'sort'].forEach(f => $(f).addEventListener('change', filterChanged));
$('prevPage').onclick = () => { if (page > 1) { page--; apply(); } };
$('nextPage').onclick = () => { page++; apply(); };
$('reset').onclick = () => { $('q').value = ''; $('status').value = ''; $('type').value = ''; $('sort').value = 'id'; page = 1; apply(); };
window.addEventListener('beforeunload', event => {
  if (dirty.size) { event.preventDefault(); event.returnValue = ''; }
});

apply();
const target = location.hash && $(location.hash.slice(1));
const targetIndex = target ? filteredItems.indexOf(target) : -1;
if (targetIndex >= 0) {
  page = Math.floor(targetIndex / PAGE_SIZE) + 1;
  apply();
  select(target);
}
JS
    . '</script>';

if (count($playmats) === 0 && $dbError === '') {
    echo '<p class="notice">No active playmats were found.</p>';
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
renderPageEnd();