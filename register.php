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

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // ---- CSRF check and input validation ----
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $message = "Invalid request. Please reload the page and try again.";
    } elseif ($username === "" || $password === "") {
        $message = "Please fill in all fields.";
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        $message = "Username must be 3-20 characters: letters, numbers or underscore only.";
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        // bcrypt only uses the first 72 bytes, so longer passwords are not allowed
        $message = "Password must be 8-72 characters.";
    } else {

        // Lock the file so two registrations cannot overwrite each other
        $handle = fopen($file, "c+");

        if (!$handle || !flock($handle, LOCK_EX)) {
            $message = "Could not access the user database. Please try again.";
        } else {

            $data = json_decode(stream_get_contents($handle), true);

            if (!is_array($data)) {
                $data = [];
            }
            if (!isset($data["users"]) || !is_array($data["users"])) {
                $data["users"] = [];
            }
            if (!isset($data["scores"]) || !is_array($data["scores"])) {
                $data["scores"] = [];
            }

            $exists = false;

            foreach ($data["users"] as $user) {
                if (strcasecmp($user["username"] ?? "", $username) === 0) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {

                $message = "Username already exists.";

            } else {

                $data["users"][] = [
                    "username"   => $username,
                    "password"   => password_hash($password, PASSWORD_DEFAULT),
                    "created_at" => date("Y-m-d H:i:s")
                ];

                rewind($handle);
                ftruncate($handle, 0);
                fwrite($handle, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                fflush($handle);
                flock($handle, LOCK_UN);
                fclose($handle);

                header("Location: login.php?registered=1");
                exit;
            }

            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - Banana Challenge</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="auth-box">

    <h1>🍌 Banana Challenge</h1>

    <h2>Create Account</h2>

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
            Register
        </button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login</a>
    </p>

</div>

</body>
</html>