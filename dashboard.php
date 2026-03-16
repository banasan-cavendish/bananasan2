<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php?error=Please login first.");
    exit;
}

if (($_SESSION["user_role"] ?? "learner") === "creator") {
    header("Location: creator_dashboard.php");
    exit;
}

$studentName = $_SESSION["user_name"] ?? "Student";

$createdGames = [];
$gamesStmt = $conn->prepare("
    SELECT r.id, r.prompt, r.ai_title, r.ai_summary, r.created_at, u.name AS creator_name
    FROM creator_game_requests r
    JOIN users u ON u.id = r.creator_id
    ORDER BY r.created_at DESC
    LIMIT 30
");
if ($gamesStmt) {
    if ($gamesStmt->execute()) {
        $res = $gamesStmt->get_result();
        if ($res) {
            $createdGames = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
    $gamesStmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BrainArcade</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="quiz-page student-dashboard">
    <header class="dashboard-top">
        <div>
            <p class="quiz-pill">Student Dashboard</p>
            <h1 class="dash-title">Welcome, <?php echo htmlspecialchars($studentName); ?></h1>
        </div>
        <div class="top-actions">
            <button id="leaderboardBtn" type="button" class="quiz-btn leaderboard-btn">Leaderboard</button>
            <div id="themeSwitch" class="theme-switch" data-theme="light" role="group" aria-label="Theme">
                <button type="button" class="theme-switch-option" data-theme="dark" aria-pressed="false">Dark</button>
                <button type="button" class="theme-switch-option" data-theme="light" aria-pressed="true">Light</button>
                <span class="theme-switch-thumb" aria-hidden="true"></span>
            </div>
            <a id="logoutLink" class="logout-link" href="logout.php">Logout</a>
        </div>
    </header>

    <div class="student-shell">
        <aside class="student-side" aria-label="Dashboard navigation">
            <button id="navGamesBtn" type="button" class="side-nav-btn active">Game</button>
            <button id="navCreatedGamesBtn" type="button" class="side-nav-btn">Created Games</button>
        </aside>
        <div class="student-shell-main">
            <div id="gamesSection"></div>

    <section class="quiz-hero">
        <h1>BrainArcade</h1>
        <p>Pick a game mode and build your skills through practice, puzzles, and logic challenges.</p>
    </section>

    <p class="tabs-helper">Click the arrow button to see more games.</p>
    <div class="game-tabs-wrap">
        <button id="gamesPrevBtn" type="button" class="tabs-arrow" aria-label="Previous games">&#9664;</button>
        <section class="game-tabs">
            <button class="game-tab active" data-game="math">Math Games</button>
            <button class="game-tab" data-game="cube">Cube Escape</button>
            <button class="game-tab" data-game="wordle">Wordle</button>
            <button class="game-tab" data-game="sudoku">Sudoku</button>
            <button class="game-tab" data-game="iq">IQ Masters</button>
            <button class="game-tab" data-game="wordguess">Word Guess</button>
            <button class="game-tab" data-game="scrabble">Scrabble</button>
            <button class="game-tab" data-game="infinity">Infinity Loop</button>
        </section>
        <button id="gamesNextBtn" type="button" class="tabs-arrow" aria-label="Next games">&#9654;</button>
    </div>

    <section class="game-panel active" id="game-math">
        <h2>Math Sprint</h2>
        <div class="game-settings"><label for="mathDifficulty" class="theme-label">Difficulty</label><select id="mathDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div class="mini-stats"><div class="quiz-stat"><span>Score</span><strong id="mathScore">0</strong></div><div class="quiz-stat"><span>Streak</span><strong id="mathStreak">0</strong></div><div class="quiz-stat"><span>Question</span><strong id="mathProgress">0/10</strong></div></div>
        <div class="quiz-box"><h3 id="mathQuestion">Press "Start Math Game" to begin.</h3><div id="mathChoices" class="quiz-choices"></div><p id="mathFeedback" class="quiz-feedback"></p><button id="startMathBtn" class="quiz-btn quiz-btn-secondary" type="button">Start Math Game</button></div>
        <p id="mathWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-cube">
        <h2>Cube Escape</h2>
        <div class="game-settings"><label for="cubeDifficulty" class="theme-label">Difficulty</label><select id="cubeDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div class="mini-stats"><div class="quiz-stat"><span>Moves</span><strong id="cubeMoves">0</strong></div><div class="quiz-stat"><span>Best</span><strong id="cubeBest">-</strong></div></div>
        <div id="cubeBoard" class="cube-board"></div>
        <div class="cube-controls"><button type="button" class="cube-btn" data-dir="up">Up</button><button type="button" class="cube-btn" data-dir="left">Left</button><button type="button" class="cube-btn" data-dir="down">Down</button><button type="button" class="cube-btn" data-dir="right">Right</button><button type="button" id="resetCubeBtn" class="cube-btn secondary">Reset Board</button></div>
        <p id="cubeMessage" class="quiz-feedback"></p>
        <p id="cubeWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-wordle">
        <h2>Wordle Mini</h2>
        <div class="game-settings"><label for="wordleDifficulty" class="theme-label">Difficulty</label><select id="wordleDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div id="wordleBoard" class="wordle-board"></div>
        <div class="wordle-input-row"><input type="text" id="wordleInput" maxlength="8" placeholder="Enter letters"><button id="submitWordleBtn" class="quiz-btn quiz-btn-secondary" type="button">Guess</button><button id="resetWordleBtn" class="quiz-btn" type="button">New Word</button></div>
        <p id="wordleMessage" class="quiz-feedback"></p>
        <p id="wordleWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-sudoku">
        <h2>Sudoku 9x9</h2>
        <div class="game-settings"><label for="sudokuDifficulty" class="theme-label">Difficulty</label><select id="sudokuDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div id="sudokuGrid" class="sudoku-grid"></div>
        <div class="sudoku-actions"><button id="checkSudokuBtn" class="quiz-btn quiz-btn-secondary" type="button">Check Sudoku</button><button id="resetSudokuBtn" class="quiz-btn" type="button">Reset Sudoku</button></div>
        <p id="sudokuMessage" class="quiz-feedback"></p>
        <p id="sudokuWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-iq">
        <h2>IQ Masters</h2>
        <div class="game-settings"><label for="iqDifficulty" class="theme-label">Difficulty</label><select id="iqDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div class="mini-stats"><div class="quiz-stat"><span>IQ Score</span><strong id="iqScore">0</strong></div><div class="quiz-stat"><span>Question</span><strong id="iqProgress">0/10</strong></div></div>
        <div class="quiz-box"><h3 id="iqQuestion">Press "Start IQ Round" to begin.</h3><div id="iqChoices" class="quiz-choices"></div><p id="iqMessage" class="quiz-feedback"></p><button id="startIqBtn" class="quiz-btn quiz-btn-secondary" type="button">Start IQ Round</button></div>
        <p id="iqWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-wordguess">
        <h2>Word Guess</h2>
        <p>Guess the hidden word one letter at a time.</p>
        <div class="game-settings"><label for="wgDifficulty" class="theme-label">Difficulty</label><select id="wgDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div class="mini-stats"><div class="quiz-stat"><span>Wrong</span><strong id="wgWrong">0</strong></div><div class="quiz-stat"><span>Lives</span><strong id="wgLives">0</strong></div><div class="quiz-stat"><span>Hints</span><strong id="wgHints">0/3</strong></div></div>
        <div class="quiz-box">
            <p id="wgClue" class="quiz-explanation"></p>
            <div id="wgDisplay" class="wordguess-display">_ _ _ _ _</div>
            <div class="wordle-input-row">
                <input type="text" id="wgInput" maxlength="1" placeholder="A-Z">
                <button id="wgGuessBtn" class="quiz-btn quiz-btn-secondary" type="button">Guess Letter</button>
                <button id="wgHintBtn" class="quiz-btn" type="button">Hint</button>
                <button id="wgResetBtn" class="quiz-btn" type="button">New Word</button>
            </div>
            <p id="wgMessage" class="quiz-feedback"></p>
        </div>
        <p id="wgWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-scrabble">
        <h2>Scrabble Sprint</h2>
        <p>Build a valid word from your letter rack and score points.</p>
        <div class="game-settings"><label for="scrDifficulty" class="theme-label">Difficulty</label><select id="scrDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div class="mini-stats"><div class="quiz-stat"><span>Score</span><strong id="scrScore">0</strong></div><div class="quiz-stat"><span>Round</span><strong id="scrRound">1/10</strong></div></div>
        <div class="quiz-box">
            <div id="scrRack" class="scrabble-rack"></div>
            <div class="wordle-input-row">
                <input type="text" id="scrInput" placeholder="Type a word">
                <button id="scrSubmitBtn" class="quiz-btn quiz-btn-secondary" type="button">Submit Word</button>
                <button id="scrNewRackBtn" class="quiz-btn" type="button">New Rack</button>
            </div>
            <p id="scrMessage" class="quiz-feedback"></p>
        </div>
        <p id="scrWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

    <section class="game-panel" id="game-infinity">
        <h2>Infinity Loop</h2>
        <p>Click cells to toggle them and make the whole board show infinity.</p>
        <div class="game-settings"><label for="loopDifficulty" class="theme-label">Difficulty</label><select id="loopDifficulty" class="theme-select"><option>easy</option><option selected>medium</option><option>hard</option><option>impossible</option></select></div>
        <div class="mini-stats"><div class="quiz-stat"><span>Moves</span><strong id="loopMoves">0</strong></div><div class="quiz-stat"><span>Best</span><strong id="loopBest">-</strong></div></div>
        <div id="loopBoard" class="infinity-board"></div>
        <div class="sudoku-actions"><button id="loopResetBtn" class="quiz-btn" type="button">Reset Loop</button></div>
        <p id="loopMessage" class="quiz-feedback"></p>
        <p id="loopWinStreak" class="quiz-explanation">Win Streak: 0</p>
    </section>

            <section id="createdGamesSection" class="created-games-section" aria-label="Created games" hidden>
                <h2>Created Games</h2>
                <p class="muted">Games generated by creators using AI.</p>
                <div class="created-games">
                    <?php if (count($createdGames) === 0): ?>
                        <p class="muted">No created games yet.</p>
                    <?php else: ?>
                        <?php foreach ($createdGames as $g): ?>
                            <div class="created-game-card" data-request-id="<?php echo (int) $g["id"]; ?>">
                                <h3><?php echo htmlspecialchars($g["ai_title"] ?? "Game Idea"); ?></h3>
                                <p><?php echo nl2br(htmlspecialchars($g["ai_summary"] ?? "")); ?></p>
                                <p class="muted">Creator: <?php echo htmlspecialchars($g["creator_name"] ?? ""); ?></p>
                                <p class="muted">Request: "<?php echo htmlspecialchars($g["prompt"] ?? ""); ?>"</p>
                                <p class="muted">Created at <?php echo htmlspecialchars($g["created_at"] ?? ""); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

        </div>
    </div>
</main>

<div id="logoutModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-card">
        <h3>Are you sure you wanna log out?</h3>
        <p>You can cancel to stay on this page.</p>
        <div class="modal-actions">
            <button id="cancelLogoutBtn" type="button" class="quiz-btn modal-cancel">Cancel</button>
            <button id="confirmLogoutBtn" type="button" class="quiz-btn quiz-btn-secondary">Log Out</button>
        </div>
    </div>
</div>

<div id="tutorialModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-card">
        <h3 id="tutorialTitle">How To Play</h3>
        <p id="tutorialText">Game tutorial</p>
        <div class="modal-actions">
            <button id="tutorialOkBtn" type="button" class="quiz-btn quiz-btn-secondary">Got it</button>
        </div>
    </div>
</div>

<div id="leaderboardModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-card leaderboard-card" role="dialog" aria-modal="true" aria-label="Leaderboards">
        <div class="leaderboard-head">
            <h3>Leaderboards</h3>
            <button id="closeLeaderboardBtn" type="button" class="quiz-btn modal-cancel leaderboard-close">Close</button>
        </div>
        <p class="muted">Pick a game to see the highest win streaks.</p>
        <div class="leaderboard-body">
            <div id="leaderboardGames" class="leaderboard-games" role="group" aria-label="Games">
                <button type="button" class="leaderboard-game-btn active" data-game="math">Math</button>
                <button type="button" class="leaderboard-game-btn" data-game="cube">Cube</button>
                <button type="button" class="leaderboard-game-btn" data-game="wordle">Wordle</button>
                <button type="button" class="leaderboard-game-btn" data-game="sudoku">Sudoku</button>
                <button type="button" class="leaderboard-game-btn" data-game="iq">IQ</button>
                <button type="button" class="leaderboard-game-btn" data-game="wordguess">Word Guess</button>
                <button type="button" class="leaderboard-game-btn" data-game="scrabble">Scrabble</button>
                <button type="button" class="leaderboard-game-btn" data-game="infinity">Infinity</button>
            </div>
            <div class="leaderboard-panel">
                <div id="leaderboardPanelInner" class="leaderboard-panel-inner">
                    <div id="leaderboardStatus" class="modal-status" aria-live="polite"></div>
                    <ol id="leaderboardList" class="leaderboard-list"></ol>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const $ = (id) => document.getElementById(id);
const tabs = document.querySelectorAll(".game-tab"), panels = document.querySelectorAll(".game-panel");
const r = (a,b)=>Math.floor(Math.random()*(b-a+1))+a, sh=(arr)=>{const c=[...arr];for(let i=c.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[c[i],c[j]]=[c[j],c[i]];}return c;};
const gamesPrevBtn=$("gamesPrevBtn"), gamesNextBtn=$("gamesNextBtn");
let tabsOffset=0;
const tabsPageSize=3;
const streakEls={math:$("mathWinStreak"),cube:$("cubeWinStreak"),wordle:$("wordleWinStreak"),sudoku:$("sudokuWinStreak"),iq:$("iqWinStreak"),wordguess:$("wgWinStreak"),scrabble:$("scrWinStreak"),infinity:$("loopWinStreak")};
const streaks=JSON.parse(localStorage.getItem("gameWinStreaks")||"{}");
function ensureStreakKeys(){Object.keys(streakEls).forEach((k)=>{if(typeof streaks[k]!=="number")streaks[k]=0;});}
function saveStreaks(){localStorage.setItem("gameWinStreaks",JSON.stringify(streaks));}
function renderStreaks(){Object.keys(streakEls).forEach((k)=>{if(streakEls[k])streakEls[k].textContent=`Win Streak: ${streaks[k]||0}`;});}
let streakSyncTimer=null;
const pendingStreaks={};
function queueStreakSync(game){
  if(typeof game==="string") pendingStreaks[game]=streaks[game]||0;
  if(streakSyncTimer) return;
  streakSyncTimer=setTimeout(()=>{
    const payload={streaks:{...pendingStreaks}};
    Object.keys(pendingStreaks).forEach((k)=>delete pendingStreaks[k]);
    streakSyncTimer=null;
    fetch("streak_sync.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)}).catch(()=>{});
  },250);
}
function recordWin(game){streaks[game]=(streaks[game]||0)+1;saveStreaks();renderStreaks();queueStreakSync(game);}
function recordLoss(game){streaks[game]=0;saveStreaks();renderStreaks();queueStreakSync(game);}
ensureStreakKeys();renderStreaks();
// On load, sync local best streaks to the server so leaderboards work even after refresh.
queueStreakSync();

function renderTabsPage(){
  tabs.forEach((tab,idx)=>{tab.hidden=idx<tabsOffset||idx>=tabsOffset+tabsPageSize;});
  if(gamesPrevBtn) gamesPrevBtn.disabled=tabsOffset===0;
  if(gamesNextBtn) gamesNextBtn.disabled=tabsOffset+tabsPageSize>=tabs.length;
}

tabs.forEach(t=>t.addEventListener("click",()=>{tabs.forEach(x=>x.classList.remove("active"));panels.forEach(x=>x.classList.remove("active"));t.classList.add("active");const game=t.dataset.game;$("game-"+game).classList.add("active");showTutorial(game);}));
if(gamesPrevBtn&&gamesNextBtn){
  gamesPrevBtn.addEventListener("click",()=>{tabsOffset=Math.max(0,tabsOffset-tabsPageSize);renderTabsPage();});
  gamesNextBtn.addEventListener("click",()=>{tabsOffset=Math.min(Math.max(0,tabs.length-tabsPageSize),tabsOffset+tabsPageSize);renderTabsPage();});
  renderTabsPage();
}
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

const navGamesBtn = $("navGamesBtn");
const navCreatedGamesBtn = $("navCreatedGamesBtn");
const gamesSection = $("gamesSection");
const createdGamesSection = $("createdGamesSection");
function setNavActive(which) {
  if (!navGamesBtn || !navCreatedGamesBtn) return;
  navGamesBtn.classList.toggle("active", which === "games");
  navCreatedGamesBtn.classList.toggle("active", which === "created");
}
if (navGamesBtn && navCreatedGamesBtn && gamesSection && createdGamesSection) {
  // Default view: show games, hide created games.
  createdGamesSection.hidden = true;
  navGamesBtn.addEventListener("click", () => {
    setNavActive("games");
    createdGamesSection.hidden = true;
    gamesSection.scrollIntoView({ behavior: "smooth", block: "start" });
  });
  navCreatedGamesBtn.addEventListener("click", () => {
    setNavActive("created");
    createdGamesSection.hidden = false;
    createdGamesSection.scrollIntoView({ behavior: "smooth", block: "start" });
  });
}

const leaderboardBtn = $("leaderboardBtn");
const leaderboardModal = $("leaderboardModal");
const closeLeaderboardBtn = $("closeLeaderboardBtn");
const leaderboardGames = $("leaderboardGames");
const leaderboardStatus = $("leaderboardStatus");
const leaderboardList = $("leaderboardList");
const leaderboardPanelInner = $("leaderboardPanelInner");

function closeLeaderboard(){
  if(!leaderboardModal) return;
  leaderboardModal.classList.remove("active");
  leaderboardModal.setAttribute("aria-hidden","true");
  if(leaderboardStatus) leaderboardStatus.textContent="";
}

function renderLeaders(gameLabel, leaders){
  if(!leaderboardList) return;
  leaderboardList.innerHTML="";
  if(!leaders || !leaders.length){
    const li=document.createElement("li");
    li.className="muted";
    li.textContent=`No streaks recorded for ${gameLabel} yet.`;
    leaderboardList.appendChild(li);
    return;
  }
  leaders.forEach((row,idx)=>{
    const li=document.createElement("li");
    li.className="leaderboard-row";
    const name=row.user_name||"Unknown";
    const streak=Number(row.best_streak||0);
    li.innerHTML=`<span class="leaderboard-rank">#${idx+1}</span><span class="leaderboard-name">${name}</span><span class="leaderboard-score">${streak}</span>`;
    leaderboardList.appendChild(li);
  });
}

function loadLeaderboard(gameKey){
  if(!leaderboardStatus || !leaderboardList) return;
  leaderboardStatus.textContent="Loading leaderboard…";
  leaderboardList.innerHTML="";
  if (leaderboardPanelInner) {
    leaderboardPanelInner.classList.remove("lb-animate");
    // Force reflow so the animation restarts on each click.
    void leaderboardPanelInner.offsetWidth;
    leaderboardPanelInner.classList.add("lb-animate");
  }
  fetch(`leaderboard.php?game=${encodeURIComponent(gameKey)}`)
    .then(async (res)=>{let data=null;try{data=await res.json();}catch(e){} if(!res.ok||!data||!data.ok) throw new Error((data&&data.error)?data.error:"Failed to load leaderboard."); return data;})
    .then((data)=>{leaderboardStatus.textContent=""; renderLeaders((data.game&&data.game.label)||gameKey,data.leaders||[]);})
    .catch((err)=>{leaderboardStatus.textContent=err&&err.message?err.message:"Failed to load leaderboard.";});
}

if(leaderboardBtn && leaderboardModal){
  leaderboardBtn.addEventListener("click",()=>{
    leaderboardModal.classList.add("active");
    leaderboardModal.setAttribute("aria-hidden","false");
    loadLeaderboard("math");
  });
}
if(closeLeaderboardBtn) closeLeaderboardBtn.addEventListener("click",closeLeaderboard);
if(leaderboardModal){
  leaderboardModal.addEventListener("click",(e)=>{if(e.target===leaderboardModal) closeLeaderboard();});
  document.addEventListener("keydown",(e)=>{if(e.key==="Escape") closeLeaderboard();});
}
if(leaderboardGames){
  leaderboardGames.querySelectorAll(".leaderboard-game-btn").forEach((btn)=>{
    btn.addEventListener("click",()=>{
      leaderboardGames.querySelectorAll(".leaderboard-game-btn").forEach((b)=>b.classList.remove("active"));
      btn.classList.add("active");
      loadLeaderboard(btn.dataset.game);
    });
  });
}
const logoutLink=$("logoutLink"), logoutModal=$("logoutModal"), cancelLogoutBtn=$("cancelLogoutBtn"), confirmLogoutBtn=$("confirmLogoutBtn");
if(logoutLink&&logoutModal&&cancelLogoutBtn&&confirmLogoutBtn){
  const closeLogoutModal=()=>{logoutModal.classList.remove("active");logoutModal.setAttribute("aria-hidden","true");};
  logoutLink.addEventListener("click",(e)=>{e.preventDefault();logoutModal.classList.add("active");logoutModal.setAttribute("aria-hidden","false");});
  cancelLogoutBtn.addEventListener("click",closeLogoutModal);
  confirmLogoutBtn.addEventListener("click",()=>{window.location.href="logout.php";});
  logoutModal.addEventListener("click",(e)=>{if(e.target===logoutModal)closeLogoutModal();});
  document.addEventListener("keydown",(e)=>{if(e.key==="Escape")closeLogoutModal();});
}

const tutorialModal=$("tutorialModal"), tutorialTitle=$("tutorialTitle"), tutorialText=$("tutorialText"), tutorialOkBtn=$("tutorialOkBtn");
const tutorials={
  math:{title:"Math Sprint Tutorial",text:"Pick the correct answer from 4 choices. You play 10 questions per round and score more on higher difficulties."},
  cube:{title:"Cube Escape Tutorial",text:"Move S to E. Avoid walls and finish in fewer moves for a better score."},
  wordle:{title:"Wordle Tutorial",text:"Guess the hidden word. Green means correct spot, yellow means letter exists, gray means not in word."},
  sudoku:{title:"Sudoku Tutorial",text:"Fill empty cells so every row, column, and 3x3 box contains numbers 1 to 9 with no repeats."},
  iq:{title:"IQ Masters Tutorial",text:"Answer 10 random logic questions. Each difficulty gives different question complexity and points."},
  wordguess:{title:"Word Guess Tutorial",text:"Guess the secret word one letter at a time. Wrong guesses reduce your lives."},
  scrabble:{title:"Scrabble Sprint Tutorial",text:"Use letters from the rack to form a valid word, then submit it for points. 10 rounds total."},
  infinity:{title:"Infinity Loop Tutorial",text:"Click a cell to toggle it and nearby cells. Make every cell show infinity to win."}
};
function showTutorial(game){
  const item=tutorials[game];
  if(!item||!tutorialModal)return;
  const key=`tutorial-shown-${game}`;
  if(sessionStorage.getItem(key)) return;
  tutorialTitle.textContent=item.title;
  tutorialText.textContent=item.text;
  tutorialModal.classList.add("active");
  tutorialModal.setAttribute("aria-hidden","false");
  sessionStorage.setItem(key,"1");
}
if(tutorialOkBtn&&tutorialModal){
  const closeTutorial=()=>{tutorialModal.classList.remove("active");tutorialModal.setAttribute("aria-hidden","true");};
  tutorialOkBtn.addEventListener("click",closeTutorial);
  tutorialModal.addEventListener("click",(e)=>{if(e.target===tutorialModal)closeTutorial();});
}

const math={q:$("mathQuestion"),c:$("mathChoices"),f:$("mathFeedback"),s:$("mathScore"),st:$("mathStreak"),p:$("mathProgress"),d:$("mathDifficulty"),b:$("startMathBtn"),score:0,streak:0,index:0,ans:0};
const mcfg={easy:{ops:["+","-"],range:[1,20],delta:8,pts:8},medium:{ops:["+","-","*"],range:[2,20],delta:12,pts:10},hard:{ops:["+","-","*","/"],range:[3,30],delta:16,pts:14},impossible:{ops:["+","-","*","/"],range:[5,60],delta:24,pts:20}};
function mQ(){const c=mcfg[math.d.value]||mcfg.medium,op=c.ops[r(0,c.ops.length-1)];let a=r(c.range[0],c.range[1]),b=r(c.range[0],c.range[1]);if(op==="-"){if(a<b)[a,b]=[b,a];math.ans=a-b;}else if(op==="*"){math.ans=a*b;}else if(op==="/"){b=r(2,Math.max(2,Math.floor(c.range[1]/2)));math.ans=r(2,b+7);a=b*math.ans;}else math.ans=a+b;math.q.textContent=`${a} ${op} ${b} = ?`;let o=[math.ans];while(o.length<4){const w=math.ans+r(-c.delta,c.delta);if(!o.includes(w))o.push(w);}math.c.innerHTML="";sh(o).forEach(v=>{const btn=document.createElement("button");btn.className="quiz-choice";btn.textContent=v;btn.onclick=()=>mA(v,btn);math.c.appendChild(btn);});math.p.textContent=`${math.index}/10`;}
function mA(v,btn){const c=mcfg[math.d.value]||mcfg.medium;[...math.c.children].forEach(x=>{x.disabled=true;if(Number(x.textContent)===math.ans)x.classList.add("correct");});if(v===math.ans){math.score+=c.pts;math.streak++;math.f.className="quiz-feedback ok";math.f.textContent=`Correct! +${c.pts} points`;}else{math.streak=0;btn.classList.add("wrong");math.f.className="quiz-feedback bad";math.f.textContent=`Wrong. Answer: ${math.ans}`;}math.s.textContent=math.score;math.st.textContent=math.streak;setTimeout(()=>{math.index++;if(math.index>10){math.q.textContent="Round complete!";math.c.innerHTML="";math.p.textContent="10/10";math.f.className="quiz-feedback";const maxScore=c.pts*10;const passScore=Math.round(maxScore*0.7);if(math.score>=passScore){recordWin("math");math.f.textContent=`Final score: ${math.score} (Win)`;}else{recordLoss("math");math.f.textContent=`Final score: ${math.score} (Lose)`;}return;}mQ();},800);}
math.b.onclick=()=>{math.score=0;math.streak=0;math.index=1;math.s.textContent="0";math.st.textContent="0";math.f.textContent="";math.f.className="quiz-feedback";mQ();};
math.d.onchange=()=>{
  math.score=0;
  math.streak=0;
  math.index=0;
  math.s.textContent="0";
  math.st.textContent="0";
  math.p.textContent="0/10";
  math.c.innerHTML="";
  math.q.textContent="Difficulty changed. Press \"Start Math Game\".";
  math.f.className="quiz-feedback";
  math.f.textContent=`Difficulty set to ${math.d.value}.`;
};

const cube={b:$("cubeBoard"),m:$("cubeMoves"),best:$("cubeBest"),msg:$("cubeMessage"),reset:$("resetCubeBtn"),d:$("cubeDifficulty"),btns:document.querySelectorAll(".cube-btn[data-dir]"),size:5,p:{r:4,c:0},e:{r:0,c:4},walls:new Set(),moves:0,bv:null};
const ccfg={easy:{size:5,walls:5},medium:{size:6,walls:10},hard:{size:7,walls:16},impossible:{size:8,walls:24}}, ck=(r,c)=>`${r}-${c}`;
function cPath(){const q=[cube.p],v=new Set([ck(cube.p.r,cube.p.c)]),d=[[1,0],[-1,0],[0,1],[0,-1]];while(q.length){const x=q.shift();if(x.r===cube.e.r&&x.c===cube.e.c)return true;d.forEach(([dr,dc])=>{const nr=x.r+dr,nc=x.c+dc,k=ck(nr,nc);if(nr<0||nr>=cube.size||nc<0||nc>=cube.size||v.has(k)||cube.walls.has(k))return;v.add(k);q.push({r:nr,c:nc});});}return false;}
function cR(){if(cube.moves>0&&!(cube.p.r===cube.e.r&&cube.p.c===cube.e.c))recordLoss("cube");const c=ccfg[cube.d.value]||ccfg.medium;cube.size=c.size;cube.p={r:cube.size-1,c:0};cube.e={r:0,c:cube.size-1};cube.moves=0;cube.m.textContent="0";cube.msg.textContent="";cube.msg.className="quiz-feedback";let t=0;do{cube.walls=new Set();while(cube.walls.size<c.walls){const rr=r(0,cube.size-1),cc=r(0,cube.size-1);if((rr===cube.p.r&&cc===cube.p.c)||(rr===cube.e.r&&cc===cube.e.c))continue;cube.walls.add(ck(rr,cc));}t++;}while(!cPath()&&t<80);cDraw();}
function cDraw(){cube.b.innerHTML="";cube.b.style.gridTemplateColumns=`repeat(${cube.size}, 42px)`;for(let rr=0;rr<cube.size;rr++){for(let cc=0;cc<cube.size;cc++){const d=document.createElement("div");d.className="cube-cell";const k=ck(rr,cc);if(cube.walls.has(k))d.classList.add("wall");if(rr===cube.e.r&&cc===cube.e.c){d.classList.add("exit");d.textContent="E";}if(rr===cube.p.r&&cc===cube.p.c){d.classList.add("player");d.textContent="S";}cube.b.appendChild(d);}}}
function cM(dir){const map={up:[-1,0],down:[1,0],left:[0,-1],right:[0,1]},d=map[dir],nr=cube.p.r+d[0],nc=cube.p.c+d[1];if(nr<0||nr>=cube.size||nc<0||nc>=cube.size)return;if(cube.walls.has(ck(nr,nc))){cube.msg.className="quiz-feedback bad";cube.msg.textContent="Blocked path. Try a different route.";return;}cube.p={r:nr,c:nc};cube.moves++;cube.m.textContent=String(cube.moves);cube.msg.textContent="";cube.msg.className="quiz-feedback";if(nr===cube.e.r&&nc===cube.e.c){recordWin("cube");cube.msg.className="quiz-feedback ok";cube.msg.textContent=`Escaped in ${cube.moves} moves!`;if(cube.bv===null||cube.moves<cube.bv){cube.bv=cube.moves;cube.best.textContent=String(cube.bv);}}cDraw();}
cube.btns.forEach(b=>b.onclick=()=>cM(b.dataset.dir)); cube.reset.onclick=cR; cube.d.onchange=()=>{cube.bv=null;cube.best.textContent="-";cR();}; cR();

const wordle={board:$("wordleBoard"),in:$("wordleInput"),sub:$("submitWordleBtn"),reset:$("resetWordleBtn"),msg:$("wordleMessage"),d:$("wordleDifficulty"),secret:"",try:0,max:6};
const wcfg={easy:{w:["MATH","BOOK","MIND","QUIZ","PLAY","READ","TASK"],t:7},medium:{w:["LEARN","BRAIN","SMART","SOLVE","FOCUS","LOGIC","SKILL"],t:6},hard:{w:["PUZZLE","REASON","MEMORY","PATTER","THINKS","NUMBER"],t:6},impossible:{w:["ANALYZE","CIPHERX","PROBLEM","ABSTRACT","NETWORK"],t:5}};
function wR(){const c=wcfg[wordle.d.value]||wcfg.medium;wordle.secret=c.w[r(0,c.w.length-1)];wordle.max=c.t;wordle.try=0;wordle.board.innerHTML="";wordle.msg.textContent="";wordle.msg.className="quiz-feedback";wordle.in.value="";wordle.in.disabled=false;wordle.sub.disabled=false;wordle.in.maxLength=wordle.secret.length;wordle.in.placeholder=`Enter ${wordle.secret.length} letters`;}
function wAdd(g){const row=document.createElement("div");row.className="wordle-row";row.style.gridTemplateColumns=`repeat(${wordle.secret.length}, 44px)`;for(let i=0;i<wordle.secret.length;i++){const c=document.createElement("div");c.className="wordle-cell";c.textContent=g[i];if(wordle.secret[i]===g[i])c.classList.add("correct");else if(wordle.secret.includes(g[i]))c.classList.add("present");else c.classList.add("miss");row.appendChild(c);}wordle.board.appendChild(row);}
wordle.sub.onclick=()=>{const g=wordle.in.value.trim().toUpperCase();if(g.length!==wordle.secret.length||/[^A-Z]/.test(g)){wordle.msg.className="quiz-feedback bad";wordle.msg.textContent=`Enter exactly ${wordle.secret.length} letters.`;return;}if(wordle.try>=wordle.max)return;wAdd(g);wordle.try++;wordle.in.value="";if(g===wordle.secret){recordWin("wordle");wordle.msg.className="quiz-feedback ok";wordle.msg.textContent="Great guess! You solved it.";wordle.in.disabled=true;wordle.sub.disabled=true;return;}if(wordle.try>=wordle.max){recordLoss("wordle");wordle.msg.className="quiz-feedback bad";wordle.msg.textContent=`Out of tries. Word: ${wordle.secret}`;wordle.in.disabled=true;wordle.sub.disabled=true;}else{wordle.msg.className="quiz-feedback";wordle.msg.textContent=`${wordle.max-wordle.try} tries left.`;}};
wordle.reset.onclick=wR; wordle.d.onchange=wR; wR();

const sudoku={g:$("sudokuGrid"),check:$("checkSudokuBtn"),reset:$("resetSudokuBtn"),msg:$("sudokuMessage"),d:$("sudokuDifficulty"),p:[]};
const sSol=[[5,3,4,6,7,8,9,1,2],[6,7,2,1,9,5,3,4,8],[1,9,8,3,4,2,5,6,7],[8,5,9,7,6,1,4,2,3],[4,2,6,8,5,3,7,9,1],[7,1,3,9,2,4,8,5,6],[9,6,1,5,3,7,2,8,4],[2,8,7,4,1,9,6,3,5],[3,4,5,2,8,6,1,7,9]];
const sMask={easy:[[1,1,0,0,1,0,0,1,1],[1,0,0,1,1,1,0,0,1],[0,1,1,0,1,0,1,1,0],[1,0,1,1,1,0,1,0,1],[1,1,0,1,0,1,0,1,1],[1,0,1,0,1,1,1,0,1],[0,1,1,0,1,0,1,1,0],[1,0,0,1,1,1,0,0,1],[1,1,0,0,1,0,0,1,1]],medium:[[1,1,0,0,1,0,0,0,0],[1,0,0,1,1,1,0,0,0],[0,1,1,0,0,0,0,1,0],[1,0,0,0,1,0,0,0,1],[1,0,0,1,0,1,0,0,1],[1,0,0,0,1,0,0,0,1],[0,1,0,0,0,0,1,1,0],[0,0,0,1,1,1,0,0,1],[0,0,0,0,1,0,0,1,1]],hard:[[1,0,0,0,1,0,0,0,0],[0,0,0,1,0,1,0,0,0],[0,1,1,0,0,0,0,1,0],[1,0,0,0,1,0,0,0,1],[0,0,0,1,0,1,0,0,0],[1,0,0,0,1,0,0,0,1],[0,1,0,0,0,0,1,1,0],[0,0,0,1,0,1,0,0,0],[0,0,0,0,1,0,0,0,1]],impossible:[[1,0,0,0,0,0,0,0,0],[0,0,0,1,0,1,0,0,0],[0,1,0,0,0,0,0,1,0],[0,0,0,0,1,0,0,0,0],[0,0,0,1,0,1,0,0,0],[0,0,0,0,1,0,0,0,0],[0,1,0,0,0,0,0,1,0],[0,0,0,1,0,1,0,0,0],[0,0,0,0,0,0,0,0,1]]};
function sBuild(){const m=sMask[sudoku.d.value]||sMask.medium; sudoku.p=sSol.map((row,rr)=>row.map((v,cc)=>m[rr][cc]?v:0));}
function sRender(){sBuild();sudoku.g.innerHTML="";for(let rr=0;rr<9;rr++){for(let cc=0;cc<9;cc++){const v=sudoku.p[rr][cc];if(v){const d=document.createElement("div");d.className="sudoku-cell fixed";if((cc+1)%3===0&&cc<8)d.classList.add("box-right");if((rr+1)%3===0&&rr<8)d.classList.add("box-bottom");d.textContent=String(v);sudoku.g.appendChild(d);}else{const i=document.createElement("input");i.type="number";i.min="1";i.max="9";i.className="sudoku-cell";if((cc+1)%3===0&&cc<8)i.classList.add("box-right");if((rr+1)%3===0&&rr<8)i.classList.add("box-bottom");i.dataset.r=String(rr);i.dataset.c=String(cc);sudoku.g.appendChild(i);}}}sudoku.msg.textContent="";sudoku.msg.className="quiz-feedback";}
function sCheck(){let ok=true;sudoku.g.querySelectorAll("input").forEach(i=>{const rr=Number(i.dataset.r),cc=Number(i.dataset.c),v=Number(i.value);if(v!==sSol[rr][cc]){ok=false;i.classList.add("wrong");}else i.classList.remove("wrong");});if(ok){recordWin("sudoku");sudoku.msg.className="quiz-feedback ok";sudoku.msg.textContent="Sudoku solved perfectly.";}else{recordLoss("sudoku");sudoku.msg.className="quiz-feedback bad";sudoku.msg.textContent="Some cells are wrong. Keep trying.";}}
sudoku.check.onclick=sCheck; sudoku.reset.onclick=sRender; sudoku.d.onchange=sRender; sRender();

const iq={q:$("iqQuestion"),c:$("iqChoices"),m:$("iqMessage"),s:$("iqScore"),p:$("iqProgress"),b:$("startIqBtn"),d:$("iqDifficulty"),round:[],idx:0,score:0,cur:null};
const iPts={easy:10,medium:15,hard:20,impossible:30};
function iOpt(ans,spread){const o=[ans];while(o.length<4){const x=ans+r(-spread,spread);if(x>=0&&!o.includes(x))o.push(x);}return sh(o).map(String);}
function iBank(level){const bank=[],n=35;
  if(level==="easy"){for(let i=0;i<n;i++){const a=r(5,30),b=r(2,15),ans=a+b;bank.push({q:`What is ${a} + ${b}?`,options:iOpt(ans,8),answer:String(ans)});}for(let i=0;i<n;i++){const b=r(2,10),ans=b+8;bank.push({q:`Find next: ${b}, ${b+2}, ${b+4}, ${b+6}, ?`,options:iOpt(ans,6),answer:String(ans)});}for(let i=0;i<n;i++){const s=r(3,12),ans=s*4;bank.push({q:`Square side ${s}. Perimeter?`,options:iOpt(ans,10),answer:String(ans)});}}
  else if(level==="medium"){for(let i=0;i<n;i++){const a=r(6,24),b=r(4,16),ans=a*b;bank.push({q:`Solve: ${a} x ${b}`,options:iOpt(ans,25),answer:String(ans)});}for(let i=0;i<n;i++){const a=r(4,12),ans=a*a;bank.push({q:`What is ${a} squared?`,options:iOpt(ans,14),answer:String(ans)});}for(let i=0;i<n;i++){const s=r(2,15),d=r(2,6),ans=s+d*4;bank.push({q:`Find next: ${s}, ${s+d}, ${s+d*2}, ${s+d*3}, ?`,options:iOpt(ans,10),answer:String(ans)});}}
  else if(level==="hard"){for(let i=0;i<n;i++){const a=r(20,80),b=r(5,18),c=r(3,14),ans=a+b*c;bank.push({q:`Evaluate: ${a} + (${b} x ${c})`,options:iOpt(ans,18),answer:String(ans)});}for(let i=0;i<n;i++){const x=r(3,9),ans=x*x*x;bank.push({q:`What is ${x} cubed?`,options:iOpt(ans,35),answer:String(ans)});}for(let i=0;i<n;i++){const a=r(4,14),b=r(4,14),c=r(4,14),ans=c+(a+b);bank.push({q:`Find next: ${a}, ${b}, ${c}, ${a+b}, ${b+c}, ?`,options:iOpt(ans,20),answer:String(ans)});}}
  else {for(let i=0;i<n;i++){const x=r(6,25),m=r(3,11),a=r(8,40),rhs=x*m+a;bank.push({q:`Solve for x: ${m}x + ${a} = ${rhs}`,options:iOpt(x,6),answer:String(x)});}for(let i=0;i<n;i++){const x=r(10,25),ans=x*x-(x-1);bank.push({q:`Compute: ${x}^2 - (${x} - 1)`,options:iOpt(ans,22),answer:String(ans)});}for(let i=0;i<n;i++){const s=r(2,6),ans=s*16;bank.push({q:`Find next: ${s}, ${s*2}, ${s*4}, ${s*8}, ?`,options:iOpt(ans,30),answer:String(ans)});}}
  return sh(bank);
}
function iShow(){iq.cur=iq.round[iq.idx];iq.q.textContent=iq.cur.q;iq.c.innerHTML="";iq.m.textContent="";iq.m.className="quiz-feedback";iq.p.textContent=`${iq.idx+1}/${iq.round.length}`;iq.cur.options.forEach(o=>{const b=document.createElement("button");b.type="button";b.className="quiz-choice";b.textContent=o;b.onclick=()=>iAns(o);iq.c.appendChild(b);});}
function iAns(sel){[...iq.c.children].forEach(b=>{b.disabled=true;if(b.textContent===iq.cur.answer)b.classList.add("correct");if(b.textContent===sel&&sel!==iq.cur.answer)b.classList.add("wrong");});if(sel===iq.cur.answer){const pts=iPts[iq.d.value]||15;iq.score+=pts;iq.s.textContent=String(iq.score);iq.m.className="quiz-feedback ok";iq.m.textContent=`Correct logic. +${pts}`;}else{iq.m.className="quiz-feedback bad";iq.m.textContent=`Not correct. Answer: ${iq.cur.answer}`;}setTimeout(()=>{iq.idx++;if(iq.idx>=iq.round.length){iq.q.textContent="IQ Round complete!";iq.c.innerHTML="";iq.m.className="quiz-feedback";const maxPoints=(iPts[iq.d.value]||15)*10;const pass=Math.round(maxPoints*0.6);if(iq.score>=pass){recordWin("iq");iq.m.textContent=`Final IQ Score: ${iq.score} (Win)`;}else{recordLoss("iq");iq.m.textContent=`Final IQ Score: ${iq.score} (Lose)`;}iq.p.textContent=`${iq.round.length}/${iq.round.length}`;}else iShow();},900);}
iq.b.onclick=()=>{iq.round=iBank(iq.d.value).slice(0,10);iq.idx=0;iq.score=0;iq.s.textContent="0";iq.p.textContent="0/10";iShow();};
iq.d.onchange=()=>{
  iq.round=iBank(iq.d.value).slice(0,10);
  iq.idx=0;
  iq.score=0;
  iq.s.textContent="0";
  iq.p.textContent="0/10";
  iqShowLabel();
};
function iqShowLabel(){
  iq.q.textContent=`Difficulty set to ${iq.d.value}. Press "Start IQ Round".`;
  iq.c.innerHTML="";
  iq.m.className="quiz-feedback";
  iq.m.textContent="";
}

const wg={display:$("wgDisplay"),clue:$("wgClue"),input:$("wgInput"),guess:$("wgGuessBtn"),hint:$("wgHintBtn"),reset:$("wgResetBtn"),msg:$("wgMessage"),wrong:$("wgWrong"),lives:$("wgLives"),hints:$("wgHints"),d:$("wgDifficulty"),word:"",revealed:[],used:new Set(),wrongCount:0,maxWrong:7,hintsUsed:0,maxHints:3};
const wgCfg={
  easy:{items:[{word:"APPLE",clue:"Question: I am a common fruit and can be red, green, or yellow."},{word:"BREAD",clue:"Question: I am baked and used for sandwiches."},{word:"HOUSE",clue:"Question: People live inside me."},{word:"SMILE",clue:"Question: You show me when you are happy."},{word:"TRAIN",clue:"Question: I travel on rails."}],lives:8},
  medium:{items:[{word:"PUZZLE",clue:"Question: I test your brain with pieces or logic."},{word:"LOGICAL",clue:"Question: This word describes clear and reasoned thinking."},{word:"PROGRAM",clue:"Question: A set of instructions a computer can run."},{word:"FIGURE",clue:"Question: I can mean a shape or a number."},{word:"VECTOR",clue:"Question: In math, I have direction and magnitude."}],lives:7},
  hard:{items:[{word:"ALGORITHM",clue:"Question: A step-by-step procedure for solving a problem."},{word:"KNOWLEDGE",clue:"Question: Information and skills you gain through learning."},{word:"STRATEGIC",clue:"Question: Planned carefully to achieve a long-term goal."},{word:"VARIABLES",clue:"Question: In coding, values that can change."},{word:"JOURNEYS",clue:"Question: Trips from one place to another."}],lives:6},
  impossible:{items:[{word:"SYNTHESIZE",clue:"Question: To combine ideas into a new whole."},{word:"CRYPTOGRAPH",clue:"Question: Related to writing or solving coded messages."},{word:"QUANTIZING",clue:"Question: Converting a large set into discrete values."},{word:"PHILOSOPHY",clue:"Question: The study of knowledge, reality, and existence."},{word:"HYPERBOLIC",clue:"Question: Exaggerated and not meant to be taken literally."}],lives:5}
};
function wgStart(){const c=wgCfg[wg.d.value]||wgCfg.medium;const item=c.items[r(0,c.items.length-1)];wg.word=item.word;wg.clue.textContent=item.clue;wg.revealed=Array(wg.word.length).fill("_");wg.used=new Set();wg.wrongCount=0;wg.maxWrong=c.lives;wg.hintsUsed=0;wg.wrong.textContent="0";wg.lives.textContent=String(wg.maxWrong);wg.hints.textContent=`${wg.hintsUsed}/${wg.maxHints}`;wg.msg.className="quiz-feedback";wg.msg.textContent="";wg.display.textContent=wg.revealed.join(" ");wg.input.value="";wg.input.disabled=false;wg.guess.disabled=false;wg.hint.disabled=false;}
function wgHint(){if(wg.hintsUsed>=wg.maxHints){wg.msg.className="quiz-feedback bad";wg.msg.textContent=`No more hints left (${wg.maxHints}/${wg.maxHints}).`;wg.hint.disabled=true;return;}const hidden=[];for(let i=0;i<wg.revealed.length;i++)if(wg.revealed[i]==="_")hidden.push(i);if(!hidden.length){wg.msg.className="quiz-feedback";wg.msg.textContent="No hidden letters left.";return;}const idx=hidden[r(0,hidden.length-1)];const letter=wg.word[idx];wg.revealed[idx]=letter;wg.used.add(letter);wg.hintsUsed++;wg.hints.textContent=`${wg.hintsUsed}/${wg.maxHints}`;wg.display.textContent=wg.revealed.join(" ");if(wg.hintsUsed>=wg.maxHints)wg.hint.disabled=true;if(!wg.revealed.includes("_")){recordWin("wordguess");wg.msg.className="quiz-feedback ok";wg.msg.textContent=`Hint revealed the last letter. Word: ${wg.word}`;wg.input.disabled=true;wg.guess.disabled=true;wg.hint.disabled=true;}else{wg.msg.className="quiz-feedback";wg.msg.textContent=`Hint: Letter ${idx+1} is "${letter}". (${wg.hintsUsed}/${wg.maxHints} used)`;}}
function wgTry(){let ch=wg.input.value.trim().toUpperCase();wg.input.value="";if(!/^[A-Z]$/.test(ch)){wg.msg.className="quiz-feedback bad";wg.msg.textContent="Enter one letter A-Z.";return;}if(wg.used.has(ch)){wg.msg.className="quiz-feedback";wg.msg.textContent="Letter already used.";return;}wg.used.add(ch);if(wg.word.includes(ch)){for(let i=0;i<wg.word.length;i++)if(wg.word[i]===ch)wg.revealed[i]=ch;wg.display.textContent=wg.revealed.join(" ");if(!wg.revealed.includes("_")){recordWin("wordguess");wg.msg.className="quiz-feedback ok";wg.msg.textContent=`You solved it: ${wg.word}`;wg.input.disabled=true;wg.guess.disabled=true;wg.hint.disabled=true;}else{wg.msg.className="quiz-feedback ok";wg.msg.textContent="Good guess.";}}else{wg.wrongCount++;wg.wrong.textContent=String(wg.wrongCount);wg.lives.textContent=String(Math.max(0,wg.maxWrong-wg.wrongCount));if(wg.wrongCount>=wg.maxWrong){recordLoss("wordguess");wg.msg.className="quiz-feedback bad";wg.msg.textContent=`Out of lives. Word: ${wg.word}`;wg.input.disabled=true;wg.guess.disabled=true;wg.hint.disabled=true;}else{wg.msg.className="quiz-feedback bad";wg.msg.textContent="Wrong letter.";}}}
wg.guess.onclick=wgTry; wg.hint.onclick=wgHint; wg.reset.onclick=wgStart; wg.d.onchange=wgStart; wg.input.addEventListener("keydown",(e)=>{if(e.key==="Enter")wgTry();}); wgStart();

const scr={rack:$("scrRack"),input:$("scrInput"),submit:$("scrSubmitBtn"),newRack:$("scrNewRackBtn"),msg:$("scrMessage"),score:$("scrScore"),round:$("scrRound"),d:$("scrDifficulty"),letters:[],scoreValue:0,roundValue:1,maxRounds:10};
const scrWords=["CAT","DOG","BOOK","READ","LOGIC","SMART","BRAIN","CODE","STACK","LOOP","TRAIN","MIND","FOCUS","SOLVE","QUEST","VALUE","RANDOM","VECTOR","GAME","CLASS","ARRAY","TABLE","LEVEL","PLAYER","PUZZLE","CLOUD","LIGHT","DARK","SHIFT","LINES","SCORE","WORD","BASIC","ADVANCE","THINK","INDEX","SCRIPT","MATH","RULE","QUERY","POINT","STATE","HELLO","WORLD"];
const scrPts={A:1,B:3,C:3,D:2,E:1,F:4,G:2,H:4,I:1,J:8,K:5,L:1,M:3,N:1,O:1,P:3,Q:10,R:1,S:1,T:1,U:1,V:4,W:4,X:8,Y:4,Z:10};
const scrCfg={easy:{rack:8,mult:1},medium:{rack:7,mult:1.2},hard:{rack:7,mult:1.5},impossible:{rack:6,mult:2}};
function scrRandomLetters(count){const bag="EEEEEEEEEEEEAAAAAAAAAIIIIIIIIOOOOOOOONNNNNNRRRRRRTTTTTTLLLLSSSSUUUUDDDDGGGBBCCMMPPFFHHVVWWYYKJXQZ";const out=[];for(let i=0;i<count;i++)out.push(bag[r(0,bag.length-1)]);return out;}
function scrDrawRack(){scr.rack.innerHTML="";scr.letters.forEach(ch=>{const d=document.createElement("div");d.className="scrabble-tile";d.textContent=ch;scr.rack.appendChild(d);});}
function scrCanBuild(word){const rack=[...scr.letters];for(const ch of word){const idx=rack.indexOf(ch);if(idx===-1)return false;rack.splice(idx,1);}return true;}
function scrWordScore(word,mult){let total=0;for(const ch of word) total+=(scrPts[ch]||0);return Math.round(total*mult);}
function scrResetRound(){const cfg=scrCfg[scr.d.value]||scrCfg.medium;scr.letters=scrRandomLetters(cfg.rack);scrDrawRack();scr.input.value="";scr.msg.className="quiz-feedback";scr.msg.textContent="";scr.round.textContent=`${scr.roundValue}/${scr.maxRounds}`;}
function scrNewGame(){scr.scoreValue=0;scr.roundValue=1;scr.score.textContent="0";scrResetRound();}
function scrSubmitWord(){if(scr.roundValue>scr.maxRounds){scr.msg.className="quiz-feedback";scr.msg.textContent="Game complete. Start again by changing difficulty.";return;}const cfg=scrCfg[scr.d.value]||scrCfg.medium;const w=scr.input.value.trim().toUpperCase();if(w.length<2||/[^A-Z]/.test(w)){scr.msg.className="quiz-feedback bad";scr.msg.textContent="Enter a valid word (2+ letters).";return;}if(!scrWords.includes(w)){scr.msg.className="quiz-feedback bad";scr.msg.textContent="Word not in game dictionary.";return;}if(!scrCanBuild(w)){scr.msg.className="quiz-feedback bad";scr.msg.textContent="You can only use letters from the rack.";return;}const pts=scrWordScore(w,cfg.mult);scr.scoreValue+=pts;scr.score.textContent=String(scr.scoreValue);scr.msg.className="quiz-feedback ok";scr.msg.textContent=`+${pts} points for "${w}"`;scr.roundValue++;if(scr.roundValue>scr.maxRounds){scr.round.textContent=`${scr.maxRounds}/${scr.maxRounds}`;const passMap={easy:40,medium:60,hard:80,impossible:100};const pass=passMap[scr.d.value]||60;if(scr.scoreValue>=pass){recordWin("scrabble");scr.msg.textContent+=` | Final Score: ${scr.scoreValue} (Win)`;}else{recordLoss("scrabble");scr.msg.textContent+=` | Final Score: ${scr.scoreValue} (Lose)`;}}else{scrResetRound();}}
scr.submit.onclick=scrSubmitWord; scr.newRack.onclick=scrResetRound; scr.d.onchange=scrNewGame; scr.input.addEventListener("keydown",(e)=>{if(e.key==="Enter")scrSubmitWord();}); scrNewGame();

const loop={board:$("loopBoard"),moves:$("loopMoves"),best:$("loopBest"),reset:$("loopResetBtn"),msg:$("loopMessage"),d:$("loopDifficulty"),size:4,cells:[],moveCount:0,bestScore:null};
const loopCfg={easy:{size:3,mix:6},medium:{size:4,mix:10},hard:{size:5,mix:16},impossible:{size:6,mix:24}};
function loopToggle(rw,col){const dirs=[[0,0],[1,0],[-1,0],[0,1],[0,-1]];dirs.forEach(([dr,dc])=>{const nr=rw+dr,nc=col+dc;if(nr<0||nr>=loop.size||nc<0||nc>=loop.size)return;loop.cells[nr][nc]=!loop.cells[nr][nc];});}
function loopSolved(){for(let r0=0;r0<loop.size;r0++)for(let c0=0;c0<loop.size;c0++)if(!loop.cells[r0][c0])return false;return true;}
function loopDraw(){loop.board.innerHTML="";loop.board.style.gridTemplateColumns=`repeat(${loop.size}, 48px)`;for(let r0=0;r0<loop.size;r0++){for(let c0=0;c0<loop.size;c0++){const b=document.createElement("button");b.type="button";b.className="loop-cell";b.textContent=loop.cells[r0][c0]?"∞":"○";if(loop.cells[r0][c0])b.classList.add("on");b.onclick=()=>{loopToggle(r0,c0);loop.moveCount++;loop.moves.textContent=String(loop.moveCount);loopDraw();if(loopSolved()){recordWin("infinity");loop.msg.className="quiz-feedback ok";loop.msg.textContent=`Loop complete in ${loop.moveCount} moves!`;if(loop.bestScore===null||loop.moveCount<loop.bestScore){loop.bestScore=loop.moveCount;loop.best.textContent=String(loop.bestScore);}}};loop.board.appendChild(b);}}}
function loopReset(){if(loop.moveCount>0&&!loopSolved())recordLoss("infinity");const cfg=loopCfg[loop.d.value]||loopCfg.medium;loop.size=cfg.size;loop.cells=Array.from({length:loop.size},()=>Array(loop.size).fill(true));for(let i=0;i<cfg.mix;i++)loopToggle(r(0,loop.size-1),r(0,loop.size-1));loop.moveCount=0;loop.moves.textContent="0";loop.msg.className="quiz-feedback";loop.msg.textContent="";loopDraw();}
loop.reset.onclick=loopReset; loop.d.onchange=()=>{loop.bestScore=null;loop.best.textContent="-";loopReset();}; loopReset();
</script>
</body>
</html>
