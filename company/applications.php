<?php
require_once __DIR__ . '/../includes/init.php';
require_company();
$me  = refresh_session_user($pdo, 'company');
$cid = (int) $me['id'];

$keyword = q('keyword');
$status  = q('status');
$jobId   = (int) q('job_id');
$page    = current_page();

$where  = ['j.company_id = ?'];
$params = [$cid];
if ($keyword !== '') {
    $where[] = "(s.full_name LIKE ? OR s.email LIKE ? OR s.enrollment_no LIKE ? OR j.job_title LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l, $l, $l);
}
if (in_array($status, ['Pending', 'Accepted', 'Rejected'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
if ($jobId > 0) {
    $where[] = 'a.job_id = ?';
    $params[] = $jobId;
}
$w = implode(' AND ', $where);

$base = "FROM applications a
         JOIN jobs j ON j.id = a.job_id
         JOIN students s ON s.id = a.student_id
        WHERE $w";

$total = scalar($pdo, "SELECT COUNT(*) $base", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim   = PER_PAGE;

$st = $pdo->prepare(
    "SELECT a.*, j.job_title, j.id AS jid,
            s.full_name, s.email, s.phone, s.course, s.cgpa, s.profile_photo, s.resume, s.enrollment_no
     $base ORDER BY a.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$jobList = $pdo->prepare("SELECT id, job_title FROM jobs WHERE company_id = ? ORDER BY id DESC");
$jobList->execute([$cid]);
$jobList = $jobList->fetchAll();

$PAGE_TITLE = 'Applications';
$ROLE = 'company';
$ACTIVE = 'applications';
$USER = auth('company');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-lg-4"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search student name, email or enrollment"></div>
        <div class="col-lg-3">
            <select class="form-select" name="job_id" data-autosubmit>
                <option value="">All Jobs</option>
                <?php foreach ($jobList as $j): ?>
                    <option value="<?= (int)$j['id'] ?>" <?= $jobId === (int)$j['id'] ? 'selected' : '' ?>>
                        <?= e($j['job_title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2">
            <select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Accepted', 'Rejected'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>company/applications.php"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="fa-solid fa-users-viewfinder me-2 text-brand"></i>Applicants</span>
        <span class="badge badge-soft badge-soft-info"><?= (int)$total ?> total</span>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Job</th>
                    <th>CGPA</th>
                    <th>Applied</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows) echo empty_row(7, 'No applications found.'); ?>
                <?php foreach ($rows as $i => $r): $res = upload_url($r['resume'], 'students/resumes'); ?>
                    <tr>
                        <td><?= $off + $i + 1 ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img class="avatar-sm" src="<?= e(avatar_url($r['profile_photo'], 'students/photos', $r['full_name'])) ?>" alt="">
                                <div><b><?= e($r['full_name']) ?></b>
                                    <div class="meta"><?= e($r['email']) ?> &middot; <?= e($r['phone']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($r['job_title']) ?><div class="meta"><?= nn($r['course']) ?></div>
                        </td>
                        <td><?= nn($r['cgpa']) ?></td>
                        <td class="meta"><?= dt($r['application_date'], 'd M Y') ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary" title="View profile"
                                onclick='cpLoadModal("<?= BASE_URL ?>company/ajax.php?action=student_profile",
                               {id:<?= (int)$r['student_id'] ?>}, "appModal", "appModalBody")'>
                                <i class="fa-solid fa-user"></i></button>
                            <?php if ($res): ?>
                                <a class="btn btn-sm btn-outline-brand" href="<?= e($res) ?>" target="_blank" title="Resume">
                                    <i class="fa-solid fa-file-lines"></i></a>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-primary" title="Update status"
                                onclick='cpLoadModal("<?= BASE_URL ?>company/ajax.php?action=status_form",
                               {id:<?= (int)$r['id'] ?>}, "appModal", "appModalBody")'>
                                <i class="fa-solid fa-pen-to-square"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body"><?= page_links($page, $pages, $_GET) ?></div>
</div>

<div class="modal fade" id="appModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Application Details</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="appModalBody"></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>