<?php
// check.php - SETUP CHECK (open this first: http://localhost:8000/check.php)
// Shows whether PHP, cURL, the files and the data folder are ready.
// It only works from your own computer. Delete this file before final submission if you like.

if (!in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)) {
    http_response_code(403);
    exit("This page is only available on localhost.");
}

function has_text(string $file, string $text): bool
{
    $path = __DIR__ . "/" . $file;
    return is_file($path) && strpos(file_get_contents($path), $text) !== false;
}

$dbFile = __DIR__ . "/data/database.json";

$checks = [];

$checks["PHP version is 7.4 or newer (you have " . PHP_VERSION . ")"] = version_compare(PHP_VERSION, "7.4.0", ">=");
$checks["cURL extension is enabled (php.ini: extension=curl)"] = function_exists("curl_init");
$checks["data/database.json exists and is writable"] = is_file($dbFile) && is_writable($dbFile);

foreach ([
    "login.php", "register.php", "logout.php", "dashboard.php", "game.php",
    "includes/session.php", "includes/auth.php", "includes/csrf.php",
    "includes/config.php", "includes/api.php",
    "api/start_game.php", "api/banana.php", "api/check_answer.php", "api/save_score.php",
    "js/game.js", "css/style.css"
] as $file) {
    $checks["File exists: $file"] = is_file(__DIR__ . "/" . $file);
}

$checks["api/banana.php is the NEW version (keeps the solution on the server)"] = has_text("api/banana.php", "puzzle_id");
$checks["js/game.js is the NEW version (uses start_game.php)"] = has_text("js/game.js", "api/start_game.php");
$checks["js/game.js is NOT the old version (no solution read in the browser)"] = !has_text("js/game.js", "result.data.solution");

// Can PHP reach the Banana API?
$bananaOk = false;
$bananaInfo = "cURL is not available";

if (function_exists("curl_init")) {
    $ch = curl_init("https://marcconrad.com/uob/banana/api.php?out=json");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    $json = is_string($body) ? json_decode($body, true) : null;
    $bananaOk = is_array($json) && isset($json["question"], $json["solution"]);
    $bananaInfo = $bananaOk ? "reachable (HTTP $code)" : "failed: HTTP $code " . $err;
}

$checks["PHP can reach the Banana API ($bananaInfo)"] = $bananaOk;

$allOk = !in_array(false, $checks, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Banana Challenge - Setup check</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 760px; margin: 30px auto; padding: 0 15px; }
        li { margin: 6px 0; }
        .ok { color: #1a7f37; }
        .bad { color: #c62828; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Setup check</h1>

    <ul>
        <?php foreach ($checks as $label => $ok): ?>
            <li class="<?= $ok ? "ok" : "bad" ?>">
                <?= $ok ? "✔" : "✘" ?> <?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($allOk): ?>
        <p class="ok"><strong>Everything is ready.</strong> <a href="login.php">Go to the game</a></p>
    <?php else: ?>
        <p class="bad">Fix the red items, then reload this page. A red "NEW version" item means an old file is still in this folder: copy the files from the final zip again.</p>
    <?php endif; ?>
</body>
</html>
