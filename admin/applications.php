<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
refresh_session_user($pdo, 'admin');

$keyword = q('keyword');
$status = q('status');
$jobId = (int) q('job_id');
$page = current_page();

$where = ['1=1'];
$params = [];
if ($keyword !== '') {
    $where[] = "(s.full_name LIKE ? OR s.email LIKE ? OR j.job_title LIKE ? OR c.company_name LIKE ?)";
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
         JOIN students s ON s.id = a.student_id
         JOIN jobs j ON j.id = a.job_id
         JOIN companies c ON c.id = j.company_id
        WHERE $w";

$total = scalar($pdo, "SELECT COUNT(*) $base", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim = PER_PAGE;

$st = $pdo->prepare(
    "SELECT a.*, s.full_name, s.email, s.profile_photo, s.resume, s.course,
            j.job_title, c.company_name $base
      ORDER BY a.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$PAGE_TITLE = 'Manage Applications';
$ROLE = 'admin';
$ACTIVE = 'applications';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-lg-6"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search student, job or company"></div>
        <div class="col-lg-3"><select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Accepted', 'Rejected'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>admin/applications.php"><i class="fa-solid fa-rotate"></i></a>
            <a class="btn btn-outline-secondary"
                href="<?= BASE_URL ?>admin/export.php?type=applications&amp;<?= e(http_build_query($_GET)) ?>">
                <i class="fa-solid fa-file-csv"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="fa-solid fa-paper-plane me-2 text-brand"></i>Applications</span>
        <span class="badge badge-soft badge-soft-info"><?= (int)$total ?> total</span>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Job</th>
                    <th>Company</th>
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
                                    <div class="meta"><?= e($r['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($r['job_title']) ?></td>
                        <td class="meta"><?= e($r['company_name']) ?></td>
                        <td class="meta"><?= dt($r['application_date'], 'd M Y') ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($res): ?><a class="btn btn-sm btn-outline-brand" target="_blank" href="<?= e($res) ?>">
                                    <i class="fa-solid fa-file-lines"></i></a><?php endif; ?>
                            <button class="btn btn-sm btn-outline-secondary"
                                onclick='cpLoadModal("<?= BASE_URL ?>admin/ajax.php?action=view_student",
                               {id:<?= (int)$r['student_id'] ?>}, "adminModal", "adminModalBody")'>
                                <i class="fa-solid fa-user"></i></button>
                            <button class="btn btn-sm btn-outline-primary"
                                onclick='cpLoadModal("<?= BASE_URL ?>admin/ajax.php?action=app_status_form",
                               {id:<?= (int)$r['id'] ?>}, "adminModal", "adminModalBody")'>
                                <i class="fa-solid fa-pen-to-square"></i></button>
                            <button class="btn btn-sm btn-outline-danger"
                                data-action="<?= BASE_URL ?>admin/ajax.php?action=delete_application"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="This application will be deleted permanently.">
                                <i class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body"><?= page_links($page, $pages, $_GET) ?></div>
</div>

<div class="modal fade" id="adminModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Details</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="adminModalBody"></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>