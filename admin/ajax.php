<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
csrf_verify();

$action = q('action');

switch ($action) {

    case 'toggle_student':
    case 'toggle_company':
        $table = $action === 'toggle_student' ? 'students' : 'companies';
        $id    = (int) post('id');
        $st    = $pdo->prepare("SELECT account_status FROM {$table} WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $cur = $st->fetchColumn();
        if ($cur === false) json_out(false, 'Record not found.');

        $new = $cur === 'Active' ? 'Inactive' : 'Active';
        $pdo->prepare("UPDATE {$table} SET account_status = ? WHERE id = ?")->execute([$new, $id]);
        json_out(true, 'Account status changed to ' . $new . '.');

    case 'delete_student':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(false, 'Student not found.');
        json_out(true, 'Student and all related records deleted successfully.');

    case 'delete_company':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM companies WHERE id = ?");
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(false, 'Company not found.');
        json_out(true, 'Company, its jobs and applications deleted successfully.');

    case 'job_status':
        $id     = (int) post('id');
        $status = post('status');
        if (!in_array($status, ['Pending', 'Active', 'Rejected', 'Closed'], true))
            json_out(false, 'Invalid job status value.');
        $st = $pdo->prepare("UPDATE jobs SET status = ? WHERE id = ?");
        $st->execute([$status, $id]);
        if ($st->rowCount() === 0) json_out(false, 'Job not found or already has this status.');
        json_out(true, 'Job status updated to ' . $status . '.');

    case 'delete_job':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(false, 'Job not found.');
        json_out(true, 'Job deleted successfully.');

    case 'delete_application':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM applications WHERE id = ?");
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(false, 'Application not found.');
        json_out(true, 'Application deleted successfully.');

    case 'app_status_form':
        $id = (int) post('id');
        $st = $pdo->prepare(
            "SELECT a.*, s.full_name, j.job_title FROM applications a
           JOIN students s ON s.id = a.student_id
           JOIN jobs j ON j.id = a.job_id WHERE a.id = ? LIMIT 1"
        );
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) json_out(false, 'Application not found.');

        ob_start(); ?>
        <form class="ajax-form" method="post" action="<?= BASE_URL ?>admin/ajax.php?action=update_app_status">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <p>Application of <b><?= e($row['full_name']) ?></b> for <b><?= e($row['job_title']) ?></b>.</p>
            <div class="mb-3"><label class="form-label required">Status</label>
                <select class="form-select" name="status" required>
                    <?php foreach (['Pending', 'Accepted', 'Rejected'] as $s): ?>
                        <option <?= $row['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Remark</label>
                <textarea class="form-control" name="company_remark" rows="3"><?= e($row['company_remark']) ?></textarea>
            </div>
            <button class="btn btn-brand w-100"><i class="fa-solid fa-check me-2"></i>Save</button>
        </form>
    <?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    case 'update_app_status':
        $id     = (int) post('id');
        $status = post('status');
        if (!in_array($status, ['Pending', 'Accepted', 'Rejected'], true)) json_out(false, 'Invalid status value.');
        $st = $pdo->prepare("UPDATE applications SET status = ?, company_remark = ? WHERE id = ?");
        $st->execute([$status, post('company_remark'), $id]);
        json_out(true, 'Application status updated to ' . $status . '.', ['reload' => true]);

    case 'view_student':
        $id = (int) post('id');
        $st = $pdo->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $s = $st->fetch();
        if (!$s) json_out(false, 'Student not found.');

        $sk = $pdo->prepare("SELECT skill_name, skill_level FROM student_skills WHERE student_id = ? ORDER BY id DESC");
        $sk->execute([$id]);
        $sk = $sk->fetchAll();

        $apps = $pdo->prepare(
            "SELECT j.job_title, c.company_name, a.status, a.application_date
           FROM applications a JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.id=j.company_id
          WHERE a.student_id = ? ORDER BY a.id DESC"
        );
        $apps->execute([$id]);
        $apps = $apps->fetchAll();
        $resume = upload_url($s['resume'], 'students/resumes');

        ob_start(); ?>
        <div class="d-flex gap-3 align-items-center mb-3">
            <img class="avatar-lg" style="width:80px;height:80px"
                src="<?= e(avatar_url($s['profile_photo'], 'students/photos', $s['full_name'])) ?>" alt="">
            <div>
                <h5 class="fw-bold mb-1"><?= e($s['full_name']) ?></h5>
                <div class="meta"><?= e($s['enrollment_no']) ?> &middot; <?= badge($s['account_status']) ?></div>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach (
                [
                    'Email' => $s['email'],
                    'Phone' => $s['phone'],
                    'Gender' => $s['gender'],
                    'DOB' => dt($s['dob']),
                    'Course' => $s['course'],
                    'Semester' => $s['semester'],
                    'CGPA' => $s['cgpa'],
                    'College' => $s['college_name'],
                    'University' => $s['university'],
                    'Passing Year' => $s['passing_year'],
                    'City' => $s['city'],
                    'State' => $s['state'],
                    'Country' => $s['country'],
                    'Pincode' => $s['pincode'],
                    'Preferred Role' => $s['preferred_role'],
                    'Registered' => dt($s['created_at']),
                ] as $k => $v
            ): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="meta"><?= e($k) ?></div>
                    <div class="fw-semibold"><?= nn($v) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($sk): ?>
            <h6 class="section-title mt-4">Skills</h6>
            <div><?php foreach ($sk as $x): ?><span class="chip"><?= e($x['skill_name']) ?>
                        <small>(<?= e($x['skill_level']) ?>)</small></span><?php endforeach; ?></div>
        <?php endif; ?>
        <h6 class="section-title mt-4">Applications (<?= count($apps) ?>)</h6>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Company</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$apps) echo empty_row(4, 'No applications.'); ?>
                    <?php foreach ($apps as $a): ?>
                        <tr>
                            <td><?= e($a['job_title']) ?></td>
                            <td><?= e($a['company_name']) ?></td>
                            <td class="meta"><?= dt($a['application_date']) ?></td>
                            <td><?= badge($a['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($resume): ?>
            <a class="btn btn-sm btn-brand mt-3" href="<?= e($resume) ?>" target="_blank">
                <i class="fa-solid fa-file-lines me-1"></i>View Resume</a>
        <?php endif; ?>
    <?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    case 'view_company':
        $id = (int) post('id');
        $st = $pdo->prepare("SELECT * FROM companies WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) json_out(false, 'Company not found.');

        $jobs = $pdo->prepare(
            "SELECT j.job_title, j.status, j.last_date,
                (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS apps
           FROM jobs j WHERE j.company_id = ? ORDER BY j.id DESC"
        );
        $jobs->execute([$id]);
        $jobs = $jobs->fetchAll();

        ob_start(); ?>
        <div class="d-flex gap-3 align-items-center mb-3">
            <img class="avatar-lg" style="width:80px;height:80px"
                src="<?= e(avatar_url($c['company_logo'], 'companies/logos', $c['company_name'])) ?>" alt="">
            <div>
                <h5 class="fw-bold mb-1"><?= e($c['company_name']) ?></h5>
                <div class="meta"><?= nn($c['industry']) ?> &middot; <?= badge($c['account_status']) ?></div>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach (
                [
                    'Email' => $c['email'],
                    'Phone' => $c['phone'],
                    'Website' => $c['website'],
                    'City' => $c['city'],
                    'State' => $c['state'],
                    'Pincode' => $c['pincode'],
                    'Address' => $c['address'],
                    'Registered' => dt($c['created_at']),
                ] as $k => $v
            ): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="meta"><?= e($k) ?></div>
                    <div class="fw-semibold"><?= nn($v) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (trim((string)$c['about_company']) !== ''): ?>
            <h6 class="section-title mt-4">About</h6>
            <p class="meta"><?= e($c['about_company']) ?></p>
        <?php endif; ?>
        <h6 class="section-title mt-3">Jobs (<?= count($jobs) ?>)</h6>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Last Date</th>
                        <th>Applications</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$jobs) echo empty_row(4, 'No jobs posted.'); ?>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td><?= e($j['job_title']) ?></td>
                            <td class="meta"><?= dt($j['last_date']) ?></td>
                            <td><?= (int)$j['apps'] ?></td>
                            <td><?= badge($j['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    case 'view_job':
        $id = (int) post('id');
        $st = $pdo->prepare("SELECT j.*, c.company_name, c.email AS comp_email, c.phone AS comp_phone
                           FROM jobs j JOIN companies c ON c.id=j.company_id WHERE j.id = ? LIMIT 1");
        $st->execute([$id]);
        $j = $st->fetch();
        if (!$j) json_out(false, 'Job not found.');

        ob_start(); ?>
        <h5 class="fw-bold mb-1"><?= e($j['job_title']) ?></h5>
        <p class="meta"><?= e($j['company_name']) ?> &middot; <?= e($j['comp_email']) ?>
            &middot; <?= e($j['comp_phone']) ?> &middot; <?= badge($j['status']) ?></p>
        <div class="row g-3">
            <?php foreach (
                [
                    'Category' => $j['category'],
                    'Type' => $j['job_type'],
                    'Vacancy' => $j['vacancy'],
                    'Experience' => $j['experience'],
                    'Qualification' => $j['qualification'],
                    'Salary' => $j['salary'],
                    'City' => $j['city'],
                    'State' => $j['state'],
                    'Location' => $j['location'],
                    'Last Date' => dt($j['last_date']),
                    'Posted On' => dt($j['created_at']),
                    'Eligibility' => $j['eligibility'],
                ] as $k => $v
            ): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="meta"><?= e($k) ?></div>
                    <div class="fw-semibold"><?= nn((string)$v) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php foreach (
            [
                'Description' => $j['job_description'],
                'Responsibilities' => $j['responsibilities'],
                'Benefits' => $j['benefits'],
                'Skills' => $j['skills'] ?: $j['required_skills']
            ] as $h => $b
        ):
            if (trim((string)$b) === '') continue; ?>
            <h6 class="section-title mt-3"><?= e($h) ?></h6>
            <p class="mb-2" style="white-space:pre-line"><?= e($b) ?></p>
        <?php endforeach; ?>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-sm btn-success"
                data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                data-payload='{"id":<?= (int)$j['id'] ?>,"status":"Active"}'
                data-confirm="Approve this job?"><i class="fa-solid fa-check me-1"></i>Approve</button>
            <button class="btn btn-sm btn-danger"
                data-action="<?= BASE_URL ?>admin/ajax.php?action=job_status"
                data-payload='{"id":<?= (int)$j['id'] ?>,"status":"Rejected"}'
                data-confirm="Reject this job?"><i class="fa-solid fa-xmark me-1"></i>Reject</button>
        </div>
<?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    default:
        json_out(false, 'Unknown request.');
}
