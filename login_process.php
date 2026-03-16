<?php
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: login.php?error=Email and password are required.");
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $stmt->close();
    header("Location: login.php?error=Invalid email or password.");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

if (!password_verify($password, $user["password"])) {
    header("Location: login.php?error=Invalid email or password.");
    exit;
}

$_SESSION["user_id"] = (int) $user["id"];
$_SESSION["user_name"] = $user["name"];
$_SESSION["user_email"] = $user["email"];

$role = in_array($_POST["role"] ?? "learner", ["learner", "creator"]) ? $_POST["role"] : "learner";
$_SESSION["user_role"] = $role;

if ($role === "creator") {
    header("Location: creator_dashboard.php");
} else {
    header("Location: dashboard.php");
}
exit;
?>
