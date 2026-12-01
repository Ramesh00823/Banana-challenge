<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// api/check_answer.php
// The SERVER checks the answer and calculates the points and the time bonus.
// Each puzzle can be answered only once (it is removed from the session).

require_once __DIR__ . "/../includes/api.php";

require_login();
$input = require_post_with_csrf();

$game = $_SESSION["game"] ?? null;

if (!is_array($game) || !empty($game["saved"])) {
    json_response(409, ["success" => false, "message" => "No active game. Please start a new game."]);
}

if ($game["answered"] >= TOTAL_QUESTIONS) {
    json_response(409, ["success" => false, "message" => "This game has no more questions."]);
}

$puzzleId = $input["puzzle_id"] ?? "";

if (!is_string($puzzleId) || !isset($_SESSION["puzzles"][$puzzleId])) {
    json_response(400, ["success" => false, "message" => "Unknown or already answered puzzle."]);
}

$timedOut = ($input["timed_out"] ?? false) === true;
$answer   = null;

if (!$timedOut) {
    $answer = filter_var($input["answer"] ?? null, FILTER_VALIDATE_INT);

    if ($answer === false) {
        json_response(400, ["success" => false, "message" => "Answer must be a whole number."]);
    }
}

// Valid request: use the puzzle once, then remove it (no retries, no replay)
$puzzle = $_SESSION["puzzles"][$puzzleId];
unset($_SESSION["puzzles"][$puzzleId]);

$solution = (int) $puzzle["solution"];
$elapsed  = max(0, time() - (int) $puzzle["issued_at"]);
$tooLate  = $elapsed > (TIME_LIMIT_SECONDS + LATE_GRACE_SECONDS);

$correct = !$timedOut && !$tooLate && $answer === $solution;
$points  = 0;

if ($correct) {

    $game["streak"]++;

    if ($game["streak"] > $game["best_streak"]) {
        $game["best_streak"] = $game["streak"];
    }

    $points = 10;                                         // base points

    if ($game["streak"] >= 3) {
        $points += 5;                                     // streak bonus
    }

    $points += max(0, TIME_LIMIT_SECONDS - $elapsed);     // time bonus (server time)

    $game["score"] += $points;

} else {

    $game["streak"] = 0;
}

$game["answered"]++;
$_SESSION["game"] = $game;

json_response(200, [
    "success"        => true,
    "correct"        => $correct,
    "timed_out"      => ($timedOut || $tooLate),
    "correct_answer" => $solution,
    "points"         => $points,
    "score"          => $game["score"],
    "streak"         => $game["streak"],
    "best_streak"    => $game["best_streak"],
    "answered"       => $game["answered"]
]);
