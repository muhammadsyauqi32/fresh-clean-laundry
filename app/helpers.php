<?php
declare(strict_types=1);

function h(mixed $val): string
{
    return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function setFlash(string $type, string $message): void
{
    startAppSession();
    $_SESSION['fcl_flash'] = ['type' => $type, 'message' => $message];
}

function popFlash(): ?array
{
    startAppSession();
    $flash = $_SESSION['fcl_flash'] ?? null;
    unset($_SESSION['fcl_flash']);
    return is_array($flash) ? $flash : null;
}

function formatRupiah(mixed $val): string
{
    $num = (float) ($val ?? 0);
    $decimals = abs($num - round($num)) > 0.001 ? 2 : 0;
    return 'Rp ' . number_format($num, $decimals, ',', '.');
}

function formatNumber(mixed $val): string
{
    $num = (float) ($val ?? 0);
    $decimals = abs($num - round($num)) > 0.001 ? 2 : 0;
    return number_format($num, $decimals, ',', '.');
}

function formatDate(?string $val): string
{
    if (!$val) {
        return '-';
    }
    $ts = strtotime($val);
    if ($ts === false) {
        return $val;
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('d', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

function generateNextId(PDO $pdo, string $table, string $column, string $prefix, int $pad = 3): string
{
    $prefixLen = strlen($prefix) + 1;
    $regex = '^' . $prefix . '[0-9]+$';
    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING({$column} FROM CAST(? AS INTEGER)) AS INTEGER)) AS max_num FROM {$table} WHERE {$column} ~ ?"
    );
    $stmt->execute([$prefixLen, $regex]);
    $maxNum = (int) ($stmt->fetchColumn() ?: 0);
    return $prefix . str_pad((string) ($maxNum + 1), $pad, '0', STR_PAD_LEFT);
}

function csrfToken(): string
{
    startAppSession();
    if (empty($_SESSION['fcl_csrf'])) {
        $_SESSION['fcl_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['fcl_csrf'];
}

function verifyCsrf(): void
{
    startAppSession();
    $token = $_POST['_csrf'] ?? '';
    $expected = $_SESSION['fcl_csrf'] ?? '';
    if ($expected === '' || !hash_equals($expected, (string) $token)) {
        throw new RuntimeException('Sesi form tidak valid atau kedaluwarsa. Silakan muat ulang halaman.');
    }
}
