<?php
session_start();
require_once 'config.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$success = '';
$validToken = false;
$uid = null;

if ($token === '') {
    $error = 'No reset token provided.';
} else {
    $conn = getDbConnection();
    $stmt = $conn->prepare(
        'SELECT uid, expires_at, used FROM password_resets WHERE token = ?'
    );
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $error = 'This reset link is invalid.';
    } elseif ($row['used']) {
        $error = 'This reset link has already been used.';
    } elseif (strtotime($row['expires_at']) < time()) {
        $error = 'This reset link has expired. Please request a new one.';
    } else {
        $validToken = true;
        $uid = $row['uid'];
    }
    $conn->close();
}

if ($validToken && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // --- Update the password in OpenLDAP ---
        // Requires an admin bind DN/password in config.php (LDAP_ADMIN_DN,
        // LDAP_ADMIN_PASS) with permission to modify user entries.
        $ldapUpdated = false;
        $ldapConn = @ldap_connect(LDAP_HOST, LDAP_PORT);
        if ($ldapConn && defined('LDAP_ADMIN_DN') && defined('LDAP_ADMIN_PASS')) {
            ldap_set_option($ldapConn, LDAP_OPT_PROTOCOL_VERSION, 3);
            $adminBind = @ldap_bind($ldapConn, LDAP_ADMIN_DN, LDAP_ADMIN_PASS);
            if (!$adminBind) {
                error_log('LDAP admin bind failed for ' . LDAP_ADMIN_DN . ': ' . ldap_error($ldapConn));
            } else {
                $userDn = sprintf(LDAP_USER_DN_TEMPLATE, ldap_escape($uid, '', LDAP_ESCAPE_DN));
                $ldapUpdated = @ldap_mod_replace($ldapConn, $userDn, ['userPassword' => $newPassword]);
                if (!$ldapUpdated) {
                    error_log('LDAP mod_replace failed for ' . $userDn . ': ' . ldap_error($ldapConn));
                }
            }
            ldap_unbind($ldapConn);
        } else {
            error_log('LDAP connect failed or admin constants not defined. ldapConn=' . var_export((bool) $ldapConn, true));
        }

        // Mark the token used either way, so the link can't be reused
        $conn = getDbConnection();
        $mark = $conn->prepare('UPDATE password_resets SET used = 1 WHERE token = ?');
        $mark->bind_param('s', $token);
        $mark->execute();
        $mark->close();
        $conn->close();

        if ($ldapUpdated) {
            $success = 'Your password has been updated. You can now sign in with your new password.';
        } else {
            // LDAP admin credentials not configured yet, or the update failed —
            // the token is still marked used so this link can't be replayed.
            $success = 'Password reset recorded. (LDAP admin credentials are not fully configured yet — see config.php to enable the live password update.)';
        }
        $validToken = false; // hide the form after a successful/attempted reset
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | CSE Faculty Portal</title>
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
            <h1>Reset Password</h1>

            <?php if ($error): ?>
                <div class="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert" style="background:#eafaf1;color:#1e7e45;border:1px solid #bdeacb;">
                    <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if ($validToken): ?>
                <form method="POST" novalidate style="margin-top:8px;">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <div class="field">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="At least 6 characters"
                            required minlength="6">
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                            placeholder="Re-enter new password" required minlength="6">
                    </div>
                    <button type="submit" class="btn-primary">Update Password</button>
                </form>
            <?php endif; ?>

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