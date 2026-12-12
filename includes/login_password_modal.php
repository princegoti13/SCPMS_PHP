<?php
/**
 * Shared Forgot Password modal for Student and Company login pages.
 * Expected: $pwModalAction (POST URL), $pwModalTitle (optional heading).
 */
$pwModalAction = $pwModalAction ?? '';
$pwModalTitle  = $pwModalTitle  ?? 'Forgot Password';

$renderPwInput = static function (string $name, string $label): void { ?>
    <div class="mb-3">
        <label class="form-label required"><?= e($label) ?></label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
            <input class="form-control" type="password" name="<?= e($name) ?>" minlength="6" required>
            <button class="btn btn-outline-secondary" type="button"
                onclick="const p=this.closest('.input-group').querySelector('input'),i=this.querySelector('i');p.type=p.type==='password'?'text':'password';i.classList.toggle('fa-eye');i.classList.toggle('fa-eye-slash');">
                <i class="fa-solid fa-eye"></i>
            </button>
        </div>
    </div>
<?php };
?>
<div class="modal fade" id="forgotPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-key me-2 text-brand"></i><?= e($pwModalTitle) ?></h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form class="ajax-form needs-validation" method="post" novalidate data-reset="yes"
                    action="<?= e($pwModalAction) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="forgot_password">
                    <div class="mb-3">
                        <label class="form-label required">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input class="form-control" type="email" name="email" required>
                        </div>
                    </div>
                    <?php $renderPwInput('new_password', 'New Password'); ?>
                    <?php $renderPwInput('confirm_password', 'Confirm New Password'); ?>
                    <button class="btn btn-brand w-100"><i class="fa-solid fa-key me-2"></i>Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
