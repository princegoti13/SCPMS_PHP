<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me = refresh_session_user($pdo, 'student');

$resumeUrl = upload_url($me['resume'], 'students/resumes');
$PAGE_TITLE = 'Resume';
$ROLE = 'student';
$ACTIVE = 'resume';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4">
            <h6 class="section-title">Upload / Replace Resume</h6>
            <form class="ajax-form" method="post" enctype="multipart/form-data"
                action="<?= BASE_URL ?>student/ajax.php?action=upload_resume">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label required">Resume File</label>
                    <input class="form-control" type="file" name="resume" accept=".pdf,.doc,.docx" required>
                    <p class="meta mt-2 mb-0">Allowed formats: PDF, DOC, DOCX. Maximum size 3 MB.
                        Uploading a new file replaces the old one.</p>
                </div>
                <button class="btn btn-brand"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload Resume</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="section-title">Current Resume</h6>
            <?php if ($resumeUrl): ?>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="stat-icon bg-i4"><i class="fa-solid fa-file-pdf"></i></div>
                    <div class="min-w-0">
                        <b class="d-block text-truncate"><?= e($me['resume']) ?></b>
                        <span class="meta">Uploaded resume file</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-brand" href="<?= e($resumeUrl) ?>" target="_blank">
                        <i class="fa-solid fa-eye me-1"></i>View</a>
                    <a class="btn btn-outline-secondary" href="<?= e($resumeUrl) ?>" download>
                        <i class="fa-solid fa-download me-1"></i>Download</a>
                    <button class="btn btn-outline-danger"
                        data-action="<?= BASE_URL ?>student/ajax.php?action=delete_resume"
                        data-payload='{}' data-confirm="Your resume will be permanently deleted.">
                        <i class="fa-solid fa-trash me-1"></i>Delete</button>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-0">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    No resume uploaded yet. Companies prefer candidates with a resume attached.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>