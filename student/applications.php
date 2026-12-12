<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me  = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];

$keyword = q('keyword');
$status  = q('status');
$page    = current_page();

$where  = ['a.student_id = ?'];
$params = [$sid];
if ($keyword !== '') {
    $where[] = "(j.job_title LIKE ? OR c.company_name LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l);
}
if (in_array($status, ['Pending', 'Accepted', 'Rejected'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
$w = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM applications a
                       JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.id=j.company_id WHERE $w", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim   = PER_PAGE;

$st = $pdo->prepare(
    "SELECT a.*, j.job_title, j.job_type, j.last_date, j.id AS jid, j.status AS job_status,
            c.company_name, c.company_logo
       FROM applications a
       JOIN jobs j ON j.id = a.job_id
       JOIN companies c ON c.id = j.company_id
      WHERE $w ORDER BY a.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$PAGE_TITLE = 'My Applications';
$ROLE = 'student';
$ACTIVE = 'applications';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-md-6"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search by job title or company"></div>
        <div class="col-md-3">
            <select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Accepted', 'Rejected'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>student/applications.php"><i class="fa-solid fa-rotate"></i></a>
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
                    <th>Job</th>
                    <th>Company</th>
                    <th>Applied On</th>
                    <th>Status</th>
                    <th>Remark</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows) echo empty_row(7, 'No applications found.'); ?>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $off + $i + 1 ?></td>
                        <td><b><?= e($r['job_title']) ?></b>
                            <div class="meta"><?= e($r['job_type']) ?></div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img class="avatar-sm" src="<?= e(avatar_url($r['company_logo'], 'companies/logos', $r['company_name'])) ?>" alt="">
                                <span><?= e($r['company_name']) ?></span>
                            </div>
                        </td>
                        <td class="meta"><?= dt($r['application_date'], 'd M Y, h:i A') ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="meta"><?= $r['company_remark'] ? str_limit($r['company_remark'], 60) : '-' ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-brand" href="<?= BASE_URL ?>student/job-details.php?id=<?= (int)$r['jid'] ?>">
                                <i class="fa-solid fa-eye"></i></a>
                            <?php if ($r['status'] === 'Pending'): ?>
                                <button class="btn btn-sm btn-outline-danger"
                                    data-action="<?= BASE_URL ?>student/ajax.php?action=withdraw"
                                    data-payload='{"id":<?= (int)$r['id'] ?>}'
                                    data-confirm="Withdraw this application?">
                                    <i class="fa-solid fa-rotate-left"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body"><?= page_links($page, $pages, $_GET) ?></div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>