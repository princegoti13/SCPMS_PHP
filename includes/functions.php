<?php

declare(strict_types=1);

/* ---------------- output / request helpers ---------------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function q(string $key, string $default = ''): string
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

function json_out(bool $ok, string $message, array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(
        ['status' => $ok ? 'success' : 'error', 'message' => $message],
        $extra
    ), JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        json_out(false, 'Security token expired. Please refresh the page and try again.');
    }
}

/* ---------------- flash messages ---------------- */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------------- validation ---------------- */

function valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9]{10}$/', $phone);
}

function valid_pincode(string $pin): bool
{
    return $pin === '' || (bool) preg_match('/^[0-9]{4,10}$/', $pin);
}

function valid_url(string $url): bool
{
    return $url === '' || (bool) filter_var($url, FILTER_VALIDATE_URL);
}

function valid_date(string $date): bool
{
    if ($date === '') return true;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/* ---------------- passwords (backward compatible) ---------------- */

function hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

/** Works with new bcrypt hashes AND old plain-text rows (e.g. admin123). */
function verify_password(string $plain, string $stored): bool
{
    if ($stored === '') return false;
    if (preg_match('/^\$(2y|argon2)/', $stored)) {
        return password_verify($plain, $stored);
    }
    return hash_equals($stored, $plain);
}

/** Silently upgrades a legacy plain-text password to bcrypt (no schema change). */
function upgrade_password(PDO $pdo, string $table, int $id, string $plain, string $stored): void
{
    if (!preg_match('/^\$(2y|argon2)/', $stored)) {
        $allowed = ['students', 'companies', 'admins'];
        if (!in_array($table, $allowed, true)) return;
        $st = $pdo->prepare("UPDATE {$table} SET password = ? WHERE id = ?");
        $st->execute([hash_password($plain), $id]);
    }
}

/* ---------------- file uploads ---------------- */

/**
 * @return string|null|false  filename on success, null when no file sent, false on error
 */
function upload_file(array $file, string $subdir, array $allowedExt, int $maxBytes, ?string &$error = null)
{
    $error = null;
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload failed. Please try a smaller file (error code ' . $file['error'] . ').';
        return false;
    }
    if ((int) $file['size'] <= 0) {
        $error = 'The selected file is empty.';
        return false;
    }
    if ((int) $file['size'] > $maxBytes) {
        $error = 'File is too large. Maximum allowed size is ' . round($maxBytes / 1048576, 1) . ' MB.';
        return false;
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        $error = 'Invalid file type. Allowed types: ' . strtoupper(implode(', ', $allowedExt)) . '.';
        return false;
    }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && !@getimagesize($file['tmp_name'])) {
        $error = 'The uploaded image is corrupted or not a real image.';
        return false;
    }

    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subdir);
    if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
        $error = 'Upload folder could not be created: ' . $dir;
        return false;
    }

    $name = bin2hex(random_bytes(6)) . '_' . time() . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) {
        $error = 'Could not save the file. Please check write permissions on the uploads folder.';
        return false;
    }
    return $name;
}

function delete_upload(string $subdir, ?string $filename): void
{
    if (!$filename) return;
    if (in_array($filename, ['default.png', 'default_company.png', 'default-admin.png'], true)) return;
    $path = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subdir)
        . DIRECTORY_SEPARATOR . basename($filename);
    if (is_file($path)) @unlink($path);
}

function upload_url(?string $file, string $subdir): ?string
{
    if (!$file) return null;
    $path = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subdir)
        . DIRECTORY_SEPARATOR . basename($file);
    return is_file($path) ? BASE_URL . 'uploads/' . $subdir . '/' . rawurlencode(basename($file)) : null;
}

/** Real photo when present, otherwise an auto-generated initials avatar. */
function avatar_url(?string $file, string $subdir, string $name): string
{
    return upload_url($file, $subdir) ?? (BASE_URL . 'assets/avatar.php?n=' . urlencode($name));
}

/* ---------------- formatting ---------------- */

function dt(?string $value, string $format = 'd M Y'): string
{
    if (!$value || $value === '0000-00-00' || str_starts_with($value, '0000')) return '-';
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : '-';
}

