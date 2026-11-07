<?php
session_start();
require_once 'config.php';

$message = '';
$resetLink = '';
$isError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $isError = true;
    } else {
        $uid = strstr($email, '@', true) ?: $email;

        $conn = getDbConnection();
        $stmt = $conn->prepare('SELECT uid FROM users WHERE uid = ? OR email = ?');
        $stmt->bind_param('ss', $uid, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $found = $result->fetch_assoc();
        $stmt->close();

        if ($found) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 30 * 60); // valid 30 minutes

            $insert = $conn->prepare(
                'INSERT INTO password_resets (uid, token, expires_at) VALUES (?, ?, ?)'
            );
            $insert->bind_param('sss', $found['uid'], $token, $expiresAt);
            $insert->execute();
            $insert->close();

            $resetLink = 'http://' . $_SERVER['HTTP_HOST'] . '/reset-password.php?token=' . $token;
            $message = 'A reset link has been generated for your account.';

            // --- Real email sending would go here in production, e.g.: ---
            // mail($email, 'Reset your CSE Faculty Portal password', "Click to reset: $resetLink");
            // For local development (no SMTP configured), the link is shown
            // directly on screen below instead of being emailed.
        } else {
            $isError = true;
            $message = 'This email is not registered with the CSE Faculty Portal.';
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="topbar">
        <img src="https://www.3d-grenzenlos.de/wp/wp-content/uploads/2017/12/guru-nanak-dev-college.png"
            alt="GNDEC Logo" class="logo">
    </header>

    <main class="auth-wrap">
        <section class="auth-card">
            <h1>Forgot Password</h1>
            <p class="subtitle" style="margin-top:6px;">Enter your registered email and we'll help you reset your
                password.</p>

            <?php if ($message): ?>
                <div class="alert" <?= $isError ? '' : 'style="background:#eafaf1;color:#1e7e45;border:1px solid #bdeacb;"' ?>><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($resetLink): ?>
                <div
                    style="margin:16px 0; padding:14px; background:#f0f3f8; border:1px solid var(--border); border-radius:8px; word-break:break-all;">
                    <p style="font-size:12px; color:var(--muted); margin-bottom:6px;">Reset link (valid 30 minutes) — in
                        production this would be emailed instead:</p>
                    <a href="<?= htmlspecialchars($resetLink) ?>"
                        style="color:var(--navy); font-weight:600; font-size:13px;"><?= htmlspecialchars($resetLink) ?></a>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate style="margin-top:18px;">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="you@gndec.ac.in" required>
                </div>
                <button type="submit" class="btn-primary">Send Reset Link</button>
            </form>

            <p style="text-align:center; margin-top:18px; font-size:13px;">
                <a href="index.php" class="forgot-link">&larr; Back to Sign in</a>
            </p>
        </section>
    </main>

    <footer class="foot-note">
        &copy; <?= date('Y') ?> Guru Nanak Dev Engineering College, Ludhiana
    </footer>

</body>

</html>