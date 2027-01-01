<?php
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminNavItems = [
    [
        'label' => 'New registration',
        'href' => '../index.php',
        'pages' => [],
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>'
    ],
    [
        'label' => 'Registrations',
        'href' => 'view_registrations.php',
        'pages' => ['view_registrations.php', 'profile.php'],
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" /></svg>'
    ],
    [
        'label' => 'Attendance',
        'href' => 'attendance.php',
        'pages' => ['attendance.php'],
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18M8 15l2.5 2.5L16 12" /></svg>'
    ],
    [
        'label' => 'Event management',
        'href' => 'events.php',
        'pages' => ['events.php', 'event_settings.php'],
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01" /></svg>'
    ]
];

$renderAdminLinks = static function () use ($adminNavItems, $currentAdminPage) {
    foreach ($adminNavItems as $item) {
        $isActive = in_array($currentAdminPage, $item['pages'], true);
        ?>
        <a class="nav-link<?= $isActive ? ' active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
            <?= $item['icon'] ?>
            <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($isActive): ?><span class="admin-nav-current" aria-hidden="true"></span><?php endif; ?>
        </a>
        <?php
    }
};
?>
<script src="../assets/js/ui-feedback.js" defer></script>
<nav class="navbar navbar-expand-lg navbar-light bg-light shadow-lg border-bottom admin-topbar">
    <div class="container-fluid">
        <button class="btn admin-menu-toggle d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar" aria-controls="offcanvasSidebar" aria-label="Open admin menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
            <span>Menu</span>
        </button>

        <a class="navbar-brand admin-brand" href="view_registrations.php">
            <span class="admin-brand-mark" aria-hidden="true">RL</span>
            <span class="admin-brand-copy">
                <strong>Revival Labourers</strong>
                <small>Admin workspace</small>
            </span>
        </a>

        <div class="d-flex align-items-center gap-2 ms-auto">
            <span class="admin-user-label">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" /></svg>
                <span>Administrator</span>
            </span>
            <a class="admin-logout" href="logout.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
                <span>Sign out</span>
            </a>
        </div>
    </div>
</nav>