function nn(?string $value, string $fallback = '-'): string
{
    $value = trim((string) $value);
    return $value === '' ? $fallback : e($value);
}

function str_limit(?string $text, int $len = 110): string
{
    $text = trim(strip_tags((string) $text));
    return mb_strlen($text) > $len ? e(mb_substr($text, 0, $len)) . '&hellip;' : e($text);
}

function badge(string $status): string
{
    $map = [
        'Active'   => 'success',
        'Open'     => 'success',
        'Accepted' => 'success',
        'Pending'  => 'warning',
        'Inactive' => 'secondary',
        'Closed' => 'secondary',
        'Rejected' => 'danger',
    ];
    $cls = $map[$status] ?? 'info';
    return '<span class="badge badge-soft badge-soft-' . $cls . '">' . e($status) . '</span>';
}

function skills_to_array(?string $csv): array
{
    $out = array_filter(array_map('trim', preg_split('/[,;|]+/', (string) $csv) ?: []));
    return array_values(array_unique($out));
}

/* ---------------- pagination ---------------- */

function current_page(): int
{
    $p = (int) ($_GET['page'] ?? 1);
    return $p < 1 ? 1 : $p;
}

function page_links(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) return '';
    unset($query['page']);
    $url = static function (int $p) use ($query): string {
        $query['page'] = $p;
        return '?' . http_build_query($query);
    };
    $html  = '<nav><ul class="pagination pagination-sm justify-content-center mb-0 flex-wrap">';
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="'
        . e($url(max(1, $page - 1))) . '"><i class="fa-solid fa-angle-left"></i></a></li>';

    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($url(1)) . '">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="'
            . e($url($i)) . '">' . $i . '</a></li>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . e($url($pages)) . '">' . $pages . '</a></li>';
    }
    $html .= '<li class="page-item' . ($page >= $pages ? ' disabled' : '') . '"><a class="page-link" href="'
        . e($url(min($pages, $page + 1))) . '"><i class="fa-solid fa-angle-right"></i></a></li>';
    return $html . '</ul></nav>';
}

function scalar(PDO $pdo, string $sql, array $params = []): int
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function empty_row(int $colspan, string $text = 'No records found.'): string
{
    return '<tr><td colspan="' . $colspan . '" class="text-center text-muted py-5">'
        . '<i class="fa-regular fa-folder-open fa-2x d-block mb-2 opacity-50"></i>' . e($text) . '</td></tr>';
}

/** Reject reusing the existing password when changing or resetting it. */
function ensure_different_password(string $newPass, string $storedHash): void
{
    if (verify_password($newPass, $storedHash)) {
        json_out(false, 'Old password cannot be used as the new password. Please enter a new password.');
    }
}

/** Handle forgot_password POST action on student/company login pages. */
function handle_login_password_reset(PDO $pdo, string $table, string $inactiveMsg): void
{
    if (post('form_action') !== 'forgot_password') return;
    if (!in_array($table, ['students', 'companies'], true)) json_out(false, 'Invalid account type.');

    $email   = strtolower(post('email'));
    $newPass = $_POST['new_password'] ?? '';
    $conf    = $_POST['confirm_password'] ?? '';

    if ($email === '' || $newPass === '') json_out(false, 'Please fill all required fields.');
    if (!valid_email($email))             json_out(false, 'Please enter a valid email address.');
    if (strlen($newPass) < 6)             json_out(false, 'New password must be at least 6 characters long.');
    if ($newPass !== $conf)               json_out(false, 'New password and confirm password do not match.');

    $st = $pdo->prepare("SELECT id, password, account_status FROM {$table} WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();

    if (!$user) json_out(false, 'No account found with this email address.');
    if ($user['account_status'] !== 'Active') json_out(false, $inactiveMsg);
    ensure_different_password($newPass, (string) $user['password']);

    $pdo->prepare("UPDATE {$table} SET password = ? WHERE id = ?")
        ->execute([hash_password($newPass), (int) $user['id']]);
    json_out(true, 'Password updated successfully. You can now log in with your new password.');
}
