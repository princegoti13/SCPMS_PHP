<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
csrf_verify();

$sid    = auth_id('student');
$action = q('action');

/* keeps students.skills text column in sync with student_skills table */
function sync_skill_text(PDO $pdo, int $sid): void
{
    $st = $pdo->prepare("SELECT skill_name FROM student_skills WHERE student_id = ? ORDER BY id DESC");
    $st->execute([$sid]);
    $list = $st->fetchAll(PDO::FETCH_COLUMN);
    $up = $pdo->prepare("UPDATE students SET skills = ? WHERE id = ?");
    $up->execute([implode(', ', $list), $sid]);
}

switch ($action) {

    case 'update_profile':
        $name   = post('full_name');
        $enroll = post('enrollment_no');
        $email  = strtolower(post('email'));
        $phone  = post('phone');
        $gender = post('gender');
        $dob    = post('dob');
        $cgpa   = post('cgpa');
        $year   = post('passing_year');

        if ($name === '' || $enroll === '' || $email === '' || $phone === '' || $gender === '')
            json_out(false, 'Name, enrollment number, email, phone and gender are required.');
        if (!preg_match('/^[a-zA-Z .]{3,100}$/', $name)) json_out(false, 'Full name must contain letters only (3-100 characters).');
        if (!valid_email($email))  json_out(false, 'Please enter a valid email address.');
        if (!valid_phone($phone))  json_out(false, 'Phone number must be exactly 10 digits.');
        if (!in_array($gender, ['Male', 'Female', 'Other'], true)) json_out(false, 'Invalid gender selected.');
        if (!valid_date($dob))     json_out(false, 'Invalid date of birth.');
        if (!valid_pincode(post('pincode'))) json_out(false, 'Pincode must be 4 to 10 digits.');
        if ($cgpa !== '' && (!is_numeric($cgpa) || $cgpa < 0 || $cgpa > 10)) json_out(false, 'CGPA must be between 0 and 10.');
        if ($year !== '' && !preg_match('/^(19|20)\d{2}$/', $year)) json_out(false, 'Enter a valid 4-digit passing year.');
        foreach (['linkedin', 'github', 'portfolio'] as $u) {
            if (!valid_url(post($u))) json_out(false, ucfirst($u) . ' must be a valid URL (starting with https://).');
        }

        $dup = $pdo->prepare("SELECT id FROM students WHERE (email = ? OR enrollment_no = ?) AND id <> ? LIMIT 1");
        $dup->execute([$email, $enroll, $sid]);
        if ($dup->fetch()) json_out(false, 'This email or enrollment number is already used by another student.');

        $sql = "UPDATE students SET
              enrollment_no=?, full_name=?, email=?, phone=?, gender=?, dob=?, address=?, city=?, state=?,
              country=?, pincode=?, course=?, semester=?, college_name=?, university=?, passing_year=?,
              cgpa=?, linkedin=?, github=?, portfolio=?, preferred_role=?, preferred_location=?,
              employment_type=?, expected_salary=?
            WHERE id=?";
        $pdo->prepare($sql)->execute([
            $enroll,
            $name,
            $email,
            $phone,
            $gender,
            $dob !== '' ? $dob : null,
            post('address'),
            post('city'),
            post('state'),
            post('country'),
            post('pincode'),
            post('course'),
            post('semester'),
            post('college_name'),
            post('university'),
            $year !== '' ? $year : null,
            $cgpa !== '' ? $cgpa : null,
            post('linkedin'),
            post('github'),
            post('portfolio'),
            post('preferred_role'),
            post('preferred_location'),
            post('employment_type'),
            post('expected_salary'),
            $sid,
        ]);
        $_SESSION['student']['name'] = $name;
        json_out(true, 'Your profile has been updated successfully.', ['reload' => true]);

    case 'update_photo':
        $err  = null;
        $file = upload_file($_FILES['profile_photo'] ?? [], 'students/photos', ['jpg', 'jpeg', 'png', 'webp'], MAX_PHOTO_BYTES, $err);
        if ($file === false) json_out(false, $err ?? 'Could not upload profile photo.');
        if ($file === null)  json_out(false, 'Please choose an image file.');

        $old = $pdo->prepare("SELECT profile_photo FROM students WHERE id = ?");
        $old->execute([$sid]);
        $prev = (string) $old->fetchColumn();

        $pdo->prepare("UPDATE students SET profile_photo = ? WHERE id = ?")->execute([$file, $sid]);
        delete_upload('students/photos', $prev);
        $_SESSION['student']['photo'] = $file;
        json_out(true, 'Profile photo updated successfully.', ['reload' => true]);

    case 'change_password':
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $conf    = $_POST['confirm_password'] ?? '';

        if ($oldPass === '' || $newPass === '') json_out(false, 'Please fill all password fields.');
        if (strlen($newPass) < 6)  json_out(false, 'New password must be at least 6 characters long.');
        if ($newPass !== $conf)    json_out(false, 'New password and confirm password do not match.');

        $st = $pdo->prepare("SELECT password FROM students WHERE id = ?");
        $st->execute([$sid]);
        $stored = (string) $st->fetchColumn();
        if (!verify_password($oldPass, $stored)) json_out(false, 'Your current password is incorrect.');
        ensure_different_password($newPass, $stored);

        $pdo->prepare("UPDATE students SET password = ? WHERE id = ?")->execute([hash_password($newPass), $sid]);
        json_out(true, 'Password changed successfully.');

    case 'upload_resume':
        $err  = null;
        $file = upload_file($_FILES['resume'] ?? [], 'students/resumes', ['pdf', 'doc', 'docx'], MAX_RESUME_BYTES, $err);
        if ($file === false) json_out(false, $err ?? 'Could not upload resume file.');
        if ($file === null)  json_out(false, 'Please choose a resume file.');

        $st = $pdo->prepare("SELECT resume FROM students WHERE id = ?");
        $st->execute([$sid]);
        $prev = (string) $st->fetchColumn();

        $pdo->prepare("UPDATE students SET resume = ? WHERE id = ?")->execute([$file, $sid]);
        delete_upload('students/resumes', $prev);
        json_out(true, 'Resume uploaded successfully.', ['reload' => true]);

    case 'delete_resume':
        $st = $pdo->prepare("SELECT resume FROM students WHERE id = ?");
        $st->execute([$sid]);
        $prev = (string) $st->fetchColumn();
        if ($prev === '') json_out(false, 'No resume found to delete.');

        $pdo->prepare("UPDATE students SET resume = NULL WHERE id = ?")->execute([$sid]);
        delete_upload('students/resumes', $prev);
        json_out(true, 'Resume deleted successfully.', ['reload' => true]);

    case 'add_skill':
        $skill = post('skill_name');
        $level = post('skill_level');
        if ($skill === '') json_out(false, 'Please enter a skill name.');
        if (mb_strlen($skill) > 100) json_out(false, 'Skill name is too long (maximum 100 characters).');
        if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced', 'Expert'], true)) json_out(false, 'Invalid skill level.');

        $dup = $pdo->prepare("SELECT id FROM student_skills WHERE student_id = ? AND skill_name = ? LIMIT 1");
        $dup->execute([$sid, $skill]);
        if ($dup->fetch()) json_out(false, 'This skill has already been added to your profile.');

        $pdo->prepare("INSERT INTO student_skills (student_id, skill_name, skill_level) VALUES (?,?,?)")
            ->execute([$sid, $skill, $level]);
        sync_skill_text($pdo, $sid);
        json_out(true, 'Skill added successfully.', ['reload' => true]);

    case 'update_skill':
        $id    = (int) post('id');
        $level = post('skill_level');
        if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced', 'Expert'], true)) json_out(false, 'Invalid skill level.');
        $st = $pdo->prepare("UPDATE student_skills SET skill_level = ? WHERE id = ? AND student_id = ?");
        $st->execute([$level, $id, $sid]);
        if ($st->rowCount() === 0) json_out(false, 'Skill not found or nothing changed.');
        json_out(true, 'Skill level updated.');

    case 'delete_skill':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM student_skills WHERE id = ? AND student_id = ?");
        $st->execute([$id, $sid]);
        if ($st->rowCount() === 0) json_out(false, 'Skill not found.');
        sync_skill_text($pdo, $sid);
        json_out(true, 'Skill deleted successfully.', ['reload' => true]);

    case 'apply':
        $jobId = (int) post('job_id');
        if ($jobId <= 0) json_out(false, 'Invalid job selected.');

        $st = $pdo->prepare(
            "SELECT j.id, j.last_date, j.job_title FROM jobs j
           JOIN companies c ON c.id = j.company_id
          WHERE j.id = ? AND j.status = 'Active' AND c.account_status = 'Active' LIMIT 1"
        );
        $st->execute([$jobId]);
        $job = $st->fetch();
        if (!$job) json_out(false, 'This job is no longer available or has not been approved.');
        if (strtotime($job['last_date']) < strtotime(date('Y-m-d')))
            json_out(false, 'The last date to apply for this job has passed.');

        $dup = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND student_id = ? LIMIT 1");
        $dup->execute([$jobId, $sid]);
        if ($dup->fetch()) json_out(false, 'You have already applied for this job.');

        try {
            $pdo->prepare("INSERT INTO applications (job_id, student_id, status) VALUES (?,?, 'Pending')")
                ->execute([$jobId, $sid]);
        } catch (PDOException $ex) {
            json_out(false, (int) $ex->errorInfo[1] === 1062
                ? 'You have already applied for this job.'
                : 'Could not submit your application. Please try again.');
        }
        json_out(true, 'Your application for "' . $job['job_title'] . '" has been submitted.', ['reload' => true]);

    case 'withdraw':
        $id = (int) post('id');
        $st = $pdo->prepare("DELETE FROM applications WHERE id = ? AND student_id = ? AND status = 'Pending'");
        $st->execute([$id, $sid]);
        if ($st->rowCount() === 0)
            json_out(false, 'Only pending applications can be withdrawn.');
        json_out(
            true,
            'Application withdrawn successfully.',
            ['redirect' => BASE_URL . 'student/applications.php']
        );

    default:
        json_out(false, 'Unknown request.');
}
