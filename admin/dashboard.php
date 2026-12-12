<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
$me = refresh_session_user($pdo, 'admin');

$s = [
    'students'   => scalar($pdo, "SELECT COUNT(*) FROM students"),
    'sActive'    => scalar($pdo, "SELECT COUNT(*) FROM students WHERE account_status='Active'"),
    'companies'  => scalar($pdo, "SELECT COUNT(*) FROM companies"),
    'cActive'    => scalar($pdo, "SELECT COUNT(*) FROM companies WHERE account_status='Active'"),
    'jobs'       => scalar($pdo, "SELECT COUNT(*) FROM jobs"),
    'jPending'   => scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE status='Pending'"),
    'jActive'    => scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE status='Active'"),
    'apps'       => scalar($pdo, "SELECT COUNT(*) FROM applications"),
    'aPending'   => scalar($pdo, "SELECT COUNT(*) FROM applications WHERE status='Pending'"),
    'aAccepted'  => scalar($pdo, "SELECT COUNT(*) FROM applications WHERE status='Accepted'"),
    'aRejected'  => scalar($pdo, "SELECT COUNT(*) FROM applications WHERE status='Rejected'"),
];

$pendingJobs = $pdo->query(
    "SELECT j.id, j.job_title, j.created_at, j.last_date, c.company_name
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE j.status='Pending' ORDER BY j.id DESC LIMIT 6"
);
$pendingJobs = $pendingJobs->fetchAll();

$recentApps = $pdo->query(
    "SELECT a.id, a.status, a.application_date, s.full_name, j.job_title, c.company_name
       FROM applications a
       JOIN students s ON s.id = a.student_id
       JOIN jobs j ON j.id = a.job_id
       JOIN companies c ON c.id = j.company_id
      ORDER BY a.id DESC LIMIT 6"
)->fetchAll();

$PAGE_TITLE = 'Admin Dashboard';
$ROLE = 'admin';
$ACTIVE = 'dashboard';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-3 mb-4">
    <?php foreach (
        [
            ['fa-user-graduate', 'bg-i1', $s['students'], 'Students', 'students.php'],
            ['fa-building', 'bg-i6', $s['companies'], 'Companies', 'companies.php'],
            ['fa-briefcase', 'bg-i5', $s['jobs'], 'Total Jobs', 'jobs.php'],
            ['fa-clipboard-check', 'bg-i3', $s['jPending'], 'Jobs Awaiting Approval', 'job-approval.php'],
            ['fa-paper-plane', 'bg-i2', $s['apps'], 'Applications', 'applications.php'],
            ['fa-award', 'bg-i4', $s['aAccepted'], 'Students Placed', 'applications.php?status=Accepted'],
        ] as [$ic, $bg, $v, $l, $link]
    ): ?>
        <div class="col-6 col-lg-4 col-xxl-2">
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
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-clipboard-check me-2 text-brand"></i>Jobs Waiting For Approval</span>
                <a class="btn btn-sm btn-outline-brand" href="<?= BASE_URL ?>admin/job-approval.php">Open Queue</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th>Company</th>
                            <th>Posted</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$pendingJobs) echo empty_row(4, 'No jobs are waiting for approval.'); ?>
                        <?php foreach ($pendingJobs as $j): ?>
                            <tr>
                                <td><b><?= e($j['job_title']) ?></b>
                                    <div class="meta">till <?= dt($j['last_date']) ?></div>
                                </td>
                                <td><?= e($j['company_name']) ?></td>
                                <td class="meta"><?= dt($j['created_at']) ?></td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-success"
                                        data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                                        data-payload='{"id":<?= (int)$j['id'] ?>,"status":"Active"}'
                                        data-confirm="Approve and publish this job?">
                                        <i class="fa-solid fa-check"></i></button>
                                    <button class="btn btn-sm btn-outline-danger"
                                        data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                                        data-payload='{"id":<?= (int)$j['id'] ?>,"status":"Rejected"}'
                                        data-confirm="Reject this job posting?">
                                        <i class="fa-solid fa-xmark"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-clock-rotate-left me-2 text-brand"></i>Recent Applications</div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Job</th>
                            <th>Company</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recentApps) echo empty_row(4, 'No applications yet.'); ?>
                        <?php foreach ($recentApps as $a): ?>
                            <tr>
                                <td><?= e($a['full_name']) ?></td>
                                <td><?= e($a['job_title']) ?></td>
                                <td class="meta"><?= e($a['company_name']) ?></td>
                                <td><?= badge($a['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card p-4 mb-4">
            <h6 class="section-title">Application Breakdown</h6>
            <?php
            $tot = max(1, (int) $s['apps']);
            foreach (
                [
                    ['Pending', $s['aPending'], 'warning'],
                    ['Accepted', $s['aAccepted'], 'success'],
                    ['Rejected', $s['aRejected'], 'danger']
                ] as [$lbl, $val, $col]
            ):
                $pc = round($val / $tot * 100); ?>
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span><?= $lbl ?></span><span><?= (int)$val ?> (<?= $pc ?>%)</span>
                </div>
                <div class="progress mb-3">
                    <div class="progress-bar bg-<?= $col ?>" style="width:<?= $pc ?>%"></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card p-4 mb-4">
            <h6 class="section-title">System Health</h6>
            <div class="d-flex justify-content-between py-2 border-bottom"><span>Active students</span>
                <b><?= (int)$s['sActive'] ?> / <?= (int)$s['students'] ?></b>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span>Active companies</span>
                <b><?= (int)$s['cActive'] ?> / <?= (int)$s['companies'] ?></b>
            </div>
            <div class="d-flex justify-content-between py-2"><span>Live job posts</span>
                <b><?= (int)$s['jActive'] ?></b>
            </div>
        </div>

        <div class="card p-4">
            <h6 class="section-title">Quick Actions</h6>
            <div class="d-grid gap-2">
                <a class="btn btn-outline-brand" href="<?= BASE_URL ?>admin/reports.php">
                    <i class="fa-solid fa-chart-pie me-2"></i>Open Reports</a>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>admin/export.php?type=students">
                    <i class="fa-solid fa-file-csv me-2"></i>Export Students CSV</a>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>admin/export.php?type=applications">
                    <i class="fa-solid fa-file-csv me-2"></i>Export Applications CSV</a>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>