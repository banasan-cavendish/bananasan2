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

$allowedGames = [
    "math" => "Math Sprint",
    "cube" => "Cube Escape",
    "wordle" => "Wordle",
    "sudoku" => "Sudoku",
    "iq" => "IQ Masters",
    "wordguess" => "Word Guess",
    "scrabble" => "Scrabble",
    "infinity" => "Infinity Loop",
];

$gameKey = trim((string)($_GET["game"] ?? "math"));
if (!isset($allowedGames[$gameKey])) {
    json_error(400, "Invalid game.");
}

$stmt = $conn->prepare("
    SELECT u.name AS user_name, s.best_streak
    FROM user_game_streaks s
    JOIN users u ON u.id = s.user_id
    WHERE s.game_key = ? AND s.best_streak > 0
    ORDER BY s.best_streak DESC, s.updated_at ASC, u.name ASC
    LIMIT 10
");
if (!$stmt) {
    json_error(500, "Database error.");
}

$stmt->bind_param("s", $gameKey);
if (!$stmt->execute()) {
    $stmt->close();
    json_error(500, "Database error.");
}

$res = $stmt->get_result();
$rows = [];
if ($res) {
    $rows = $res->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

echo json_encode([
    "ok" => true,
    "game" => ["key" => $gameKey, "label" => $allowedGames[$gameKey]],
    "leaders" => array_map(function ($r) {
        return [
            "user_name" => (string)($r["user_name"] ?? ""),
            "best_streak" => (int)($r["best_streak"] ?? 0),
        ];
    }, $rows),
], JSON_UNESCAPED_UNICODE);
exit;
?>

