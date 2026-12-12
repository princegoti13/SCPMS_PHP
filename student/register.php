<?php
require_once __DIR__ . '/../includes/init.php';

if (logged_in('student')) redirect(BASE_URL . 'student/dashboard.php');

if (is_post()) {
    csrf_verify();

    $enroll  = post('enrollment_no');
    $name    = post('full_name');
    $email   = strtolower(post('email'));
    $phone   = post('phone');
    $gender  = post('gender');
    $dob     = post('dob');
    $course  = post('course');
    $college = post('college_name');
    $pass    = $_POST['password'] ?? '';
    $cpass   = $_POST['confirm_password'] ?? '';

    if ($enroll === '' || $name === '' || $email === '' || $phone === '' || $gender === '' || $pass === '') {
        json_out(false, 'Please fill all the required fields.');
    }
    if (mb_strlen($enroll) > 30)                json_out(false, 'Enrollment number cannot exceed 30 characters.');
    if (!preg_match('/^[a-zA-Z .]{3,100}$/', $name)) json_out(false, 'Full name must be 3-100 letters only.');
    if (!valid_email($email))                   json_out(false, 'Please enter a valid email address.');
    if (!valid_phone($phone))                   json_out(false, 'Phone number must be exactly 10 digits.');
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) json_out(false, 'Please select a valid gender.');
    if (!valid_date($dob))                      json_out(false, 'Please enter a valid date of birth.');
    if ($dob !== '' && strtotime($dob) > strtotime('-15 years')) json_out(false, 'Student must be at least 15 years old.');
    if (strlen($pass) < 6)                      json_out(false, 'Password must be at least 6 characters long.');
    if ($pass !== $cpass)                       json_out(false, 'Password and confirm password do not match.');

    $dup = $pdo->prepare("SELECT id FROM students WHERE email = ? OR enrollment_no = ? LIMIT 1");
    $dup->execute([$email, $enroll]);
    if ($dup->fetch()) json_out(false, 'This email or enrollment number is already registered.');

    $ins = $pdo->prepare(
        "INSERT INTO students (enrollment_no, full_name, email, phone, password, gender, dob,
                               course, college_name, account_status)
         VALUES (?,?,?,?,?,?,?,?,?, 'Active')"
    );
    $ins->execute([
        $enroll,
        $name,
        $email,
        $phone,
        hash_password($pass),
        $gender,
        $dob !== '' ? $dob : null,
        $course !== '' ? $course : null,
        $college !== '' ? $college : null,
    ]);

    set_flash('success', 'Registration successful. Please log in with your email and password.');
    json_out(
        true,
        'Your student account has been created successfully.',
        ['redirect' => BASE_URL . 'student/login.php']
    );
}

$PAGE_TITLE = 'Student Registration';
include __DIR__ . '/../includes/public_top.php';
?>
<div class="auth-wrap">
    <div class="auth-card wide">
        <div class="text-center mb-4">
            <div class="auth-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <h4 class="fw-bold mb-1">Student Registration</h4>
            <p class="meta mb-0">Create your account to apply for campus and off-campus jobs.</p>
        </div>

        <form class="ajax-form row g-3 needs-validation" method="post" action="<?= BASE_URL ?>student/register.php"
            novalidate data-reset="yes">
            <?= csrf_field() ?>
            <div class="col-md-6">
                <label class="form-label required">Enrollment Number</label>
                <input class="form-control" name="enrollment_no" maxlength="30" required>
            </div>
            <div class="col-md-6">
                <label class="form-label required">Full Name</label>
                <input class="form-control" name="full_name" maxlength="100" required>
            </div>
            <div class="col-md-6">
                <label class="form-label required">Email Address</label>
                <input class="form-control" type="email" name="email" maxlength="100" required>
            </div>
            <div class="col-md-6">
                <label class="form-label required">Phone (10 digits)</label>
                <input class="form-control" name="phone" data-phone inputmode="numeric" pattern="[0-9]{10}"
                    maxlength="10" required>
            </div>
            <div class="col-md-4">
                <label class="form-label required">Gender</label>
                <select class="form-select" name="gender" required>
                    <option value="">Select</option>
                    <option>Male</option>
                    <option>Female</option>
                    <option>Other</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Date of Birth</label>
                <input class="form-control" type="date" name="dob" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Course</label>
                <input class="form-control" name="course" maxlength="100" placeholder="B.Tech CSE / MCA">
            </div>
            <div class="col-md-12">
                <label class="form-label">College Name</label>
                <input class="form-control" name="college_name" maxlength="150">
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
                <button class="btn btn-brand btn-lg"><i class="fa-solid fa-user-plus me-2"></i>Create Account</button>
            </div>
            <div class="col-12 text-center meta">
                Already registered? <a href="<?= BASE_URL ?>student/login.php">Login here</a>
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