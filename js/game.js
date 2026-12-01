// ----------------------------------------------------------------------
// Authorship note (CIS046-3): parts of this file were written or corrected
// with help from an AI assistant (Claude, Anthropic, November 2026).
// I reviewed, tested and can explain the code. [Edit: say what YOU wrote.]
// ----------------------------------------------------------------------
// External service: Banana API - Conrad, M. (n.d.) https://marcconrad.com/uob/banana/doc.php

// ==========================================
// BANANA CHALLENGE GAME  (js/game.js)
// Browser side: user interface, events, timer display.
// The SERVER (PHP) holds the solution, checks answers and keeps the score.
// ==========================================

const TOTAL_QUESTIONS = 10;   // display only - PHP enforces the real limit
const TIME_LIMIT = 60;        // display only - PHP calculates the real time bonus

// ---------- Game state (copies of what the server told us) ----------
let currentQuestion = 1;
let questionsAnswered = 0;
let score = 0;
let streak = 0;
let bestStreak = 0;

let gameId = "";
let currentPuzzleId = null;

let timeLeft = TIME_LIMIT;
let timerInterval = null;

let questionAnswered = false;
let loadingQuestion = false;
let submitting = false;       // true while waiting for the server (stops double clicks)

let scoreSaved = false;
let savingScore = false;
let gameToken = 0;            // changes on every restart so old requests are ignored

// Security token for POST requests (PHP puts it in game.php)
const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfMeta ? csrfMeta.content : "";


// ---------- HTML elements ----------
const questionNumber = document.getElementById("questionNumber");
const scoreElement = document.getElementById("score");
const streakElement = document.getElementById("streak");
const timerElement = document.getElementById("timer");

const loading = document.getElementById("loading");
const gameArea = document.getElementById("gameArea");
const gameOver = document.getElementById("gameOver");

const questionImage = document.getElementById("questionImage");
const answerInput = document.getElementById("answer");

const submitButton = document.getElementById("submitAnswer");
const nextButton = document.getElementById("nextQuestion");
const restartButton = document.getElementById("restartGame");
const backButton = document.getElementById("backToDashboard");

const feedback = document.getElementById("feedback");
const finalScore = document.getElementById("finalScore");
const finalStreak = document.getElementById("finalStreak");
const saveMessage = document.getElementById("saveMessage");
const errorMessage = document.getElementById("errorMessage");


// ==========================================
// EVENT LISTENERS (events are connected to handlers here)
// ==========================================

document.addEventListener("DOMContentLoaded", function () {
    startGame();
});

submitButton.addEventListener("click", submitAnswer);

nextButton.addEventListener("click", nextQuestion);

restartButton.addEventListener("click", function () {
    startGame();
});

answerInput.addEventListener("keydown", function (event) {
    if (event.key === "Enter") {
        event.preventDefault();
        submitAnswer();
    }
});

if (backButton) {
    backButton.addEventListener("click", async function () {

        // Nothing to save, or already saved
        if (scoreSaved || questionsAnswered === 0) {
            window.location.href = "dashboard.php";
            return;
        }

        backButton.disabled = true;
        backButton.textContent = "Saving game...";

        try {
            await saveScore();
            window.location.href = "dashboard.php";
        } catch (error) {
            backButton.disabled = false;
            backButton.textContent = "← Back to Dashboard";
            alert("Could not save your game: " + error.message);
        }
    });
}


// ==========================================
// TALKING TO THE PHP API (fetch + JSON)
// ==========================================

async function readJson(response) {

    let result = null;

    try {
        result = await response.json();
    } catch (error) {
        result = null;
    }

    // PHP sends a useful "message" even on errors, so we show it
    if (!response.ok || !result || result.success !== true) {
        throw new Error(result?.message || "Server returned error " + response.status);
    }

    return result;
}

async function getJson(url) {

    const response = await fetch(url, { method: "GET", cache: "no-store" });

    return readJson(response);
}

async function postJson(url, body) {

    const response = await fetch(url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken
        },
        body: JSON.stringify(body)
    });

    return readJson(response);
}


// ==========================================
// START / RESTART GAME
// ==========================================

