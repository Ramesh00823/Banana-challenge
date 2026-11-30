<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
require_once __DIR__ . "/includes/session.php";
require_once __DIR__ . "/includes/csrf.php";
start_secure_session();

$file = __DIR__ . "/data/database.json";

if (!file_exists($file)) {
    file_put_contents($file, json_encode([
        "users"  => [],
        "scores" => []
    ], JSON_PRETTY_PRINT));
}

$data = json_decode(file_get_contents($file), true);

if (!is_array($data) || !isset($data["users"]) || !is_array($data["users"])) {
    $data = ["users" => [], "scores" => []];
}

$message = "";

if (isset($_GET["timeout"])) {
    $message = "Your session expired. Please log in again.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!csrf_valid($_POST["csrf_token"] ?? null)) {

        $message = "Invalid request. Please reload the page and try again.";

    } else {

        $authenticated = false;

        foreach ($data["users"] as $user) {

            if (
                isset($user["username"], $user["password"]) &&
                $user["username"] === $username &&
                password_verify($password, $user["password"])
            ) {
                $authenticated = true;
                break;
            }
        }

        if ($authenticated) {

            // New session ID after login prevents session fixation attacks
            session_regenerate_id(true);

            $_SESSION["username"]      = $username;
            $_SESSION["login_time"]    = time();
            $_SESSION["last_activity"] = time();

            header("Location: dashboard.php");
            exit;
        }

        // Same message for wrong user or wrong password (does not reveal which one)
        $message = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Login - Banana Challenge</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="auth-box">

    <h1>🍌 Banana Challenge</h1>

    <h2>Login</h2>

    <?php if (isset($_GET["registered"])): ?>

        <div class="success">
            Registration successful. Please login.
        </div>

    <?php endif; ?>

    <?php if ($message): ?>

        <div class="error">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <input
            type="text"
            name="username"
            placeholder="Username"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
        >

        <button type="submit">
            Login
        </button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register</a>
    </p>

</div>

</body>
</html>