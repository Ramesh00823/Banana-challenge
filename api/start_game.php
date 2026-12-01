<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// api/start_game.php
// Starts a new game. The SERVER keeps the score, streak and question count,
// so the browser cannot invent a score.

require_once __DIR__ . "/../includes/api.php";

require_login();
require_post_with_csrf();

$_SESSION["game"] = [
    "game_id"     => bin2hex(random_bytes(16)),
    "score"       => 0,
    "streak"      => 0,
    "best_streak" => 0,
    "answered"    => 0,
    "started_at"  => time(),
    "saved"       => false
];

$_SESSION["puzzles"] = [];

json_response(200, [
    "success" => true,
    "game_id" => $_SESSION["game"]["game_id"]
]);
