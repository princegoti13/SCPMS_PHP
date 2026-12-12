<?php
require_once __DIR__ . '/../includes/init.php';

if (logged_in('student')) redirect(BASE_URL . 'student/dashboard.php');

if (is_post()) {
    csrf_verify();
    handle_login_password_reset(
        $pdo,
        'students',
        'Your account is inactive. Please contact the placement administrator.'
    );
    $email = strtolower(post('email'));
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') json_out(false, 'Please enter your email and password.');
    if (!valid_email($email))          json_out(false, 'Please enter a valid email address.');

    $st = $pdo->prepare("SELECT * FROM students WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();

    if (!$user || !verify_password($pass, $user['password'])) {
        json_out(false, 'Invalid email or password.');
    }
    if ($user['account_status'] !== 'Active') {
        json_out(false, 'Your account is inactive. Please contact the placement administrator.');
    }
    upgrade_password($pdo, 'students', (int) $user['id'], $pass, $user['password']);

    login_user('student', [
        'id' => (int) $user['id'],
        'name' => $user['full_name'],
        'email' => $user['email'],
        'photo' => $user['profile_photo'],
    ]);

    $redirect = q('redirect');
    $target   = ($redirect !== '' && !preg_match('#^(https?:)?//#', $redirect))
        ? BASE_URL . ltrim($redirect, '/')
        : BASE_URL . 'student/dashboard.php';

    set_flash('success', 'Welcome back, ' . $user['full_name'] . '.');
    json_out(true, 'Login successful.', ['redirect' => $target]);
}

$PAGE_TITLE = 'Student Login';
include __DIR__ . '/../includes/public_top.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="auth-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <h4 class="fw-bold mb-1">Student Login</h4>
            <p class="meta mb-0">Access your dashboard, jobs and applications.</p>
        </div>

        <form class="ajax-form needs-validation" method="post" novalidate
            action="<?= BASE_URL ?>student/login.php?redirect=<?= urlencode(q('redirect')) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label required">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                    <input class="form-control" type="email" name="email" required autofocus>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label required">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input class="form-control" type="password" name="password" id="pw" required>
                    <button class="btn btn-outline-secondary" type="button"
                        onclick="const p=document.getElementById('pw'),i=this.querySelector('i');p.type=p.type==='password'?'text':'password';i.classList.toggle('fa-eye');i.classList.toggle('fa-eye-slash');">
                        <i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="text-end mb-3">
                <a href="#" class="small fw-semibold" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                    Forgot Password?</a>
            </div>
            <button class="btn btn-brand w-100 btn-lg"><i class="fa-solid fa-right-to-bracket me-2"></i>Login</button>
            <p class="text-center meta mt-3 mb-0">
                New student? <a href="<?= BASE_URL ?>student/register.php">Register here</a>
            </p>
        </form>
    </div>
</div>
<?php
$pwModalAction = BASE_URL . 'student/login.php';
$pwModalTitle  = 'Student Password Reset';
include __DIR__ . '/../includes/login_password_modal.php';
include __DIR__ . '/../includes/public_bottom.php';
?>