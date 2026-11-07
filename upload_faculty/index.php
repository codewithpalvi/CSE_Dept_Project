<?php
session_start();
require_once 'config.php';

// If already logged in, skip straight to the right dashboard
if (!empty($_SESSION['user']['uid'])) {
    $conn = getDbConnection();
    $stmt = $conn->prepare('SELECT role FROM users WHERE uid = ?');
    $stmt->bind_param('s', $_SESSION['user']['uid']);
    $stmt->execute();
    $result = $stmt->get_result();
    $role = 'faculty';
    if ($row = $result->fetch_assoc()) {
        $role = $row['role'];
    }
    $stmt->close();
    $conn->close();
    header('Location: ' . ($role === 'admin' ? '/admin/admin-dashboard.php' : 'dashboard.php'));
    exit;
}

// Grab a login error passed back from auth.php, if any
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | GNDEC Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="topbar">
        <div class="marquee-box">
            <div class="marquee-track">
                <span>Guru Nanak Dev Engineering College, Ludhiana — CSE Faculty Portal</span>
                <span class="dot">&bull;</span>
                <span>Department of Computer Science &amp; Engineering</span>
                <span class="dot">&bull;</span>
                <span>Faculty records: publications, projects &amp; achievements</span>
            </div>
        </div>
        <img src="https://www.3d-grenzenlos.de/wp/wp-content/uploads/2017/12/guru-nanak-dev-college.png"
            alt="GNDEC Logo" class="logo">
    </header>

    <main class="auth-wrap">
        <section class="auth-card">
            <h1>Sign in</h1>

            <?php if ($error): ?>
                <div class="alert" id="serverError">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="auth.php" method="POST" autocomplete="on">

                <div class="field">
                    <label for="uid">UID</label>
                    <input type="text" id="uid" name="uid" placeholder="Enter your UID" required
                        autocomplete="username">
                    <span class="field-error" id="uidError"></span>
                </div>


                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required
                            autocomplete="current-password">
                        <button type="button" class="toggle-pass" id="togglePass"
                            aria-label="Show password">Show</button>
                    </div>
                    <span class="field-error" id="passwordError"></span>
                </div>

                <div class="row-between">
                    <label class="remember">
                        <input type="checkbox" name="remember" id="remember" value="1">
                        <span>Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn-primary" id="submitBtn">Sign in</button>
            </form>
        </section>
    </main>

    <footer class="foot-note">
        &copy;
        <?= date('Y') ?> Guru Nanak Dev Engineering College, Ludhiana
    </footer>

    <script src="script.js"></script>
</body>

</html>