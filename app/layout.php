<?php
declare(strict_types=1);

function iconSvg(string $name): string
{
    $attrs = 'width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" style="flex-shrink:0;"';
    return match ($name) {
        'washer' => "<svg {$attrs}><rect x='3' y='2' width='18' height='20' rx='1'/><line x1='3' y1='7' x2='21' y2='7'/><circle cx='7' cy='4.5' r='0.8' fill='currentColor'/><circle cx='10' cy='4.5' r='0.8' fill='currentColor'/><circle cx='12' cy='14' r='5'/><path d='M9.5 14c1-1.5 4-1.5 5 0'/></svg>",
        'receipt' => "<svg {$attrs}><path d='M5 3v18l2.5-1.5L10 21l2-1.5L14 21l2.5-1.5L19 21V3H5z'/><line x1='8' y1='8' x2='16' y2='8'/><line x1='8' y1='12' x2='16' y2='12'/><line x1='8' y1='16' x2='13' y2='16'/></svg>",
        'truck' => "<svg {$attrs}><rect x='2' y='5' width='13' height='11'/><path d='M15 9h4l3 3v4h-7V9z'/><circle cx='7' cy='18' r='2'/><circle cx='18' cy='18' r='2'/></svg>",
        'flask' => "<svg {$attrs}><path d='M9 3h6'/><path d='M10 3v5l-5 10a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-10V3'/><line x1='7.5' y1='15' x2='16.5' y2='15'/></svg>",
        'users' => "<svg {$attrs}><circle cx='9' cy='8' r='3.5'/><path d='M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6'/><circle cx='17' cy='9' r='2.5'/><path d='M16 14.5c2.8.4 5 2.7 5 5.5'/></svg>",
        'chart' => "<svg {$attrs}><line x1='4' y1='20' x2='20' y2='20'/><rect x='6' y='12' width='3' height='8'/><rect x='11' y='7' width='3' height='13'/><rect x='16' y='4' width='3' height='16'/></svg>",
        'home' => "<svg {$attrs}><path d='M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z'/></svg>",
        'tag' => "<svg {$attrs}><path d='M4 4h7l9 9-7 7-9-9V4z'/><circle cx='8.5' cy='8.5' r='1.2' fill='currentColor'/></svg>",
        'search' => "<svg {$attrs}><circle cx='11' cy='11' r='7'/><line x1='16.5' y1='16.5' x2='21' y2='21'/></svg>",
        'plus' => "<svg {$attrs}><line x1='12' y1='5' x2='12' y2='19'/><line x1='5' y1='12' x2='19' y2='12'/></svg>",
        'check' => "<svg {$attrs}><polyline points='20 6 9 17 4 12'/></svg>",
        'print' => "<svg {$attrs}><polyline points='6 9 6 2 18 2 18 9'/><path d='M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2'/><rect x='6' y='14' width='12' height='8'/></svg>",
        'download' => "<svg {$attrs}><path d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/><polyline points='7 10 12 15 17 10'/><line x1='12' y1='15' x2='12' y2='3'/></svg>",
        'menu' => "<svg {$attrs}><line x1='3' y1='6' x2='21' y2='6'/><line x1='3' y1='12' x2='21' y2='12'/><line x1='3' y1='18' x2='21' y2='18'/></svg>",
        'moon' => "<svg {$attrs}><path d='M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z'/></svg>",
        default => '',
    };
}

function statusTag(string $label, string $variant = 'default'): string
{
    $cls = $variant === 'primary' ? 'status-tag primary' : ($variant === 'alert' ? 'status-tag alert' : 'status-tag');
    return '<span class="' . $cls . '">' . h($label) . '</span>';
}

function isDashboardShell(string $currentPath, ?array $user): bool
{
    if ($user === null) {
        return false;
    }
    return !in_array($currentPath, ['/', '/cek-status', '/login'], true);
}

