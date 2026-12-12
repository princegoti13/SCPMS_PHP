<?php
require_once __DIR__ . '/../includes/init.php';
if (logged_in('company')) redirect(BASE_URL . 'company/dashboard.php');

if (is_post()) {
    csrf_verify();
    $name  = post('company_name');
    $email = strtolower(post('email'));
    $phone = post('phone');
    $pass  = $_POST['password'] ?? '';
    $cpass = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $phone === '' || $pass === '')
        json_out(false, 'Please fill all the required fields.');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 150) json_out(false, 'Company name must be 2-150 characters.');
    if (!valid_email($email)) json_out(false, 'Please enter a valid email address.');
    if (!valid_phone($phone)) json_out(false, 'Phone number must be exactly 10 digits.');
    if (!valid_url(post('website'))) json_out(false, 'Website must be a valid URL (e.g. https://example.com).');
    if (strlen($pass) < 6)    json_out(false, 'Password must be at least 6 characters long.');
    if ($pass !== $cpass)     json_out(false, 'Password and confirm password do not match.');

    $dup = $pdo->prepare("SELECT id FROM companies WHERE email = ? LIMIT 1");
    $dup->execute([$email]);
    if ($dup->fetch()) json_out(false, 'This email is already registered.');

    $pdo->prepare(
        "INSERT INTO companies (company_name,email,phone,password,website,industry,city,state,about_company,account_status)
         VALUES (?,?,?,?,?,?,?,?,?, 'Active')"
    )->execute([
        $name,
        $email,
        $phone,
        hash_password($pass),
        post('website'),
        post('industry'),
        post('city'),
        post('state'),
        post('about_company'),
    ]);

    set_flash('success', 'Company registered successfully. Please log in.');
    json_out(true, 'Your company account has been created.', ['redirect' => BASE_URL . 'company/login.php']);
}

$PAGE_TITLE = 'Company Registration';
include __DIR__ . '/../includes/public_top.php';
?>
<div class="auth-wrap">
    <div class="auth-card wide">
        <div class="text-center mb-4">
            <div class="auth-icon"><i class="fa-solid fa-building"></i></div>
            <h4 class="fw-bold mb-1">Company Registration</h4>
            <p class="meta mb-0">Register to post jobs and hire verified student talent.</p>
        </div>
        <form class="ajax-form row g-3 needs-validation" method="post" novalidate
            action="<?= BASE_URL ?>company/register.php" data-reset="yes">
            <?= csrf_field() ?>
            <div class="col-md-6"><label class="form-label required">Company Name</label>
                <input class="form-control" name="company_name" maxlength="150" required>
            </div>
            <div class="col-md-6"><label class="form-label required">Email</label>
                <input class="form-control" type="email" name="email" maxlength="100" required>
            </div>
            <div class="col-md-6"><label class="form-label required">Phone (10 digits)</label>
                <input class="form-control" name="phone" data-phone pattern="[0-9]{10}" maxlength="10" required>
            </div>
            <div class="col-md-6"><label class="form-label">Website</label>
                <input class="form-control" type="url" name="website" maxlength="150" placeholder="https://example.com">
            </div>
            <div class="col-md-4"><label class="form-label">Industry</label>
                <input class="form-control" name="industry" maxlength="100" placeholder="IT / Finance">
            </div>
            <div class="col-md-4"><label class="form-label">City</label>
                <input class="form-control" name="city" maxlength="100">
            </div>
            <div class="col-md-4"><label class="form-label">State</label>
                <input class="form-control" name="state" maxlength="100">
            </div>
            <div class="col-12"><label class="form-label">About Company</label>
                <textarea class="form-control" name="about_company" rows="3"></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label required">Password</label>
                <div class="input-group">
                    <input class="form-control" type="password" name="password" id="password" minlength="6" required>

                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password', this)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label required">Confirm Password</label>
                <div class="input-group">
                    <input class="form-control" type="password" name="confirm_password" id="confirm_password"
                        minlength="6" required>

                    <button class="btn btn-outline-secondary" type="button"
                        onclick="togglePassword('confirm_password', this)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="col-12 d-grid mt-2">
                <button class="btn btn-brand btn-lg"><i class="fa-solid fa-building-circle-check me-2"></i>Create
                    Account</button>
            </div>
            <div class="col-12 text-center meta">
                Already registered? <a href="<?= BASE_URL ?>company/login.php">Login here</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/public_bottom.php'; ?>
<script>
function togglePassword(id, button) {
    const input = document.getElementById(id);
    const icon = button.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>