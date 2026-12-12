<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
refresh_session_user($pdo, 'admin');

$from = q('from', date('Y-m-01', strtotime('-5 months')));
$to   = q('to', date('Y-m-d'));
if (!valid_date($from)) $from = date('Y-m-01');
if (!valid_date($to))   $to   = date('Y-m-d');

$range = [$from . ' 00:00:00', $to . ' 23:59:59'];

$totApps = scalar($pdo, "SELECT COUNT(*) FROM applications WHERE application_date BETWEEN ? AND ?", $range);
$accApps = scalar($pdo, "SELECT COUNT(*) FROM applications WHERE status='Accepted' AND application_date BETWEEN ? AND ?", $range);
$newStud = scalar($pdo, "SELECT COUNT(*) FROM students  WHERE created_at BETWEEN ? AND ?", $range);
$newComp = scalar($pdo, "SELECT COUNT(*) FROM companies WHERE created_at BETWEEN ? AND ?", $range);
$newJobs = scalar($pdo, "SELECT COUNT(*) FROM jobs      WHERE created_at BETWEEN ? AND ?", $range);
$rate    = $totApps > 0 ? round($accApps / $totApps * 100, 1) : 0;

$byCompany = $pdo->prepare(
    "SELECT c.company_name,
            COUNT(DISTINCT j.id) AS jobs,
            COUNT(a.id) AS apps,
            SUM(CASE WHEN a.status='Accepted' THEN 1 ELSE 0 END) AS accepted
       FROM companies c
       LEFT JOIN jobs j ON j.company_id = c.id
       LEFT JOIN applications a ON a.job_id = j.id AND a.application_date BETWEEN ? AND ?
      GROUP BY c.id, c.company_name
      ORDER BY apps DESC, jobs DESC LIMIT 15"
);
$byCompany->execute($range);
$byCompany = $byCompany->fetchAll();

$byCourse = $pdo->prepare(
    "SELECT COALESCE(NULLIF(s.course,''),'Not specified') AS course,
            COUNT(DISTINCT s.id) AS students,
            COUNT(a.id) AS apps,
            SUM(CASE WHEN a.status='Accepted' THEN 1 ELSE 0 END) AS placed
       FROM students s
       LEFT JOIN applications a ON a.student_id = s.id AND a.application_date BETWEEN ? AND ?
      GROUP BY course ORDER BY students DESC LIMIT 15"
);
$byCourse->execute($range);
$byCourse = $byCourse->fetchAll();

$monthly = $pdo->prepare(
    "SELECT DATE_FORMAT(application_date,'%Y-%m') AS ym, COUNT(*) AS total,
            SUM(CASE WHEN status='Accepted' THEN 1 ELSE 0 END) AS accepted
       FROM applications WHERE application_date BETWEEN ? AND ?
      GROUP BY ym ORDER BY ym"
);
$monthly->execute($range);
$monthly = $monthly->fetchAll();
$maxMonth = max(1, (int) max(array_column($monthly, 'total') ?: [1]));

$PAGE_TITLE = 'Reports';
$ROLE = 'admin';
$ACTIVE = 'reports';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4 no-print" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From Date</label>
            <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-md-3"><label class="form-label">To Date</label>
            <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-md-6 d-flex gap-2">
            <button class="btn btn-brand"><i class="fa-solid fa-filter me-1"></i>Apply Filter</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>admin/reports.php"><i class="fa-solid fa-rotate me-1"></i>Reset</a>
            <button class="btn btn-outline-secondary" type="button" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i>Print</button>
            <a class="btn btn-outline-secondary"
                href="<?= BASE_URL ?>admin/export.php?type=report&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>">
                <i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <?php foreach (
        [
            ['fa-paper-plane', 'bg-i1', $totApps, 'Applications'],
            ['fa-award', 'bg-i2', $accApps, 'Accepted'],
            ['fa-percent', 'bg-i3', $rate . '%', 'Success Rate'],
            ['fa-user-graduate', 'bg-i5', $newStud, 'New Students'],
            ['fa-building', 'bg-i6', $newComp, 'New Companies'],
            ['fa-briefcase', 'bg-i4', $newJobs, 'New Jobs'],
        ] as [$ic, $bg, $v, $l]
    ): ?>
        <div class="col-6 col-lg-4 col-xxl-2">
            <div class="stat-card">
                <div class="stat-icon <?= $bg ?>"><i class="fa-solid <?= $ic ?>"></i></div>
                <div>
                    <h3><?= e((string)$v) ?></h3><span><?= e($l) ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="fa-solid fa-chart-column me-2 text-brand"></i>Monthly Application Trend</div>
    <div class="card-body">
        <?php if (!$monthly): ?>
            <p class="text-muted mb-0 text-center py-4">No application data in the selected period.</p>
        <?php endif; ?>
        <?php foreach ($monthly as $m): $pc = round($m['total'] / $maxMonth * 100); ?>
            <div class="d-flex justify-content-between small fw-semibold mb-1">
                <span><?= e(date('F Y', strtotime($m['ym'] . '-01'))) ?></span>
                <span><?= (int)$m['total'] ?> applications &middot; <?= (int)$m['accepted'] ?> accepted</span>
            </div>
            <div class="progress mb-3">
                <div class="progress-bar" style="width:<?= $pc ?>%"></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-building me-2 text-brand"></i>Company-wise Report</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Jobs</th>
                            <th>Applications</th>
                            <th>Accepted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$byCompany) echo empty_row(4); ?>
                        <?php foreach ($byCompany as $r): ?>
                            <tr>
                                <td><?= e($r['company_name']) ?></td>
                                <td><?= (int)$r['jobs'] ?></td>
                                <td><?= (int)$r['apps'] ?></td>
                                <td><span class="badge badge-soft badge-soft-success"><?= (int)$r['accepted'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-graduation-cap me-2 text-brand"></i>Course-wise Report</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Students</th>
                            <th>Applications</th>
                            <th>Placed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$byCourse) echo empty_row(4); ?>
                        <?php foreach ($byCourse as $r): ?>
                            <tr>
                                <td><?= e($r['course']) ?></td>
                                <td><?= (int)$r['students'] ?></td>
                                <td><?= (int)$r['apps'] ?></td>
                                <td><span class="badge badge-soft badge-soft-success"><?= (int)$r['placed'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>