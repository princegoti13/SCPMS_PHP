<?php
require_once __DIR__ . '/includes/init.php';
$PAGE_TITLE = 'Browse Jobs';

$keyword  = q('keyword');
$location = q('location');
$type     = q('type');
$category = q('category');
$page     = current_page();
$perPage  = 9;

$where  = ["j.status = 'Active'", "j.last_date >= CURDATE()", "c.account_status = 'Active'"];
$params = [];

if ($keyword !== '') {
    $where[] = "(j.job_title LIKE ? OR j.skills LIKE ? OR j.required_skills LIKE ?
                 OR j.category LIKE ? OR c.company_name LIKE ?)";
    $like = '%' . $keyword . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($location !== '') {
    $where[] = "(j.location LIKE ? OR j.city LIKE ? OR j.state LIKE ?)";
    $like = '%' . $location . '%';
    array_push($params, $like, $like, $like);
}
if ($type !== '' && in_array($type, ['Full Time', 'Part Time', 'Internship', 'Remote'], true)) {
    $where[] = "j.job_type = ?";
    $params[] = $type;
}
if ($category !== '') {
    $where[] = "j.category = ?";
    $params[] = $category;
}

$sqlWhere = implode(' AND ', $where);

$total = scalar($pdo, "SELECT COUNT(*) FROM jobs j JOIN companies c ON c.id=j.company_id WHERE $sqlWhere", $params);
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);
$off   = ($page - 1) * $perPage;

$st = $pdo->prepare(
    "SELECT j.*, c.company_name, c.company_logo
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE $sqlWhere
      ORDER BY j.id DESC
      LIMIT $perPage OFFSET $off"
);
$st->execute($params);
$jobs = $st->fetchAll();

$categories = $pdo->query(
    "SELECT DISTINCT category FROM jobs WHERE category <> '' AND status='Active' ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/includes/public_top.php';
?>
<div class="container py-5">
    <h2 class="fw-bold mb-1">Available Jobs</h2>
    <p class="meta mb-4"><?= (int) $total ?> approved opening(s) found.</p>

    <form class="card p-3 mb-4" method="get">
        <div class="row g-2">
            <div class="col-lg-4"><input class="form-control" name="keyword" value="<?= e($keyword) ?>"
                    placeholder="Title, skill, company"></div>
            <div class="col-lg-3"><input class="form-control" name="location" value="<?= e($location) ?>"
                    placeholder="City / state"></div>
            <div class="col-lg-2">
                <select class="form-select" name="type">
                    <option value="">All Types</option>
                    <?php foreach (['Full Time', 'Part Time', 'Internship', 'Remote'] as $t): ?>
                        <option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-1 d-grid"><button class="btn btn-brand"><i class="fa-solid fa-filter"></i></button></div>
        </div>
    </form>

    <div class="row g-4">
        <?php if (!$jobs): ?>
            <div class="col-12">
                <div class="alert alert-warning mb-0">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>No jobs match your search.
                    <a href="<?= BASE_URL ?>jobs.php" class="alert-link">Clear filters</a>.
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($jobs as $job): ?>
            <div class="col-md-6 col-xl-4">
                <div class="job-card d-flex flex-column">
                    <div class="d-flex gap-3 mb-3">
                        <img class="job-logo" src="<?= e(avatar_url($job['company_logo'], 'companies/logos', $job['company_name'])) ?>" alt="logo">
                        <div class="min-w-0">
                            <h6 class="fw-bold mb-1"><?= e($job['job_title']) ?></h6>
                            <div class="meta"><?= e($job['company_name']) ?></div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <span class="chip"><i class="fa-solid fa-clock"></i><?= e($job['job_type']) ?></span>
                        <span class="chip chip-muted"><i class="fa-solid fa-briefcase"></i><?= nn($job['experience'], 'Fresher') ?></span>
                        <span class="chip chip-muted"><i class="fa-solid fa-users"></i><?= (int)$job['vacancy'] ?> vacancy</span>
                    </div>
                    <p class="meta flex-grow-1 mb-2"><?= str_limit($job['job_description'], 110) ?></p>
                    <div class="meta mb-2"><i class="fa-solid fa-location-dot me-1"></i>
                        <?= nn($job['location'] ?: trim(($job['city'] ?? '') . ' ' . ($job['state'] ?? '')), 'Not specified') ?></div>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="meta"><i class="fa-regular fa-calendar me-1"></i>Apply by <?= dt($job['last_date']) ?></span>
                        <a class="btn btn-sm btn-brand" href="<?= BASE_URL ?>job-details.php?id=<?= (int)$job['id'] ?>">View</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-4"><?= page_links($page, $pages, $_GET) ?></div>
</div>
<?php include __DIR__ . '/includes/public_bottom.php'; ?>