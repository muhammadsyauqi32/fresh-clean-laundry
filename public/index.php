<?php
declare(strict_types=1);

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/db.php';
require_once $rootDir . '/app/auth.php';
require_once $rootDir . '/app/helpers.php';
require_once $rootDir . '/app/layout.php';

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Izinkan file statis jika dijalankan via PHP built-in server
if (php_sapi_name() === 'cli-server') {
    $staticFile = __DIR__ . $uriPath;
    if ($uriPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

$path = rtrim($uriPath, '/') ?: '/';

switch (true) {
    case $path === '/':
        require $rootDir . '/pages/home.php';
        break;
    case $path === '/cek-status':
        require $rootDir . '/pages/cek_status.php';
        break;
    case $path === '/login':
        require $rootDir . '/pages/login.php';
        break;
    case $path === '/logout':
        logoutUser();
        redirect('/login');
        break;
    case $path === '/dashboard':
        require $rootDir . '/pages/dashboard.php';
        break;
    case $path === '/pelanggan':
        require $rootDir . '/pages/pelanggan.php';
        break;
    case $path === '/pegawai':
        require $rootDir . '/pages/pegawai.php';
        break;
    case $path === '/layanan':
        require $rootDir . '/pages/layanan.php';
        break;
    case $path === '/transaksi':
        require $rootDir . '/pages/transaksi.php';
        break;
    case $path === '/transaksi/baru':
        require $rootDir . '/pages/transaksi_baru.php';
        break;
    case preg_match('#^/transaksi/([A-Za-z0-9_-]+)$#', $path, $m) === 1:
        $_GET['id'] = $m[1];
        require $rootDir . '/pages/transaksi_nota.php';
        break;
    case $path === '/tracking':
        require $rootDir . '/pages/tracking.php';
        break;
    case $path === '/pengiriman':
        require $rootDir . '/pages/pengiriman.php';
        break;
    case $path === '/bahan-baku':
        require $rootDir . '/pages/bahan_baku.php';
        break;
    case $path === '/laporan':
        require $rootDir . '/pages/laporan.php';
        break;
    default:
        http_response_code(404);
        renderHeader('Halaman Tidak Ditemukan', $path);
        echo '<div class="container page-section"><div class="sharp-surface" style="padding:40px; text-align:center;">';
        echo '<h1>Halaman Tidak Ditemukan (404)</h1><p class="muted">Alamat yang Anda buka tidak tersedia.</p>';
        echo '<a href="/" class="btn-primary" style="margin-top:16px;">Kembali ke Beranda</a></div></div>';
        renderFooter();
        break;
}
