<?php
declare(strict_types=1);

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 60 * 60 * 12,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function currentUser(): ?array
{
    startAppSession();
    $u = $_SESSION['fcl_user'] ?? null;
    if (!is_array($u) || empty($u['id_pegawai']) || empty($u['role'])) {
        return null;
    }
    return $u;
}

function loginUser(array $user): void
{
    startAppSession();
    session_regenerate_id(true);
    $_SESSION['fcl_user'] = $user;
}

function logoutUser(): void
{
    startAppSession();
    unset($_SESSION['fcl_user']);
    session_destroy();
}

function requireRole(array $allowedRoles): array
{
    $user = currentUser();
    if ($user === null) {
        setFlash('error', 'Silakan pilih peran dan nama Anda untuk masuk.');
        redirect('/login');
    }
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        setFlash('error', 'Akses ditolak. Peran ' . str_replace('_', ' ', $user['role']) . ' tidak memiliki izin untuk halaman ini.');
        redirect('/dashboard');
    }
    return $user;
}
