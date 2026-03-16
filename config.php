<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "buto";

$conn = new mysqli($dbHost, $dbUser, $dbPass);

if ($conn->connect_error) {
    die("Database server connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$dbName`")) {
    die("Database creation failed: " . $conn->error);
}

if (!$conn->select_db($dbName)) {
    die("Database selection failed: " . $conn->error);
}

$createUsersTableSql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($createUsersTableSql)) {
    die("Users table setup failed: " . $conn->error);
}

$createCreatorRequestsTableSql = "
CREATE TABLE IF NOT EXISTS creator_game_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    creator_id INT NOT NULL,
    prompt TEXT NOT NULL,
    ai_title VARCHAR(255) NOT NULL,
    ai_summary TEXT NOT NULL,
    ai_raw MEDIUMTEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_creator_created (creator_id, created_at)
)";

if (!$conn->query($createCreatorRequestsTableSql)) {
    die("Creator requests table setup failed: " . $conn->error);
}

$createUserGameStreaksTableSql = "
CREATE TABLE IF NOT EXISTS user_game_streaks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    game_key VARCHAR(32) NOT NULL,
    best_streak INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_game (user_id, game_key),
    INDEX idx_game_best (game_key, best_streak)
)";

if (!$conn->query($createUserGameStreaksTableSql)) {
    die("User game streaks table setup failed: " . $conn->error);
}

// Optional AI config (safer than hardcoding keys in source control is using env vars,
// but this fallback helps local XAMPP setups).
if (!isset($OPENAI_API_KEY)) {
    $OPENAI_API_KEY = "";
}
if (!isset($OPENAI_MODEL)) {
    $OPENAI_MODEL = "gpt-4o-mini";
}
?>
