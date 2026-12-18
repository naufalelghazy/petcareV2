<?php
require_once 'config/config.php';

$store = [
    'nama_toko' => APP_NAME,
    'alamat_toko' => '',
    'telepon_toko' => '',
    'email_toko' => '',
];
try {
    $database = new Database();
    $db = $database->getConnection();
    if ($db) {
        $settings = (new Pengaturan($db))->getAll();
        if (!empty($settings['nama_toko'])) {
            $store['nama_toko'] = $settings['nama_toko'];
        }
        $store['alamat_toko'] = $settings['alamat_toko'] ?? '';
        $store['telepon_toko'] = $settings['telepon_toko'] ?? '';
        $store['email_toko'] = $settings['email_toko'] ?? '';
    }
} catch (Throwable $e) {
    // Tetap tampilkan halaman dengan nama aplikasi default
}

$is_staff = isLoggedIn();
$is_customer = isCustomerLoggedIn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#E0F2FE">
    <meta name="description" content="Layanan terpadu <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>: salon grooming, pet hotel ber-AC, klinik dokter hewan, profil anabul, dan live tracker.">
    <title>Layanan Kami - <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css?v=27.8">
</head>
<body class="news-page-body">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <header class="pl-header pl-header--solid" id="pl-header">
        <div class="wrap pl-header-inner">
            <a href="index.php" class="pl-brand">
                <span class="pl-emblem" aria-hidden="true">
                    <img src="assets/images/logo_petcare_mark.png" alt="" class="pl-emblem-img">
                </span>
                <span class="pl-wordmark pl-wordmark-dark"><?php echo htmlspecialchars(strtoupper($store['nama_toko']), ENT_QUOTES, 'UTF-8'); ?></span>
            </a>

            <div class="pl-utility-pill" aria-label="Navigasi halaman">
                <a href="index.php" class="pill-action-link">Beranda</a>
                <a href="layanan_kami.php" class="pill-action-link is-active" aria-current="page">Layanan</a>
                <a href="layanan.php" class="pill-action-link">Favorit</a>
                <a href="berita.php" class="pill-action-link">Berita</a>
                <a href="tentang.php" class="pill-action-link">Tentang</a>
                <?php if ($is_staff): ?>
                    <a href="dashboard.php" class="pill-action-link">Dashboard</a>
                <?php elseif ($is_customer): ?>
                    <a href="portal/index.php" class="pill-action-link">Portal Saya</a>
                <?php else: ?>
                    <a href="login.php" class="pill-action-link">Masuk</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main-content" class="news-page-main">
        <div class="wrap">
            <nav class="news-breadcrumb" aria-label="Breadcrumb">
                <a href="index.php">Beranda</a>
                <span aria-hidden="true">&gt;</span>
                <span aria-current="page">Layanan Kami</span>
            </nav>

            <div class="collections-head layanan-head">
                <h1 class="news-page-title layanan-title">Layanan Kami</h1>
                <a href="layanan.php" class="btn-outline-rect">Lihat Fasilitas</a>
            </div>

            <div class="collections-showcase" id="collections-showcase" style="margin-bottom: 0;">
                <div class="collection-stage">
                    <div class="collection-slide is-active" data-cslide="0">
                        <img src="assets/images/grooming_spa_pet.jpg?v=2" alt="Salon Grooming dan Spa Bulu Anabul">
                    </div>
                    <div class="collection-slide" data-cslide="1">
                        <img src="assets/images/hotel_room_luxury.jpg?v=2" alt="Kamar Inap Pet Hotel Ber-AC" loading="lazy">
                    </div>
                    <div class="collection-slide" data-cslide="2">
                        <img src="assets/images/hero_pet_care.jpg?v=2" alt="Klinik Pemeriksaan Dokter Hewan" loading="lazy">
                    </div>
                    <div class="collection-slide" data-cslide="3">
                        <img src="assets/images/layanan_profil_anabul.jpg?v=2" alt="Pemilik memfoto kucing dengan ponsel untuk kustomisasi profil anabul" loading="lazy">
                    </div>
                    <div class="collection-slide" data-cslide="4">
                        <img src="assets/images/layanan_live_tracker.jpg?v=2" alt="Pemilik hewan membuka halaman Lacak Grooming PetCare di ponsel" loading="lazy">
                    </div>

                    <?php if ($is_customer): ?>
                        <a href="portal/booking.php" class="stage-cta-btn" id="collection-cta">Pesan Salon Grooming</a>
                    <?php else: ?>
                        <a href="login.php" class="stage-cta-btn" id="collection-cta">Pesan Salon Grooming</a>
                    <?php endif; ?>
                </div>

                <div class="collection-list" role="tablist" aria-label="Pilih kategori layanan">
                    <button type="button" role="tab" class="collection-tab is-active" aria-selected="true" data-ctab="0" data-cta-label="Pesan Salon Grooming" data-cta-href="portal/booking.php">
                        Salon &amp; Spa Bulu
                        <span class="collection-tab-sub">Mandi medicated, potong kuku, bersih telinga &amp; pantau progres live dari ponsel.</span>
                    </button>
                    <button type="button" role="tab" class="collection-tab" aria-selected="false" data-ctab="1" data-cta-label="Reservasi Pet Hotel" data-cta-href="portal/booking.php">
                        Kamar Inap Hotel
                        <span class="collection-tab-sub">Kamar Small hingga VIP ber-AC higienis dengan pilihan pakan sesuai alergi anabul.</span>
                    </button>
                    <button type="button" role="tab" class="collection-tab" aria-selected="false" data-ctab="2" data-cta-label="Jadwalkan Dokter" data-cta-href="portal/booking.php">
                        Dokter &amp; Vaksinasi
                        <span class="collection-tab-sub">Konsultasi kesehatan rutin, vaksinasi lengkap, dan rekam medis digital anabul.</span>
                    </button>
                    <button type="button" role="tab" class="collection-tab" aria-selected="false" data-ctab="3" data-cta-label="Atur Profil Anabul" data-cta-href="portal/my_pets.php">
                        Kustomisasi Profil Anabul
                        <span class="collection-tab-sub">Simpan nama, ras, berat badan, foto avatar, serta catatan alergi makanan dan shampo per anabul.</span>
                    </button>
                    <button type="button" role="tab" class="collection-tab" aria-selected="false" data-ctab="4" data-cta-label="Buka Live Tracker" data-cta-href="portal/track.php">
                        Pantau Live Tracker
                        <span class="collection-tab-sub">Lacak tahapan grooming dari antre, mandi, pengeringan, hingga siap dijemput secara otomatis.</span>
                    </button>
                </div>
            </div>
        </div>
    </main>

    <footer class="band-footer" id="kontak">
        <div class="wrap footer-grid">
            <div class="footer-brand">
                <a href="index.php" class="pl-brand" style="padding-left: 0;">
                    <span class="pl-emblem" aria-hidden="true">
                        <img src="assets/images/logo_petcare_mark.png" alt="" class="pl-emblem-img">
                    </span>
                    <span class="pl-wordmark pl-wordmark-dark"><?php echo htmlspecialchars(strtoupper($store['nama_toko']), ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
                <p>Klinik dokter hewan, salon grooming higienis, dan pet hotel ber-AC untuk kenyamanan anabul kesayangan Anda.</p>
                <a href="login.php" class="btn-pill-black">Masuk / Daftar</a>
            </div>
            <div class="footer-col">
                <h3>Layanan</h3>
                <ul>
                    <li><a href="layanan_kami.php">Layanan Kami</a></li>
                    <li><a href="layanan.php">Pilihan Favorit</a></li>
                    <li><a href="berita.php">Berita Terbaru</a></li>
                    <li><a href="tentang.php">Tentang Kami</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Akun Pelanggan</h3>
                <ul>
                    <li><a href="login.php">Masuk Akun</a></li>
                    <li><a href="login.php?tab=register">Daftar Pelanggan Baru</a></li>
                    <li><a href="portal/booking.php">Reservasi Online</a></li>
                    <li><a href="portal/track.php">Live Grooming Tracker</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Kontak</h3>
                <ul>
                    <?php if ($store['alamat_toko'] !== ''): ?>
                        <li><?php echo htmlspecialchars($store['alamat_toko'], ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endif; ?>
                    <?php if ($store['telepon_toko'] !== ''): ?>
                        <li>T. <?php echo htmlspecialchars($store['telepon_toko'], ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endif; ?>
                    <?php if ($store['email_toko'] !== ''): ?>
                        <li>E. <a href="mailto:<?php echo htmlspecialchars($store['email_toko'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($store['email_toko'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </footer>
    <div class="band-subfooter">
        &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>. Dibuat penuh kasih untuk kesehatan dan kenyamanan anabul.
    </div>

    <script>
        (function () {
            const isCustomer = <?php echo $is_customer ? 'true' : 'false'; ?>;
            const cTabs = Array.from(document.querySelectorAll('.collection-tab'));
            const cSlides = Array.from(document.querySelectorAll('.collection-slide'));
            const cCta = document.getElementById('collection-cta');

            function activateCollection(idx) {
                cTabs.forEach((t, i) => {
                    const active = i === idx;
                    t.classList.toggle('is-active', active);
                    t.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                cSlides.forEach((s, i) => s.classList.toggle('is-active', i === idx));
                if (cCta && cTabs[idx]) {
                    cCta.textContent = cTabs[idx].dataset.ctaLabel || 'Reservasi Sekarang';
                    if (isCustomer && cTabs[idx].dataset.ctaHref) {
                        cCta.setAttribute('href', cTabs[idx].dataset.ctaHref);
                    }
                }
            }

            cTabs.forEach((tab, idx) => {
                tab.addEventListener('click', () => activateCollection(idx));
                tab.addEventListener('mouseenter', () => activateCollection(idx));
                tab.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                        e.preventDefault();
                        const next = e.key === 'ArrowDown'
                            ? (idx + 1) % cTabs.length
                            : (idx - 1 + cTabs.length) % cTabs.length;
                        cTabs[next].focus();
                        activateCollection(next);
                    }
                });
            });
        })();
    </script>
</body>
</html>
