<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me  = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];

$keyword  = q('keyword');
$type     = q('type');
$category = q('category');
$location = q('location');
$page     = current_page();
$perPage  = 9;

$where  = ["j.status='Active'", "j.last_date >= CURDATE()", "c.account_status='Active'"];
$params = [];

if ($keyword !== '') {
    $where[] = "(j.job_title LIKE ? OR j.skills LIKE ? OR j.required_skills LIKE ?
                 OR j.category LIKE ? OR c.company_name LIKE ?)";
    $l = "%$keyword%";
    array_push($params, $l, $l, $l, $l, $l);
}
if ($type !== '') {
    $where[] = "j.job_type = ?";
    $params[] = $type;
}
if ($category !== '') {
    $where[] = "j.category = ?";
    $params[] = $category;
}
if ($location !== '') {
    $where[] = "(j.location LIKE ? OR j.city LIKE ? OR j.state LIKE ?)";
    $l = "%$location%";
    array_push($params, $l, $l, $l);
}
$w = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM jobs j JOIN companies c ON c.id=j.company_id WHERE $w", $params);
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);
$off   = ($page - 1) * $perPage;

$sql = "SELECT j.*, c.company_name, c.company_logo,
               (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.student_id = ?) AS applied
          FROM jobs j JOIN companies c ON c.id = j.company_id
         WHERE $w ORDER BY j.id DESC LIMIT $perPage OFFSET $off";
$st = $pdo->prepare($sql);
$st->execute(array_merge([$sid], $params));
$jobs = $st->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM jobs WHERE category<>'' ORDER BY category")
    ->fetchAll(PDO::FETCH_COLUMN);

$PAGE_TITLE = 'Browse Jobs';
$ROLE = 'student';
$ACTIVE = 'jobs';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="card p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-lg-4"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                placeholder="Search title, skill or company"></div>
        <div class="col-lg-2">
            <select class="form-select" name="type">
                <option value="">All Types</option>
                <?php foreach (['Full Time', 'Part Time', 'Internship', 'Remote'] as $t): ?>
                    <option <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2">
            <select class="form-select" name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2"><input class="form-control" name="location" value="<?= e($location) ?>"
                placeholder="City / state"></div>
        <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-brand flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
            <a class="btn btn-light" href="<?= BASE_URL ?>student/jobs.php"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</form>

<p class="meta"><?= (int) $total ?> job(s) found.</p>

<div class="row g-4">
    <?php if (!$jobs): ?>
        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="fa-solid fa-circle-info me-2"></i>No jobs match your filters.
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($jobs as $j): ?>
        <div class="col-md-6 col-xxl-4">
            <div class="job-card d-flex flex-column h-100">
                <div class="d-flex gap-3 mb-3">
                    <img class="job-logo" src="<?= e(avatar_url($j['company_logo'], 'companies/logos', $j['company_name'])) ?>" alt="">
                    <div class="min-w-0">
                        <h6 class="fw-bold mb-1 text-truncate"><?= e($j['job_title']) ?></h6>
                        <div class="meta text-truncate"><?= e($j['company_name']) ?></div>
                    </div>
                    <?php if ($j['applied']): ?><span class="badge badge-soft badge-soft-success ms-auto h-100">Applied</span><?php endif; ?>
                </div>
                <div class="mb-2">
                    <span class="chip"><i class="fa-solid fa-clock"></i><?= e($j['job_type']) ?></span>
                    <span class="chip chip-muted"><i class="fa-solid fa-location-dot"></i>
                        <?= nn($j['location'] ?: trim(($j['city'] ?? '') . ' ' . ($j['state'] ?? '')), 'N/A') ?></span>
                </div>
                <p class="meta flex-grow-1"><?= str_limit($j['job_description'], 100) ?></p>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">


                    
                    <span class="fw-bold text-brand small">
                        <?php
                        $salary = nn($j['salary'], 'Negotiable');

                        if ($salary !== 'Negotiable') {
                            $salary = preg_replace('/^\?/', '₹', $salary);
                            $salary = preg_replace('/\s-\s\?/', ' - ₹', $salary);
                        }

                        echo e($salary);
                        ?>
                    </span>
                    


                    <a class="btn btn-sm btn-brand" href="<?= BASE_URL ?>student/job-details.php?id=<?= (int)$j['id'] ?>">
                        View &amp; Apply</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-4"><?= page_links($page, $pages, $_GET) ?></div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>