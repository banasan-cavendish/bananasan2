<?php
require_once "config.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
$selectedRole = in_array($_GET["role"] ?? "learner", ["learner", "creator"]) ? $_GET["role"] : "learner";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BrainArcade</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page">
        <section class="left">
            <div class="game-wrap">
                <span class="tag">Welcome Back</span>
                <h1>BrainArcade</h1>
                <p class="subtitle">Log in to continue your learning game and improve your lesson understanding.</p>
            </div>
        </section>
        <section class="right">
            <div class="card">
                <h2><?php echo $selectedRole === "creator" ? "Creator Login" : "Student Login"; ?></h2>
                <p>Enter your account details.</p>

                <div class="role-selection">
                    <button type="button" class="role-btn" data-role="learner">Learner</button>
                    <button type="button" class="role-btn" data-role="creator">Creator</button>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form id="loginForm" action="login_process.php" method="POST">
                    <input type="hidden" name="role" id="roleInput" value="<?php echo htmlspecialchars($selectedRole); ?>">
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button id="loginBtn" type="submit">Login</button>
                </form>
                <p class="helper">No account yet? <a href="register.php">Register here</a></p>
            </div>
        </section>
    </div>

    <div id="loginLoading" class="loading-overlay" aria-hidden="true">
        <div class="loading-card">
            <h2>Welcome</h2>
            <p>Lets start improving your mind</p>
            <div class="loading-progress" aria-hidden="true">
                <span class="loading-progress-bar"></span>
            </div>
            <div class="loading-dots" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>

    <script>
        const loginForm = document.getElementById("loginForm");
        const loginBtn = document.getElementById("loginBtn");
        const loginLoading = document.getElementById("loginLoading");
        const roleInput = document.getElementById("roleInput");
        const roleButtons = document.querySelectorAll(".role-btn");
        const roleHeading = document.querySelector("h2");
        let loginSubmitting = false;

        function setRole(role) {
            roleInput.value = role;
            roleButtons.forEach((btn) => {
                btn.classList.toggle("active", btn.dataset.role === role);
            });
            roleHeading.textContent = role === "creator" ? "Creator Login" : "Student Login";
        }

        roleButtons.forEach((btn) => {
            btn.addEventListener("click", () => setRole(btn.dataset.role));
        });

        setRole("<?php echo htmlspecialchars($selectedRole); ?>");

        loginForm.addEventListener("submit", (e) => {
            if (loginSubmitting) return;
            e.preventDefault();
            loginLoading.classList.add("active");
            loginLoading.setAttribute("aria-hidden", "false");
            loginBtn.disabled = true;
            loginBtn.textContent = "Loading...";

            setTimeout(() => {
                loginSubmitting = true;
                loginForm.submit();
            }, 3000);
        });
    </script>
</body>
</html>
