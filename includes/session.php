<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// includes/session.php
// Shared session helpers so every page starts and ends sessions in the same safe way.

const SESSION_TIMEOUT_SECONDS = 1800; // 30 minutes of inactivity

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

    // HttpOnly: JavaScript cannot read the session cookie (reduces XSS risk)
    // SameSite: browser does not send the cookie on cross-site requests (reduces CSRF risk)
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "secure"   => $isHttps,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

function destroy_session(): void
{
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }

    session_destroy();
}
