<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// includes/api.php - shared helpers for every file in /api (JSON in, JSON out).

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/csrf.php";

start_secure_session();

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

function json_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

// The user must be logged in and the session must not have timed out.
function require_login(): void
{
    if (empty($_SESSION["username"])) {
        json_response(401, ["success" => false, "message" => "You must be logged in."]);
    }

    if (
        isset($_SESSION["last_activity"]) &&
        (time() - $_SESSION["last_activity"]) > SESSION_TIMEOUT_SECONDS
    ) {
        destroy_session();
        json_response(401, ["success" => false, "message" => "Your session expired. Please log in again."]);
    }

    $_SESSION["last_activity"] = time();
}

// POST requests must carry the CSRF token in the X-CSRF-Token header.
// Returns the decoded JSON body.
function require_post_with_csrf(): array
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        json_response(405, ["success" => false, "message" => "POST request required."]);
    }

    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

    if (!csrf_valid($token)) {
        json_response(403, ["success" => false, "message" => "Invalid or missing security token. Please reload the page."]);
    }

    $input = json_decode(file_get_contents("php://input"), true);

    return is_array($input) ? $input : [];
}
