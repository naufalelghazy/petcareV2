<?php
// Shared Mobile-First App Shell for PetCare Customer Portal

function portal_initials($name) {
    $parts = preg_split('/\s+/', trim($name ?: 'P'));
    $init = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $init .= strtoupper(substr($p, 0, 1));
    }
    return $init ?: 'P';
}

function portal_pet_avatar($spesies, $ras = '') {
    return resolvePetAvatar($spesies, $ras, '../');
}

function portal_render_head($pageTitle) {
    $appName = htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8');
    $title = htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#F6F8FC">
    <title>{$title} - {$appName}</title>
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/portal.css?v=4.1">
</head>
<body>
    <a href="#portal-main" class="skip-link">Lewati ke konten utama</a>
HTML;
}

function portal_render_shell_start($activeKey, $pageTitle, $options = []) {
    $GLOBALS['__portal_active_key'] = $activeKey;
    $custName = htmlspecialchars($_SESSION['customer_nama'] ?? 'Pelanggan', ENT_QUOTES, 'UTF-8');
    $initials = htmlspecialchars(portal_initials($_SESSION['customer_nama'] ?? 'P'), ENT_QUOTES, 'UTF-8');
    $titleEsc = htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');
    $hasNotif = !empty($options['has_active_alert']);
    $rightActionHtml = $options['right_action_html'] ?? '';
    ?>
    <div class="mp-app">
        <?php if ($activeKey === 'index'): ?>
            <header class="mp-home-header">
                <div>
                    <p class="mp-greeting-hi">Beranda</p>
                    <h1 class="mp-greeting-name"><?php echo $custName; ?></h1>
                </div>

                <div class="mp-header-cluster">
                    <a href="notifikasi.php" class="mp-icon-btn" aria-label="Notifikasi">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <?php if ($hasNotif): ?>
                            <span class="mp-notif-dot" aria-hidden="true"></span>
                        <?php endif; ?>
                    </a>

                    <button type="button" class="mp-avatar-btn" id="mp-open-account" aria-label="Menu akun pelanggan" title="Menu akun">
                        <span><?php echo $initials; ?></span>
                    </button>
                </div>
            </header>
        <?php else: ?>
            <header class="mp-sub-header">
                <a href="index.php" class="mp-icon-btn mp-icon-btn-surface" aria-label="Kembali ke Beranda">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="15 18 9 12 15 6"/>
                    </svg>
                </a>

                <h1 class="mp-sub-title"><?php echo $titleEsc; ?></h1>

                <?php if ($rightActionHtml !== ''): ?>
                    <?php echo $rightActionHtml; ?>
                <?php else: ?>
                    <button type="button" class="mp-icon-btn mp-icon-btn-surface" id="mp-open-account" aria-label="Menu akun">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <circle cx="12" cy="5" r="1.8"/>
                            <circle cx="12" cy="12" r="1.8"/>
                            <circle cx="12" cy="19" r="1.8"/>
                        </svg>
                    </button>
                <?php endif; ?>
            </header>
        <?php endif; ?>

        <main id="portal-main" class="mp-main">
    <?php
}

