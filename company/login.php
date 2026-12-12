<?php
require_once __DIR__ . '/../includes/init.php';
if (logged_in('company')) redirect(BASE_URL . 'company/dashboard.php');

if (is_post()) {
    csrf_verify();
    handle_login_password_reset(
        $pdo,
        'companies',
        'Your company account is inactive. Please contact the administrator.'
    );
    $email = strtolower(post('email'));
    $pass  = $_POST['password'] ?? '';
    if ($email === '' || $pass === '') json_out(false, 'Please enter your email and password.');
    if (!valid_email($email))          json_out(false, 'Please enter a valid email address.');

    $st = $pdo->prepare("SELECT * FROM companies WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();

    if (!$user || !verify_password($pass, $user['password'])) json_out(false, 'Invalid email or password.');
    if ($user['account_status'] !== 'Active')
        json_out(false, 'Your company account is inactive. Please contact the administrator.');

    upgrade_password($pdo, 'companies', (int) $user['id'], $pass, $user['password']);
    login_user('company', [
        'id' => (int) $user['id'],
        'name' => $user['company_name'],
        'email' => $user['email'],
        'photo' => $user['company_logo'],
    ]);
    set_flash('success', 'Welcome back, ' . $user['company_name'] . '.');
    json_out(true, 'Login successful.', ['redirect' => BASE_URL . 'company/dashboard.php']);
}

$PAGE_TITLE = 'Company Login';
include __DIR__ . '/../includes/public_top.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="auth-icon"><i class="fa-solid fa-building"></i></div>
            <h4 class="fw-bold mb-1">Company Login</h4>
            <p class="meta mb-0">Manage your job posts and applicants.</p>
        </div>
        <form class="ajax-form needs-validation" method="post" novalidate action="<?= BASE_URL ?>company/login.php">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label required">Email</label>
                <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                    <input class="form-control" type="email" name="email" required autofocus>
                </div>
            </div>

            <div class="mb-2">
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
            <div class="text-end mb-3">
                <a href="#" class="small fw-semibold" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                    Forgot Password?</a>
            </div>

            <button class="btn btn-brand w-100 btn-lg"><i class="fa-solid fa-right-to-bracket me-2"></i>Login</button>
            <p class="text-center meta mt-3 mb-0">New company?
                <a href="<?= BASE_URL ?>company/register.php">Register here</a>
            </p>
        </form>
    </div>
</div>
<?php
$pwModalAction = BASE_URL . 'company/login.php';
$pwModalTitle  = 'Company Password Reset';
include __DIR__ . '/../includes/login_password_modal.php';
include __DIR__ . '/../includes/public_bottom.php';
?>