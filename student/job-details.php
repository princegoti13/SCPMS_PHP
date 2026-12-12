<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me  = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];
$id  = (int) q('id');

$st = $pdo->prepare(
    "SELECT j.*, c.company_name, c.company_logo, c.website, c.industry, c.about_company, c.city AS comp_city
       FROM jobs j JOIN companies c ON c.id = j.company_id
      WHERE j.id = ? AND j.status='Active' AND c.account_status='Active' LIMIT 1"
);
$st->execute([$id]);
$job = $st->fetch();
if (!$job) {
    set_flash('error', 'Job not found or not approved.');
    redirect(BASE_URL . 'student/jobs.php');
}

$app = $pdo->prepare("SELECT * FROM applications WHERE job_id = ? AND student_id = ? LIMIT 1");
$app->execute([$id, $sid]);
$app = $app->fetch();

$expired = strtotime($job['last_date']) < strtotime(date('Y-m-d'));

$PAGE_TITLE = 'Job Details';
$ROLE = 'student';
$ACTIVE = 'jobs';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<a class="btn btn-sm btn-light mb-3" href="<?= BASE_URL ?>student/jobs.php">
    <i class="fa-solid fa-arrow-left me-1"></i>Back to jobs</a>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4">
            <div class="d-flex gap-3 align-items-center mb-3">
                <img class="job-logo" src="<?= e(avatar_url($job['company_logo'], 'companies/logos', $job['company_name'])) ?>" alt="">
                <div>
                    <h4 class="fw-bold mb-1"><?= e($job['job_title']) ?></h4>
                    <div class="meta"><i class="fa-solid fa-building me-1"></i><?= e($job['company_name']) ?></div>
                </div>
            </div>
            <div class="mb-3">
                <span class="chip"><i class="fa-solid fa-layer-group"></i><?= nn($job['category']) ?></span>
                <span class="chip"><i class="fa-solid fa-clock"></i><?= e($job['job_type']) ?></span>
                <span class="chip chip-muted"><i class="fa-solid fa-briefcase"></i><?= nn($job['experience'], 'Fresher') ?></span>
                <span class="chip chip-muted"><i class="fa-solid fa-graduation-cap"></i><?= nn($job['qualification']) ?></span>
                <span class="chip chip-muted"><i class="fa-solid fa-users"></i><?= (int)$job['vacancy'] ?> vacancy</span>
                <span class="chip chip-muted"><i class="fa-solid fa-location-dot"></i>
                    <?= nn($job['location'] ?: trim(($job['city'] ?? '') . ' ' . ($job['state'] ?? '')), 'N/A') ?></span>
            </div>

            <?php foreach (
                [
                    'Job Description' => $job['job_description'],
                    'Responsibilities' => $job['responsibilities'],
                    'Benefits' => $job['benefits'],
                    'Eligibility' => $job['eligibility'],
                ] as $h => $b
            ): if (trim((string)$b) === '') continue; ?>
                <h6 class="section-title mt-3"><?= e($h) ?></h6>
                <p style="white-space:pre-line" class="mb-2"><?= e($b) ?></p>
            <?php endforeach; ?>

            <?php $sk = skills_to_array($job['skills'] ?: $job['required_skills']);
            if ($sk): ?>
                <h6 class="section-title mt-3">Required Skills</h6>
                <div><?php foreach ($sk as $s): ?><span class="chip"><i class="fa-solid fa-check"></i><?= e($s) ?></span><?php endforeach; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-4 mb-4">
            <h6 class="section-title">Application</h6>
            <ul class="list-unstyled meta">
                <li class="mb-2"><i class="fa-solid fa-indian-rupee-sign me-2 text-brand"></i>
                    <b class="text-dark"><?= nn($job['salary'], 'Negotiable') ?></b>
                </li>
                <li class="mb-2"><i class="fa-regular fa-calendar me-2 text-brand"></i>
                    Last date: <b class="text-dark"><?= dt($job['last_date']) ?></b></li>
            </ul>

            <?php if ($app): ?>
                <div class="alert alert-info">
                    <i class="fa-solid fa-circle-check me-2"></i>You applied on
                    <b><?= dt($app['application_date'], 'd M Y') ?></b><br>
                    Current status: <?= badge($app['status']) ?>
                </div>
                <?php if ($app['company_remark']): ?>
                    <div class="alert alert-light border">
                        <b>Company remark:</b><br><?= nl2br(e($app['company_remark'])) ?>
                    </div>
                <?php endif; ?>
                <?php if ($app['status'] === 'Pending'): ?>
                    <button class="btn btn-outline-danger w-100"
                        data-action="<?= BASE_URL ?>student/ajax.php?action=withdraw"
                        data-payload='{"id":<?= (int)$app['id'] ?>}'
                        data-confirm="Your application will be withdrawn permanently.">
                        <i class="fa-solid fa-rotate-left me-2"></i>Withdraw Application</button>
                <?php endif; ?>
            <?php elseif ($expired): ?>
                <div class="alert alert-danger mb-0"><i class="fa-solid fa-ban me-2"></i>
                    The last date to apply has passed.</div>
            <?php else: ?>
                <?php if (empty($me['resume'])): ?>
                    <div class="alert alert-warning py-2 small">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        You have not uploaded a resume. <a href="<?= BASE_URL ?>student/resume.php">Upload now</a>.
                    </div>
                <?php endif; ?>
                <button class="btn btn-brand w-100"
                    data-action="<?= BASE_URL ?>student/ajax.php?action=apply"
                    data-payload='{"job_id":<?= (int)$job['id'] ?>}'
                    data-confirm="Do you want to apply for this job?">
                    <i class="fa-solid fa-paper-plane me-2"></i>Apply Now</button>
            <?php endif; ?>
        </div>

        <div class="card p-4">
            <h6 class="section-title">About the Company</h6>
            <p class="meta"><?= nn($job['about_company'], 'No description provided.') ?></p>
            <ul class="list-unstyled meta mb-0">
                <li><i class="fa-solid fa-industry me-2 text-brand"></i><?= nn($job['industry']) ?></li>
                <?php if ($job['website']): ?>
                    <li><i class="fa-solid fa-globe me-2 text-brand"></i>
                        <a href="<?= e($job['website']) ?>" target="_blank" rel="noopener">Visit website</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>