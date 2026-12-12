<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me  = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];

$PAGE_TITLE = 'Edit Profile';
$ROLE = 'student';
$ACTIVE = 'edit';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4 text-center">
            <h6 class="section-title">Profile Photo</h6>
            <img id="photoPreview" class="avatar-lg mx-auto mb-3"
                src="<?= e(avatar_url($me['profile_photo'], 'students/photos', $me['full_name'])) ?>" alt="photo">
            <form class="ajax-form" method="post" enctype="multipart/form-data"
                action="<?= BASE_URL ?>student/ajax.php?action=update_photo">
                <?= csrf_field() ?>
                <input class="form-control mb-2" type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp"
                    data-preview="#photoPreview" required>
                <p class="meta">JPG, JPEG, PNG or WEBP. Maximum size 2 MB.</p>
                <button class="btn btn-brand w-100"><i class="fa-solid fa-upload me-2"></i>Update Photo</button>
            </form>
        </div>

        <div class="card p-4 mt-4">
            <h6 class="section-title">Change Password</h6>
            <form class="ajax-form" method="post" data-reset="yes"
                action="<?= BASE_URL ?>student/ajax.php?action=change_password">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label required">Current Password</label>
                    <input class="form-control" type="password" name="old_password" required>
                </div>
                <div class="mb-2"><label class="form-label required">New Password</label>
                    <input class="form-control" type="password" name="new_password" minlength="6" required>
                </div>
                <div class="mb-3"><label class="form-label required">Confirm New Password</label>
                    <input class="form-control" type="password" name="confirm_password" minlength="6" required>
                </div>
                <button class="btn btn-outline-brand w-100"><i class="fa-solid fa-key me-2"></i>Update Password</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <form class="ajax-form" method="post" action="<?= BASE_URL ?>student/ajax.php?action=update_profile">
            <?= csrf_field() ?>

            <div class="card p-4 mb-4">
                <h6 class="section-title">Personal Information</h6>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Full Name</label>
                        <input class="form-control" name="full_name" value="<?= e($me['full_name']) ?>" maxlength="100"
                            required>
                    </div>
                    <div class="col-md-6"><label class="form-label required">Enrollment Number</label>
                        <input class="form-control" name="enrollment_no" value="<?= e($me['enrollment_no']) ?>"
                            maxlength="30" readonly>
                    </div>
                    <div class="col-md-6"><label class="form-label required">Email</label>
                        <input class="form-control" type="email" name="email" value="<?= e($me['email']) ?>"
                            maxlength="100" readonly>
                    </div>
                    <div class="col-md-6"><label class="form-label required">Phone (10 digits)</label>
                        <input class="form-control" name="phone" value="<?= e($me['phone']) ?>" data-phone
                            pattern="[0-9]{10}" maxlength="10" readonly>
                    </div>
                    <div class="col-md-6"><label class="form-label required">Gender</label>
                        <select class="form-select" name="gender" required>
                            <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                            <option <?= $me['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Date of Birth</label>
                        <input class="form-control" type="date" name="dob" id="dob" value="<?= e($me['dob']) ?>"
                            max="<?= date('Y-m-d') ?>">
                    </div>
                </div>
            </div>

            <div class="card p-4 mb-4">
                <h6 class="section-title">Address</h6>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="2"><?= e($me['address']) ?></textarea>
                    </div>
                    <div class="col-md-3"><label class="form-label">City</label>
                        <input class="form-control" name="city" value="<?= e($me['city']) ?>" maxlength="100">
                    </div>
                    <div class="col-md-3"><label class="form-label">State</label>
                        <input class="form-control" name="state" value="<?= e($me['state']) ?>" maxlength="100">
                    </div>
                    <div class="col-md-3"><label class="form-label">Country</label>
                        <input class="form-control" name="country" value="<?= e($me['country']) ?>" maxlength="100">
                    </div>
                    <div class="col-md-3"><label class="form-label">Pincode</label>
                        <input class="form-control" name="pincode" value="<?= e($me['pincode']) ?>" maxlength="10">
                    </div>
                </div>
            </div>

            <div class="card p-4 mb-4">
                <h6 class="section-title">Academic Details</h6>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Course</label>
                        <input class="form-control" name="course" value="<?= e($me['course']) ?>" maxlength="100">
                    </div>
                    <div class="col-md-4"><label class="form-label">Semester</label>
                        <input class="form-control" name="semester" value="<?= e($me['semester']) ?>" maxlength="20">
                    </div>
                    <div class="col-md-4"><label class="form-label">CGPA (0 - 10)</label>
                        <input class="form-control" type="number" step="0.01" min="0" max="10" name="cgpa"
                            value="<?= e($me['cgpa']) ?>">
                    </div>
                    <div class="col-md-6"><label class="form-label">College Name</label>
                        <input class="form-control" name="college_name" value="<?= e($me['college_name']) ?>"
                            maxlength="150">
                    </div>
                    <div class="col-md-4"><label class="form-label">University</label>
                        <input class="form-control" name="university" value="<?= e($me['university']) ?>"
                            maxlength="150">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Passing Year</label>
                        <input class="form-control" type="number" min="1950" max="2099" name="passing_year"
                            id="passing_year" value="<?= e($me['passing_year']) ?>">

                        <small id="passingYearError" class="text-danger d-none"></small>
                    </div>
                </div>
            </div>

            <div class="card p-4 mb-4">
                <h6 class="section-title">Job Preferences &amp; Links</h6>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Preferred Role</label>
                        <input class="form-control" name="preferred_role" value="<?= e($me['preferred_role']) ?>"
                            maxlength="100">
                    </div>
                    <div class="col-md-6"><label class="form-label">Preferred Location</label>
                        <input class="form-control" name="preferred_location"
                            value="<?= e($me['preferred_location']) ?>" maxlength="100">
                    </div>
                    <div class="col-md-6"><label class="form-label">Employment Type</label>
                        <select class="form-select" name="employment_type">
                            <option value="">Select</option>
                            <?php foreach (['Full Time', 'Part Time', 'Internship', 'Remote'] as $t): ?>
                            <option <?= $me['employment_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Expected Salary</label>
                        <input class="form-control" name="expected_salary" value="<?= e($me['expected_salary']) ?>"
                            maxlength="100" placeholder="e.g. 4.5 LPA">
                    </div>
                    <div class="col-md-4"><label class="form-label">LinkedIn URL</label>
                        <input class="form-control" type="url" name="linkedin" value="<?= e($me['linkedin']) ?>"
                            maxlength="255">
                    </div>
                    <div class="col-md-4"><label class="form-label">GitHub URL</label>
                        <input class="form-control" type="url" name="github" value="<?= e($me['github']) ?>"
                            maxlength="255">
                    </div>
                    <div class="col-md-4"><label class="form-label">Portfolio URL</label>
                        <input class="form-control" type="url" name="portfolio" value="<?= e($me['portfolio']) ?>"
                            maxlength="255">
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-brand px-4"><i class="fa-solid fa-floppy-disk me-2"></i>Save Changes</button>
                <a class="btn btn-light" href="<?= BASE_URL ?>student/profile.php">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dobInput = document.getElementById('dob');
    const yearInput = document.getElementById('passing_year');
    const error = document.getElementById('passingYearError');
    const form = yearInput.closest('form');

    function validatePassingYear() {
        const dob = dobInput.value;
        const passingYear = parseInt(yearInput.value, 10);

        error.classList.add('d-none');
        error.textContent = '';
        yearInput.classList.remove('is-invalid');

        if (!dob || !yearInput.value || isNaN(passingYear)) {
            return true;
        }

        const birthDate = new Date(dob + 'T00:00:00');
        const minPassingDate = new Date(birthDate);
        minPassingDate.setFullYear(
            minPassingDate.getFullYear() + 18
        );

        const earliestPassingYear = minPassingDate.getFullYear();

        if (passingYear < earliestPassingYear) {
            error.textContent =
                'Passing Year must be at least 18 years after your Date of Birth. Earliest allowed year: ' +
                earliestPassingYear + '.';

            error.classList.remove('d-none');
            yearInput.classList.add('is-invalid');
            return false;
        }

        return true;
    }

    dobInput.addEventListener('change', validatePassingYear);
    yearInput.addEventListener('input', validatePassingYear);

    form.addEventListener('submit', function(event) {
        if (!validatePassingYear()) {
            event.preventDefault();
            yearInput.focus();
        }
    });
});
</script>