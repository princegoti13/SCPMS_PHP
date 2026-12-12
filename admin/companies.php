<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
refresh_session_user($pdo, 'admin');

$keyword = q('keyword');
$status = q('status');
$page = current_page();
$where = ['1=1'];
$params = [];
if ($keyword !== '') {
    $where[] = "(company_name LIKE ? OR email LIKE ? OR phone LIKE ? OR industry LIKE ? OR city LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l, $l, $l, $l);
}
if (in_array($status, ['Active', 'Inactive'], true)) {
    $where[] = 'account_status = ?';
    $params[] = $status;
}
$w = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM companies WHERE $w", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim = PER_PAGE;

$st = $pdo->prepare(
    "SELECT c.*, (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id) AS jobs_count
       FROM companies c WHERE $w ORDER BY c.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$PAGE_TITLE = 'Manage Companies';
$ROLE = 'admin';
$ACTIVE = 'companies';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-lg-6"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search company, email, industry or city"></div>
        <div class="col-lg-3"><select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <option <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                <option <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select></div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>admin/companies.php"><i class="fa-solid fa-rotate"></i></a>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>admin/export.php?type=companies">
                <i class="fa-solid fa-file-csv"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="fa-solid fa-building me-2 text-brand"></i>Companies</span>
        <span class="badge badge-soft badge-soft-info"><?= (int)$total ?> total</span>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company</th>
                    <th>Industry</th>
                    <th>City</th>
                    <th>Jobs</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows) echo empty_row(7, 'No companies found.'); ?>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $off + $i + 1 ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img class="avatar-sm" src="<?= e(avatar_url($r['company_logo'], 'companies/logos', $r['company_name'])) ?>" alt="">
                                <div><b><?= e($r['company_name']) ?></b>
                                    <div class="meta"><?= e($r['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="meta"><?= nn($r['industry']) ?></td>
                        <td class="meta"><?= nn($r['city']) ?></td>
                        <td><a class="badge badge-soft badge-soft-info text-decoration-none"
                                href="<?= BASE_URL ?>admin/jobs.php?company_id=<?= (int)$r['id'] ?>"><?= (int)$r['jobs_count'] ?></a></td>
                        <td><?= badge($r['account_status']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary"
                                onclick='cpLoadModal("<?= BASE_URL ?>admin/ajax.php?action=view_company",
                               {id:<?= (int)$r['id'] ?>}, "adminModal", "adminModalBody")'>
                                <i class="fa-solid fa-eye"></i></button>
                            <button class="btn btn-sm btn-outline-<?= $r['account_status'] === 'Active' ? 'warning' : 'success' ?>"
                                data-action="<?= BASE_URL ?>admin/ajax.php?action=toggle_company"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="Change this company's account status?">
                                <i class="fa-solid fa-<?= $r['account_status'] === 'Active' ? 'lock' : 'lock-open' ?>"></i></button>
                            <button class="btn btn-sm btn-outline-danger"
                                data-action="<?= BASE_URL ?>admin/ajax.php?action=delete_company"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="The company, its jobs and all applications will be deleted.">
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