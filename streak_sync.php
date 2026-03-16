<?php
require_once "config.php";

header("Content-Type: application/json; charset=utf-8");

function json_error(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(["ok" => false, "error" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION["user_id"])) {
    json_error(401, "Please login first.");
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_error(405, "POST required.");
}

$allowedGames = [
    "math" => true,
    "cube" => true,
    "wordle" => true,
    "sudoku" => true,
    "iq" => true,
    "wordguess" => true,
    "scrabble" => true,
    "infinity" => true,
];

$rawBody = file_get_contents("php://input");
$payload = json_decode($rawBody ?: "{}", true);
if (!is_array($payload)) {
    $payload = [];
}

$streaks = $payload["streaks"] ?? null;
if (!is_array($streaks)) {
    json_error(400, "Invalid payload.");
}

$userId = (int) $_SESSION["user_id"];

$stmt = $conn->prepare("
    INSERT INTO user_game_streaks (user_id, game_key, best_streak)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE
        best_streak = IF(VALUES(best_streak) > best_streak, VALUES(best_streak), best_streak)
");
if (!$stmt) {
    json_error(500, "Database error.");
}

$updated = 0;
foreach ($streaks as $gameKey => $bestStreak) {
    $gameKey = (string) $gameKey;
    if (!isset($allowedGames[$gameKey])) {
        continue;
    }
    $bestStreakInt = (int) $bestStreak;
    if ($bestStreakInt < 0) {
        $bestStreakInt = 0;
    }
    if ($bestStreakInt > 1000000) {
        $bestStreakInt = 1000000;
    }

    $stmt->bind_param("isi", $userId, $gameKey, $bestStreakInt);
    if ($stmt->execute()) {
        $updated++;
    }
}

$stmt->close();

echo json_encode(["ok" => true, "updated" => $updated], JSON_UNESCAPED_UNICODE);
exit;
?>

