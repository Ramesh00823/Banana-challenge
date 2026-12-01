<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// includes/auth.php
// Include this at the top of every protected page.

require_once __DIR__ . "/session.php";
start_secure_session();

// 1. Must be logged in
if (empty($_SESSION["username"])) {
    header("Location: login.php");
    exit;
}

// 2. Inactivity timeout
if (
    isset($_SESSION["last_activity"]) &&
    (time() - $_SESSION["last_activity"]) > SESSION_TIMEOUT_SECONDS
) {
    destroy_session();
    header("Location: login.php?timeout=1");
    exit;
}

$_SESSION["last_activity"] = time();
