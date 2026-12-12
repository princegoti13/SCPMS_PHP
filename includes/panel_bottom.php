    </main>
    <?php
    $footerRole = $ROLE ?? 'student';
    $footerConfigs = [
        'student' => [
            'subtitle'   => 'Student Panel &mdash; explore verified opportunities, manage your profile and track applications.',
            'col1_title' => 'Quick Links',
            'col1'       => [
                ['Dashboard', 'student/dashboard.php', false],
                ['Browse Jobs', 'student/jobs.php', false],
                ['My Applications', 'student/applications.php', false],
                ['My Profile', 'student/profile.php', false],
            ],
            'col2_title' => 'Account &amp; Portal',
            'col2'       => [
                ['Edit Profile', 'student/edit-profile.php', false],
                ['My Skills', 'student/skills.php', false],
                ['Resume', 'student/resume.php', false],
                ['Visit Website', 'index.php', true],
                ['Logout', 'student/logout.php', false, true],
            ],
        ],
        'company' => [
            'subtitle'   => 'Company Panel &mdash; post job openings, review applicants and manage your hiring pipeline.',
            'col1_title' => 'Quick Links',
            'col1'       => [
                ['Dashboard', 'company/dashboard.php', false],
                ['Manage Jobs', 'company/jobs.php', false],
                ['Post New Job', 'company/job-form.php', false],
                ['Applications', 'company/applications.php', false],
            ],
            'col2_title' => 'Company Portal',
            'col2'       => [
                ['Company Profile', 'company/profile.php', false],
                ['Public Jobs', 'jobs.php', true],
                ['Visit Website', 'index.php', true],
                ['Logout', 'company/logout.php', false, true],
            ],
        ],
        'admin' => [
            'subtitle'   => 'Admin Panel &mdash; oversee students, companies, job approvals and placement reports.',
            'col1_title' => 'Quick Links',
            'col1'       => [
                ['Dashboard', 'admin/dashboard.php', false],
                ['Manage Students', 'admin/students.php', false],
                ['Manage Companies', 'admin/companies.php', false],
                ['Manage Jobs', 'admin/jobs.php', false],
            ],
            'col2_title' => 'Management &amp; Portal',
            'col2'       => [
                ['Job Approval', 'admin/job-approval.php', false],
                ['Applications', 'admin/applications.php', false],
                ['Reports', 'admin/reports.php', false],
                ['Visit Website', 'index.php', true],
                ['Logout', 'admin/logout.php', false, true],
            ],
        ],
    ];
    $footerConfig = $footerConfigs[$footerRole] ?? $footerConfigs['student'];
    ?>
    <footer class="app-footer">
        <div class="container-fluid px-0">
            <div class="row g-4">
                <div class="col-lg-5">
                    <h5 class="text-white"><i class="fa-solid fa-graduation-cap me-2"></i><?= e(APP_SHORT) ?></h5>
                    <p class="mb-0"><?= e(APP_NAME) ?> &mdash; <?= $footerConfig['subtitle'] ?></p>
                </div>
                <div class="col-6 col-lg-3">
                    <h6 class="text-white"><?= $footerConfig['col1_title'] ?></h6>
                    <?php foreach ($footerConfig['col1'] as $item): ?>
                        <a href="<?= BASE_URL . $item[1] ?>"<?= !empty($item[2]) ? ' target="_blank"' : '' ?>><?= e($item[0]) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="col-6 col-lg-4">
                    <h6 class="text-white"><?= $footerConfig['col2_title'] ?></h6>
                    <?php foreach ($footerConfig['col2'] as $item): ?>
                        <a href="<?= BASE_URL . $item[1] ?>"<?= !empty($item[2]) ? ' target="_blank"' : '' ?><?= !empty($item[3]) ? ' data-logout' : '' ?>><?= e($item[0]) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="small mb-0 text-center">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
        </div>
    </footer>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="<?= BASE_URL ?>assets/js/app.js"></script>
    <?php if (!empty($flash)): ?>
        <script>
            CP.toast('<?= e($flash['type']) ?>', <?= json_encode($flash['message']) ?>);
        </script>
    <?php endif; ?>
    </body>

    </html>