function portal_render_shell_end($extraScript = '') {
    $activeKey = $GLOBALS['__portal_active_key'] ?? 'index';
    $custName = htmlspecialchars($_SESSION['customer_nama'] ?? 'Pelanggan', ENT_QUOTES, 'UTF-8');
    $custPhone = htmlspecialchars($_SESSION['customer_telepon'] ?? '', ENT_QUOTES, 'UTF-8');
    $initials = htmlspecialchars(portal_initials($_SESSION['customer_nama'] ?? 'P'), ENT_QUOTES, 'UTF-8');

    $navItems = [
        [
            'key' => 'index',
            'href' => 'index.php',
            'label' => 'Beranda',
            'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6h5v6"/></svg>',
        ],
        [
            'key' => 'my_pets',
            'href' => 'my_pets.php',
            'label' => 'Anabul',
            'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8.5" r="2"/><circle cx="16" cy="8.5" r="2"/><circle cx="5" cy="13.5" r="1.8"/><circle cx="19" cy="13.5" r="1.8"/><path d="M12 11.5c-2.6 0-4.5 2.1-4.5 4.5 0 1.9 1.4 3 2.9 3 .9 0 1.2-.3 1.6-.3s.7.3 1.6.3c1.5 0 2.9-1.1 2.9-3 0-2.4-1.9-4.5-4.5-4.5z"/></svg>',
        ],
        [
            'key' => 'booking',
            'href' => 'booking.php',
            'label' => 'Booking',
            'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        ],
        [
            'key' => 'track',
            'href' => 'track.php',
            'label' => 'Lacak',
            'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>',
        ],
        [
            'key' => 'riwayat',
            'href' => 'riwayat.php',
            'label' => 'Riwayat',
            'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 2v20l3-2 2.5 2 2.5-2 2.5 2 2.5-2 3 2V2H4z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="12" y2="16"/></svg>',
        ],
    ];
    ?>
        </main>

        <nav class="mp-bottom-nav" aria-label="Navigasi utama portal">
            <?php foreach ($navItems as $item):
                $isActive = ($activeKey === $item['key']);
            ?>
                <a
                    href="<?php echo $item['href']; ?>"
                    class="mp-nav-link <?php echo $isActive ? 'is-active' : ''; ?>"
                    <?php echo $isActive ? 'aria-current="page"' : 'aria-label="' . htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') . '"'; ?>
                >
                    <?php echo $item['icon']; ?>
                    <span class="mp-nav-label"><?php echo $item['label']; ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- Account Bottom Sheet -->
    <dialog id="mpAccountDialog" class="sh-dialog" aria-labelledby="mpAccountTitle">
        <div class="sh-dialog-handle" aria-hidden="true"></div>
        <div class="sh-dialog-head">
            <div>
                <h3 id="mpAccountTitle">Akun Pelanggan</h3>
                <p class="sh-card-desc">Kelola sesi dan akses cepat PetCare.</p>
            </div>
            <button type="button" class="sh-dialog-close" id="mp-close-account" aria-label="Tutup menu akun">&times;</button>
        </div>
        <div class="sh-dialog-body">
            <div class="mp-account-card">
                <span class="mp-account-avatar" aria-hidden="true"><?php echo $initials; ?></span>
                <div>
                    <div style="font-weight: 700; font-size: 15px; color: var(--foreground);"><?php echo $custName; ?></div>
                    <?php if ($custPhone !== ''): ?>
                        <div class="mono" style="font-size: 12.5px; color: var(--muted-foreground);"><?php echo $custPhone; ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mp-menu-stack">
                <a href="profil.php" class="sh-btn sh-btn-outline sh-btn-full">Profil &amp; Akun</a>
                <a href="my_pets.php" class="sh-btn sh-btn-outline sh-btn-full">Profil &amp; Alergi Anabul</a>
                <a href="riwayat.php" class="sh-btn sh-btn-outline sh-btn-full">Arsip Struk Pembayaran</a>
                <a href="../index.php" class="sh-btn sh-btn-outline sh-btn-full">Kembali ke Beranda Website</a>
                <a href="index.php?action=logout" class="sh-btn sh-btn-destructive sh-btn-full">Keluar dari Akun</a>
            </div>
        </div>
    </dialog>

    <script>
        (function () {
            const dlg = document.getElementById('mpAccountDialog');
            const openBtn = document.getElementById('mp-open-account');
            const closeBtn = document.getElementById('mp-close-account');

            if (openBtn && dlg) {
                openBtn.addEventListener('click', () => {
                    if (!dlg.open) dlg.showModal();
                });
            }
            if (closeBtn && dlg) {
                closeBtn.addEventListener('click', () => dlg.close());
            }
            if (dlg) {
                dlg.addEventListener('click', (e) => {
                    if (e.target === dlg) dlg.close();
                });
            }
        })();
    </script>
    <?php echo $extraScript; ?>
</body>
</html>
    <?php
}
