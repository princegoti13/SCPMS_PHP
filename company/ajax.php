<?php
require_once __DIR__ . '/../includes/init.php';
require_company();
csrf_verify();

$cid    = auth_id('company');
$action = q('action');

/** Shared validation + payload builder for create/update job. */
function job_payload(): array
{
    $title = post('job_title');
    $cat   = post('category');
    $type  = post('job_type');
    $vac   = post('vacancy');
    $exp   = post('experience');
    $qual  = post('qualification');
    $last  = post('last_date');
    $desc  = post('job_description');

    if (
        $title === '' || $cat === '' || $type === '' || $vac === '' || $exp === ''
        || $qual === '' || $last === '' || $desc === ''
    ) {
        json_out(false, 'Please fill all the required job fields.');
    }
    if (!in_array($type, ['Full Time', 'Part Time', 'Internship', 'Remote'], true))
        json_out(false, 'Invalid job type selected.');
    if (!ctype_digit($vac) || (int) $vac < 1 || (int) $vac > 10000)
        json_out(false, 'Vacancy must be a number between 1 and 10000.');
    if (!valid_date($last)) json_out(false, 'Please enter a valid last date.');
    if (strtotime($last) < strtotime(date('Y-m-d')))
        json_out(false, 'The last date to apply cannot be in the past.');
    if (mb_strlen($desc) < 20) json_out(false, 'Job description must be at least 20 characters long.');

    return [
        'job_title' => $title,
        'category' => $cat,
        'job_type' => $type,
        'vacancy' => (int) $vac,
        'experience' => $exp,
        'qualification' => $qual,
        'skills' => post('skills'),
        'salary' => post('salary'),
        'state' => post('state'),
        'city' => post('city'),
        'location' => post('location'),
        'required_skills' => post('required_skills'),
        'eligibility' => post('eligibility'),
        'job_description' => $desc,
        'responsibilities' => post('responsibilities'),
        'benefits' => post('benefits'),
        'last_date' => $last,
    ];
}

switch ($action) {

    case 'create_job':
        $d = job_payload();
        $pdo->prepare(
            "INSERT INTO jobs (company_id, job_title, category, job_type, vacancy, experience, qualification,
                           skills, salary, state, city, location, required_skills, eligibility,
                           job_description, responsibilities, benefits, last_date, status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'Pending')"
        )->execute([
            $cid,
            $d['job_title'],
            $d['category'],
            $d['job_type'],
            $d['vacancy'],
            $d['experience'],
            $d['qualification'],
            $d['skills'],
            $d['salary'],
            $d['state'],
            $d['city'],
            $d['location'],
            $d['required_skills'],
            $d['eligibility'],
            $d['job_description'],
            $d['responsibilities'],
            $d['benefits'],
            $d['last_date'],
        ]);
        json_out(
            true,
            'Job posted successfully. It will be visible to students after admin approval.',
            ['redirect' => BASE_URL . 'company/jobs.php']
        );

    case 'update_job':
        $id = (int) post('id');
        $own = $pdo->prepare("SELECT status FROM jobs WHERE id = ? AND company_id = ? LIMIT 1");
        $own->execute([$id, $cid]);
        $cur = $own->fetch();
        if (!$cur) json_out(false, 'Job not found or you are not allowed to edit it.');

        $d = job_payload();
        /* Rejected/Active edits go back to Pending; Closed jobs stay Closed until reopened. */
        $newStatus = $cur['status'] === 'Closed' ? 'Closed' : 'Pending';

        $pdo->prepare(
            "UPDATE jobs SET job_title=?, category=?, job_type=?, vacancy=?, experience=?, qualification=?,
                         skills=?, salary=?, state=?, city=?, location=?, required_skills=?, eligibility=?,
                         job_description=?, responsibilities=?, benefits=?, last_date=?, status=?
          WHERE id=? AND company_id=?"
        )->execute([
            $d['job_title'],
            $d['category'],
            $d['job_type'],
            $d['vacancy'],
            $d['experience'],
            $d['qualification'],
            $d['skills'],
            $d['salary'],
            $d['state'],
            $d['city'],
            $d['location'],
            $d['required_skills'],
            $d['eligibility'],
            $d['job_description'],
            $d['responsibilities'],
            $d['benefits'],
            $d['last_date'],
            $newStatus,
            $id,
            $cid,
        ]);
        json_out(
            true,
            'Job updated successfully. Status is now ' . $newStatus . '.',
            ['redirect' => BASE_URL . 'company/jobs.php']
        );

    case 'close_job':
    case 'reopen_job':
        $id  = (int) post('id');
        $new = $action === 'close_job' ? 'Closed' : 'Pending';
        $st  = $pdo->prepare("UPDATE jobs SET status = ? WHERE id = ? AND company_id = ?");
        $st->execute([$new, $id, $cid]);
        if ($st->rowCount() === 0) json_out(false, 'Job not found or status unchanged.');
        json_out(true, $action === 'close_job'
            ? 'Job closed successfully.'
            : 'Job reopened and sent for admin approval.');

    case 'view_job':
        $id = (int) post('id');
        $st = $pdo->prepare(
            "SELECT j.*, c.company_name, c.email AS comp_email, c.phone AS comp_phone
               FROM jobs j JOIN companies c ON c.id = j.company_id
              WHERE j.id = ? AND j.company_id = ? LIMIT 1"
        );
        $st->execute([$id, $cid]);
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
            <a class="btn btn-sm btn-brand" href="<?= BASE_URL ?>company/job-form.php?id=<?= (int)$j['id'] ?>">
                <i class="fa-solid fa-pen me-1"></i>Edit Job</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>company/applications.php?job_id=<?= (int)$j['id'] ?>">
                <i class="fa-solid fa-users-viewfinder me-1"></i>View Applicants</a>
        </div>