async function startGame() {

    clearInterval(timerInterval);

    gameToken++;
    const token = gameToken;

    currentQuestion = 1;
    questionsAnswered = 0;
    score = 0;
    streak = 0;
    bestStreak = 0;

    gameId = "";
    currentPuzzleId = null;

    questionAnswered = false;
    loadingQuestion = false;
    submitting = false;

    scoreSaved = false;
    savingScore = false;

    saveMessage.textContent = "";

    updateScore();

    gameOver.style.display = "none";
    errorMessage.style.display = "none";
    gameArea.style.display = "none";
    nextButton.style.display = "none";
    loading.style.display = "block";

    try {

        // The server creates a new game (score 0) and gives us a game_id
        const result = await postJson("api/start_game.php", {});

        if (token !== gameToken) {
            return;
        }

        gameId = result.game_id;

    } catch (error) {

        console.error("Start game error:", error);

        loading.style.display = "none";
        showError("Unable to start the game: " + error.message, startGame);
        return;
    }

    loadQuestion();
}


// ==========================================
// LOAD QUESTION (async: waits for PHP, which waits for the Banana API)
// ==========================================

async function loadQuestion() {

    if (loadingQuestion) {
        return;
    }

    loadingQuestion = true;

    const token = gameToken;

    clearInterval(timerInterval);

    // Reset the screen for the new question
    questionAnswered = false;

    answerInput.value = "";
    answerInput.disabled = false;
    submitButton.disabled = false;

    nextButton.style.display = "none";
    nextButton.textContent =
        currentQuestion >= TOTAL_QUESTIONS ? "Finish Game 🏁" : "Next Question →";

    feedback.style.display = "none";
    errorMessage.style.display = "none";
    timerElement.classList.remove("timer-warning");

    questionNumber.textContent = currentQuestion;

    loading.style.display = "block";
    gameArea.style.display = "none";

    try {

        const result = await getJson("api/banana.php?request=" + Date.now());

        // The player restarted while we were waiting
        if (token !== gameToken) {
            return;
        }

        if (!result.data || !result.data.question || !result.data.puzzle_id) {
            throw new Error("Invalid question data received.");
        }

        currentPuzzleId = result.data.puzzle_id;

        questionImage.src = result.data.question;
        await waitForImage(questionImage);

        if (token !== gameToken) {
            return;
        }

        loading.style.display = "none";
        gameArea.style.display = "block";
        loadingQuestion = false;

        startTimer();
        answerInput.focus();

    } catch (error) {

        console.error("Question loading error:", error);

        loadingQuestion = false;
        loading.style.display = "none";
        gameArea.style.display = "none";

        showError("Unable to load the Banana question: " + error.message, loadQuestion);
    }
}

function waitForImage(image) {

    return new Promise(function (resolve) {

        if (image.complete && image.naturalWidth > 0) {
            resolve();
            return;
        }

        image.onload = resolve;
        image.onerror = resolve;   // an error event: continue so the game is not stuck
    });
}


// ==========================================
// TIMER (setInterval / clearInterval)
// This timer only shows the countdown. PHP measures the real time.
// ==========================================

function startTimer() {

    clearInterval(timerInterval);

    timeLeft = TIME_LIMIT;
    timerElement.textContent = timeLeft;
    timerElement.classList.remove("timer-warning");

    timerInterval = setInterval(function () {

        timeLeft--;
        timerElement.textContent = timeLeft;

        if (timeLeft <= 10) {
            timerElement.classList.add("timer-warning");
        }

        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            timeOut();
        }

    }, 1000);
}


// ==========================================
// ANSWER HANDLING
// ==========================================

// Shows what the server decided and locks the question.
function showResult(result) {

    score = result.score;
    streak = result.streak;
    bestStreak = result.best_streak;
    questionsAnswered = result.answered;

    questionAnswered = true;
    clearInterval(timerInterval);

    answerInput.disabled = true;
    submitButton.disabled = true;

    const correctAnswer = Number(result.correct_answer);

    if (result.timed_out) {

        feedback.className = "feedback wrong";
        feedback.innerHTML =
            "⏰ <strong>Time's up!</strong><br>" +
            "Correct Answer: <strong>" + correctAnswer + "</strong>";

    } else if (result.correct) {

        feedback.className = "feedback correct";
        feedback.innerHTML =
            "✅ <strong>Correct!</strong><br>" +
            "You earned <strong>+" + Number(result.points) + " points</strong>";

    } else {

        feedback.className = "feedback wrong";
        feedback.innerHTML =
            "❌ <strong>Wrong answer!</strong><br>" +
            "Correct Answer: <strong>" + correctAnswer + "</strong>";
    }

    feedback.style.display = "block";
    nextButton.style.display = "inline-block";
    nextButton.disabled = false;

    updateScore();
}

