<?php
require_once __DIR__ . '/includes/init.php';

$id = (int) q('id');
$st = $pdo->prepare(
    "SELECT j.*, c.company_name, c.company_logo, c.website, c.industry, c.about_company,
            c.city AS comp_city, c.state AS comp_state, c.email AS comp_email
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE j.id = ? AND j.status = 'Active' AND c.account_status = 'Active'
      LIMIT 1"
);
$st->execute([$id]);
$job = $st->fetch();

if (!$job) {
    set_flash('error', 'This job is not available or has not been approved yet.');
    redirect(BASE_URL . 'jobs.php');
}
$PAGE_TITLE = $job['job_title'];
$expired = strtotime($job['last_date']) < strtotime(date('Y-m-d'));

include __DIR__ . '/includes/public_top.php';
?>
<div class="container py-5">
    <a href="<?= BASE_URL ?>jobs.php" class="btn btn-sm btn-outline-secondary mb-3">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to jobs</a>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-4">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <img class="job-logo" src="<?= e(avatar_url($job['company_logo'], 'companies/logos', $job['company_name'])) ?>" alt="logo">
                    <div>
                        <h3 class="fw-bold mb-1"><?= e($job['job_title']) ?></h3>
                        <div class="meta"><i class="fa-solid fa-building me-1"></i><?= e($job['company_name']) ?>
                            &nbsp;<i class="fa-solid fa-location-dot ms-2 me-1"></i>
                            <?= nn($job['location'] ?: trim(($job['city'] ?? '') . ' ' . ($job['state'] ?? '')), 'Not specified') ?></div>
                    </div>
                </div>
                <div class="mb-3">
                    <span class="chip"><i class="fa-solid fa-layer-group"></i><?= nn($job['category']) ?></span>
                    <span class="chip"><i class="fa-solid fa-clock"></i><?= e($job['job_type']) ?></span>
                    <span class="chip chip-muted"><i class="fa-solid fa-briefcase"></i><?= nn($job['experience'], 'Fresher') ?></span>
                    <span class="chip chip-muted"><i class="fa-solid fa-graduation-cap"></i><?= nn($job['qualification']) ?></span>
                    <span class="chip chip-muted"><i class="fa-solid fa-users"></i><?= (int)$job['vacancy'] ?> vacancy</span>
                </div>

                <?php
                $blocks = [
                    'Job Description' => $job['job_description'],
                    'Responsibilities' => $job['responsibilities'],
                    'Benefits'        => $job['benefits'],
                    'Eligibility'     => $job['eligibility'],
                ];
                foreach ($blocks as $head => $body):
                    if (trim((string)$body) === '') continue; ?>
                    <h6 class="section-title mt-3"><?= e($head) ?></h6>
                    <p class="mb-2" style="white-space:pre-line"><?= e($body) ?></p>
                <?php endforeach; ?>

                <?php $skills = skills_to_array($job['skills'] ?: $job['required_skills']); ?>
                <?php if ($skills): ?>
                    <h6 class="section-title mt-3">Required Skills</h6>
                    <div><?php foreach ($skills as $s): ?><span class="chip"><i class="fa-solid fa-check"></i><?= e($s) ?></span><?php endforeach; ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4 mb-4">
                <h6 class="section-title">Job Summary</h6>
                <ul class="list-unstyled meta mb-3">
                    <li class="mb-2"><i class="fa-solid fa-indian-rupee-sign me-2 text-brand"></i>
                        <b class="text-dark"><?= nn($job['salary'], 'Negotiable') ?></b>
                    </li>
                    <li class="mb-2"><i class="fa-regular fa-calendar me-2 text-brand"></i>
                        Last date: <b class="text-dark"><?= dt($job['last_date']) ?></b></li>
                    <li class="mb-2"><i class="fa-solid fa-clock-rotate-left me-2 text-brand"></i>
                        Posted: <b class="text-dark"><?= dt($job['created_at']) ?></b></li>
                </ul>
                <?php if ($expired): ?>
                    <div class="alert alert-danger mb-0"><i class="fa-solid fa-ban me-2"></i>Applications are closed.</div>
                <?php elseif (logged_in('student')): ?>
                    <a class="btn btn-brand w-100" href="<?= BASE_URL ?>student/job-details.php?id=<?= (int)$job['id'] ?>">
                        <i class="fa-solid fa-paper-plane me-2"></i>Apply Now</a>
                <?php else: ?>
                    <a class="btn btn-brand w-100" href="<?= BASE_URL ?>student/login.php?redirect=<?= urlencode('job-details.php?id=' . (int)$job['id']) ?>">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Login to Apply</a>
                    <p class="meta text-center mt-2 mb-0">New here?
                        <a href="<?= BASE_URL ?>student/register.php">Create a student account</a>
                    </p>
                <?php endif; ?>
            </div>

            <div class="card p-4">
                <h6 class="section-title">About the Company</h6>
                <p class="meta mb-2"><?= nn($job['about_company'], 'No description provided.') ?></p>
                <ul class="list-unstyled meta mb-0">
                    <li><i class="fa-solid fa-industry me-2 text-brand"></i><?= nn($job['industry']) ?></li>
                    <li><i class="fa-solid fa-location-dot me-2 text-brand"></i>
                        <?= nn(trim($job['comp_city'] . ' ' . $job['comp_state'])) ?></li>
                    <?php if ($job['website']): ?>
                        <li><i class="fa-solid fa-globe me-2 text-brand"></i>
                            <a href="<?= e($job['website']) ?>" target="_blank" rel="noopener"><?= e($job['website']) ?></a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/public_bottom.php'; ?>