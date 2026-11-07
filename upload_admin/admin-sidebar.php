<?php
$currentPage = $currentPage ?? '';

$adminNavItems = [
    'admin-dashboard.php' => 'Dashboard',
    'admin-records.php' => 'Document Records',
    'admin-faculty-profiles.php' => 'Faculty Profile',
    'admin-faculty-workload.php' => 'Faculty Workload',
    'admin-btech-projects.php' => 'B.Tech Projects Guided',
    'admin-mtech-projects.php' => 'M.Tech Projects Guided',
    'admin-phd-projects.php' => 'Ph.D Projects Guided',
    'admin-publications.php' => 'Research Publication',
    'admin-expert-talks.php' => 'Expert Talk Delivered',
    'admin-sponsored-projects.php' => 'Sponsored Projects',
    'admin-patents.php' => 'Patent & Innovation',
    'admin-consultancy-projects.php' => 'Consultancy / Testing Projects',
    'admin-awards.php' => 'Award & Honors',
    'admin-book-published.php' => 'Book Published',
    'admin-book-chapters.php' => 'Book Chapter',
    'admin-fellowship-scholarship.php' => 'Fellowship / Scholarship',
    'admin-conference-organized.php' => 'Events Organized',
    'admin-events-attended.php' => 'Events Attended',
    'admin-research-projects.php' => 'Research Projects',
    'admin-grants-fetched.php' => 'Grants Fetched',
    'admin-interactions.php' => 'Interaction with Outside World',
    'admin-professional-bodies.php' => 'Professional Bodies',
];
?>
<aside class="sidebar">
    <div
        style="padding: 12px 18px 6px; font-size: 0.72rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px;">
        Admin Panel
    </div>
    <ul class="sidebar-nav">
        <?php foreach ($adminNavItems as $file => $label): ?>
            <li>
                <a href="<?= $file ?>" class="<?= ($currentPage === $file) ? 'active' : '' ?>">
                    <span>
                        <?= htmlspecialchars($label) ?>
                    </span>
                    <span class="chevron">&rsaquo;</span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</aside>