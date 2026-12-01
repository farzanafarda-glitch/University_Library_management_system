<?php
require_once __DIR__ . '/auth.php';

$pageTitle    = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$active       = $active ?? '';

$navGroups = [
    'Overview' => [
        ['dashboard', 'modules/dashboard.php', 'Dashboard', 'bi-grid-1x2'],
    ],
    'Library Catalog' => [
        ['books', 'modules/books.php', 'Books', 'bi-book'],
        ['authors', 'modules/authors.php', 'Authors', 'bi-person-badge'],
        ['publishers', 'modules/publishers.php', 'Publishers', 'bi-building'],
    ],
    'Circulation' => [
        ['members', 'modules/members.php', 'Members', 'bi-people'],
        ['borrowing', 'modules/borrowing.php', 'Borrowing', 'bi-arrow-left-right'],
        ['reservations', 'modules/reservations.php', 'Reservations', 'bi-bookmark'],
        ['fines', 'modules/fines.php', 'Fines', 'bi-cash-coin'],
    ],
    'Database Tasks' => [
        ['er-diagram', 'modules/er-diagram.php', 'Task 1 · ER Diagram', 'bi-diagram-3'],
        ['queries', 'modules/queries.php', 'Task 2 · SQL Queries', 'bi-code-slash'],
        ['triggers', 'modules/triggers.php', 'Task 2 · Triggers', 'bi-lightning'],
        ['access-control', 'modules/access-control.php', 'Task 2 · Access Control', 'bi-shield-lock'],
        ['recovery', 'modules/recovery.php', 'Task 3 · RAID Recovery', 'bi-hdd-stack'],
        ['normalization', 'modules/normalization.php', 'Task 4 · Normalization', 'bi-list-check'],
        ['indexing', 'modules/indexing.php', 'Task 5 · Indexing', 'bi-diagram-2'],
    ],
    'System' => [
        ['profile', 'modules/profile.php', 'My Profile', 'bi-person-circle'],
    ],
];
if (isLoggedIn() && hasRole(['Admin'])) {
    $navGroups['System'][] = ['setup', 'setup.php', 'Database Setup', 'bi-database'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_SHORT) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/icons.css">
</head>
<body>
<div class="app-shell">

    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-mark">UL</div>
            <div class="brand-text">
                <strong><?= e(APP_SHORT) ?></strong>
                <span>Library Database System</span>
            </div>
        </div>

        <nav class="side-nav">
            <?php foreach ($navGroups as $groupName => $items): ?>
                <div class="nav-group">
                    <div class="nav-group-title"><?= e($groupName) ?></div>
                    <?php foreach ($items as [$key, $href, $label, $icon]): ?>
                        <a href="<?= BASE_URL ?>/<?= e($href) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>">
                            <span class="nav-icon"><i class="bi <?= e($icon) ?>"></i></span>
                            <span><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <div class="version">CSE 303 · Mini Project · v<?= e(APP_VERSION) ?></div>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">☰</button>
            <div class="topbar-title">
                <h1><?= e($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?>
                    <p><?= e($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>
            <div class="topbar-actions">
                <span class="role-pill"><?= e(userRole() ?: 'Guest') ?></span>
                <div class="user-menu">
                    <div class="avatar"><?= e(strtoupper(substr(currentUser()['name'] ?? 'U', 0, 1))) ?></div>
                    <div class="user-info">
                        <strong><?= e(currentUser()['name'] ?? 'Guest') ?></strong>
                        <span>@<?= e(currentUser()['username'] ?? 'guest') ?></span>
                    </div>
                </div>
                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
            </div>
        </header>

        <main class="content">
            <?php renderFlash(); ?>
