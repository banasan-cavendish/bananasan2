<?php
require_once "config.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = $_GET["error"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Learning Quest</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page">
        <section class="left">
            <div class="game-wrap">
                <span class="tag">Create Account</span>
                <h1>Learning Quest</h1>
                <p class="subtitle">Start your student journey with interactive quizzes for Math, Science, and English.</p>
            </div>
        </section>
        <section class="right">
            <div class="card">
                <h2>Student Registration</h2>
                <p>Create your free account.</p>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="register_process.php" method="POST">
                    <div class="field">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" minlength="6" required>
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                    </div>
                    <button type="submit">Register</button>
                </form>
                <p class="helper">Already registered? <a href="login.php">Login here</a></p>
            </div>
        </section>
    </div>
</body>
</html>
