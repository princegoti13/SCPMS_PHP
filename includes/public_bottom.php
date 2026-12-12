<footer class="public-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <h5 class="text-white"><i class="fa-solid fa-graduation-cap me-2"></i><?= e(APP_SHORT) ?></h5>
                <p class="mb-0"><?= e(APP_NAME) ?> &mdash; one platform that connects students,
                    recruiters and the placement cell.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="text-white">Quick Links</h6>
                <a href="<?= BASE_URL ?>index.php">Home</a>
                <a href="<?= BASE_URL ?>jobs.php">Browse Jobs</a>
                <a href="<?= BASE_URL ?>student/register.php">Student Register</a>
                <a href="<?= BASE_URL ?>company/register.php">Company Register</a>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="text-white">Login Portals</h6>
                <a href="<?= BASE_URL ?>student/login.php">Student Login</a>
                <a href="<?= BASE_URL ?>company/login.php">Company Login</a>
                <a href="<?= BASE_URL ?>admin/login.php">Admin Login</a>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <p class="small mb-0 text-center">&copy; <?= date('Y') ?> <?= e(APP_SHORT) ?>. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/app.js"></script>
<?php if (!empty($flash)): ?>
    <script>
        CP.toast('<?= e($flash['type']) ?>', <?= json_encode($flash['message']) ?>);
    </script>
<?php endif; ?>
</body>

</html>