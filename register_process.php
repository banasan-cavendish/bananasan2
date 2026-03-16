<?php
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.php");
    exit;
}

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirm_password"] ?? "";

if ($name === "" || $email === "" || $password === "" || $confirmPassword === "") {
    header("Location: register.php?error=All fields are required.");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.php?error=Please use a valid email address.");
    exit;
}

if (strlen($password) < 6) {
    header("Location: register.php?error=Password must be at least 6 characters.");
    exit;
}

if ($password !== $confirmPassword) {
    header("Location: register.php?error=Passwords do not match.");
    exit;
}

$checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    $checkStmt->close();
    header("Location: register.php?error=Email already exists.");
    exit;
}
$checkStmt->close();

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$insertStmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$insertStmt->bind_param("sss", $name, $email, $hashedPassword);

if ($insertStmt->execute()) {
    $insertStmt->close();
    header("Location: login.php?success=Registration successful. Please login.");
    exit;
}

$insertStmt->close();
header("Location: register.php?error=Registration failed. Try again.");
exit;
?>
