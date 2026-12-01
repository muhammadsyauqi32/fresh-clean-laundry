<?php
declare(strict_types=1);

function loadEnv(string $rootDir): void
{
    foreach (['.env.local', '.env'] as $file) {
        $path = $rootDir . DIRECTORY_SEPARATOR . $file;
        if (!is_file($path)) {
            continue;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            continue;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));
            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            if (getenv($key) === false) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
            }
        }
    }
}

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    loadEnv(dirname(__DIR__));
    $databaseUrl = getenv('DATABASE_URL') ?: 'postgresql://postgres:postgres@localhost:5432/fresh_clean_laundry';
    $parts = parse_url($databaseUrl);
    if ($parts === false || !isset($parts['host'])) {
        throw new RuntimeException('Format DATABASE_URL tidak valid.');
    }

    $host = $parts['host'];
    $port = $parts['port'] ?? 5432;
    $dbname = ltrim($parts['path'] ?? '/fresh_clean_laundry', '/');
    $user = isset($parts['user']) ? urldecode($parts['user']) : 'postgres';
    $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';

    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $qParams);
        if (!empty($qParams['sslmode'])) {
            $dsn .= ";sslmode=" . $qParams['sslmode'];
        }
    }
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function withTransaction(callable $fn): mixed
{
    $pdo = getDb();
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function friendlyPgError(Throwable $e): string
{
    if ($e instanceof PDOException) {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $msg = strtolower($e->getMessage());

        if ($sqlState === '23503') {
            return 'Data tidak dapat dihapus karena masih digunakan oleh transaksi atau proses lain (Foreign Key Constraint).';
        }
        if ($sqlState === '23505') {
            if (str_contains($msg, 'no_hp')) {
                return 'Nomor HP sudah terdaftar. Gunakan nomor HP yang berbeda.';
            }
            if (str_contains($msg, 'nama_layanan')) {
                return 'Nama layanan sudah ada. Gunakan nama layanan yang berbeda.';
            }
            if (str_contains($msg, 'nama_bahan')) {
                return 'Nama bahan baku sudah ada. Gunakan nama bahan yang berbeda.';
            }
            if (str_contains($msg, 'pengiriman') && str_contains($msg, 'id_transaksi')) {
                return 'Transaksi ini sudah memiliki data pengiriman kurir.';
            }
            if (preg_match('/Key \(([^)]+)\)=\(([^)]+)\)/i', $e->getMessage(), $m)) {
                return "Data sudah terdaftar: {$m[1]} ({$m[2]}) sudah digunakan oleh data lain.";
            }
            return 'Data sudah terdaftar (nilai unik tidak boleh duplikat).';
        }
        if ($sqlState === '23514') {
            return 'Data melanggar aturan validasi basis data (mis. nilai harus positif, No. HP minimal 10 digit, atau tanggal estimasi minimal sama dengan tanggal transaksi).';
        }
        if ($sqlState === '42P01') {
            return 'Tabel basis data belum tersedia. Jalankan php db/setup.php terlebih dahulu.';
        }
        if ($sqlState === '22001') {
            return 'Teks yang dimasukkan terlalu panjang melebihi batas karakter kolom database.';
        }
    }
    return $e->getMessage();
}
