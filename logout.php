<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// logout.php - fully ends the session, then returns to the login page.

require_once __DIR__ . "/includes/session.php";
start_secure_session();
destroy_session();

header("Location: login.php");
exit;
