<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];

$total    = scalar($pdo, "SELECT COUNT(*) FROM applications WHERE student_id = ?", [$sid]);
$pending  = scalar($pdo, "SELECT COUNT(*) FROM applications WHERE student_id = ? AND status='Pending'",  [$sid]);
$accepted = scalar($pdo, "SELECT COUNT(*) FROM applications WHERE student_id = ? AND status='Accepted'", [$sid]);
$rejected = scalar($pdo, "SELECT COUNT(*) FROM applications WHERE student_id = ? AND status='Rejected'", [$sid]);
$openJobs = scalar($pdo, "SELECT COUNT(*) FROM jobs j JOIN companies c ON c.id=j.company_id
                          WHERE j.status='Active' AND j.last_date >= CURDATE() AND c.account_status='Active'");
$skillCnt = scalar($pdo, "SELECT COUNT(*) FROM student_skills WHERE student_id = ?", [$sid]);

/* profile completion */
$fields = [
    'full_name',
    'email',
    'phone',
    'gender',
    'dob',
    'profile_photo',
    'address',
    'city',
    'state',
    'pincode',
    'course',
    'semester',
    'college_name',
    'university',
    'passing_year',
    'cgpa',
    'resume',
    'preferred_role'
];
$filled = 0;
foreach ($fields as $f) {
    if (trim((string) ($me[$f] ?? '')) !== '') $filled++;
}
$completion = (int) round($filled / count($fields) * 100);

$recent = $pdo->prepare(
    "SELECT a.*, j.job_title, j.job_type, c.company_name, c.company_logo
       FROM applications a
       JOIN jobs j ON j.id = a.job_id
       JOIN companies c ON c.id = j.company_id
      WHERE a.student_id = ?
      ORDER BY a.id DESC LIMIT 5"
);
$recent->execute([$sid]);
$recent = $recent->fetchAll();

$suggest = $pdo->prepare(
    "SELECT j.*, c.company_name, c.company_logo
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE j.status='Active' AND j.last_date >= CURDATE() AND c.account_status='Active'
        AND j.id NOT IN (SELECT job_id FROM applications WHERE student_id = ?)
      ORDER BY j.id DESC LIMIT 4"
);
$suggest->execute([$sid]);
$suggest = $suggest->fetchAll();

$PAGE_TITLE = 'Student Dashboard';
$ROLE = 'student';
$ACTIVE = 'dashboard';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['fa-paper-plane', 'bg-i1', $total, 'Total Applications', 'applications.php'],
        ['fa-hourglass-half', 'bg-i3', $pending, 'Pending Review', 'applications.php?status=Pending'],
        ['fa-circle-check', 'bg-i2', $accepted, 'Accepted', 'applications.php?status=Accepted'],
        ['fa-briefcase', 'bg-i5', $openJobs, 'Open Jobs', 'jobs.php'],
    ];
    foreach ($cards as [$ic, $bg, $val, $lbl, $link]): ?>
        <div class="col-6 col-xl-3">
            <a class="text-decoration-none text-reset" href="<?= e($link) ?>">
                <div class="stat-card">
                    <div class="stat-icon <?= $bg ?>"><i class="fa-solid <?= $ic ?>"></i></div>
                    <div>
                        <h3><?= (int)$val ?></h3><span><?= e($lbl) ?></span>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4 text-center mb-4">
            <img class="avatar-lg mx-auto mb-3"
                src="<?= e(avatar_url($me['profile_photo'], 'students/photos', $me['full_name'])) ?>" alt="photo">
            <h5 class="fw-bold mb-0"><?= e($me['full_name']) ?></h5>
            <p class="meta mb-2"><?= nn($me['course']) ?> &middot; <?= nn($me['enrollment_no']) ?></p>
            <?= badge($me['account_status']) ?>
            <div class="text-start mt-4">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span>Profile Completion</span><span><?= $completion ?>%</span>
                </div>
                <div class="progress mb-3">
                    <div class="progress-bar bg-<?= $completion >= 80 ? 'success' : ($completion >= 50 ? 'warning' : 'danger') ?>"
                        style="width:<?= $completion ?>%"></div>
                </div>
                <a class="btn btn-sm btn-outline-brand w-100" href="<?= BASE_URL ?>student/edit-profile.php">
                    <i class="fa-solid fa-user-pen me-1"></i>Complete Your Profile</a>
            </div>
        </div>

        <div class="card p-4">
            <h6 class="section-title">Quick Checklist</h6>
            <ul class="list-unstyled mb-0">
                <?php
                $checks = [
                    ['Profile photo uploaded', (string)$me['profile_photo'] !== '' && $me['profile_photo'] !== 'default.png', 'edit-profile.php'],
                    ['Resume uploaded',        !empty($me['resume']),  'resume.php'],
                    ['Skills added',           $skillCnt > 0,          'skills.php'],
                    ['Contact details filled', !empty($me['city']) && !empty($me['address']), 'edit-profile.php'],
                ];
                foreach ($checks as [$label, $done, $link]): ?>
                    <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="small">
                            <i class="fa-solid <?= $done ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-warning' ?> me-2"></i>
                            <?= e($label) ?></span>
                        <?php if (!$done): ?>
                            <a class="btn btn-sm btn-light" href="<?= BASE_URL ?>student/<?= $link ?>">Fix</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-clock-rotate-left me-2 text-brand"></i>Recent Applications</span>
                <a class="btn btn-sm btn-outline-brand" href="<?= BASE_URL ?>student/applications.php">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th>Company</th>
                            <th>Applied On</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recent) echo empty_row(4, 'You have not applied to any job yet.'); ?>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td><b><?= e($r['job_title']) ?></b>
                                    <div class="meta"><?= e($r['job_type']) ?></div>
                                </td>
                                <td><?= e($r['company_name']) ?></td>
                                <td class="meta"><?= dt($r['application_date'], 'd M Y, h:i A') ?></td>
                                <td><?= badge($r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-star me-2 text-brand"></i>Recommended Jobs For You</div>
            <div class="card-body">
                <div class="row g-3">
                    <?php if (!$suggest): ?>
                        <div class="col-12 text-muted text-center py-4">No new jobs available right now.</div>
                    <?php endif; ?>
                    <?php foreach ($suggest as $j): ?>
                        <div class="col-md-6">
                            <div class="job-card h-100">
                                <div class="d-flex gap-2 mb-2">
                                    <img class="job-logo" src="<?= e(avatar_url($j['company_logo'], 'companies/logos', $j['company_name'])) ?>" alt="">
                                    <div class="min-w-0">
                                        <b class="d-block text-truncate"><?= e($j['job_title']) ?></b>
                                        <span class="meta"><?= e($j['company_name']) ?></span>
                                    </div>
                                </div>
                                <span class="chip"><i class="fa-solid fa-clock"></i><?= e($j['job_type']) ?></span>
                                <a class="btn btn-sm btn-brand w-100 mt-2"
                                    href="<?= BASE_URL ?>student/job-details.php?id=<?= (int)$j['id'] ?>">View &amp; Apply</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>