<?php
require_once "config.php";

header("Content-Type: application/json; charset=utf-8");

function json_error(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(["ok" => false, "error" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function strip_code_fences(string $text): string
{
    $text = trim($text);
    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $text, $m)) {
        return trim($m[1]);
    }
    return $text;
}

function fallback_outline(string $prompt): array
{
    $words = preg_split('/\s+/', trim($prompt)) ?: [];
    $title = trim(implode(" ", array_slice($words, 0, 6)));
    if ($title === "") {
        $title = "New Learning Game";
    }
    if (strlen($title) > 80) {
        $title = substr($title, 0, 77) . "...";
    }

    $summary = "Request: \"$prompt\"\n\n"
        . "Starter outline (AI not configured yet):\n"
        . "- Goal: define what the learner practices.\n"
        . "- Loop: question -> answer -> feedback -> next.\n"
        . "- Difficulty: adjust based on streak/accuracy.\n"
        . "- Scoring: points for speed + correctness.\n"
        . "- Win condition: reach a target score or streak.";

    return [$title, $summary, null];
}

function http_post_json(string $url, array $headers, array $payload): array
{
    $body = json_encode($payload);
    if ($body === false) {
        throw new Exception("Failed to encode JSON payload.");
    }

    // Prefer curl when available, but support typical XAMPP setups without it.
    if (function_exists("curl_init")) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new Exception("HTTP request failed: " . ($err ?: "unknown curl error"));
        }
        return [$code, $raw];
    }

    if (!ini_get("allow_url_fopen")) {
        throw new Exception("Neither curl nor allow_url_fopen is enabled.");
    }

    $context = stream_context_create([
        "http" => [
            "method" => "POST",
            "header" => implode("\r\n", $headers),
            "content" => $body,
            "timeout" => 30,
            "ignore_errors" => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    if ($raw === false) {
        $last = error_get_last();
        throw new Exception("HTTP request failed: " . ($last["message"] ?? "unknown error"));
    }

    $code = 0;
    $http_response_header = $http_response_header ?? [];
    foreach ($http_response_header as $line) {
        if (preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d+)/i', $line, $m)) {
            $code = (int) $m[1];
            break;
        }
    }
    return [$code, $raw];
}

function openai_chat(string $apiKey, string $model, array $messages, string $baseUrl): array
{
    $baseUrl = rtrim($baseUrl, "/");
    $url = $baseUrl . "/v1/chat/completions";
    $payload = [
        "model" => $model,
        "messages" => $messages,
        "temperature" => 0.4,
    ];

    [$code, $raw] = http_post_json($url, [
        "Authorization: Bearer " . $apiKey,
        "Content-Type: application/json",
    ], $payload);
    if ($code < 200 || $code >= 300) {
        throw new Exception("OpenAI HTTP $code: $raw");
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new Exception("OpenAI returned invalid JSON.");
    }
    return $data;
}

function generate_outline(string $prompt): array
{
    global $OPENAI_API_KEY, $OPENAI_MODEL;
    $apiKey = (string) (getenv("OPENAI_API_KEY") ?: ($OPENAI_API_KEY ?? ""));
    $model = (string) (getenv("OPENAI_MODEL") ?: ($OPENAI_MODEL ?? "gpt-4o-mini"));
    $baseUrl = (string) (getenv("OPENAI_BASE_URL") ?: "https://api.openai.com");

    if ($apiKey === "") {
        $fb = fallback_outline($prompt);
        return [$fb[0], $fb[1], $fb[2], "fallback"];
    }

    $system = "You help creators design educational games. Respond with ONLY valid JSON.";
    $user = "Creator request:\n" . $prompt . "\n\n"
        . "Return JSON with keys: title (string), summary (string). "
        . "summary should be a short outline (5-10 lines).";

    try {
        $resp = openai_chat($apiKey, $model, [
            ["role" => "system", "content" => $system],
            ["role" => "user", "content" => $user],
        ], $baseUrl);

        $content = (string)($resp["choices"][0]["message"]["content"] ?? "");
        $content = strip_code_fences($content);
        $parsed = json_decode($content, true);

        if (is_array($parsed) && isset($parsed["title"]) && isset($parsed["summary"])) {
            $title = trim((string) $parsed["title"]);
            $summary = trim((string) $parsed["summary"]);
            if ($title !== "" && $summary !== "") {
                return [$title, $summary, $content, "openai"];
            }
        }

        // If the model didn't return parseable JSON, keep the raw text.
        $text = trim($content);
        if ($text === "") {
            $fb = fallback_outline($prompt);
            return [$fb[0], $fb[1], $fb[2], "fallback"];
        }
        $title = "AI Game Idea";
        $summary = $text;
        return [$title, $summary, $content, "openai"];
    } catch (Throwable $e) {
        $fallback = fallback_outline($prompt);
        $raw = "OpenAI error: " . $e->getMessage();
        return [$fallback[0], $fallback[1], $raw, "fallback"];
    }
}

if (!isset($_SESSION["user_id"])) {
    json_error(401, "Please login first.");
}
if (($_SESSION["user_role"] ?? "learner") !== "creator") {
    json_error(403, "Creators only.");
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_error(405, "POST required.");
}

$rawBody = file_get_contents("php://input");
$payload = json_decode($rawBody ?: "{}", true);
if (!is_array($payload)) {
    $payload = [];
}
$prompt = trim((string)($payload["prompt"] ?? ($_POST["prompt"] ?? "")));

if ($prompt === "") {
    json_error(400, "Please enter what you want the game to do.");
}
if (strlen($prompt) > 4000) {
    json_error(400, "Request is too long.");
}

$creatorId = (int) $_SESSION["user_id"];
$gen = generate_outline($prompt);
$title = (string) $gen[0];
$summary = (string) $gen[1];
$rawAi = $gen[2];
$provider = (string) ($gen[3] ?? "fallback");
$rawAiToStore = $rawAi === null ? null : (string) $rawAi;

$stmt = $conn->prepare("INSERT INTO creator_game_requests (creator_id, prompt, ai_title, ai_summary, ai_raw) VALUES (?, ?, ?, ?, ?)");
if (!$stmt) {
    json_error(500, "Database error.");
}
$stmt->bind_param("issss", $creatorId, $prompt, $title, $summary, $rawAiToStore);

if (!$stmt->execute()) {
    $stmt->close();
    json_error(500, "Failed to save your request.");
}

$newId = (int) $conn->insert_id;
$stmt->close();

echo json_encode([
    "ok" => true,
    "provider" => $provider,
    "request" => [
        "id" => $newId,
        "prompt" => $prompt,
        "ai_title" => $title,
        "ai_summary" => $summary,
        "created_at" => date("c"),
    ],
], JSON_UNESCAPED_UNICODE);
exit;
?>
