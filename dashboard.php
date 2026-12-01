<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
require_once "includes/auth.php";

$username = $_SESSION["username"];
$dataFile = __DIR__ . "/data/database.json";

$data = [
    "users" => [],
    "scores" => []
];

if (file_exists($dataFile)) {
    $json = file_get_contents($dataFile);
    $decoded = json_decode($json, true);

    if (is_array($decoded)) {
        $data = array_merge($data, $decoded);
    }
}

// Get only this user's completed games
$userScores = array_values(array_filter(
    $data["scores"],
    function ($game) use ($username) {
        return isset($game["username"]) &&
               $game["username"] === $username;
    }
));

// Sort newest games first
usort($userScores, function ($a, $b) {
    return strcmp(
        $b["played_at"] ?? "",
        $a["played_at"] ?? ""
    );
});

$gamesPlayed = count($userScores);
$bestScore = 0;
$latestScore = 0;
$totalScore = 0;

if ($gamesPlayed > 0) {
    $latestScore = (int) ($userScores[0]["score"] ?? 0);

    foreach ($userScores as $game) {
        $gameScore = (int) ($game["score"] ?? 0);
        $totalScore += $gameScore;

        if ($gameScore > $bestScore) {
            $bestScore = $gameScore;
        }
    }
}

$averageScore = $gamesPlayed > 0
    ? round($totalScore / $gamesPlayed)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Banana Challenge Dashboard</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .dashboard-container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 20px;
        }

        .dashboard-heading {
            margin-bottom: 25px;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 35px;
        }

        .dashboard-stat {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .dashboard-stat span {
            display: block;
            color: #666;
            margin-bottom: 10px;
        }

        .dashboard-stat strong {
            font-size: 28px;
            color: #0056b3;
        }

        .history-section {
            background: white;
            padding: 22px;
            border-radius: 12px;
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }

        .history-table th,
        .history-table td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .history-table th {
            background: #f4f6f8;
        }

        .empty-history {
            padding: 20px 0;
            color: #666;
        }

        .dashboard-actions {
            margin: 20px 0 30px;
        }

        @media (max-width: 600px) {
            .dashboard-container {
                padding: 12px;
            }

            .dashboard-stat strong {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="nav-brand">🍌 Banana Challenge</div>

    <div class="nav-links">
        <span>
            Welcome,
            <?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>
        </span>

        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<main class="dashboard-container">

    <div class="dashboard-heading">
        <h1>📊 My Dashboard</h1>
        <p>Track your Banana Challenge performance and game history.</p>
    </div>

    <div class="dashboard-actions">
        <a href="game.php" class="btn btn-primary">
            🍌 Start New Game
        </a>
    </div>

    <section class="dashboard-stats">

        <div class="dashboard-stat">
            <span>Games Played</span>
            <strong><?= $gamesPlayed ?></strong>
        </div>

        <div class="dashboard-stat">
            <span>Best Score</span>
            <strong><?= $bestScore ?></strong>
        </div>

        <div class="dashboard-stat">
            <span>Latest Score</span>
            <strong><?= $latestScore ?></strong>
        </div>

        <div class="dashboard-stat">
            <span>Average Score</span>
            <strong><?= $averageScore ?></strong>
        </div>

    </section>

    <section class="history-section">

        <h2>📝 Game History</h2>

        <?php if ($gamesPlayed === 0): ?>

            <p class="empty-history">
                You haven't completed a game yet.
                Start playing to see your results here.
            </p>

        <?php else: ?>

            <table class="history-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Score</th>
                        <th>Best Streak</th>
                        <th>Questions</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($userScores as $index => $game): ?>

                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong>
                                    <?= (int) ($game["score"] ?? 0) ?>
                                </strong>
                            </td>

                            <td>
                                <?= (int) ($game["best_streak"] ?? 0) ?>
                            </td>

                            <td>
                                <?= (int) ($game["questions"] ?? 0) ?>
                            </td>

                            <td>
                                <?php
                                $playedAt = $game["played_at"] ?? "";

                                if ($playedAt !== "") {
                                    $timestamp = strtotime($playedAt);

                                    echo $timestamp !== false
                                        ? date("Y-m-d H:i", $timestamp)
                                        : "Unknown";
                                } else {
                                    echo "Unknown";
                                }
                                ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </section>

</main>

</body>
</html>