<?php
// Include this file inside any dashboard-area page after session_start()
// and the auth guard. It expects a $currentPage variable to be set
// by the including page so it knows which link to highlight.
$currentPage = $currentPage ?? '';

$navItems = [
    'faculty-profile.php' => 'Faculty Profile',
    'faculty-workload.php' => 'Faculty Workload',
    'btech-projects-guided.php' => 'B.Tech Projects Guided',
    'mtech-projects-guided.php' => 'M.Tech Projects Guided',
    'phd-projects-guided.php' => 'Ph.D Projects Guided',
    'research-publication.php' => 'Research Publication',
    'expert-talk.php' => 'Expert Talk Delivered',
    'sponsored-projects.php' => 'Sponsored Projects',
    'patent-innovation.php' => 'Patent & Innovation',
    'consultancy-projects.php' => 'Consultancy / Testing Projects',
    'awards-honors.php' => 'Award & Honors',
    'book-published.php' => 'Book Published',
    'book-chapter.php' => 'Book Chapter',
    'fellowship-scholarship.php' => 'Fellowship / Scholarship',
    'conference-organized.php' => 'Events Organized',
    'events-attended.php' => 'Events Attended',
    'research-projects.php' => 'Research Projects',
    'grants-fetched.php' => 'Grants Fetched',
    'interaction-outside-world.php' => 'Interaction with Outside World',
    'professional-bodies.php' => 'Professional Bodies',
];
?>
<aside class="sidebar">
    <ul class="sidebar-nav">
        <?php foreach ($navItems as $href => $label): ?>
            <li>
                <a href="<?= $href ?>" class="<?= $currentPage === $href ? 'active' : '' ?>">
                    <span>
                        <?= htmlspecialchars($label) ?>
                    </span>
                    <span class="chevron">&rsaquo;</span>
                </a>
            </li>
        <?php endforeach; ?>

        <?php if (($role ?? '') === 'admin'): ?>
            <li style="border-top: 3px solid var(--gold); margin-top: 4px;">
                <a href="/admin/admin-dashboard.php"
                    class="<?= $currentPage === 'admin-publications.php' ? 'active' : '' ?>" style="font-weight:700;">
                    <span>⚙ Admin Panel</span>
                    <span class="chevron">&rsaquo;</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</aside>