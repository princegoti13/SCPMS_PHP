-- SCPMS DUMMY DATA FINAL
-- Recreates only the previous dummy records and fixes the company FK issue.
-- 200 Students + 75 Companies + 600 Jobs
-- MariaDB / MySQL compatible

USE career_placement;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- REMOVE ONLY PREVIOUS DUMMY DATA
-- ============================================================

DELETE FROM jobs
WHERE company_id IN (
    SELECT id FROM companies WHERE email LIKE 'company%@example.com'
);

DELETE FROM companies
WHERE email LIKE 'company%@example.com';

DELETE FROM students
WHERE email LIKE 'student%@example.com';

-- ============================================================
-- NUMBER TABLE
-- ============================================================

DROP TEMPORARY TABLE IF EXISTS tmp_numbers;

CREATE TEMPORARY TABLE tmp_numbers (
    n INT NOT NULL PRIMARY KEY
);

INSERT INTO tmp_numbers (n)
SELECT a.n + (b.n * 10) + (c.n * 100) + 1
FROM
(SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
CROSS JOIN
(SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b
CROSS JOIN
(SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
 UNION ALL SELECT 5) c
WHERE (a.n + b.n * 10 + c.n * 100 + 1) <= 600;

-- ============================================================
-- 200 STUDENTS
-- 20 DIFFERENT COURSE TYPES

INSERT INTO students
(
    enrollment_no, full_name, email, phone, gender, dob,
    address, city, state, country, pincode,
    course, semester, college_name, university, passing_year, cgpa,
    skills, linkedin, github, portfolio, preferred_role,
    preferred_location, employment_type, expected_salary,
    profile_photo, resume, account_status
)
SELECT
    CONCAT('SCP', LPAD(n, 5, '0')),
    CONCAT(
        ELT(MOD(n-1,10)+1,
        'Aarav','Vivaan','Aditya','Arjun','Krish',
        'Rohan','Rahul','Harsh','Yash','Dev'),
        ' ',
        ELT(MOD(n-1,10)+1,
        'Patel','Shah','Goti','Mehta','Desai',
        'Joshi','Trivedi','Dave','Modi','Thakkar')
    ),
    CONCAT('student',n,'@example.com'),
    CONCAT('9',LPAD(n,9,'0')),
    ELT(MOD(n-1,3)+1,'Male','Female','Other'),
    DATE_ADD('2001-01-01',INTERVAL n DAY),
    CONCAT(n,' College Road'),
    ELT(MOD(n-1,10)+1,
    'Surat','Ahmedabad','Vadodara','Rajkot','Mumbai',
    'Pune','Delhi','Bengaluru','Hyderabad','Jaipur'),
    ELT(MOD(n-1,8)+1,
    'Gujarat','Maharashtra','Delhi','Karnataka',
    'Telangana','Rajasthan','Tamil Nadu','Madhya Pradesh'),
    'India',
    CONCAT('3',LPAD(n,5,'0')),

    -- 20 DIFFERENT COURSES
    ELT(MOD(n-1,20)+1,
    'BCA',
    'MCA',
    'B.Sc Computer Science',
    'B.Sc Information Technology',
    'B.Tech Computer Science',
    'B.Tech Information Technology',
    'B.Tech AI & ML',
    'B.Tech Data Science',
    'B.Tech Cyber Security',
    'B.Tech Software Engineering',
    'BBA',
    'B.Com',
    'B.Com Computer Applications',
    'M.Sc Computer Science',
    'M.Sc Information Technology',
    'Diploma Computer Engineering',
    'Diploma Information Technology',
    'B.Voc Software Development',
    'B.E Computer Engineering',
    'B.E Information Technology'
    ),

    MOD(n-1,8)+1,
    'Dr. VMP Sutex Bank College of Computer Applications',
    'Veer Narmad South Gujarat University',
    2026+MOD(n,2),
    ROUND(6.50+(MOD(n*37,350)/100),2),

    ELT(MOD(n-1,10)+1,
    'HTML, CSS, JavaScript',
    'PHP, MySQL, Bootstrap',
    'Java, Spring Boot, MySQL',
    'Python, Pandas, SQL',
    'React, JavaScript, Node.js',
    'C, C++, Data Structures',
    'Angular, TypeScript, Firebase',
    'AWS, Linux, Docker',
    'Git, GitHub, DevOps',
    'Python, SQL, Machine Learning'),

    CONCAT('https://linkedin.com/in/student',n),
    CONCAT('https://github.com/student',n),
    CONCAT('https://portfolio.example.com/student',n),

    ELT(MOD(n-1,10)+1,
    'Web Developer','PHP Developer','Java Developer',
    'Python Developer','React Developer','Software Developer',
    'Frontend Developer','Backend Developer','DevOps Engineer',
    'Data Analyst'),

    ELT(MOD(n-1,8)+1,
    'Surat','Ahmedabad','Vadodara','Rajkot',
    'Mumbai','Pune','Bengaluru','Remote'),

    ELT(MOD(n-1,4)+1,
    'Full Time','Internship','Part Time','Remote'),

    CONCAT('₹',25000+MOD(n*1375,50000)),
    'default_student.png',
    '',
    'Active'
FROM tmp_numbers
WHERE n <= 200;

-- ============================================================
-- 75 COMPANIES
-- ============================================================

INSERT INTO companies
(
    company_name, email, phone, password, company_logo,
    website, industry, address, city, state, pincode,
    about_company, account_status
)
SELECT
    CONCAT(
        ELT(MOD(n-1,15)+1,
        'TechNova','CodeCraft','CloudMatrix','SoftSphere','DataBridge',
        'WebCore','NextGen','InfoWave','DevStack','AppVertex',
        'ByteWorks','InnoSoft','CyberEdge','PixelLabs','LogicHive'),
        ' Solutions ',n
    ),
    CONCAT('company',n,'@example.com'),
    CONCAT('8',LPAD(n,9,'0')),
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC8cYbK8N2m4kM9j3m',
    'default_company.png',
    CONCAT('https://www.company',n,'.example.com'),
    ELT(MOD(n-1,8)+1,
    'Information Technology','Software Development','FinTech',
    'E-Commerce','EdTech','HealthTech','Cloud Computing',
    'Digital Services'),
    CONCAT(n,' Business Park'),
    ELT(MOD(n-1,10)+1,
    'Surat','Ahmedabad','Vadodara','Rajkot','Mumbai',
    'Pune','Delhi','Bengaluru','Hyderabad','Jaipur'),
    ELT(MOD(n-1,8)+1,
    'Gujarat','Maharashtra','Delhi','Karnataka',
    'Telangana','Rajasthan','Tamil Nadu','Madhya Pradesh'),
    CONCAT('3',LPAD(n,5,'0')),
    'We are a growing technology company focused on software and digital solutions.',
    'Active'
FROM tmp_numbers
WHERE n<=75;

-- ============================================================
-- COMPANY MAP
-- IMPORTANT:
-- Do NOT assume company IDs are 1..75.
-- Use the actual IDs created by the database.
-- ============================================================

DROP TEMPORARY TABLE IF EXISTS tmp_company_map;

CREATE TEMPORARY TABLE tmp_company_map (
    row_no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL
);

INSERT INTO tmp_company_map (company_id)
SELECT id
FROM companies
WHERE email LIKE 'company%@example.com'
ORDER BY id;

-- ============================================================
-- 600 JOBS
-- ============================================================

INSERT INTO jobs
(
    company_id, job_title, category, job_type, vacancy,
    experience, qualification, skills, salary, state, city,
    job_description, responsibilities, benefits, last_date, status
)
SELECT
    cm.company_id,

    ELT(MOD(n.n-1,12)+1,
    'PHP Developer','Web Developer','Frontend Developer',
    'Backend Developer','Full Stack Developer','React Developer',
    'Node.js Developer','Java Developer','Python Developer',
    'Software Developer','DevOps Engineer','Data Analyst'),

    ELT(MOD(n.n-1,8)+1,
    'Web Development','Software Development','Frontend Development',
    'Backend Development','Full Stack Development',
    'Cloud & DevOps','Data Science','Database'),

    ELT(MOD(n.n-1,4)+1,
    'Full Time','Part Time','Internship','Remote'),

    1+MOD(n.n,10),

    ELT(MOD(n.n-1,5)+1,
    'Fresher','0-1 Years','1-2 Years','2-3 Years','3-5 Years'),

    ELT(MOD(n.n-1,6)+1,
    'BCA / MCA','B.Tech / BE','BCA / B.Tech',
    'MCA / MSc IT','Any Graduate','B.Sc Computer Science'),

    ELT(MOD(n.n-1,10)+1,
    'HTML, CSS, JavaScript',
    'PHP, MySQL, Bootstrap',
    'Java, Spring Boot, MySQL',
    'Python, Django, SQL',
    'React, JavaScript, Node.js',
    'Angular, TypeScript',
    'Node.js, Express, MongoDB',
    'AWS, Linux, Docker',
    'Git, GitHub, DevOps',
    'SQL, MySQL, Database'),

    CONCAT('₹',20000+MOD(n.n*1379,80000),
           ' - ₹',45000+MOD(n.n*1789,120000)),

    ELT(MOD(n.n-1,8)+1,
    'Gujarat','Maharashtra','Delhi','Karnataka',
    'Telangana','Rajasthan','Tamil Nadu','Madhya Pradesh'),

    ELT(MOD(n.n-1,12)+1,
    'Surat','Ahmedabad','Vadodara','Rajkot','Mumbai','Pune',
    'Delhi','Bengaluru','Hyderabad','Jaipur','Chennai','Indore'),

    'We are looking for talented candidates to join our growing technology team and work on real-world projects.',

    'Develop applications, write clean code, collaborate with the team, test features and fix issues.',

    'Competitive salary, learning opportunities, flexible work environment and professional growth.',

    DATE_ADD(CURDATE(),INTERVAL (15+MOD(n.n,120)) DAY),

    CASE
        WHEN MOD(n.n,10) IN (0,1) THEN 'Pending'
        WHEN MOD(n.n,10) IN (2,3) THEN 'Rejected'
        WHEN MOD(n.n,10)=4 THEN 'Closed'
        ELSE 'Active'
    END

FROM tmp_numbers n
INNER JOIN tmp_company_map cm
    ON cm.row_no = MOD(n.n-1,75)+1
WHERE n.n<=600;

-- ============================================================
-- STUDENT APPLICATIONS
-- 3 APPLICATIONS PER STUDENT = 600 APPLICATIONS
-- ONLY ACTIVE JOBS ARE USED
-- ============================================================

DROP TEMPORARY TABLE IF EXISTS tmp_student_map;

CREATE TEMPORARY TABLE tmp_student_map (
    row_no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL
);

INSERT INTO tmp_student_map (student_id)
SELECT id
FROM students
WHERE email LIKE 'student%@example.com'
ORDER BY id;

DROP TEMPORARY TABLE IF EXISTS tmp_active_jobs;

CREATE TEMPORARY TABLE tmp_active_jobs (
    row_no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL
);

INSERT INTO tmp_active_jobs (job_id)
SELECT id
FROM jobs
WHERE status = 'Active'
AND company_id IN (
    SELECT id
    FROM companies
    WHERE email LIKE 'company%@example.com'
)
ORDER BY id;

INSERT INTO applications
(
    job_id,
    student_id,
    application_date,
    status,
    company_remark
)
SELECT
    aj.job_id,
    sm.student_id,
    DATE_SUB(
        NOW(),
        INTERVAL MOD((sm.row_no * 7) + x.app_no, 45) DAY
    ),
    CASE
        WHEN MOD(sm.row_no + x.app_no, 10) IN (0,1) THEN 'Accepted'
        WHEN MOD(sm.row_no + x.app_no, 10) IN (2,3) THEN 'Shortlisted'
        WHEN MOD(sm.row_no + x.app_no, 10) IN (4,5) THEN 'Rejected'
        ELSE 'Pending'
    END,
    CASE
        WHEN MOD(sm.row_no + x.app_no, 10) IN (0,1)
            THEN 'Candidate selected for the next stage.'
        WHEN MOD(sm.row_no + x.app_no, 10) IN (2,3)
            THEN 'Candidate shortlisted for interview.'
        WHEN MOD(sm.row_no + x.app_no, 10) IN (4,5)
            THEN 'Application reviewed but not selected.'
        ELSE
            'Application received and under review.'
    END
FROM tmp_student_map sm
CROSS JOIN (
    SELECT 1 AS app_no
    UNION ALL SELECT 2
    UNION ALL SELECT 3
) x
INNER JOIN tmp_active_jobs aj
    ON aj.row_no =
       MOD(
           ((sm.row_no - 1) * 3) + x.app_no - 1,
           (SELECT COUNT(*) FROM tmp_active_jobs)
       ) + 1;

DROP TEMPORARY TABLE IF EXISTS tmp_active_jobs;
DROP TEMPORARY TABLE IF EXISTS tmp_student_map;

-- ============================================================
-- CLEANUP
-- ============================================================

DROP TEMPORARY TABLE IF EXISTS tmp_company_map;
DROP TEMPORARY TABLE IF EXISTS tmp_numbers;

SET FOREIGN_KEY_CHECKS=1;

-- ============================================================
-- VERIFY
-- ============================================================

SELECT 'Students' AS table_name, COUNT(*) AS total
FROM students
WHERE email LIKE 'student%@example.com'

UNION ALL

SELECT 'Companies', COUNT(*)
FROM companies
WHERE email LIKE 'company%@example.com'

UNION ALL

SELECT 'Jobs', COUNT(*)
FROM jobs
WHERE company_id IN (
    SELECT id FROM companies WHERE email LIKE 'company%@example.com'
);

SELECT status, COUNT(*) AS total
FROM jobs
WHERE company_id IN (
    SELECT id FROM companies WHERE email LIKE 'company%@example.com'
)
GROUP BY status
ORDER BY status;
