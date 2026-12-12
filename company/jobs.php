<?php
require_once __DIR__ . '/../includes/init.php';
require_company();
$me  = refresh_session_user($pdo, 'company');
$cid = (int) $me['id'];

$keyword = q('keyword');
$status  = q('status');
$page    = current_page();

$where  = ['j.company_id = ?'];
$params = [$cid];
if ($keyword !== '') {
    $where[] = "(j.job_title LIKE ? OR j.category LIKE ? OR j.skills LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l, $l);
}
if (in_array($status, ['Pending', 'Active', 'Rejected', 'Closed'], true)) {
    $where[] = 'j.status = ?';
    $params[] = $status;
}
$w = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM jobs j WHERE $w", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim   = PER_PAGE;

$st = $pdo->prepare(
    "SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS apps
       FROM jobs j WHERE $w ORDER BY j.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$PAGE_TITLE = 'Manage Jobs';
$ROLE = 'company';
$ACTIVE = 'jobs';
$USER = auth('company');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <p class="meta mb-0"><?= (int)$total ?> job(s) posted.</p>
    <a class="btn btn-brand" href="<?= BASE_URL ?>company/job-form.php">
        <i class="fa-solid fa-circle-plus me-2"></i>Post New Job</a>
</div>

<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-md-6"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search job title, category or skill"></div>
        <div class="col-md-3">
            <select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Active', 'Rejected', 'Closed'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>company/jobs.php"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Job Title</th>
                    <th>Type</th>
                    <th>Vacancy</th>
                    <th>Last Date</th>
                    <th>Applications</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows) echo empty_row(8, 'No jobs posted yet.'); ?>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $off + $i + 1 ?></td>
                        <td><b><?= e($r['job_title']) ?></b>
                            <div class="meta"><?= nn($r['category']) ?></div>
                        </td>
                        <td class="meta"><?= e($r['job_type']) ?></td>
                        <td><?= (int)$r['vacancy'] ?></td>
                        <td class="meta"><?= dt($r['last_date']) ?>
                            <?php if (strtotime($r['last_date']) < strtotime(date('Y-m-d'))): ?>
                                <div class="badge badge-soft badge-soft-danger">Expired</div><?php endif; ?>
                        </td>
                        <td><a class="badge badge-soft badge-soft-info text-decoration-none"
                                href="<?= BASE_URL ?>company/applications.php?job_id=<?= (int)$r['id'] ?>">
                                <?= (int)$r['apps'] ?> applicants</a></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary" type="button" title="View Job"
                                onclick='cpLoadModal("<?= BASE_URL ?>company/ajax.php?action=view_job",
                               {id:<?= (int)$r['id'] ?>}, "companyModal", "companyModalBody")'>
                                <i class="fa-solid fa-eye"></i></button>
                            <a class="btn btn-sm btn-outline-brand" href="<?= BASE_URL ?>company/job-form.php?id=<?= (int)$r['id'] ?>"
                                title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php if ($r['status'] === 'Active'): ?>
                                <button class="btn btn-sm btn-outline-warning" title="Close job"
                                    data-action="<?= BASE_URL ?>company/ajax.php?action=close_job"
                                    data-payload='{"id":<?= (int)$r['id'] ?>}'
                                    data-confirm="This job will be closed and hidden from students.">
                                    <i class="fa-solid fa-lock"></i></button>
                            <?php elseif ($r['status'] === 'Closed'): ?>
                                <button class="btn btn-sm btn-outline-success" title="Reopen (needs admin approval)"
                                    data-action="<?= BASE_URL ?>company/ajax.php?action=reopen_job"
                                    data-payload='{"id":<?= (int)$r['id'] ?>}'
                                    data-confirm="The job will be sent to the admin for approval again.">
                                    <i class="fa-solid fa-lock-open"></i></button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-danger" title="Delete"
                                data-action="<?= BASE_URL ?>company/ajax.php?action=delete_job"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="The job and all its applications will be permanently deleted.">
                                <i class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body"><?= page_links($page, $pages, $_GET) ?></div>
</div>

<div class="modal fade" id="companyModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Job Details</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="companyModalBody"></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>