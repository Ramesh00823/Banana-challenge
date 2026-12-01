<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// External service: Banana API - Conrad, M. (n.d.) https://marcconrad.com/uob/banana/doc.php
// api/banana.php
// Our PHP "middleman" between the browser and the external Banana API.
// The browser only receives the puzzle image and a puzzle_id.
// The SOLUTION stays on the server (in the session), so players cannot read it.

require_once __DIR__ . "/../includes/api.php";

require_login();

$apiUrl = "https://marcconrad.com/uob/banana/api.php?out=json";

if (!function_exists("curl_init")) {
    json_response(500, [
        "success" => false,
        "message" => "PHP cURL is not enabled. Enable the curl extension in php.ini."
    ]);
}

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL            => $apiUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 12,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_USERAGENT      => "BananaChallenge/1.0",
    CURLOPT_HTTPHEADER     => ["Accept: application/json"]
]);

$response     = curl_exec($ch);
$httpCode     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errorMessage = curl_error($ch);

curl_close($ch);

// Connection problem (details go to the server log, not to the browser)
if ($response === false) {
    error_log("Banana API connection error: " . $errorMessage);
    json_response(503, ["success" => false, "message" => "Unable to connect to the Banana API."]);
}

// HTTP error from the Banana API
if ($httpCode < 200 || $httpCode >= 300) {
    json_response(503, ["success" => false, "message" => "The Banana API returned an HTTP error ($httpCode)."]);
}

// Validate the JSON format before we trust it
$data = json_decode($response, true);

if (
    !is_array($data) ||
    !isset($data["question"]) || !is_string($data["question"]) ||
    !isset($data["solution"]) || !is_numeric($data["solution"])
) {
    json_response(502, ["success" => false, "message" => "The API response does not contain a valid puzzle."]);
}

// Keep the solution on the server, linked to a random puzzle_id
if (!isset($_SESSION["puzzles"]) || !is_array($_SESSION["puzzles"])) {
    $_SESSION["puzzles"] = [];
}

$puzzleId = bin2hex(random_bytes(8));

$_SESSION["puzzles"][$puzzleId] = [
    "solution"  => (int) $data["solution"],
    "issued_at" => time()
];

// Do not let the session grow forever
while (count($_SESSION["puzzles"]) > 20) {
    array_shift($_SESSION["puzzles"]);
}

json_response(200, [
    "success" => true,
    "data"    => [
        "puzzle_id" => $puzzleId,
        "question"  => $data["question"]
    ]
]);
