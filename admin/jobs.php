<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
refresh_session_user($pdo, 'admin');

$keyword   = q('keyword');
$status    = q('status');
$companyId = (int) q('company_id');
$page      = current_page();

$where = ['1=1'];
$params = [];
if ($keyword !== '') {
    $where[] = "(j.job_title LIKE ? OR j.category LIKE ? OR c.company_name LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l, $l);
}
if (in_array($status, ['Pending', 'Active', 'Rejected', 'Closed'], true)) {
    $where[] = 'j.status = ?';
    $params[] = $status;
}
if ($companyId > 0) {
    $where[] = 'j.company_id = ?';
    $params[] = $companyId;
}
$w = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM jobs j JOIN companies c ON c.id=j.company_id WHERE $w", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim = PER_PAGE;

$st = $pdo->prepare(
    "SELECT j.*, c.company_name,
            (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS apps
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE $w ORDER BY j.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$PAGE_TITLE = 'Manage Jobs';
$ROLE = 'admin';
$ACTIVE = 'jobs';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-lg-6"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search job title, category or company"></div>
        <div class="col-lg-3"><select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Active', 'Rejected', 'Closed'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>admin/jobs.php"><i class="fa-solid fa-rotate"></i></a>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>admin/export.php?type=jobs">
                <i class="fa-solid fa-file-csv"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="fa-solid fa-briefcase me-2 text-brand"></i>All Jobs</span>
        <span class="badge badge-soft badge-soft-info"><?= (int)$total ?> total</span>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Job</th>
                    <th>Company</th>
                    <th>Type</th>
                    <th>Last Date</th>
                    <th>Apps</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows) echo empty_row(8, 'No jobs found.'); ?>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $off + $i + 1 ?></td>
                        <td><b><?= e($r['job_title']) ?></b>
                            <div class="meta"><?= nn($r['category']) ?></div>
                        </td>
                        <td class="meta"><?= e($r['company_name']) ?></td>
                        <td class="meta"><?= e($r['job_type']) ?></td>
                        <td class="meta"><?= dt($r['last_date']) ?></td>
                        <td><a class="badge badge-soft badge-soft-info text-decoration-none"
                                href="<?= BASE_URL ?>admin/applications.php?job_id=<?= (int)$r['id'] ?>"><?= (int)$r['apps'] ?></a></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary"
                                onclick='cpLoadModal("<?= BASE_URL ?>admin/ajax.php?action=view_job",
                               {id:<?= (int)$r['id'] ?>}, "adminModal", "adminModalBody")'>
                                <i class="fa-solid fa-eye"></i></button>
                            <?php foreach (
                                [
                                    ['Active', 'success', 'check'],
                                    ['Rejected', 'danger', 'xmark'],
                                    ['Closed', 'secondary', 'lock']
                                ] as [$sv, $col, $ic]
                            ):
                                if ($r['status'] === $sv) continue; ?>
                                <button class="btn btn-sm btn-outline-<?= $col ?>" title="Mark <?= $sv ?>"
                                    data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                                    data-payload='{"id":<?= (int)$r['id'] ?>,"status":"<?= $sv ?>"}'
                                    data-confirm="Change job status to <?= $sv ?>?">
                                    <i class="fa-solid fa-<?= $ic ?>"></i></button>
                            <?php endforeach; ?>
                            <button class="btn btn-sm btn-outline-danger"
                                data-action="<?= BASE_URL ?>admin/ajax.php?action=delete_job"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="This job and its applications will be deleted permanently.">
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
                <h5 class="modal-title">Job Details</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="adminModalBody"></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>