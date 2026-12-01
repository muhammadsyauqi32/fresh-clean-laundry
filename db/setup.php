<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';

try {
    $pdo = getDb();
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $seed = file_get_contents(__DIR__ . '/seed.sql');

    echo "Menjalankan db/schema.sql...\n";
    $pdo->exec($schema);

    echo "Menjalankan db/seed.sql...\n";
    $pdo->exec($seed);

    echo "Setup database fresh_clean_laundry selesai.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal setup database: " . $e->getMessage() . "\n");
    exit(1);
}
