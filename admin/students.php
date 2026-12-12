<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
refresh_session_user($pdo, 'admin');

$keyword = q('keyword');
$status  = q('status');
$course  = q('course');
$page    = current_page();

$where = ['1=1'];
$params = [];
if ($keyword !== '') {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR enrollment_no LIKE ? OR phone LIKE ? OR college_name LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l, $l, $l, $l);
}
if (in_array($status, ['Active', 'Inactive'], true)) {
    $where[] = 'account_status = ?';
    $params[] = $status;
}
if ($course !== '') {
    $where[] = 'course = ?';
    $params[] = $course;
}
$w = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM students WHERE $w", $params);
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$off   = ($page - 1) * PER_PAGE;
$lim = PER_PAGE;

$st = $pdo->prepare(
    "SELECT s.*, (SELECT COUNT(*) FROM applications a WHERE a.student_id = s.id) AS apps
       FROM students s WHERE $w ORDER BY s.id DESC LIMIT $lim OFFSET $off"
);
$st->execute($params);
$rows = $st->fetchAll();

$courses = $pdo->query("SELECT DISTINCT course FROM students WHERE course IS NOT NULL AND course<>'' ORDER BY course")
    ->fetchAll(PDO::FETCH_COLUMN);

$PAGE_TITLE = 'Manage Students';
$ROLE = 'admin';
$ACTIVE = 'students';
$USER = auth('admin');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-lg-4"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search name, email, enrollment, phone"></div>
        <div class="col-lg-2"><select class="form-select" name="status" data-autosubmit>
                <option value="">All Status</option>
                <option <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                <option <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select></div>
        <div class="col-lg-3"><select class="form-select" name="course" data-autosubmit>
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= e($c) ?>" <?= $course === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>admin/students.php"><i class="fa-solid fa-rotate"></i></a>
            <a class="btn btn-outline-secondary" title="Export CSV"
                href="<?= BASE_URL ?>admin/export.php?type=students&amp;<?= e(http_build_query($_GET)) ?>">
                <i class="fa-solid fa-file-csv"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="fa-solid fa-user-graduate me-2 text-brand"></i>Students</span>
        <span class="badge badge-soft badge-soft-info"><?= (int)$total ?> total</span>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Enrollment</th>
                    <th>Course</th>
                    <th>CGPA</th>
                    <th>Applications</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows) echo empty_row(8, 'No students found.'); ?>
                <?php foreach ($rows as $i => $r): ?>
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
                        <td class="meta"><?= e($r['enrollment_no']) ?></td>
                        <td class="meta"><?= nn($r['course']) ?></td>
                        <td><?= nn($r['cgpa']) ?></td>
                        <td><span class="badge badge-soft badge-soft-info"><?= (int)$r['apps'] ?></span></td>
                        <td><?= badge($r['account_status']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary" title="View"
                                onclick='cpLoadModal("<?= BASE_URL ?>admin/ajax.php?action=view_student",
                               {id:<?= (int)$r['id'] ?>}, "adminModal", "adminModalBody")'>
                                <i class="fa-solid fa-eye"></i></button>
                            <button class="btn btn-sm btn-outline-<?= $r['account_status'] === 'Active' ? 'warning' : 'success' ?>"
                                title="Toggle status"
                                data-action="<?= BASE_URL ?>admin/ajax.php?action=toggle_student"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="Change this student's account status?">
                                <i class="fa-solid fa-<?= $r['account_status'] === 'Active' ? 'user-lock' : 'user-check' ?>"></i></button>
                            <button class="btn btn-sm btn-outline-danger" title="Delete"
                                data-action="<?= BASE_URL ?>admin/ajax.php?action=delete_student"
                                data-payload='{"id":<?= (int)$r['id'] ?>}'
                                data-confirm="The student and all related applications and skills will be deleted.">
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