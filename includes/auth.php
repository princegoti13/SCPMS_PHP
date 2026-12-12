<?php

declare(strict_types=1);

/* Separate session keys so a student, a company and an admin
   can stay logged in at the same time in the same browser.      */

function login_user(string $role, array $data): void
{
    session_regenerate_id(true);
    $_SESSION[$role] = $data;
}

function logout_user(string $role): void
{
    unset($_SESSION[$role]);
    if (empty($_SESSION['student']) && empty($_SESSION['company']) && empty($_SESSION['admin'])) {
        session_unset();
        session_destroy();
    }
}

function auth(string $role): ?array
{
    return $_SESSION[$role] ?? null;
}
function auth_id(string $role): int
{
    return (int) ($_SESSION[$role]['id'] ?? 0);
}
function logged_in(string $role): bool
{
    return !empty($_SESSION[$role]['id']);
}

function require_role(string $role, string $loginUrl): array
{
    if (!logged_in($role)) {
        if (is_ajax()) json_out(false, 'Your session has expired. Please log in again.', ['redirect' => $loginUrl]);
        set_flash('warning', 'Please log in to continue.');
        redirect($loginUrl);
    }
    return $_SESSION[$role];
}

function require_student(): array
{
    return require_role('student', BASE_URL . 'student/login.php');
}
function require_company(): array
{
    return require_role('company', BASE_URL . 'company/login.php');
}
function require_admin(): array
{
    return require_role('admin',   BASE_URL . 'admin/login.php');
}

/** Re-reads the live row so blocked/deleted accounts are kicked out instantly. */
function refresh_session_user(PDO $pdo, string $role): array
{
    $table = ['student' => 'students', 'company' => 'companies', 'admin' => 'admins'][$role];
    $st = $pdo->prepare("SELECT * FROM {$table} WHERE id = ? LIMIT 1");
    $st->execute([auth_id($role)]);
    $row = $st->fetch();

    if (!$row || (isset($row['account_status']) && $row['account_status'] !== 'Active')) {
        logout_user($role);
        set_flash('error', 'Your account is inactive or no longer exists. Please contact the administrator.');
        redirect(BASE_URL . $role . '/login.php');
    }
    $_SESSION[$role]['name']  = $row['full_name'] ?? $row['company_name'];
    $_SESSION[$role]['photo'] = $row['profile_photo'] ?? $row['company_logo'] ?? null;
    return $row;
}
