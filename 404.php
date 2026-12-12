<?php
require_once __DIR__ . '/includes/init.php';
$PAGE_TITLE = 'Page Not Found';
include __DIR__ . '/includes/public_top.php'; ?>
<div class="container text-center py-5 my-5">
    <i class="fa-solid fa-triangle-exclamation fa-4x text-brand mb-3"></i>
    <h1 class="fw-bold">404 &mdash; Page Not Found</h1>
    <p class="meta">The page you requested does not exist.</p>
    <a href="<?= BASE_URL ?>index.php" class="btn btn-brand">Back to Home</a>
</div>
<?php include __DIR__ . '/includes/public_bottom.php'; ?>