<?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    case 'delete_job':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM jobs WHERE id = ? AND company_id = ?");
        $st->execute([$id, $cid]);
        if ($st->rowCount() === 0) json_out(false, 'Job not found.');
        json_out(true, 'Job and its applications deleted successfully.');

    case 'status_form':
        $id = (int) post('id');
        $st = $pdo->prepare(
            "SELECT a.*, s.full_name, j.job_title FROM applications a
           JOIN jobs j ON j.id = a.job_id
           JOIN students s ON s.id = a.student_id
          WHERE a.id = ? AND j.company_id = ? LIMIT 1"
        );
        $st->execute([$id, $cid]);
        $row = $st->fetch();
        if (!$row) json_out(false, 'Application not found.');

        ob_start(); ?>
        <form class="ajax-form" method="post" action="<?= BASE_URL ?>company/ajax.php?action=update_status">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <p class="mb-3">Update the application of <b><?= e($row['full_name']) ?></b>
                for <b><?= e($row['job_title']) ?></b>.</p>
            <div class="mb-3"><label class="form-label required">Status</label>
                <select class="form-select" name="status" required>
                    <?php foreach (['Pending', 'Accepted', 'Rejected'] as $s): ?>
                        <option <?= $row['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Remark for the student</label>
                <textarea class="form-control" name="company_remark" rows="3"
                    placeholder="Interview details, reason, next steps..."><?= e($row['company_remark']) ?></textarea>
            </div>
            <button class="btn btn-brand w-100"><i class="fa-solid fa-check me-2"></i>Save Status</button>
        </form>
    <?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    case 'update_status':
        $id     = (int) post('id');
        $status = post('status');
        if (!in_array($status, ['Pending', 'Accepted', 'Rejected'], true)) json_out(false, 'Invalid status value.');
        if (mb_strlen(post('company_remark')) > 2000) json_out(false, 'Remark is too long (maximum 2000 characters).');

        $chk = $pdo->prepare("SELECT a.id FROM applications a JOIN jobs j ON j.id=a.job_id
                          WHERE a.id = ? AND j.company_id = ? LIMIT 1");
        $chk->execute([$id, $cid]);
        if (!$chk->fetch()) json_out(false, 'Application not found.');

        $pdo->prepare("UPDATE applications SET status = ?, company_remark = ? WHERE id = ?")
            ->execute([$status, post('company_remark'), $id]);
        json_out(true, 'Application status updated to ' . $status . '.', ['reload' => true]);

    case 'student_profile':
        $sid = (int) post('id');
        $chk = $pdo->prepare(
            "SELECT s.* FROM students s
           JOIN applications a ON a.student_id = s.id
           JOIN jobs j ON j.id = a.job_id
          WHERE s.id = ? AND j.company_id = ? LIMIT 1"
        );
        $chk->execute([$sid, $cid]);
        $s = $chk->fetch();
        if (!$s) json_out(false, 'Student profile not available.');

        $sk = $pdo->prepare("SELECT skill_name, skill_level FROM student_skills WHERE student_id = ? ORDER BY id DESC");
        $sk->execute([$sid]);
        $sk = $sk->fetchAll();
        $resume = upload_url($s['resume'], 'students/resumes');

        ob_start(); ?>
        <div class="d-flex gap-3 align-items-center mb-3">
            <img class="avatar-lg" style="width:80px;height:80px"
                src="<?= e(avatar_url($s['profile_photo'], 'students/photos', $s['full_name'])) ?>" alt="">
            <div>
                <h5 class="fw-bold mb-1"><?= e($s['full_name']) ?></h5>
                <div class="meta"><?= nn($s['preferred_role'], 'Role not specified') ?> &middot; <?= nn($s['enrollment_no']) ?></div>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach (
                [
                    'Email' => $s['email'],
                    'Phone' => $s['phone'],
                    'Gender' => $s['gender'],
                    'Course' => $s['course'],
                    'Semester' => $s['semester'],
                    'CGPA' => $s['cgpa'],
                    'College' => $s['college_name'],
                    'University' => $s['university'],
                    'Passing Year' => $s['passing_year'],
                    'City' => $s['city'],
                    'State' => $s['state'],
                    'Expected Salary' => $s['expected_salary'],
                ] as $k => $val
            ): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="meta"><?= e($k) ?></div>
                    <div class="fw-semibold"><?= nn($val) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($sk): ?>
            <h6 class="section-title mt-4">Skills</h6>
            <div><?php foreach ($sk as $x): ?>
                    <span class="chip"><?= e($x['skill_name']) ?> <small>(<?= e($x['skill_level']) ?>)</small></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="mt-4 d-flex flex-wrap gap-2">
            <?php if ($resume): ?><a class="btn btn-sm btn-brand" href="<?= e($resume) ?>" target="_blank">
                    <i class="fa-solid fa-file-lines me-1"></i>View Resume</a><?php endif; ?>
            <?php foreach (['linkedin' => 'fa-linkedin', 'github' => 'fa-github'] as $f => $ic):
                if (!$s[$f]) continue; ?>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= e($s[$f]) ?>">
                    <i class="fa-brands <?= $ic ?> me-1"></i><?= ucfirst($f) ?></a>
            <?php endforeach; ?>
            <?php if ($s['portfolio']): ?>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= e($s['portfolio']) ?>">
                    <i class="fa-solid fa-globe me-1"></i>Portfolio</a>
            <?php endif; ?>
        </div>
<?php
        json_out(true, 'ok', ['html' => ob_get_clean()]);

    case 'update_profile':
        $name  = post('company_name');
        $email = strtolower(post('email'));
        $phone = post('phone');
        if ($name === '' || $email === '' || $phone === '')
            json_out(false, 'Company name, email and phone are required.');
        if (!valid_email($email))            json_out(false, 'Please enter a valid email address.');
        if (!valid_phone($phone))            json_out(false, 'Phone number must be exactly 10 digits.');
        if (!valid_url(post('website')))     json_out(false, 'Website must be a valid URL.');
        if (!valid_pincode(post('pincode'))) json_out(false, 'Pincode must be 4 to 10 digits.');

        $dup = $pdo->prepare("SELECT id FROM companies WHERE email = ? AND id <> ? LIMIT 1");
        $dup->execute([$email, $cid]);
        if ($dup->fetch()) json_out(false, 'This email is already used by another company.');

        $pdo->prepare(
            "UPDATE companies SET company_name=?, email=?, phone=?, website=?, industry=?, address=?,
                              city=?, state=?, pincode=?, about_company=? WHERE id=?"
        )->execute([
            $name,
            $email,
            $phone,
            post('website'),
            post('industry'),
            post('address'),
            post('city'),
            post('state'),
            post('pincode'),
            post('about_company'),
            $cid,
        ]);
        $_SESSION['company']['name'] = $name;
        json_out(true, 'Company profile updated successfully.', ['reload' => true]);

    case 'update_logo':
        $err  = null;
        $file = upload_file($_FILES['company_logo'] ?? [], 'companies/logos', ['jpg', 'jpeg', 'png', 'webp'], MAX_PHOTO_BYTES, $err);
        if ($file === false) json_out(false, $err ?? 'Unable to upload logo.');
        if ($file === null)  json_out(false, 'Please choose a logo image.');

        $old = $pdo->prepare("SELECT company_logo FROM companies WHERE id = ?");
        $old->execute([$cid]);
        $prev = (string) $old->fetchColumn();

        $pdo->prepare("UPDATE companies SET company_logo = ? WHERE id = ?")->execute([$file, $cid]);
        delete_upload('companies/logos', $prev);
        $_SESSION['company']['photo'] = $file;
        json_out(true, 'Company logo updated successfully.', ['reload' => true]);

    case 'change_password':
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cf = $_POST['confirm_password'] ?? '';
        if ($old === '' || $new === '') json_out(false, 'Please fill all password fields.');
        if (strlen($new) < 6)           json_out(false, 'New password must be at least 6 characters long.');
        if ($new !== $cf)               json_out(false, 'New password and confirm password do not match.');

        $st = $pdo->prepare("SELECT password FROM companies WHERE id = ?");
        $st->execute([$cid]);
        $stored = (string) $st->fetchColumn();
        if (!verify_password($old, $stored)) json_out(false, 'Your current password is incorrect.');
        ensure_different_password($new, $stored);

        $pdo->prepare("UPDATE companies SET password = ? WHERE id = ?")->execute([hash_password($new), $cid]);
        json_out(true, 'Password changed successfully.');

    default:
        json_out(false, 'Unknown request.');
}