async function submitAnswer() {

    // Ignore clicks while loading, after the question is finished, or while waiting
    if (questionAnswered || loadingQuestion || submitting) {
        return;
    }

    const answerText = answerInput.value.trim();

    if (answerText === "" || Number.isNaN(Number(answerText))) {

        feedback.className = "feedback warning";
        feedback.innerHTML = "⚠️ Please enter a number.";
        feedback.style.display = "block";
        answerInput.focus();
        return;
    }

    submitting = true;
    submitButton.disabled = true;

    try {

        const result = await postJson("api/check_answer.php", {
            puzzle_id: currentPuzzleId,
            answer: Number(answerText)
        });

        showResult(result);

    } catch (error) {

        // Not checked by the server: let the player try again
        feedback.className = "feedback warning";
        feedback.innerHTML = "⚠️ " + escapeHtml(error.message);
        feedback.style.display = "block";
        submitButton.disabled = false;
        answerInput.focus();

    } finally {

        submitting = false;
    }
}

async function timeOut() {

    if (questionAnswered || submitting) {
        return;
    }

    submitting = true;
    answerInput.disabled = true;
    submitButton.disabled = true;

    try {

        const result = await postJson("api/check_answer.php", {
            puzzle_id: currentPuzzleId,
            timed_out: true
        });

        showResult(result);

    } catch (error) {

        // Server could not be reached: still let the player continue
        questionAnswered = true;
        feedback.className = "feedback wrong";
        feedback.innerHTML = "⏰ <strong>Time's up!</strong>";
        feedback.style.display = "block";
        nextButton.style.display = "inline-block";
        nextButton.disabled = false;

    } finally {

        submitting = false;
    }
}


// ==========================================
// NEXT QUESTION / FINISH GAME
// ==========================================

async function nextQuestion() {

    if (loadingQuestion || submitting) {
        return;
    }

    if (currentQuestion >= TOTAL_QUESTIONS) {
        finishGame();
        return;
    }

    currentQuestion++;
    await loadQuestion();
}

async function finishGame() {

    clearInterval(timerInterval);

    gameArea.style.display = "none";
    loading.style.display = "none";
    gameOver.style.display = "block";

    finalScore.textContent = score;
    finalStreak.textContent = bestStreak;

    saveMessage.textContent = "Saving your score...";

    try {

        await saveScore();

        finalScore.textContent = score;
        finalStreak.textContent = bestStreak;
        saveMessage.textContent = "✅ Score saved to your dashboard.";

    } catch (error) {

        saveMessage.textContent = "⚠️ Could not save your score: " + error.message;
    }
}

function updateScore() {
    scoreElement.textContent = score;
    streakElement.textContent = streak;
    questionNumber.textContent = currentQuestion;
}


// ==========================================
// SAVE SCORE - we send only the game_id.
// PHP already knows the score, so it cannot be faked from the browser.
// ==========================================

async function saveScore() {

    if (scoreSaved || savingScore) {
        return;
    }

    savingScore = true;

    try {

        const result = await postJson("api/save_score.php", { game_id: gameId });

        if (typeof result.score === "number") {
            score = result.score;
            bestStreak = result.best_streak;
        }

        scoreSaved = true;

    } finally {

        savingScore = false;
    }
}


// ==========================================
// HELPERS
// ==========================================

function escapeHtml(text) {

    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

function showError(message, retryFunction) {

    errorMessage.innerHTML =
        escapeHtml(message) +
        "<br><br>" +
        '<button type="button" id="retryQuestion" class="btn btn-primary">🔄 Try Again</button>';

    errorMessage.style.display = "block";

    document.getElementById("retryQuestion").addEventListener("click", function () {
        errorMessage.style.display = "none";
        retryFunction();
    });
}
