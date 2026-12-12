<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me  = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];

$skills = $pdo->prepare("SELECT * FROM student_skills WHERE student_id = ? ORDER BY id DESC");
$skills->execute([$sid]);
$skills = $skills->fetchAll();

$resumeUrl = upload_url($me['resume'], 'students/resumes');

$PAGE_TITLE = 'My Profile';
$ROLE = 'student';
$ACTIVE = 'profile';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';

$section = static function (string $title, array $rows): void { ?>
    <div class="card p-4 mb-4">
        <h6 class="section-title"><?= e($title) ?></h6>
        <div class="row g-3">
            <?php foreach ($rows as $label => $value): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="meta"><?= e($label) ?></div>
                    <div class="fw-semibold"><?= $value ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php };
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="d-flex align-items-center gap-3">
        <img class="avatar-lg" src="<?= e(avatar_url($me['profile_photo'], 'students/photos', $me['full_name'])) ?>" alt="photo">
        <div>
            <h4 class="fw-bold mb-1"><?= e($me['full_name']) ?></h4>
            <div class="meta"><?= nn($me['preferred_role'], 'Role not specified') ?> &middot; <?= nn($me['enrollment_no']) ?></div>
            <div class="mt-2"><?= badge($me['account_status']) ?></div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <?php if ($resumeUrl): ?>
            <a class="btn btn-outline-brand" href="<?= e($resumeUrl) ?>" target="_blank">
                <i class="fa-solid fa-file-arrow-down me-1"></i>Resume</a>
        <?php endif; ?>
        <a class="btn btn-brand" href="<?= BASE_URL ?>student/edit-profile.php">
            <i class="fa-solid fa-user-pen me-1"></i>Edit Profile</a>
    </div>
</div>

<?php
$section('Personal Information', [
    'Full Name'       => nn($me['full_name']),
    'Email'           => nn($me['email']),
    'Phone'           => nn($me['phone']),
    'Gender'          => nn($me['gender']),
    'Date of Birth'   => dt($me['dob']),
    'Registered On'   => dt($me['created_at'], 'd M Y, h:i A'),
]);

$section('Address', [
    'Address' => nn($me['address']),
    'City'    => nn($me['city']),
    'State'   => nn($me['state']),
    'Country' => nn($me['country']),
    'Pincode' => nn($me['pincode']),
]);

$section('Academic Details', [
    'Course'       => nn($me['course']),
    'Semester'     => nn($me['semester']),
    'College'      => nn($me['college_name']),
    'University'   => nn($me['university']),
    'Passing Year' => nn($me['passing_year']),
    'CGPA'         => nn($me['cgpa']),
]);

$section('Job Preferences', [
    'Preferred Role'     => nn($me['preferred_role']),
    'Preferred Location' => nn($me['preferred_location']),
    'Employment Type'    => nn($me['employment_type']),
    'Expected Salary'    => nn($me['expected_salary']),
]);

$link = static fn(?string $u) => $u ? '<a href="' . e($u) . '" target="_blank" rel="noopener">' . e($u) . '</a>' : '-';
$section('Online Profiles', [
    'LinkedIn'  => $link($me['linkedin']),
    'GitHub'    => $link($me['github']),
    'Portfolio' => $link($me['portfolio']),
]);
?>

<div class="card p-4">
    <h6 class="section-title">Skills</h6>
    <?php if (!$skills && trim((string)$me['skills']) === ''): ?>
        <p class="meta mb-0">No skills added yet.
            <a href="<?= BASE_URL ?>student/skills.php">Add your skills</a>.
        </p>
    <?php else: ?>
        <div>
            <?php foreach ($skills as $s): ?>
                <span class="chip"><i class="fa-solid fa-check"></i><?= e($s['skill_name']) ?>
                    <small class="opacity-75">(<?= e($s['skill_level']) ?>)</small></span>
            <?php endforeach; ?>
            <?php foreach (skills_to_array($me['skills']) as $s):
                $known = array_column($skills, 'skill_name');
                if (in_array($s, $known, true)) continue; ?>
                <span class="chip chip-muted"><?= e($s) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>