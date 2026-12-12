<?php
require_once __DIR__ . '/../includes/init.php';
require_company();
$me = refresh_session_user($pdo, 'company');

$PAGE_TITLE = 'Company Profile';
$ROLE = 'company';
$ACTIVE = 'profile';
$USER = auth('company');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4 text-center">
            <h6 class="section-title">Company Logo</h6>
            <img id="logoPreview" class="avatar-lg mx-auto mb-3"
                src="<?= e(avatar_url($me['company_logo'], 'companies/logos', $me['company_name'])) ?>" alt="logo">
            <form class="ajax-form" method="post" enctype="multipart/form-data"
                action="<?= BASE_URL ?>company/ajax.php?action=update_logo">
                <?= csrf_field() ?>
                <input class="form-control mb-2" type="file" name="company_logo"
                    accept=".jpg,.jpeg,.png,.webp" data-preview="#logoPreview" required>
                <p class="meta">JPG, PNG or WEBP. Maximum 2 MB.</p>
                <button class="btn btn-brand w-100"><i class="fa-solid fa-upload me-2"></i>Update Logo</button>
            </form>
            <hr>
            <div class="text-start">
                <div class="meta">Account status</div>
                <div><?= badge($me['account_status']) ?></div>
                <div class="meta mt-2">Registered on</div>
                <div class="fw-semibold"><?= dt($me['created_at']) ?></div>
            </div>
        </div>

        <div class="card p-4 mt-4">
            <h6 class="section-title">Change Password</h6>
            <form class="ajax-form" method="post" data-reset="yes"
                action="<?= BASE_URL ?>company/ajax.php?action=change_password">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label required">Current Password</label>
                    <input class="form-control" type="password" name="old_password" required>
                </div>
                <div class="mb-2"><label class="form-label required">New Password</label>
                    <input class="form-control" type="password" name="new_password" minlength="6" required>
                </div>
                <div class="mb-3"><label class="form-label required">Confirm New Password</label>
                    <input class="form-control" type="password" name="confirm_password" minlength="6" required>
                </div>
                <button class="btn btn-outline-brand w-100"><i class="fa-solid fa-key me-2"></i>Update Password</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <form class="ajax-form card p-4" method="post" action="<?= BASE_URL ?>company/ajax.php?action=update_profile">
            <?= csrf_field() ?>
            <h6 class="section-title">Company Information</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label required">Company Name</label>
                    <input class="form-control" name="company_name" value="<?= e($me['company_name']) ?>" maxlength="150" required>
                </div>
                <div class="col-md-6"><label class="form-label required">Email</label>
                    <input class="form-control" type="email" name="email" value="<?= e($me['email']) ?>" maxlength="100" required>
                </div>
                <div class="col-md-4"><label class="form-label required">Phone (10 digits)</label>
                    <input class="form-control" name="phone" value="<?= e($me['phone']) ?>" data-phone
                        pattern="[0-9]{10}" maxlength="10" required>
                </div>
                <div class="col-md-4"><label class="form-label">Industry</label>
                    <input class="form-control" name="industry" value="<?= e($me['industry']) ?>" maxlength="100">
                </div>
                <div class="col-md-4"><label class="form-label">Website</label>
                    <input class="form-control" type="url" name="website" value="<?= e($me['website']) ?>" maxlength="150">
                </div>
                <div class="col-12"><label class="form-label">Address</label>
                    <textarea class="form-control" name="address" rows="2"><?= e($me['address']) ?></textarea>
                </div>
                <div class="col-md-4"><label class="form-label">City</label>
                    <input class="form-control" name="city" value="<?= e($me['city']) ?>" maxlength="100">
                </div>
                <div class="col-md-4"><label class="form-label">State</label>
                    <input class="form-control" name="state" value="<?= e($me['state']) ?>" maxlength="100">
                </div>
                <div class="col-md-4"><label class="form-label">Pincode</label>
                    <input class="form-control" name="pincode" value="<?= e($me['pincode']) ?>" maxlength="10">
                </div>
                <div class="col-12"><label class="form-label">About Company</label>
                    <textarea class="form-control" name="about_company" rows="4"><?= e($me['about_company']) ?></textarea>
                </div>
            </div>
            <div class="mt-3"><button class="btn btn-brand px-4">
                    <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes</button></div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>