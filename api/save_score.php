<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// api/save_score.php
// Saves the finished game. The browser sends ONLY the game_id.
// The score, streak and question count come from the server-side game state.

require_once __DIR__ . "/../includes/api.php";

function close_and_respond($handle, int $status, array $payload): void
{
    flock($handle, LOCK_UN);
    fclose($handle);
    json_response($status, $payload);
}

require_login();
$input = require_post_with_csrf();

$game   = $_SESSION["game"] ?? null;
$gameId = $input["game_id"] ?? "";

if (
    !is_array($game) ||
    !is_string($gameId) || $gameId === "" ||
    !hash_equals($game["game_id"], $gameId)
) {
    json_response(400, ["success" => false, "message" => "No matching game to save."]);
}

if (!empty($game["saved"])) {
    json_response(200, [
        "success"       => true,
        "message"       => "This game was already saved.",
        "already_saved" => true,
        "score"         => $game["score"],
        "best_streak"   => $game["best_streak"]
    ]);
}

if ($game["answered"] < 1) {
    json_response(400, ["success" => false, "message" => "Answer at least one question before saving."]);
}

$file = __DIR__ . "/../data/database.json";

if (!is_file($file) || !is_writable($file)) {
    json_response(500, ["success" => false, "message" => "Database file is missing or not writable."]);
}

// Lock the file while we read and write it
$handle = fopen($file, "c+");

if (!$handle) {
    json_response(500, ["success" => false, "message" => "Could not open the database file."]);
}

if (!flock($handle, LOCK_EX)) {
    fclose($handle);
    json_response(500, ["success" => false, "message" => "Could not lock the database file."]);
}

$data = json_decode(stream_get_contents($handle), true);

if (!is_array($data) || !isset($data["users"]) || !isset($data["scores"]) || !is_array($data["scores"])) {
    close_and_respond($handle, 500, ["success" => false, "message" => "The database JSON structure is invalid."]);
}

// Never save the same game twice
foreach ($data["scores"] as $existing) {
    if (
        isset($existing["username"], $existing["game_id"]) &&
        $existing["username"] === $_SESSION["username"] &&
        $existing["game_id"] === $gameId
    ) {
        close_and_respond($handle, 200, [
            "success"       => true,
            "message"       => "This game was already saved.",
            "already_saved" => true,
            "score"         => $game["score"],
            "best_streak"   => $game["best_streak"]
        ]);
    }
}

$data["scores"][] = [
    "game_id"          => $gameId,
    "username"         => $_SESSION["username"],
    "score"            => $game["score"],
    "best_streak"      => $game["best_streak"],
    "questions"        => $game["answered"],
    "duration_seconds" => max(0, time() - (int) $game["started_at"]),
    "played_at"        => date("Y-m-d H:i:s")
];

$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

if ($json === false) {
    close_and_respond($handle, 500, ["success" => false, "message" => "Could not encode game results."]);
}

rewind($handle);

if (!ftruncate($handle, 0) || fwrite($handle, $json) !== strlen($json)) {
    close_and_respond($handle, 500, ["success" => false, "message" => "Could not save the game result."]);
}

fflush($handle);

$_SESSION["game"]["saved"] = true;

close_and_respond($handle, 200, [
    "success"     => true,
    "message"     => "Score saved successfully.",
    "score"       => $game["score"],
    "best_streak" => $game["best_streak"]
]);
