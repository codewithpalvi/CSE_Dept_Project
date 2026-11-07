<?php
if (!isset($user) && isset($_SESSION['user'])) {
    $user = $_SESSION['user'];
}

// Fallback to query users table if name is missing in session
if (empty($user['name']) && !empty($user['uid'])) {
    if (!isset($conn)) {
        require_once __DIR__ . '/config.php';
        $conn = getDbConnection();
        $needClose = true;
    }
    $uStmt = $conn->prepare("SELECT name, email FROM users WHERE uid = ?");
    if ($uStmt) {
        $uStmt->bind_param("s", $user['uid']);
        $uStmt->execute();
        $uRes = $uStmt->get_result()->fetch_assoc();
        if ($uRes) {
            $user['name'] = $uRes['name'];
            $user['email'] = $uRes['email'];
        }
        $uStmt->close();
    }
    if (!empty($needClose)) {
        $conn->close();
    }
}

// If still empty, format from email (e.g. palak@gndec.ac.in -> Palak)
$rawName = trim($user['name'] ?? '');
if ($rawName === '' && !empty($user['email'])) {
    $emailPrefix = explode('@', $user['email'])[0];
    $rawName = ucwords(str_replace(['.', '_', '-'], ' ', $emailPrefix));
}

if ($rawName !== '') {
    $welcomeText = 'Welcome, ' . htmlspecialchars($rawName) . ' (faculty)';
    $profileName = htmlspecialchars($rawName);
} else {
    $welcomeText = 'Welcome (faculty)';
    $profileName = 'Faculty Member';
}
$facultyEmail = htmlspecialchars($user['email'] ?? '');
?>
<header class="topbar"
    style="display:flex; justify-content:space-between; align-items:center; padding:10px 32px; background:#fff; border-bottom:1px solid #dde2ea; position:relative; z-index:1000;">
    <!-- Left: GNDEC Logo & Brand Title -->
    <div style="display:flex; align-items:center; gap:12px;">
        <img src="https://www.3d-grenzenlos.de/wp/wp-content/uploads/2017/12/guru-nanak-dev-college.png"
            alt="GNDEC Logo" style="height:42px; width:auto; object-fit:contain; display:block;">
        <span
            style="font-family:'Poppins',sans-serif; font-weight:600; color:#0c1c34; font-size:1.05rem; letter-spacing:-0.2px;">
            CSE Faculty Portal
        </span>
    </div>

    <!-- Right: Welcome Text + Circular Profile Avatar -->
    <div style="display:flex; align-items:center; gap:14px;">
        <span style="font-size:14px; color:#1c2430; font-family:'Inter',sans-serif; font-weight:500;">
            <?= $welcomeText ?>
        </span>

        <div class="header-profile-menu-container" style="position:relative;">
            <button type="button" id="facultyProfileIconBtn" onclick="toggleFacultyProfileMenu(event)"
                aria-label="User Profile"
                style="width:38px; height:38px; border-radius:50%; background:#e2e8f0; border:2px solid transparent; display:flex; align-items:center; justify-content:center; cursor:pointer; padding:0; outline:none; transition:all 0.15s ease;">
                <svg style="width:22px; height:22px; color:#556376; display:block;" viewBox="0 0 24 24"
                    fill="currentColor">
                    <path
                        d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z" />
                </svg>
            </button>

            <!-- Hidden Profile Card -->
            <div id="facultyProfileCard"
                style="display:none; position:absolute; right:0; top:calc(100% + 10px); width:230px; background:#ffffff; border-radius:14px; box-shadow:0 10px 30px rgba(0,0,0,0.18); border:1px solid #e2e8f0; padding:16px; box-sizing:border-box; z-index:99999; text-align:center;">

                <div
                    style="width:50px; height:50px; border-radius:50%; background:#e2e8f0; display:flex; align-items:center; justify-content:center; margin:0 auto 10px;">
                    <svg style="width:28px; height:28px; color:#64748b;" viewBox="0 0 24 24" fill="currentColor">
                        <path
                            d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z" />
                    </svg>
                </div>

                <div
                    style="font-family:'Poppins',sans-serif; font-size:14px; font-weight:600; color:#0c1c34; line-height:1.2; margin-bottom:3px;">
                    <?= $profileName ?>
                </div>
                <div style="font-size:11.5px; color:#64748b; margin-bottom:12px; word-break:break-all;">
                    <?= $facultyEmail ?: 'faculty@gndec.ac.in' ?>
                </div>

                <hr style="border:none; border-top:1px solid #eef2f6; margin:0 0 12px 0;">

                <a href="logout.php"
                    style="display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:8px 0; border-radius:8px; background:#fff; border:1.5px solid #fca5a5; color:#dc2626; font-size:13px; font-weight:600; font-family:'Poppins',sans-serif; text-decoration:none; box-sizing:border-box; transition:background 0.15s ease;"
                    onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='#fff'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" width="15" height="15">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    Sign out
                </a>
            </div>
        </div>
    </div>
</header>

<script>
    function toggleFacultyProfileMenu(event) {
        event.stopPropagation();
        const card = document.getElementById('facultyProfileCard');
        const btn = document.getElementById('facultyProfileIconBtn');
        if (!card) return;

        if (card.style.display === 'none' || card.style.display === '') {
            card.style.display = 'block';
            btn.style.borderColor = '#94a3b8';
            btn.style.background = '#cbd5e1';
        } else {
            card.style.display = 'none';
            btn.style.borderColor = 'transparent';
            btn.style.background = '#e2e8f0';
        }
    }

    document.addEventListener('click', function (e) {
        const card = document.getElementById('facultyProfileCard');
        const btn = document.getElementById('facultyProfileIconBtn');
        if (card && card.style.display === 'block') {
            if (!card.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
                card.style.display = 'none';
                btn.style.borderColor = 'transparent';
                btn.style.background = '#e2e8f0';
            }
        }
    });
</script>