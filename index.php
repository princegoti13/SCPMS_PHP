<?php
require_once __DIR__ . '/includes/init.php';
$PAGE_TITLE = 'Home';

$stats = [
    'students'  => scalar($pdo, "SELECT COUNT(*) FROM students  WHERE account_status='Active'"),
    'companies' => scalar($pdo, "SELECT COUNT(*) FROM companies WHERE account_status='Active'"),
    'jobs'      => scalar($pdo, "SELECT COUNT(*) FROM jobs WHERE status='Active' AND last_date >= CURDATE()"),
    'placed'    => scalar($pdo, "SELECT COUNT(*) FROM applications WHERE status='Accepted'"),
];

$latest = $pdo->query(
    "SELECT j.*, c.company_name, c.company_logo, c.city AS c_city
       FROM jobs j
       JOIN companies c ON c.id = j.company_id
      WHERE j.status = 'Active' AND j.last_date >= CURDATE() AND c.account_status = 'Active'
      ORDER BY j.id DESC
      LIMIT 6"
)->fetchAll();

$topCompanies = $pdo->query(
    "SELECT c.id, c.company_name, c.company_logo, c.industry, c.city,
            COUNT(j.id) AS total_jobs
       FROM companies c
       LEFT JOIN jobs j ON j.company_id = c.id AND j.status = 'Active'
      WHERE c.account_status = 'Active'
      GROUP BY c.id, c.company_name, c.company_logo, c.industry, c.city
      ORDER BY total_jobs DESC, c.company_name ASC
      LIMIT 8"
)->fetchAll();

include __DIR__ . '/includes/public_top.php';
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="chip chip-muted mb-3"><i class="fa-solid fa-bolt"></i> Campus Placement Made Simple</span>
                <h1>Find The Right Job.<br>Hire The Right Talent.</h1>
                <p class="mt-3 mb-4">A single platform where students build their profile, companies publish
                    verified openings and the placement cell keeps everything under control.</p>
                <form class="hero-search" action="<?= BASE_URL ?>jobs.php" method="get">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <input type="text" name="keyword" class="form-control border-0"
                                placeholder="Job title, skill or company">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="location" class="form-control border-0"
                                placeholder="City or state">
                        </div>
                        <div class="col-md-3 d-grid">
                            <button class="btn btn-brand"><i
                                    class="fa-solid fa-magnifying-glass me-2"></i>Search</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-lg-5">
                <div class="row g-3">
                    <?php
                    $cards = [
                        ['fa-user-graduate', $stats['students'],  'Registered Students'],
                        ['fa-building',      $stats['companies'], 'Hiring Companies'],
                        ['fa-briefcase',     $stats['jobs'],      'Live Job Openings'],
                        ['fa-award',         $stats['placed'],    'Students Selected'],
                    ];
                    foreach ($cards as [$ic, $val, $lbl]): ?>
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-icon bg-i1"><i class="fa-solid <?= $ic ?>"></i></div>
                            <div>
                                <h3><?= (int) $val ?></h3><span><?= e($lbl) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
        <div>
            <p class="section-title mb-1">Opportunities</p>
            <h2 class="fw-bold mb-0">Latest Job Openings</h2>
        </div>
        <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-brand">
            View All Jobs <i class="fa-solid fa-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="row g-4">
        <?php if (!$latest): ?>
        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="fa-solid fa-circle-info me-2"></i>No approved job openings are available right now.
            </div>
        </div>
        <?php endif; ?>

        <?php foreach ($latest as $job): ?>
        <div class="col-md-6 col-xl-4">
            <div class="job-card d-flex flex-column">
                <div class="d-flex gap-3 mb-3">
                    <img class="job-logo"
                        src="<?= e(avatar_url($job['company_logo'], 'companies/logos', $job['company_name'])) ?>"
                        alt="logo">
                    <div class="min-w-0">
                        <h6 class="fw-bold mb-1 text-truncate"><?= e($job['job_title']) ?></h6>
                        <div class="meta text-truncate"><i
                                class="fa-solid fa-building me-1"></i><?= e($job['company_name']) ?></div>
                    </div>
                </div>
                <div class="mb-2">
                    <span class="chip"><i class="fa-solid fa-clock"></i><?= e($job['job_type']) ?></span>
                    <span class="chip chip-muted"><i class="fa-solid fa-location-dot"></i>
                        <?= nn($job['location'] ?: trim(($job['city'] ?? '') . ' ' . ($job['state'] ?? '')), 'Not specified') ?></span>
                </div>
                <p class="meta flex-grow-1"><?= str_limit($job['job_description'] ?: $job['skills'], 105) ?></p>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="fw-bold text-brand"><i
                            class="fa-solid fa-indian-rupee-sign me-1"></i><?= nn($job['salary'], 'Negotiable') ?></span>
                    <a class="btn btn-sm btn-brand"
                        href="<?= BASE_URL ?>job-details.php?id=<?= (int) $job['id'] ?>">Details</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="bg-white py-5 border-top">
    <div class="container">
        <p class="section-title mb-1 text-center">Recruiters</p>
        <h2 class="fw-bold text-center mb-4">Companies Hiring With Us</h2>
        <div class="row g-3">
            <?php if (!$topCompanies): ?>
            <div class="col-12 text-center text-muted">No companies have registered yet.</div>
            <?php endif; ?>
            <?php foreach ($topCompanies as $c): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="job-card text-center">
                    <img class="job-logo mb-2"
                        src="<?= e(avatar_url($c['company_logo'], 'companies/logos', $c['company_name'])) ?>"
                        alt="logo">
                    <h6 class="fw-bold mb-1"><?= e($c['company_name']) ?></h6>
                    <div class="meta"><?= nn($c['industry'], 'Industry not set') ?></div>
                    <span class="chip mt-2"><i class="fa-solid fa-briefcase"></i><?= (int) $c['total_jobs'] ?> open
                        roles</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <?php
        $panels = [
            ['fa-user-graduate', 'Students', 'Create your profile, add skills, upload your resume and apply to verified jobs in one click.', 'student'],
            ['fa-building',      'Companies', 'Post openings, screen applicants, shortlist candidates and update their status instantly.', 'company'],
            ['fa-user-shield',   'Placement Cell', 'Approve jobs, monitor applications, manage accounts and export detailed reports.', 'admin'],
        ];
        foreach ($panels as [$ic, $title, $desc, $role]): ?>
        <div class="col-md-4">
            <div class="job-card h-100">
                <div class="stat-icon bg-i1 mb-3"><i class="fa-solid <?= $ic ?>"></i></div>
                <h5 class="fw-bold"><?= e($title) ?></h5>
                <p class="meta"><?= e($desc) ?></p>
                <a class="btn btn-outline-brand btn-sm" href="<?= BASE_URL . $role ?>/login.php">
                    <?= e($title) ?> Login <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/public_bottom.php'; ?>