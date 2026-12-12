<?php
require_once __DIR__ . '/../includes/init.php';
if (logged_in('admin')) redirect(BASE_URL . 'admin/dashboard.php');

if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    $pass  = $_POST['password'] ?? '';
    if ($email === '' || $pass === '') json_out(false, 'Please enter your email and password.');

    $st = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();
    if (!$user || !verify_password($pass, $user['password'])) json_out(false, 'Invalid email or password.');

    upgrade_password($pdo, 'admins', (int) $user['id'], $pass, $user['password']);
    login_user('admin', [
        'id' => (int) $user['id'],
        'name' => $user['full_name'],
        'email' => $user['email'],
        'photo' => $user['profile_photo'] ?? null,
    ]);
    set_flash('success', 'Welcome back, ' . $user['full_name'] . '.');
    json_out(true, 'Login successful.', ['redirect' => BASE_URL . 'admin/dashboard.php']);
}

$PAGE_TITLE = 'Admin Login';
include __DIR__ . '/../includes/public_top.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="auth-icon"><i class="fa-solid fa-user-shield"></i></div>
            <h4 class="fw-bold mb-1">Administrator Login</h4>
            <p class="meta mb-0">Placement cell control panel.</p>
        </div>
        <form class="ajax-form needs-validation" method="post" novalidate action="<?= BASE_URL ?>admin/login.php">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label required">Email</label>
                <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                    <input class="form-control" type="email" name="email" value="admin@gmail.com" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label required">Password</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fa-solid fa-lock"></i>
                    </span>

                    <input class="form-control" type="password" name="password" id="pw" required>

                    <button class="btn btn-outline-secondary" type="button"
                        onclick="const p=document.getElementById('pw'); p.type = p.type === 'password' ? 'text' : 'password'; this.querySelector('i').classList.toggle('fa-eye'); this.querySelector('i').classList.toggle('fa-eye-slash');">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button class="btn btn-brand w-100 btn-lg"><i class="fa-solid fa-right-to-bracket me-2"></i>Login</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/public_bottom.php'; ?>