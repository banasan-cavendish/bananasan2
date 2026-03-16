<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php?error=Please login first.");
    exit;
}

if (($_SESSION["user_role"] ?? "learner") !== "creator") {
    header("Location: dashboard.php");
    exit;
}

$creatorName = $_SESSION["user_name"] ?? "Creator";
$creatorId = (int) $_SESSION["user_id"];

$createdRequests = [];
$reqStmt = $conn->prepare("SELECT id, prompt, ai_title, ai_summary, created_at FROM creator_game_requests WHERE creator_id = ? ORDER BY created_at DESC LIMIT 20");
if ($reqStmt) {
    $reqStmt->bind_param("i", $creatorId);
    if ($reqStmt->execute()) {
        $result = $reqStmt->get_result();
        if ($result) {
            $createdRequests = $result->fetch_all(MYSQLI_ASSOC);
        }
    }
    $reqStmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creator Dashboard - BrainArcade</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="quiz-page">
    <header class="dashboard-top">
        <div>
            <p class="quiz-pill">Creator Dashboard</p>
            <h1 class="dash-title">Welcome, <?php echo htmlspecialchars($creatorName); ?></h1>
        </div>
        <div class="top-actions">
            <button id="createGameBtn" class="quiz-btn quiz-btn-secondary" type="button">Create a game</button>
            <div id="themeSwitch" class="theme-switch" data-theme="light" role="group" aria-label="Theme">
                <button type="button" class="theme-switch-option" data-theme="dark" aria-pressed="false">Dark</button>
                <button type="button" class="theme-switch-option" data-theme="light" aria-pressed="true">Light</button>
                <span class="theme-switch-thumb" aria-hidden="true"></span>
            </div>
            <a id="logoutLink" class="logout-link" href="logout.php">Logout</a>
        </div>
    </header>

    <section class="quiz-hero">
        <h1>Build new learning experiences</h1>
        <p>Use AI to help generate game ideas and get started quickly.</p>
    </section>

    <section class="game-panel" style="padding: 1.5rem;">
        <h2>Your created games</h2>
        <div id="createdGames" class="created-games">
            <?php if (count($createdRequests) === 0): ?>
                <p class="muted">No games created yet. Click "Create a game" to begin.</p>
            <?php else: ?>
                <?php foreach ($createdRequests as $req): ?>
                    <div class="created-game-card" data-request-id="<?php echo (int) $req["id"]; ?>">
                        <h3><?php echo htmlspecialchars($req["ai_title"] ?? "Game Idea"); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars($req["ai_summary"] ?? "")); ?></p>
                        <p class="muted">Your request: "<?php echo htmlspecialchars($req["prompt"] ?? ""); ?>"</p>
                        <p class="muted">Created at <?php echo htmlspecialchars($req["created_at"] ?? ""); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<div id="createGameModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-card">
        <h3>Create a new game</h3>
        <p>Describe what type of game you want to create. The AI will generate a basic outline and game idea for you.</p>
        <textarea id="gamePrompt" rows="4" placeholder="e.g., a math quiz that adapts difficulty based on performance..."></textarea>
        <div class="modal-actions">
            <button id="cancelCreateBtn" type="button" class="quiz-btn modal-cancel">Cancel</button>
            <button id="generateGameBtn" type="button" class="quiz-btn quiz-btn-secondary">Generate game</button>
        </div>
        <div id="generateStatus" class="modal-status" aria-live="polite"></div>
    </div>
</div>

<script>
const $ = (id) => document.getElementById(id);
const themeSwitch = $("themeSwitch");
const themeOptions = themeSwitch ? themeSwitch.querySelectorAll(".theme-switch-option") : [];
const applyTheme = (x) => {
    document.body.classList.remove("theme-light", "theme-dark");
    document.body.classList.add(x === "dark" ? "theme-dark" : "theme-light");
    localStorage.setItem("learningTheme", x);
    if (themeSwitch) {
        const normalized = x === "dark" ? "dark" : "light";
        themeSwitch.dataset.theme = normalized;
        themeOptions.forEach((btn) => {
            btn.setAttribute("aria-pressed", btn.dataset.theme === normalized ? "true" : "false");
        });
    }
};
applyTheme(localStorage.getItem("learningTheme") || "light");
themeOptions.forEach((btn) => {
    btn.addEventListener("click", () => applyTheme(btn.dataset.theme));
});

const createGameBtn = $("createGameBtn");
const createGameModal = $("createGameModal");
const cancelCreateBtn = $("cancelCreateBtn");
const generateGameBtn = $("generateGameBtn");
const gamePrompt = $("gamePrompt");
const generateStatus = $("generateStatus");
const createdGames = $("createdGames");

const closeModal = () => {
    createGameModal.classList.remove("active");
    createGameModal.setAttribute("aria-hidden", "true");
    generateStatus.textContent = "";
    gamePrompt.value = "";
};

createGameBtn.addEventListener("click", () => {
    createGameModal.classList.add("active");
    createGameModal.setAttribute("aria-hidden", "false");
    gamePrompt.focus();
});

cancelCreateBtn.addEventListener("click", closeModal);
createGameModal.addEventListener("click", (e) => {
    if (e.target === createGameModal) closeModal();
});

generateGameBtn.addEventListener("click", () => {
    const prompt = gamePrompt.value.trim();
    if (!prompt) {
        generateStatus.textContent = "Please enter what you want the game to do.";
        return;
    }

    generateStatus.textContent = "Generating game idea…";
    generateGameBtn.disabled = true;

    fetch("ai_generate_game.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ prompt }),
    })
        .then(async (res) => {
            let data = null;
            try { data = await res.json(); } catch (e) {}
            if (!res.ok || !data || !data.ok) {
                const msg = (data && data.error) ? data.error : "Failed to generate game. Please try again.";
                throw new Error(msg);
            }
            return { request: data.request, provider: data.provider || "fallback" };
        })
        .then(({ request: req, provider }) => {
            const card = document.createElement("div");
            card.className = "created-game-card";
            card.dataset.requestId = String(req.id);

            const h3 = document.createElement("h3");
            h3.textContent = req.ai_title || "Game Idea";

            const pSummary = document.createElement("p");
            pSummary.textContent = req.ai_summary || "";
            pSummary.style.whiteSpace = "pre-wrap";

            const pPrompt = document.createElement("p");
            pPrompt.className = "muted";
            pPrompt.textContent = `Your request: "${req.prompt}"`;

            const pTime = document.createElement("p");
            pTime.className = "muted";
            const createdAt = req.created_at ? new Date(req.created_at) : new Date();
            pTime.textContent = `Created at ${createdAt.toLocaleString()}`;

            card.appendChild(h3);
            card.appendChild(pSummary);
            card.appendChild(pPrompt);
            card.appendChild(pTime);

            if (createdGames.querySelector(".muted")) {
                createdGames.innerHTML = "";
            }
            createdGames.prepend(card);

            if (provider === "fallback") {
                generateStatus.textContent = "Saved! (AI not configured yet, showing a starter outline.)";
            } else {
                generateStatus.textContent = "Saved! Your request now appears on your dashboard.";
            }
            generateGameBtn.disabled = false;
        })
        .catch((err) => {
            generateStatus.textContent = err && err.message ? err.message : "Failed to generate game.";
            generateGameBtn.disabled = false;
        });
});
</script>
</body>
</html>
