<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
require_once __DIR__ . "/includes/session.php";
start_secure_session();

if (isset($_SESSION["username"])) {
    header("Location: dashboard.php");
    exit;
}

header("Location: login.php");
exit;
