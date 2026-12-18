<?php
require_once 'config/config.php';

$store = [
    'nama_toko' => APP_NAME,
    'alamat_toko' => '',
    'telepon_toko' => '',
    'email_toko' => '',
];
$hotel_rooms = [];
$grooming_services = [];
$vet_services = [];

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

        $stmtRooms = $db->query(
            "SELECT ukuran, MIN(tarif_per_malam) AS tarif_mulai
             FROM kandang
             GROUP BY ukuran
             ORDER BY MIN(tarif_per_malam) ASC"
        );
        $hotel_rooms = $stmtRooms->fetchAll(PDO::FETCH_ASSOC);

        $stmtServices = $db->query(
            "SELECT b.nama_barang, b.kode_barang, b.harga_jual, k.nama_kategori
             FROM barang b
             LEFT JOIN kategori_barang k ON b.id_kategori = k.id_kategori
             WHERE b.tipe_item = 'jasa'
             ORDER BY b.harga_jual ASC"
        );
        foreach ($stmtServices->fetchAll(PDO::FETCH_ASSOC) as $svc) {
            $isVet = stripos($svc['kode_barang'] ?? '', 'VET') === 0
                || stripos($svc['nama_kategori'] ?? '', 'dokter') !== false
                || stripos($svc['nama_kategori'] ?? '', 'medis') !== false;
            if ($isVet) {
                $vet_services[] = $svc;
            } else {
                $grooming_services[] = $svc;
            }
        }
    }
} catch (Throwable $e) {
    // Tetap render halaman layanan tanpa kisaran harga DB
}

$is_staff = isLoggedIn();
$is_customer = isCustomerLoggedIn();

$grooming_range = '';
if (!empty($grooming_services)) {
    $prices = array_column($grooming_services, 'harga_jual');
    $grooming_range = formatCurrency(min($prices)) . ' - ' . formatCurrency(max($prices));
}
$hotel_range = '';
if (!empty($hotel_rooms)) {
    $prices = array_column($hotel_rooms, 'tarif_mulai');
    $hotel_range = formatCurrency(min($prices)) . ' - ' . formatCurrency(max($prices));
}
$vet_range = '';
if (!empty($vet_services)) {
    $prices = array_column($vet_services, 'harga_jual');
    $vet_range = formatCurrency(min($prices)) . ' - ' . formatCurrency(max($prices));
}

$cta_href = $is_customer ? 'portal/booking.php' : 'login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#E0F2FE">
    <meta name="description" content="Pilihan favorit layanan grooming, pet hotel ber-AC, dan klinik dokter hewan di <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>.">
    <title>Pilihan Favorit &amp; Layanan - <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></title>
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
                <a href="layanan.php" class="pill-action-link is-active" aria-current="page">Favorit</a>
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
                <span aria-current="page">Pilihan Favorit</span>
            </nav>

            <div class="band-row-head layanan-head">
                <h1 class="news-page-title layanan-title">Pilihan Favorit</h1>
                <a href="<?php echo $cta_href; ?>" class="btn-pill-black">Booking Online</a>
            </div>

            <div class="showcase-stack">
                <article class="showcase-row">
                    <div class="showcase-meta">
                        <span class="showcase-cat">Salon Grooming</span>
                        <h2 class="showcase-name">Spa &amp; Mandi Medicated</h2>
                        <?php if ($grooming_range !== ''): ?>
                            <div class="showcase-price"><?php echo $grooming_range; ?></div>
                        <?php endif; ?>
                        <p class="showcase-desc">
                            Mandi lembut antikutu dan jamur, potong kuku, pembersihan telinga, serta pemantauan tahapan pengerjaan langsung dari portal pelanggan.
                        </p>
                        <a href="<?php echo $cta_href; ?>" class="btn-pill-black">Pesan Salon</a>
                    </div>
                    <div class="showcase-photo">
                        <img src="assets/images/grooming_spa_pet.jpg?v=2" alt="Anabul menikmati sesi spa dan pengeringan lembut">
                    </div>
                </article>

                <article class="showcase-row">
                    <div class="showcase-meta">
                        <span class="showcase-cat">Pet Hotel</span>
                        <h2 class="showcase-name">Kamar Inap Sejuk Ber-AC</h2>
                        <?php if ($hotel_range !== ''): ?>
                            <div class="showcase-price"><?php echo $hotel_range; ?> / malam</div>
                        <?php endif; ?>
                        <p class="showcase-desc">
                            Pilihan kamar Small, Medium, Large, hingga VIP yang higienis dengan opsi bawa pakan sendiri atau disediakan sesuai catatan alergi anabul.
                        </p>
                        <a href="<?php echo $cta_href; ?>" class="btn-pill-black">Reservasi Kamar</a>
                    </div>
                    <div class="showcase-photo">
                        <img src="assets/images/hotel_room_luxury.jpg?v=2" alt="Kamar VIP Pet Hotel yang bersih dan nyaman" loading="lazy">
                    </div>
                </article>

                <article class="showcase-row">
                    <div class="showcase-meta">
                        <span class="showcase-cat">Klinik Dokter Hewan</span>
                        <h2 class="showcase-name">Konsultasi &amp; Vaksinasi</h2>
                        <?php if ($vet_range !== ''): ?>
                            <div class="showcase-price"><?php echo $vet_range; ?></div>
                        <?php endif; ?>
                        <p class="showcase-desc">
                            Pemeriksaan kesehatan rutin, vaksinasi lengkap kucing dan anjing, perawatan luka steril, serta arsip rekam medis yang selalu tersimpan rapi.
                        </p>
                        <a href="<?php echo $cta_href; ?>" class="btn-pill-black">Jadwalkan Dokter</a>
                    </div>
                    <div class="showcase-photo">
                        <img src="assets/images/hero_pet_care.jpg?v=2" alt="Pemeriksaan klinis dokter hewan PetCare" loading="lazy">
                    </div>
                </article>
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
</body>
</html>
