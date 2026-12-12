<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
refresh_session_user($pdo, 'admin');

$page = current_page();
$total = scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE status='Pending'");
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim = PER_PAGE;

$rows = $pdo->query(
    "SELECT j.*, c.company_name, c.company_logo, c.email AS comp_email, c.city AS comp_city
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE j.status='Pending' ORDER BY j.id DESC LIMIT $lim OFFSET $off"
)->fetchAll();

$PAGE_TITLE = 'Job Approval';
$ROLE = 'admin';
$ACTIVE = 'approval';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="alert alert-info">
    <i class="fa-solid fa-circle-info me-2"></i>
    <b><?= (int)$total ?></b> job posting(s) are waiting for your approval.
    Approved jobs become visible to students immediately.
</div>

<div class="row g-4">
    <?php if (!$rows): ?>
        <div class="col-12">
            <div class="card p-5 text-center text-muted">
                <i class="fa-regular fa-circle-check fa-3x mb-3 text-success"></i>
                <h5 class="fw-bold">All caught up</h5>
                <p class="mb-0">There are no pending job postings right now.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($rows as $j): ?>
        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <div class="d-flex gap-3 mb-3">
                    <img class="job-logo" src="<?= e(avatar_url($j['company_logo'], 'companies/logos', $j['company_name'])) ?>" alt="">
                    <div class="min-w-0">
                        <h6 class="fw-bold mb-1"><?= e($j['job_title']) ?></h6>
                        <div class="meta"><?= e($j['company_name']) ?> &middot; <?= e($j['comp_email']) ?></div>
                    </div>
                    <span class="ms-auto"><?= badge($j['status']) ?></span>
                </div>
                <div class="mb-2">
                    <span class="chip"><i class="fa-solid fa-layer-group"></i><?= nn($j['category']) ?></span>
                    <span class="chip"><i class="fa-solid fa-clock"></i><?= e($j['job_type']) ?></span>
                    <span class="chip chip-muted"><i class="fa-solid fa-users"></i><?= (int)$j['vacancy'] ?> vacancy</span>
                    <span class="chip chip-muted"><i class="fa-solid fa-briefcase"></i><?= nn($j['experience']) ?></span>
                    <span class="chip chip-muted"><i class="fa-regular fa-calendar"></i><?= dt($j['last_date']) ?></span>
                </div>
                <p class="meta"><?= str_limit($j['job_description'], 220) ?></p>
                <div class="mt-auto d-flex flex-wrap gap-2 pt-2 border-top">
                    <button class="btn btn-sm btn-outline-secondary"
                        onclick='cpLoadModal("<?= BASE_URL ?>admin/ajax.php?action=view_job",
                           {id:<?= (int)$j['id'] ?>}, "adminModal", "adminModalBody")'>
                        <i class="fa-solid fa-eye me-1"></i>Full Details</button>
                    <button class="btn btn-sm btn-success"
                        data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                        data-payload='{"id":<?= (int)$j['id'] ?>,"status":"Active"}'
                        data-confirm="Approve and publish this job?">
                        <i class="fa-solid fa-check me-1"></i>Approve</button>
                    <button class="btn btn-sm btn-danger"
                        data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                        data-payload='{"id":<?= (int)$j['id'] ?>,"status":"Rejected"}'
                        data-confirm="Reject this job posting?">
                        <i class="fa-solid fa-xmark me-1"></i>Reject</button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-4"><?= page_links($page, $pages, $_GET) ?></div>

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