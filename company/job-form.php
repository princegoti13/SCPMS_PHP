<?php
require_once __DIR__ . '/../includes/init.php';
require_company();
$me  = refresh_session_user($pdo, 'company');
$cid = (int) $me['id'];

$id  = (int) q('id');
$job = null;
if ($id > 0) {
    $st = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND company_id = ? LIMIT 1");
    $st->execute([$id, $cid]);
    $job = $st->fetch();
    if (!$job) {
        set_flash('error', 'Job not found.');
        redirect(BASE_URL . 'company/jobs.php');
    }
}
$v = static fn(string $k, string $d = '') => e($job[$k] ?? $d);

$PAGE_TITLE = $job ? 'Edit Job' : 'Post New Job';
$ROLE = 'company';
$ACTIVE = $job ? 'jobs' : 'post';
$USER = auth('company');
include __DIR__ . '/../includes/panel_top.php';
?>
<form class="ajax-form needs-validation" method="post" novalidate
    action="<?= BASE_URL ?>company/ajax.php?action=<?= $job ? 'update_job' : 'create_job' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <div class="card p-4 mb-4">
        <h6 class="section-title">Basic Details</h6>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label required">Job Title</label>
                <input class="form-control" name="job_title" value="<?= $v('job_title') ?>" maxlength="150" required>
            </div>
            <div class="col-md-3"><label class="form-label required">Category</label>
                <input class="form-control" name="category" value="<?= $v('category') ?>" maxlength="100"
                    list="catList" required>
                <datalist id="catList">
                    <?php foreach (
                        [
                            'IT & Software',
                            'Marketing',
                            'Finance',
                            'Human Resources',
                            'Design',
                            'Sales',
                            'Operations',
                            'Core Engineering',
                            'Education'
                        ] as $c
                    ): ?>
                        <option value="<?= $c ?>"><?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-md-3"><label class="form-label required">Job Type</label>
                <select class="form-select" name="job_type" required>
                    <?php foreach (['Full Time', 'Part Time', 'Internship', 'Remote'] as $t): ?>
                        <option <?= ($job['job_type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label required">Vacancy</label>
                <input class="form-control" type="number" min="1" max="10000" name="vacancy"
                    value="<?= $v('vacancy', '1') ?>" required>
            </div>
            <div class="col-md-3"><label class="form-label required">Experience</label>
                <input class="form-control" name="experience" value="<?= $v('experience') ?>" maxlength="100"
                    placeholder="Fresher / 1-2 Years" required>
            </div>
            <div class="col-md-3"><label class="form-label required">Qualification</label>
                <input class="form-control" name="qualification" value="<?= $v('qualification') ?>" maxlength="100"
                    placeholder="B.Tech / MCA / Any Graduate" required>
            </div>
            <div class="col-md-3"><label class="form-label required">Last Date to Apply</label>
                <input class="form-control" type="date" name="last_date" value="<?= $v('last_date') ?>"
                    min="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
    </div>

    <div class="card p-4 mb-4">
        <h6 class="section-title">Salary &amp; Location</h6>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Salary</label>
                <input class="form-control" name="salary" value="<?= $v('salary') ?>" maxlength="50"
                    placeholder="e.g. 4-6 LPA">
            </div>
            <div class="col-md-3"><label class="form-label">State</label>
                <input class="form-control" name="state" value="<?= $v('state') ?>" maxlength="100">
            </div>
            <div class="col-md-3"><label class="form-label">City</label>
                <input class="form-control" name="city" value="<?= $v('city') ?>" maxlength="100">
            </div>
            <div class="col-md-3"><label class="form-label">Location Label</label>
                <input class="form-control" name="location" value="<?= $v('location') ?>" maxlength="100"
                    placeholder="e.g. Pune (Hybrid)">
            </div>
        </div>
    </div>

    <div class="card p-4 mb-4">
        <h6 class="section-title">Job Content</h6>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Skills (comma separated)</label>
                <textarea class="form-control" name="skills" rows="2"
                    placeholder="PHP, MySQL, JavaScript"><?= $v('skills') ?></textarea>
            </div>
            <div class="col-md-6"><label class="form-label">Required Skills (short summary)</label>
                <textarea class="form-control" name="required_skills" rows="2"><?= $v('required_skills') ?></textarea>
            </div>
            <div class="col-12"><label class="form-label">Eligibility</label>
                <input class="form-control" name="eligibility" value="<?= $v('eligibility') ?>" maxlength="150"
                    placeholder="e.g. Minimum 6.0 CGPA, no active backlogs">
            </div>
            <div class="col-12"><label class="form-label required">Job Description</label>
                <textarea class="form-control" name="job_description" rows="4" required><?= $v('job_description') ?></textarea>
            </div>
            <div class="col-md-6"><label class="form-label">Responsibilities</label>
                <textarea class="form-control" name="responsibilities" rows="4"><?= $v('responsibilities') ?></textarea>
            </div>
            <div class="col-md-6"><label class="form-label">Benefits</label>
                <textarea class="form-control" name="benefits" rows="4"><?= $v('benefits') ?></textarea>
            </div>
        </div>
    </div>

    <?php if ($job): ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-circle-info me-2"></i>Current status: <?= badge($job['status']) ?>.
            Editing an approved job sends it back to the administrator for re-approval.
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-circle-info me-2"></i>New jobs are saved with status <b>Pending</b>
            and become visible to students only after admin approval.
        </div>
    <?php endif; ?>

    <div class="d-flex gap-2">
        <button class="btn btn-brand px-4"><i class="fa-solid fa-floppy-disk me-2"></i>
            <?= $job ? 'Update Job' : 'Publish Job' ?></button>
        <a class="btn btn-light" href="<?= BASE_URL ?>company/jobs.php">Cancel</a>
    </div>
</form>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>