<?php
// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
require_once "includes/auth.php";
require_once "includes/csrf.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

    <title>Banana Challenge Game</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- Navigation -->
    <nav class="navbar">

        <div class="nav-brand">
            🍌 Banana Challenge
        </div>

        <div class="nav-links">

            <span>
                Welcome,
                <?php echo htmlspecialchars($_SESSION["username"]); ?>
            </span>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="logout.php">
                Logout
            </a>

        </div>

    </nav>


    <!-- Main Game Container -->
    <main class="game-container">

        <!-- Game Header -->
        <div class="game-header">

            <div>

                <h1>
                    🍌 Banana Challenge
                </h1>

                <p>
                    Solve all six equations and find the missing banana value.
                </p>

            </div>


            <!-- Game Statistics -->
            <div class="game-stats">

                <div class="stat-box">

                    <span>
                        Question
                    </span>

                    <strong>
                        <span id="questionNumber">1</span>/10
                    </strong>

                </div>


                <div class="stat-box">

                    <span>
                        Score
                    </span>

                    <strong id="score">
                        0
                    </strong>

                </div>


                <div class="stat-box">

                    <span>
                        Streak
                    </span>

                    <strong id="streak">
                        0
                    </strong>

                </div>


                <div class="stat-box">

                    <span>
                        Time
                    </span>

                    <strong>
                        <span id="timer">60</span>s
                    </strong>

                </div>

            </div>

        </div>


        <!-- Loading Section -->
        <div id="loading" class="loading">

            <div class="spinner"></div>

            <p>
                Loading banana puzzle...
            </p>

        </div>


        <!-- Game Area -->
        <section
            id="gameArea"
            class="game-area"
            style="display: none;"
        >

            <div class="question-card">

                <h2>
                    🍌 Solve This Puzzle
                </h2>


                <p>
                    Look carefully at all six equations and calculate the missing banana value.
                </p>


                <!-- Banana Question Image -->
                <div class="question-image-container">

                    <img
                        id="questionImage"
                        src=""
                        alt="Banana puzzle"
                        class="question-image"
                    >

                </div>


                <!-- Answer Section -->
                <div class="answer-section">

                    <label for="answer">
                        What is the banana value?
                    </label>


                    <input
                        type="number"
                        id="answer"
                        placeholder="Enter your answer"
                        autocomplete="off"
                    >


                    <button
                        type="button"
                        id="submitAnswer"
                        class="btn btn-primary"
                    >
                        Submit Answer
                    </button>

                </div>


                <!-- Feedback -->
                <div
                    id="feedback"
                    class="feedback"
                    style="display: none;"
                ></div>


                <!-- Next Question Button -->
                <button
                    type="button"
                    id="nextQuestion"
                    class="btn btn-success"
                    style="display: none;"
                >
                    Next Question →
                </button>           

                <!--Back to Dashboard-->
                <button type="button" 
                id="backToDashboard" 
                class="back-button">
                    ← Back to Dashboard
                </button>

            </div>

        </section>


        <!-- Game Over Section -->
        <section
            id="gameOver"
            class="game-over"
            style="display: none;"
        >

            <div class="game-over-card">

                <h2>
                    🎉 Game Complete!
                </h2>


                <p>
                    You have completed all 10 questions.
                </p>


                <!-- Final Score -->
                <div class="final-score">

                    <div>

                        <span>
                            Final Score
                        </span>

                        <strong id="finalScore">
                            0
                        </strong>

                    </div>


                    <div>

                        <span>
                            Best Streak
                        </span>

                        <strong id="finalStreak">
                            0
                        </strong>

                    </div>

                </div>


                <!-- Save Score Message -->
                <div id="saveMessage"></div>


                <!-- Game Over Buttons -->
                <div class="game-over-buttons">

                    <button
                        type="button"
                        id="restartGame"
                        class="btn btn-primary"
                    >
                        🔄 Play Again
                    </button>


                    <a
                        href="dashboard.php"
                        class="btn btn-secondary"
                    >
                        📊 Dashboard
                    </a>

                </div>

            </div>

        </section>


        <!-- Error Message -->
        <div
            id="errorMessage"
            class="error-message"
            style="display: none;"
        ></div>

    </main>


    <!-- Game JavaScript -->
    <script src="js/game.js?v=<?= (int) @filemtime(__DIR__ . '/js/game.js') ?>"></script>

</body>

</html>