function renderHeader(string $title, string $currentPath): void
{
    $user = currentUser();
    $flash = popFlash();
    $useSidebar = isDashboardShell($currentPath, $user);

    $groups = [
        'Operasional' => [
            ['href' => '/dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'roles' => ['PEMILIK', 'KASIR', 'PETUGAS_CUCI', 'KURIR']],
            ['href' => '/transaksi/baru', 'label' => 'Terima Cucian', 'icon' => 'plus', 'roles' => ['PEMILIK', 'KASIR']],
            ['href' => '/transaksi', 'label' => 'Daftar Transaksi', 'icon' => 'receipt', 'roles' => ['PEMILIK', 'KASIR']],
            ['href' => '/tracking', 'label' => 'Proses Cuci', 'icon' => 'washer', 'roles' => ['PEMILIK', 'PETUGAS_CUCI', 'KASIR']],
            ['href' => '/pengiriman', 'label' => 'Pengiriman Kurir', 'icon' => 'truck', 'roles' => ['PEMILIK', 'KASIR', 'KURIR']],
        ],
        'Inventori & Master' => [
            ['href' => '/bahan-baku', 'label' => 'Bahan Baku', 'icon' => 'flask', 'roles' => ['PEMILIK', 'PETUGAS_CUCI']],
            ['href' => '/pelanggan', 'label' => 'Pelanggan', 'icon' => 'users', 'roles' => ['PEMILIK', 'KASIR']],
            ['href' => '/layanan', 'label' => 'Layanan & Tarif', 'icon' => 'tag', 'roles' => ['PEMILIK']],
            ['href' => '/pegawai', 'label' => 'Pegawai', 'icon' => 'users', 'roles' => ['PEMILIK']],
        ],
        'Analitik & Publik' => [
            ['href' => '/laporan', 'label' => 'Laporan', 'icon' => 'chart', 'roles' => ['PEMILIK', 'KASIR']],
            ['href' => '/cek-status', 'label' => 'Portal Cek Status', 'icon' => 'search', 'roles' => ['PEMILIK', 'KASIR', 'PETUGAS_CUCI', 'KURIR']],
        ],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($title) ?> | Fresh &amp; Clean Laundry Express</title>
  <link rel="stylesheet" href="/assets/style.css?v=<?= @filemtime(dirname(__DIR__) . '/public/assets/style.css') ?: time() ?>">
  <script>
    (function() {
      var t = localStorage.getItem('fcl_theme');
      if (t === 'dark' || t === 'light') {
        document.documentElement.setAttribute('data-theme', t);
      }
    })();
  </script>
</head>
<body>
<?php if ($useSidebar): ?>
<div class="app-shell">
  <div id="sidebar-backdrop" class="sidebar-backdrop no-print" onclick="toggleSidebar(false)"></div>
  <aside id="app-sidebar" class="app-sidebar no-print" aria-label="Menu operasional">
    <div>
      <div class="sidebar-brand">
        <a href="/dashboard" class="brand-link">
          <?= iconSvg('washer') ?>
          <span>Fresh &amp; Clean</span>
        </a>
        <button type="button" class="mobile-menu-btn" onclick="toggleSidebar(false)" aria-label="Tutup menu">
          &times;
        </button>
      </div>

      <nav class="sidebar-nav">
        <?php foreach ($groups as $groupName => $items):
            $visible = array_values(array_filter($items, fn($it) => in_array($user['role'], $it['roles'], true)));
            if (count($visible) === 0) continue;
        ?>
          <div class="sidebar-group-label"><?= h($groupName) ?></div>
          <?php foreach ($visible as $it):
              $active = $currentPath === $it['href'] || ($it['href'] !== '/transaksi' && str_starts_with($currentPath, $it['href'] . '/'));
              if ($it['href'] === '/transaksi' && preg_match('#^/transaksi/(?!baru$)#', $currentPath)) $active = true;
          ?>
            <a href="<?= h($it['href']) ?>" class="sidebar-link <?= $active ? 'active' : '' ?>" <?= $active ? 'aria-current="page"' : '' ?>>
              <?= iconSvg($it['icon']) ?>
              <span><?= h($it['label']) ?></span>
            </a>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </nav>
    </div>

    <div class="sidebar-user">
      <div style="font-size:15px; font-weight:600;"><?= h($user['nama_pegawai']) ?></div>
      <div class="font-mono-label" style="font-size:11px; color:var(--primary); margin:2px 0 12px;">
        <?= h(str_replace('_', ' ', $user['role'])) ?> (<?= h($user['id_pegawai']) ?>)
      </div>
      <div class="flex-row" style="gap:8px;">
        <a href="/login" class="btn-secondary btn-sm" style="flex:1;">Ganti Peran</a>
        <a href="/logout" class="btn-danger btn-sm">Keluar</a>
      </div>
    </div>
  </aside>

  <div class="app-main">
    <header class="app-topbar no-print">
      <div class="flex-row">
        <button type="button" class="mobile-menu-btn" onclick="toggleSidebar(true)" aria-label="Buka menu samping">
          <?= iconSvg('menu') ?>
        </button>
        <div class="font-mono-label" style="font-size:12px; color:var(--text-muted);"><?= h($title) ?></div>
      </div>

      <div class="flex-row">
        <?php if (in_array($user['role'], ['PEMILIK', 'KASIR'], true) && $currentPath !== '/transaksi/baru'): ?>
          <a href="/transaksi/baru" class="btn-primary btn-sm">
            <?= iconSvg('plus') ?>
            <span>Terima Cucian</span>
          </a>
        <?php endif; ?>
        <a href="/logout" class="btn-danger btn-sm">Keluar</a>
        <button type="button" class="icon-btn" onclick="toggleTheme()" aria-label="Ganti mode terang atau gelap">
          <?= iconSvg('moon') ?>
        </button>
      </div>
    </header>

    <main class="app-content">
      <?php if ($flash !== null): ?>
        <div class="container" style="margin-bottom:20px;">
          <div class="alert-box <?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
            <strong><?= $flash['type'] === 'error' ? 'Perhatian:' : 'Berhasil:' ?></strong>
            <?= h($flash['message']) ?>
          </div>
        </div>
      <?php endif; ?>
<?php else: ?>
<header class="site-header no-print">
  <div class="container header-inner">
    <div class="flex-row" style="gap:20px;">
      <a href="<?= $user ? '/dashboard' : '/' ?>" class="brand-link">
        <?= iconSvg('washer') ?>
        <span>Fresh &amp; Clean</span>
      </a>
      <nav aria-label="Navigasi utama" class="nav-desktop">
        <a href="/" class="nav-link <?= $currentPath === '/' ? 'active' : '' ?>">Beranda</a>
        <a href="/cek-status" class="nav-link <?= $currentPath === '/cek-status' ? 'active' : '' ?>">Cek Status</a>
      </nav>
    </div>

    <div class="header-actions">
      <button type="button" class="icon-btn" onclick="toggleTheme()" aria-label="Ganti mode terang atau gelap">
        <?= iconSvg('moon') ?>
      </button>
      <?php if ($user !== null): ?>
        <a href="/dashboard" class="btn-primary btn-sm">Buka Dashboard</a>
        <a href="/logout" class="btn-danger btn-sm">Keluar</a>
      <?php else: ?>
        <a href="/login" class="btn-primary btn-sm">Login Pegawai</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main>
<?php if ($flash !== null): ?>
  <div class="container" style="padding-top:20px;">
    <div class="alert-box <?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
      <strong><?= $flash['type'] === 'error' ? 'Perhatian:' : 'Berhasil:' ?></strong>
      <?= h($flash['message']) ?>
    </div>
  </div>
<?php endif; ?>
<?php endif;
}

function renderFooter(): void
{
    $user = currentUser();
    $currentPath = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
    $useSidebar = isDashboardShell($currentPath, $user);

    if ($useSidebar):
    ?>
    </main>
  </div>
</div>
<?php else: ?>
</main>
<footer class="site-footer no-print">
  <div class="container footer-inner">
    <div>
      <div class="flex-row" style="font-weight:600; font-size:18px;">
        <?= iconSvg('washer') ?>
        <span>Fresh &amp; Clean Laundry Express</span>
      </div>
      <p style="margin:6px 0 0; font-size:14px; opacity:0.9;">
        Sistem Operasional Terpadu &amp; Portal Pelacakan Status Cucian
      </p>
    </div>
    <div class="footer-links">
      <a href="/">Beranda</a>
      <a href="/cek-status">Cek Status Cucian</a>
      <a href="/login">Portal Pegawai</a>
    </div>
  </div>
</footer>
<?php endif; ?>
<script>
  function toggleTheme() {
    var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    var next = cur === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('fcl_theme', next);
  }
  function toggleSidebar(open) {
    var sb = document.getElementById('app-sidebar');
    var bd = document.getElementById('sidebar-backdrop');
    if (!sb || !bd) return;
    sb.classList.toggle('open', open);
    bd.classList.toggle('open', open);
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') toggleSidebar(false);
  });
  // Cegah klik ganda saat form dikirim (feedback langsung untuk pengguna awam)
  document.addEventListener('submit', function(e) {
    var form = e.target;
    if (!form || form.method.toLowerCase() !== 'post') return;
    var btn = form.querySelector('button[type="submit"]');
    if (btn && !btn.disabled) {
      btn.dataset.origText = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Memproses...';
    }
  });
</script>
</body>
</html>
<?php
}
