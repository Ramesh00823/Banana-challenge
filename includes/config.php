<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// includes/config.php - game rules in ONE place, used by the PHP API files.

const TOTAL_QUESTIONS    = 10;  // questions per game
const TIME_LIMIT_SECONDS = 60;  // seconds per question
const LATE_GRACE_SECONDS = 5;   // extra seconds allowed for network/image delay
