<?php
$PAGE_TITLE = $PAGE_TITLE ?? 'Home';
$flash = get_flash();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>assets/avatar.php?n=H&amp;s=64&amp;v=2">
    <title><?= e($PAGE_TITLE) ?> &middot; <?= e(APP_SHORT) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
    <script>
    const BASE_URL = "<?= BASE_URL ?>";
    </script>
</head>

<body class="public-body">

    <nav class="navbar navbar-expand-lg public-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>index.php">
                <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
                <?= e(APP_SHORT) ?>
            </a>
            <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navMain" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>jobs.php">Jobs</a></li>
                    <?php if (logged_in('student')): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/dashboard.php">
                            <i class="fa-solid fa-gauge-high me-1"></i>Student Panel</a></li>
                    <?php elseif (logged_in('company')): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>company/dashboard.php">
                            <i class="fa-solid fa-gauge-high me-1"></i>Company Panel</a></li>
                    <?php elseif (logged_in('admin')): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/dashboard.php">
                            <i class="fa-solid fa-gauge-high me-1"></i>Admin Panel</a></li>
                    <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/login.php">
                            <i class="fa-solid fa-user-graduate me-1"></i>Student</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>company/login.php">
                            <i class="fa-solid fa-building me-1"></i>Company</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/login.php">
                            <i class="fa-solid fa-user-shield me-1"></i>Admin</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-brand btn-sm px-3"
                            href="<?= BASE_URL ?>student/register.php">Register Now</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>