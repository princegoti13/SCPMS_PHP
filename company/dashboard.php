<?php
require_once __DIR__ . '/../includes/init.php';
require_company();
$me  = refresh_session_user($pdo, 'company');
$cid = (int) $me['id'];

$jobsTotal = scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE company_id = ?", [$cid]);
$jobsLive  = scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE company_id = ? AND status='Active'", [$cid]);
$jobsPend  = scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE company_id = ? AND status='Pending'", [$cid]);
$appsTotal = scalar($pdo, "SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id=a.job_id WHERE j.company_id = ?", [$cid]);
$appsPend  = scalar($pdo, "SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id=a.job_id WHERE j.company_id = ? AND a.status='Pending'", [$cid]);
$appsAcc   = scalar($pdo, "SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id=a.job_id WHERE j.company_id = ? AND a.status='Accepted'", [$cid]);

$recent = $pdo->prepare(
    "SELECT a.*, s.full_name, s.profile_photo, s.course, s.cgpa, j.job_title
       FROM applications a
       JOIN students s ON s.id = a.student_id
       JOIN jobs j ON j.id = a.job_id
      WHERE j.company_id = ? ORDER BY a.id DESC LIMIT 6"
);
$recent->execute([$cid]);
$recent = $recent->fetchAll();

$topJobs = $pdo->prepare(
    "SELECT j.id, j.job_title, j.status, j.last_date, COUNT(a.id) AS apps
       FROM jobs j LEFT JOIN applications a ON a.job_id = j.id
      WHERE j.company_id = ?
      GROUP BY j.id, j.job_title, j.status, j.last_date
      ORDER BY apps DESC, j.id DESC LIMIT 5"
);
$topJobs->execute([$cid]);
$topJobs = $topJobs->fetchAll();

$PAGE_TITLE = 'Company Dashboard';
$ROLE = 'company';
$ACTIVE = 'dashboard';
$USER = auth('company');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-3 mb-4">
    <?php foreach (
        [
            ['fa-briefcase', 'bg-i1', $jobsTotal, 'Total Jobs', 'jobs.php'],
            ['fa-circle-check', 'bg-i2', $jobsLive, 'Active Jobs', 'jobs.php?status=Active'],
            ['fa-hourglass-half', 'bg-i3', $jobsPend, 'Awaiting Approval', 'jobs.php?status=Pending'],
            ['fa-paper-plane', 'bg-i5', $appsTotal, 'Total Applications', 'applications.php'],
        ] as [$ic, $bg, $v, $l, $link]
    ): ?>
        <div class="col-6 col-xl-3">
            <a class="text-reset text-decoration-none" href="<?= e($link) ?>">
                <div class="stat-card">
                    <div class="stat-icon <?= $bg ?>"><i class="fa-solid <?= $ic ?>"></i></div>
                    <div>
                        <h3><?= (int)$v ?></h3><span><?= e($l) ?></span>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-users-viewfinder me-2 text-brand"></i>Recent Applicants</span>
                <a class="btn btn-sm btn-outline-brand" href="<?= BASE_URL ?>company/applications.php">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Job</th>
                            <th>Applied</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recent) echo empty_row(4, 'No applications received yet.'); ?>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img class="avatar-sm" src="<?= e(avatar_url($r['profile_photo'], 'students/photos', $r['full_name'])) ?>" alt="">
                                        <div><b><?= e($r['full_name']) ?></b>
                                            <div class="meta"><?= nn($r['course']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($r['job_title']) ?></td>
                                <td class="meta"><?= dt($r['application_date']) ?></td>
                                <td><?= badge($r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card p-4 mb-4">
            <h6 class="section-title">Hiring Summary</h6>
            <div class="d-flex justify-content-between py-2 border-bottom"><span>Pending review</span>
                <b class="text-warning"><?= (int)$appsPend ?></b>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span>Accepted candidates</span>
                <b class="text-success"><?= (int)$appsAcc ?></b>
            </div>
            <div class="d-flex justify-content-between py-2"><span>Live openings</span>
                <b class="text-brand"><?= (int)$jobsLive ?></b>
            </div>
            <a class="btn btn-brand w-100 mt-3" href="<?= BASE_URL ?>company/job-form.php">
                <i class="fa-solid fa-circle-plus me-2"></i>Post a New Job</a>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-ranking-star me-2 text-brand"></i>Top Performing Jobs</div>
            <ul class="list-group list-group-flush">
                <?php if (!$topJobs): ?>
                    <li class="list-group-item text-center text-muted py-4">No jobs posted yet.</li>
                <?php endif; ?>
                <?php foreach ($topJobs as $j): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div class="min-w-0">
                            <a class="fw-semibold text-reset" href="<?= BASE_URL ?>company/applications.php?job_id=<?= (int)$j['id'] ?>">
                                <?= e($j['job_title']) ?></a>
                            <div class="meta"><?= badge($j['status']) ?> &middot; till <?= dt($j['last_date']) ?></div>
                        </div>
                        <span class="badge badge-soft badge-soft-info"><?= (int)$j['apps'] ?> apps</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>