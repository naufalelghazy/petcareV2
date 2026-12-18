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
    <meta name="description" content="Tentang <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>: klinik dokter hewan, salon grooming higienis, dan pet hotel ber-AC.">
    <title>Tentang Kami - <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></title>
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
                <a href="layanan_kami.php" class="pill-action-link">Layanan</a>
                <a href="layanan.php" class="pill-action-link">Favorit</a>
                <a href="berita.php" class="pill-action-link">Berita</a>
                <a href="tentang.php" class="pill-action-link is-active" aria-current="page">Tentang</a>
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
                <span aria-current="page">Tentang Kami</span>
            </nav>

            <section class="story-split about-split">
                <div class="story-portrait">
                    <img src="assets/images/hero_pet_owner.jpg?v=2" alt="Pemilik bersama anabul peliharaan di PetCare">
                </div>

                <div class="story-copy">
                    <span class="eyebrow-small">Tentang Kami</span>
                    <h1 class="about-title">Perawatan tenang untuk anabul, teratur bagi pemilik</h1>
                    <p>
                        Kami percaya setiap kunjungan ke klinik, salon, maupun pet hotel seharusnya terasa tenang bagi anabul dan melegakan bagi pemiliknya.
                    </p>
                    <p>
                        Di <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>, Anda cukup membuat satu akun untuk menyimpan profil alergi setiap anabul, memesan kamar atau antrean salon tanpa antre, dan memantau progres grooming secara langsung dari ponsel.
                    </p>
                    <div class="story-signoff">
                        Tim <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="about-actions">
                        <a href="<?php echo $is_customer ? 'portal/booking.php' : 'login.php?tab=register'; ?>" class="btn-pill-black">
                            <?php echo $is_customer ? 'Buat Reservasi' : 'Buat Akun Pelanggan'; ?>
                        </a>
                        <a href="berita.php" class="btn-outline-rect">Baca Berita</a>
                    </div>
                </div>
            </section>

            <section class="why-us" aria-labelledby="why-us-heading">
                <h2 id="why-us-heading" class="why-us-title">Alasan Memilih Kami</h2>
                <div class="why-us-grid">
                    <div class="why-us-item">
                        <span class="why-us-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/>
                                <path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/>
                                <circle cx="20" cy="10" r="2"/>
                            </svg>
                        </span>
                        <p class="why-us-label">Dokter Hewan &amp;<br>Rekam Medis</p>
                    </div>

                    <div class="why-us-item">
                        <span class="why-us-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="6" cy="6" r="3"/>
                                <circle cx="6" cy="18" r="3"/>
                                <path d="M20 4 8.12 15.88"/>
                                <path d="M14.47 14.48 20 20"/>
                                <path d="M8.12 8.12 12 12"/>
                            </svg>
                        </span>
                        <p class="why-us-label">Grooming &amp;<br>Live Tracker</p>
                    </div>

                    <div class="why-us-item">
                        <span class="why-us-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/>
                                <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            </svg>
                        </span>
                        <p class="why-us-label">Pet Hotel<br>Nyaman Ber-AC</p>
                    </div>

                    <div class="why-us-item">
                        <span class="why-us-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                        </span>
                        <p class="why-us-label">Catatan Alergi<br>per Anabul</p>
                    </div>

                    <div class="why-us-item">
                        <span class="why-us-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 2v4"/>
                                <path d="M16 2v4"/>
                                <rect width="18" height="18" x="3" y="4" rx="2"/>
                                <path d="M3 10h18"/>
                                <path d="m9 16 2 2 4-4"/>
                            </svg>
                        </span>
                        <p class="why-us-label">Reservasi &amp;<br>Struk Digital</p>
                    </div>
                </div>
            </section>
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
</body>
</html>
