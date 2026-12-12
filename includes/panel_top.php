<?php

/**  Expected before include: $PAGE_TITLE, $ROLE, $ACTIVE, $USER (array) */
$ROLE       = $ROLE       ?? 'student';
$ACTIVE     = $ACTIVE     ?? '';
$PAGE_TITLE = $PAGE_TITLE ?? 'Dashboard';

$MENUS = [
    'student' => [
        ['dashboard',    'Dashboard',        'fa-gauge-high',  'dashboard.php'],
        ['jobs',         'Browse Jobs',      'fa-briefcase',   'jobs.php'],
        ['applications', 'My Applications',  'fa-paper-plane', 'applications.php'],
        ['profile',      'My Profile',       'fa-id-card',     'profile.php'],
        ['edit',         'Edit Profile',     'fa-user-pen',    'edit-profile.php'],
        ['skills',       'My Skills',        'fa-lightbulb',   'skills.php'],
        ['resume',       'Resume',           'fa-file-lines',  'resume.php'],
    ],
    'company' => [
        ['dashboard',    'Dashboard',        'fa-gauge-high',      'dashboard.php'],
        ['jobs',         'Manage Jobs',      'fa-briefcase',       'jobs.php'],
        ['post',         'Post New Job',     'fa-circle-plus',     'job-form.php'],
        ['applications', 'Applications',     'fa-users-viewfinder', 'applications.php'],
        ['profile',      'Company Profile',  'fa-building',        'profile.php'],
    ],
    'admin' => [
        ['dashboard',    'Dashboard',        'fa-gauge-high',    'dashboard.php'],
        ['students',     'Manage Students',  'fa-user-graduate', 'students.php'],
        ['companies',    'Manage Companies', 'fa-building',      'companies.php'],
        ['jobs',         'Manage Jobs',      'fa-briefcase',     'jobs.php'],
        ['approval',     'Job Approval',     'fa-clipboard-check', 'job-approval.php'],
        ['applications', 'Applications',     'fa-paper-plane',   'applications.php'],
        ['reports',      'Reports',          'fa-chart-pie',     'reports.php'],
    ],
];

$roleLabel = ucfirst($ROLE);
$userName  = $USER['name'] ?? $roleLabel;
$photoDir  = ['student' => 'students/photos', 'company' => 'companies/logos', 'admin' => 'admins'][$ROLE];
$userPhoto = avatar_url($USER['photo'] ?? null, $photoDir, $userName);
$flash     = get_flash();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?php
    $faviconLetter = [
        'student' => 'S',
        'company' => 'C',
        'admin'   => 'A'
    ][$ROLE] ?? 'H';
    ?>

    <link rel="icon" type="image/svg+xml"
        href="<?= BASE_URL ?>assets/avatar.php?n=<?= $faviconLetter ?>&amp;s=64&amp;v=2">
    <title><?= e($PAGE_TITLE) ?> &middot; <?= e(APP_SHORT) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
    <script>
    const BASE_URL = "<?= BASE_URL ?>";
    </script>
</head>

<body class="app-body role-<?= e($ROLE) ?>">

    <div class="app-shell">
        <aside class="app-sidebar" id="appSidebar">
            <div class="sidebar-brand">
                <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
                <span class="brand-text"><?= e(APP_SHORT) ?><small><?= e($roleLabel) ?> Panel</small></span>
                <button class="btn btn-sm sidebar-close d-lg-none" type="button" id="sidebarClose">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($MENUS[$ROLE] as [$key, $label, $icon, $file]): ?>
                <a class="nav-item-link<?= $ACTIVE === $key ? ' active' : '' ?>"
                    href="<?= BASE_URL . $ROLE . '/' . $file ?>">
                    <i class="fa-solid <?= $icon ?>"></i><span><?= e($label) ?></span>
                </a>
                <?php endforeach; ?>
                <div class="sidebar-divider"></div>
                <a class="nav-item-link" href="<?= BASE_URL ?>index.php" target="_blank">
                    <i class="fa-solid fa-globe"></i><span>Visit Website</span>
                </a>
                <a class="nav-item-link text-danger" href="<?= BASE_URL . $ROLE ?>/logout.php" data-logout>
                    <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
                </a>
            </nav>
        </aside>

        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <div class="app-main">
            <header class="app-topbar">
                <button class="btn topbar-toggle d-lg-none" type="button" id="sidebarToggle">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="topbar-title">
                    <h1><?= e($PAGE_TITLE) ?></h1>
                    <p class="d-none d-md-block"><?= e(APP_NAME) ?></p>
                </div>
                <div class="dropdown topbar-user">
                    <button class="btn user-btn dropdown-toggle" data-bs-toggle="dropdown" type="button">
                        <img src="<?= e($userPhoto) ?>" alt="avatar">
                        <span class="d-none d-sm-inline"><?= e($userName) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><span class="dropdown-item-text small text-muted"><?= e($roleLabel) ?> Account</span></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <?php if ($ROLE !== 'admin'): ?>
                        <li><a class="dropdown-item" href="<?= BASE_URL . $ROLE ?>/profile.php">
                                <i class="fa-solid fa-id-card me-2"></i>My Profile</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="<?= BASE_URL . $ROLE ?>/dashboard.php">
                                <i class="fa-solid fa-gauge-high me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL . $ROLE ?>/logout.php" data-logout>
                                <i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </header>

            <main class="app-content">