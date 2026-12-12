<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$type = q('type', 'students');

/** Streams an array of rows as a downloadable CSV file. */
function send_csv(string $filename, array $head, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");            // BOM so Excel shows Unicode correctly
    fputcsv($out, $head);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

$stamp = date('Y-m-d_His');

switch ($type) {

    case 'students':
        $keyword = q('keyword');
        $status = q('status');
        $course = q('course');
        $where = ['1=1'];
        $params = [];
        if ($keyword !== '') {
            $where[] = "(full_name LIKE ? OR email LIKE ? OR enrollment_no LIKE ? OR phone LIKE ?)";
            $l = "%$keyword%";
            array_push($params, $l, $l, $l, $l);
        }
        if (in_array($status, ['Active', 'Inactive'], true)) {
            $where[] = 'account_status = ?';
            $params[] = $status;
        }
        if ($course !== '') {
            $where[] = 'course = ?';
            $params[] = $course;
        }
        $st = $pdo->prepare("SELECT enrollment_no, full_name, email, phone, gender, dob, course, semester,
                                college_name, university, passing_year, cgpa, city, state, country,
                                preferred_role, expected_salary, account_status, created_at
                           FROM students WHERE " . implode(' AND ', $where) . " ORDER BY id DESC");
        $st->execute($params);
        send_csv(
            "students_$stamp.csv",
            [
                'Enrollment No',
                'Full Name',
                'Email',
                'Phone',
                'Gender',
                'DOB',
                'Course',
                'Semester',
                'College',
                'University',
                'Passing Year',
                'CGPA',
                'City',
                'State',
                'Country',
                'Preferred Role',
                'Expected Salary',
                'Status',
                'Registered On'
            ],
            $st->fetchAll(PDO::FETCH_NUM)
        );

    case 'companies':
        $st = $pdo->query("SELECT company_name, email, phone, industry, website, city, state, pincode,
                              account_status, created_at FROM companies ORDER BY id DESC");
        send_csv(
            "companies_$stamp.csv",
            ['Company Name', 'Email', 'Phone', 'Industry', 'Website', 'City', 'State', 'Pincode', 'Status', 'Registered On'],
            $st->fetchAll(PDO::FETCH_NUM)
        );

    case 'jobs':
        $st = $pdo->query(
            "SELECT c.company_name, j.job_title, j.category, j.job_type, j.vacancy, j.experience,
                j.qualification, j.salary, j.city, j.state, j.location, j.last_date, j.status,
                (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS apps, j.created_at
           FROM jobs j JOIN companies c ON c.id = j.company_id ORDER BY j.id DESC"
        );
        send_csv(
            "jobs_$stamp.csv",
            [
                'Company',
                'Job Title',
                'Category',
                'Type',
                'Vacancy',
                'Experience',
                'Qualification',
                'Salary',
                'City',
                'State',
                'Location',
                'Last Date',
                'Status',
                'Applications',
                'Posted On'
            ],
            $st->fetchAll(PDO::FETCH_NUM)
        );

    case 'applications':
        $keyword = q('keyword');
        $status = q('status');
        $where = ['1=1'];
        $params = [];
        if ($keyword !== '') {
            $where[] = "(s.full_name LIKE ? OR s.email LIKE ? OR j.job_title LIKE ? OR c.company_name LIKE ?)";
            $l = "%$keyword%";
            array_push($params, $l, $l, $l, $l);
        }
        if (in_array($status, ['Pending', 'Accepted', 'Rejected'], true)) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        $st = $pdo->prepare(
            "SELECT s.enrollment_no, s.full_name, s.email, s.phone, s.course, s.cgpa,
                j.job_title, c.company_name, a.application_date, a.status, a.company_remark
           FROM applications a
           JOIN students s ON s.id = a.student_id
           JOIN jobs j ON j.id = a.job_id
           JOIN companies c ON c.id = j.company_id
          WHERE " . implode(' AND ', $where) . " ORDER BY a.id DESC"
        );
        $st->execute($params);
        send_csv(
            "applications_$stamp.csv",
            [
                'Enrollment No',
                'Student',
                'Email',
                'Phone',
                'Course',
                'CGPA',
                'Job Title',
                'Company',
                'Applied On',
                'Status',
                'Company Remark'
            ],
            $st->fetchAll(PDO::FETCH_NUM)
        );

    case 'report':
        $from = valid_date(q('from')) && q('from') !== '' ? q('from') : date('Y-m-01');
        $to   = valid_date(q('to'))   && q('to')   !== '' ? q('to')   : date('Y-m-d');
        $st = $pdo->prepare(
            "SELECT c.company_name, COUNT(DISTINCT j.id) AS jobs, COUNT(a.id) AS apps,
                SUM(CASE WHEN a.status='Accepted' THEN 1 ELSE 0 END) AS accepted,
                SUM(CASE WHEN a.status='Rejected' THEN 1 ELSE 0 END) AS rejected,
                SUM(CASE WHEN a.status='Pending'  THEN 1 ELSE 0 END) AS pending
           FROM companies c
           LEFT JOIN jobs j ON j.company_id = c.id
           LEFT JOIN applications a ON a.job_id = j.id AND a.application_date BETWEEN ? AND ?
          GROUP BY c.id, c.company_name ORDER BY apps DESC"
        );
        $st->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
        send_csv(
            "placement_report_{$from}_to_{$to}.csv",
            ['Company', 'Jobs Posted', 'Applications', 'Accepted', 'Rejected', 'Pending'],
            $st->fetchAll(PDO::FETCH_NUM)
        );

    default:
        set_flash('error', 'Unknown export type.');
        redirect(BASE_URL . 'admin/dashboard.php');
}
