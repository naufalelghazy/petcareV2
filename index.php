<?php
require_once 'config/config.php';
require_once 'config/news_data.php';

$store = [
    'nama_toko' => APP_NAME,
    'alamat_toko' => '',
    'telepon_toko' => '',
    'email_toko' => '',
];
$hotel_rooms = [];
$grooming_services = [];
$vet_services = [];
$available_room_count = null;
$db_ready = false;

try {
    $database = new Database();
    $db = $database->getConnection();

    if ($db) {
        $db_ready = true;

        $pengaturanModel = new Pengaturan($db);
        $settings = $pengaturanModel->getAll();
        if (!empty($settings['nama_toko'])) {
            $store['nama_toko'] = $settings['nama_toko'];
        }
        $store['alamat_toko'] = $settings['alamat_toko'] ?? '';
        $store['telepon_toko'] = $settings['telepon_toko'] ?? '';
        $store['email_toko'] = $settings['email_toko'] ?? '';

        $stmtRooms = $db->query(
            "SELECT ukuran, MIN(tarif_per_malam) AS tarif_mulai, COUNT(*) AS total_unit, SUM(CASE WHEN status_tersedia = 1 THEN 1 ELSE 0 END) AS unit_tersedia
             FROM kandang
             GROUP BY ukuran
             ORDER BY MIN(tarif_per_malam) ASC"
        );
        $hotel_rooms = $stmtRooms->fetchAll(PDO::FETCH_ASSOC);

        $available_room_count = 0;
        foreach ($hotel_rooms as $room) {
            $available_room_count += (int)$room['unit_tersedia'];
        }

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
    $db_ready = false;
}

$is_staff = isLoggedIn();
$is_customer = isCustomerLoggedIn();
$csrf_token = csrfToken();

// Compute real price ranges from DB when available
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

// Load 4 latest pet-care news articles for Band 3 + full search index
$all_news = getAllNews();
$latest_news = array_slice($all_news, 0, 4);
$news_categories = getNewsCategories();

$search_index = [
    ['type' => 'Halaman', 'title' => 'Layanan Kami', 'desc' => 'Salon grooming, pet hotel, dokter hewan, profil anabul, dan live tracker.', 'url' => 'layanan_kami.php'],
    ['type' => 'Halaman', 'title' => 'Pilihan Favorit & Tarif', 'desc' => 'Spa & mandi medicated, kamar inap ber-AC, konsultasi & vaksinasi.', 'url' => 'layanan.php'],
    ['type' => 'Halaman', 'title' => 'Berita Terbaru', 'desc' => 'Artikel, tips perawatan, dan informasi kesehatan anabul.', 'url' => 'berita.php'],
    ['type' => 'Halaman', 'title' => 'Tentang Kami', 'desc' => 'Profil PetCare dan alasan memilih layanan kami.', 'url' => 'tentang.php'],
    ['type' => 'Fitur', 'title' => 'Kustomisasi Profil Anabul', 'desc' => 'Simpan nama, ras, berat badan, foto, dan catatan alergi anabul.', 'url' => $is_customer ? 'portal/my_pets.php' : 'layanan_kami.php'],
    ['type' => 'Fitur', 'title' => 'Pantau Live Tracker', 'desc' => 'Lacak progres grooming anabul secara langsung dari ponsel.', 'url' => $is_customer ? 'portal/track.php' : 'layanan_kami.php'],
    ['type' => 'Akun', 'title' => 'Reservasi Online', 'desc' => 'Pesan jadwal grooming, dokter hewan, atau kamar pet hotel.', 'url' => $is_customer ? 'portal/booking.php' : 'login.php'],
];
foreach ($all_news as $n) {
    $search_index[] = [
        'type' => $news_categories[$n['category']] ?? 'Berita',
        'title' => $n['title'],
        'desc' => $n['excerpt'],
        'url' => 'berita_detail.php?slug=' . urlencode($n['slug']),
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#E0F2FE">
    <meta name="description" content="<?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>: klinik dokter hewan, salon grooming higienis, dan pet hotel ber-AC untuk anabul kesayangan.">
    <title><?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?> - Klinik, Salon Grooming &amp; Pet Hotel</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css?v=28.0">
</head>
<body>
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- Overlaid Minimal Editorial Header (Paper + Land Pattern) -->
    <header class="pl-header" id="pl-header">
        <div class="wrap pl-header-inner">
            <a href="index.php" class="pl-brand">
                <span class="pl-emblem" aria-hidden="true">
                    <img src="assets/images/logo_petcare_mark.png" alt="" class="pl-emblem-img">
                </span>
                <span class="pl-wordmark"><?php echo htmlspecialchars(strtoupper($store['nama_toko']), ENT_QUOTES, 'UTF-8'); ?></span>
            </a>

            <!-- Floating Frosted Utility Pill -->
            <div class="pl-utility-pill">
                <?php if ($is_staff): ?>
                    <a href="dashboard.php" class="pill-action-link">Dashboard</a>
                <?php elseif ($is_customer): ?>
                    <a href="portal/index.php" class="pill-action-link">Portal Saya</a>
                <?php else: ?>
                    <button type="button" class="pill-action-link" data-open-auth>Masuk</button>
                <?php endif; ?>

                <button type="button" class="pill-icon-btn" id="search-open-btn" aria-label="Cari layanan atau berita" aria-haspopup="dialog" aria-controls="search-dialog">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="11" cy="11" r="7"/>
                        <line x1="20" y1="20" x2="16.2" y2="16.2"/>
                    </svg>
                </button>

                <button
                    type="button"
                    class="pill-icon-btn"
                    id="drawer-open-btn"
                    aria-expanded="false"
                    aria-controls="pl-drawer"
                    aria-label="Buka menu navigasi"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="4" y1="7" x2="20" y2="7"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="17" x2="20" y2="17"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Slide-out Editorial Navigation Drawer -->
    <div id="drawer-backdrop" class="drawer-backdrop" hidden></div>
    <aside id="pl-drawer" class="pl-drawer" aria-label="Menu navigasi utama" hidden>
        <div class="drawer-top">
            <span class="pl-wordmark pl-wordmark-dark"><?php echo htmlspecialchars(strtoupper($store['nama_toko']), ENT_QUOTES, 'UTF-8'); ?></span>
            <button type="button" class="pill-icon-btn" id="drawer-close-btn" aria-label="Tutup menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="6" y1="6" x2="18" y2="18"/>
                    <line x1="18" y1="6" x2="6" y2="18"/>
                </svg>
            </button>
        </div>

        <nav class="drawer-nav">
            <a href="layanan_kami.php">Layanan Kami</a>
            <a href="layanan.php">Pilihan Favorit</a>
            <a href="berita.php">Berita Terbaru</a>
            <a href="tentang.php">Tentang Kami</a>
        </nav>

        <div class="drawer-foot">
            <?php if ($is_staff): ?>
                <a href="dashboard.php" class="btn-pill-black btn-full">Buka Dashboard</a>
            <?php elseif ($is_customer): ?>
                <a href="portal/index.php" class="btn-pill-black btn-full">Buka Portal Pelanggan</a>
            <?php else: ?>
                <button type="button" class="btn-pill-black btn-full" data-open-auth>Masuk / Daftar Akun</button>
            <?php endif; ?>
            <?php if ($store['email_toko'] !== ''): ?>
                <span>E. <a href="mailto:<?php echo htmlspecialchars($store['email_toko'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($store['email_toko'], ENT_QUOTES, 'UTF-8'); ?></a></span>
            <?php endif; ?>
        </div>
    </aside>

    <main id="main-content">
        <!-- Band 1: Full-Bleed Editorial Hero -->
        <section class="pl-hero" aria-label="Sambutan utama">
            <img
                src="assets/images/hero_pet_care.jpg?v=2"
                alt="Perawatan lembut untuk kucing dan anjing di PetCare"
                class="pl-hero-bg"
            >
            <div class="pl-hero-scrim" aria-hidden="true"></div>

            <div class="pl-hero-content">
                <h1 class="pl-hero-title">Perawatan hangat<br>untuk anabul Anda</h1>
                <div class="pl-hero-actions">
                    <?php if ($is_customer): ?>
                        <a href="portal/booking.php" class="btn-pill-black">Reservasi Sekarang</a>
                    <?php elseif ($is_staff): ?>
                        <a href="dashboard.php" class="btn-pill-black">Buka Dashboard</a>
                    <?php else: ?>
                        <button type="button" class="btn-pill-black" data-open-auth>Reservasi Sekarang</button>
                    <?php endif; ?>
                    <a href="#layanan" class="btn-pill-white">Lihat Layanan</a>
                </div>
            </div>
        </section>

        <!-- Partner Brand Strip -->
        <section class="brand-strip" aria-label="Partner brand resmi">
            <div class="wrap">
                <p class="brand-strip-label">PARTNER BRAND RESMI</p>
                <div class="brand-strip-row">
                    <div class="brand-logo-item"><img src="assets/images/brands/royal_canin.svg" alt="Royal Canin" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/purina.svg" alt="Purina" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/whiskas.svg" alt="Whiskas" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/pedigree.svg" alt="Pedigree" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/hills.png" alt="Hill's Pet Nutrition" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/iams.svg" alt="IAMS" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/catchoize.png" alt="Cat Choize" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/mrvet.png" alt="Mr. Vet" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/lifecat.webp" alt="Life Cat" loading="lazy"></div>
                    <div class="brand-logo-item"><img src="assets/images/brands/meo.png?v=2" alt="Me-O" loading="lazy"></div>
                </div>
            </div>
        </section>

        <!-- Band 2: Signature Pastel Lilac-Pink Band (#FAD2F8) -->
        <section class="band-pink">
            <div class="wrap">
                <!-- Editorial Welcome Statement (Paper + Land Masked Word Reveal) -->
                <div id="selamat-datang" class="welcome-block">
                    <span class="eyebrow-small" data-split-reveal="3d">Selamat Datang</span>
                    <p class="welcome-statement" data-split-reveal="mask">
                        <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?> adalah ruang perawatan terpadu untuk kucing dan anjing yang memadukan klinik dokter hewan, salon grooming higienis dengan pemantauan langsung, serta pet hotel ber-AC agar anabul selalu pulang bersih, sehat, dan bahagia.
                    </p>
                </div>

                <!-- Interactive Collections Showcase (Paper + Land Product Collections Pattern) -->
                <div id="layanan" class="collections-head reveal">
                    <h2 class="band-title">Layanan Kami</h2>
                    <a href="layanan.php" class="btn-outline-rect">Lihat Fasilitas</a>
                </div>

                <div class="collections-showcase reveal" id="collections-showcase">
                    <!-- Left: Large Featured Photo Stage with Bottom-Left Dark CTA -->
                    <div class="collection-stage">
                        <div class="collection-slide is-active" data-cslide="0">
                            <img src="assets/images/grooming_spa_pet.jpg?v=2" alt="Salon Grooming dan Spa Bulu Anabul" loading="lazy">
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
                            <button type="button" class="stage-cta-btn" id="collection-cta" data-open-auth>Pesan Salon Grooming</button>
                        <?php endif; ?>
                    </div>

                    <!-- Right: Vertical Rule-Divided Category List -->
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

                <!-- Keunggulan PetCare -->
                <div id="keunggulan" class="advantages-split reveal">
                    <div class="advantages-left">
                        <h2 class="advantages-title">Keunggulan <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p class="advantages-lead">
                            Solusi perawatan harian untuk kucing dan anjing dengan alur transparan dan layanan tepercaya dalam satu tempat.
                        </p>

                        <div class="advantages-grid">
                            <article class="adv-card">
                                <span class="adv-icon" aria-hidden="true">
                                    <img src="assets/images/icons/adv_price.webp" alt="" width="72" height="72">
                                </span>
                                <h3>Tarif Transparan</h3>
                                <p>Biaya grooming, dokter hewan, dan kamar inap tercantum jelas sejak awal pemesanan.</p>
                            </article>

                            <article class="adv-card">
                                <span class="adv-icon" aria-hidden="true">
                                    <img src="assets/images/icons/adv_trust.webp" alt="" width="72" height="72">
                                </span>
                                <h3>Tim Tepercaya</h3>
                                <p>Ditangani dokter hewan dan groomer berpengalaman sesuai catatan alergi tiap anabul.</p>
                            </article>

                            <article class="adv-card">
                                <span class="adv-icon" aria-hidden="true">
                                    <img src="assets/images/icons/adv_live.webp" alt="" width="72" height="72">
                                </span>
                                <h3>Pantau Live</h3>
                                <p>Progres grooming anabul dapat dipantau langsung dari portal pelanggan di ponsel.</p>
                            </article>

                            <article class="adv-card">
                                <span class="adv-icon" aria-hidden="true">
                                    <img src="assets/images/icons/adv_all.webp" alt="" width="72" height="72">
                                </span>
                                <h3>Layanan Terpadu</h3>
                                <p>Klinik, salon grooming, pet hotel ber-AC, dan struk digital tersimpan dalam satu akun.</p>
                            </article>
                        </div>
                    </div>

                    <div class="advantages-visual">
                        <img src="assets/images/keunggulan_duo.webp" alt="Kucing British Shorthair abu-abu dan anak anjing Corgi di PetCare" loading="lazy">
                    </div>
                </div>
            </div>
        </section>

        <!-- Band 3: Pure White Editorial Band (#FFFFFF) -->
        <section class="band-white">
            <div class="wrap">
                <div id="berita" class="band-row-head reveal">
                    <h2 class="band-title">Berita Terbaru</h2>
                    <a href="berita.php" class="btn-pill-black">Lihat Semua</a>
                </div>

                <div class="news-grid reveal">
                    <?php foreach ($latest_news as $item): ?>
                        <a class="news-card" href="berita_detail.php?slug=<?php echo urlencode($item['slug']); ?>">
                            <div class="news-card-media">
                                <img src="<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?php echo htmlspecialchars($item['image_alt'], ENT_QUOTES, 'UTF-8'); ?>"
                                     loading="lazy">
                            </div>
                            <div class="news-card-body">
                                <h3 class="news-card-title"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <time class="news-card-date" datetime="<?php echo htmlspecialchars($item['date'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars(formatNewsDate($item['date']), ENT_QUOTES, 'UTF-8'); ?>
                                </time>
                                <span class="news-badge news-badge--<?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($news_categories[$item['category']] ?? 'Berita', ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <!-- Band 4: Signature Butter Yellow Footer (#F3E59A) -->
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
                    <?php if ($store['alamat_toko'] === '' && $store['telepon_toko'] === '' && $store['email_toko'] === ''): ?>
                        <li>Informasi kontak tersedia di portal pelanggan.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </footer>

    <!-- Bright Yellow Sub-Footer Bar (#F7E26B) -->
    <div class="band-subfooter">
        &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>. Dibuat penuh kasih untuk kesehatan dan kenyamanan anabul.
    </div>

    <!-- Unified Login Modal (Seamless Customer & Staff Routing via login.php) -->
    <dialog id="auth-dialog" class="pl-dialog" aria-labelledby="auth-dialog-title">
        <div class="dialog-inner">
            <div class="dialog-head">
                <div>
                    <span class="eyebrow-small" style="margin-bottom: 4px;">Akses Akun</span>
                    <h3 id="auth-dialog-title">Masuk ke <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></h3>
                </div>
                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup dialog">&times;</button>
            </div>

            <form method="POST" action="login.php" class="dialog-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="auth_action" value="login">

                <div class="dialog-field">
                    <label for="dlg-identifier">Nomor WhatsApp atau Username</label>
                    <input type="text" id="dlg-identifier" name="identifier" placeholder="Masukkan nomor WhatsApp atau username" autocomplete="username" required>
                </div>

                <div class="dialog-field">
                    <label for="dlg-password">Password</label>
                    <input type="password" id="dlg-password" name="password" placeholder="Masukkan password akun" autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn-pill-black btn-full">Masuk Sekarang</button>
                <a href="login.php?tab=register" class="btn-pill-white btn-full" style="border: 1.5px solid var(--ink);">Belum Punya Akun? Daftar Gratis</a>
            </form>
        </div>
    </dialog>

    <!-- Instant Public Search Dialog -->
    <dialog id="search-dialog" class="pl-dialog search-dialog" aria-labelledby="search-dialog-title">
        <div class="dialog-inner">
            <div class="dialog-head">
                <div>
                    <span class="eyebrow-small" style="margin-bottom: 4px;">Pencarian</span>
                    <h3 id="search-dialog-title">Cari di <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></h3>
                </div>
                <button type="button" class="pill-icon-btn" id="search-close-btn" aria-label="Tutup pencarian">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="6" y1="6" x2="18" y2="18"/>
                        <line x1="18" y1="6" x2="6" y2="18"/>
                    </svg>
                </button>
            </div>

            <form action="berita.php" method="get" class="search-dialog-form">
                <label for="landing-search-input" class="sr-only">Kata kunci pencarian</label>
                <input
                    type="search"
                    id="landing-search-input"
                    name="q"
                    placeholder="Cari grooming, pet hotel, alergi, berita..."
                    autocomplete="off"
                >
                <button type="submit" class="btn-pill-black search-submit-btn">Cari</button>
            </form>

            <div id="search-results" class="search-results" role="region" aria-live="polite"></div>
        </div>
    </dialog>

    <script>
        (function () {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Header scroll state
            const header = document.getElementById('pl-header');
            window.addEventListener('scroll', () => {
                if (header) header.classList.toggle('is-scrolled', window.scrollY > 40);
            }, { passive: true });

            // Slide-out Editorial Drawer
            const drawer = document.getElementById('pl-drawer');
            const backdrop = document.getElementById('drawer-backdrop');
            const openBtn = document.getElementById('drawer-open-btn');
            const closeBtn = document.getElementById('drawer-close-btn');

            function openDrawer() {
                if (!drawer || !backdrop) return;
                backdrop.hidden = false;
                drawer.hidden = false;
                requestAnimationFrame(() => drawer.classList.add('is-open'));
                if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
            }

            function closeDrawer() {
                if (!drawer || !backdrop) return;
                drawer.classList.remove('is-open');
                if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
                setTimeout(() => {
                    drawer.hidden = true;
                    backdrop.hidden = true;
                }, prefersReduced ? 0 : 320);
            }

            if (openBtn) openBtn.addEventListener('click', openDrawer);
            if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
            if (backdrop) backdrop.addEventListener('click', closeDrawer);
            if (drawer) {
                drawer.querySelectorAll('a, button[data-open-auth]').forEach((el) => {
                    el.addEventListener('click', closeDrawer);
                });
            }

            // Instant Public Search Dialog
            const searchIndex = <?php echo json_encode($search_index, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
            const searchDialog = document.getElementById('search-dialog');
            const searchOpenBtn = document.getElementById('search-open-btn');
            const searchCloseBtn = document.getElementById('search-close-btn');
            const searchInput = document.getElementById('landing-search-input');
            const searchResults = document.getElementById('search-results');

            function escapeHtml(str) {
                return String(str).replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[c]));
            }

            function renderSearchResults(rawQuery) {
                if (!searchResults) return;
                const q = rawQuery.trim().toLowerCase();
                const matches = q === ''
                    ? searchIndex.slice(0, 6)
                    : searchIndex.filter((item) =>
                        item.title.toLowerCase().includes(q) ||
                        item.desc.toLowerCase().includes(q) ||
                        item.type.toLowerCase().includes(q)
                    ).slice(0, 8);

                if (matches.length === 0) {
                    searchResults.innerHTML = '<p class="search-empty">Tidak ada hasil untuk &ldquo;' + escapeHtml(rawQuery.trim()) + '&rdquo;.</p>';
                    return;
                }

                searchResults.innerHTML = matches.map((item) =>
                    '<a class="search-result-item" href="' + escapeHtml(item.url) + '">' +
                        '<span class="search-result-type">' + escapeHtml(item.type) + '</span>' +
                        '<strong>' + escapeHtml(item.title) + '</strong>' +
                        '<span class="search-result-desc">' + escapeHtml(item.desc) + '</span>' +
                    '</a>'
                ).join('');
            }

            if (searchOpenBtn && searchDialog) {
                searchOpenBtn.addEventListener('click', () => {
                    if (!searchDialog.open) searchDialog.showModal();
                    renderSearchResults(searchInput ? searchInput.value : '');
                    if (searchInput) searchInput.focus();
                });
            }
            if (searchCloseBtn && searchDialog) {
                searchCloseBtn.addEventListener('click', () => searchDialog.close());
            }
            if (searchDialog) {
                searchDialog.addEventListener('click', (e) => {
                    if (e.target === searchDialog) searchDialog.close();
                });
            }
            if (searchInput) {
                searchInput.addEventListener('input', () => renderSearchResults(searchInput.value));
            }

            // Unified Login Dialog
            const authDialog = document.getElementById('auth-dialog');
            document.querySelectorAll('[data-open-auth]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (authDialog && !authDialog.open) authDialog.showModal();
                });
            });
            if (authDialog) {
                authDialog.addEventListener('click', (e) => { if (e.target === authDialog) authDialog.close(); });
                authDialog.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => authDialog.close()));
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && drawer && !drawer.hidden) {
                    closeDrawer();
                    if (openBtn) openBtn.focus();
                }
            });

            // Paper + Land Masked Word-by-Word Reveal (start: top 90%, play/reverse on scroll)
            const splitEls = Array.from(document.querySelectorAll('[data-split-reveal]'));
            splitEls.forEach((el) => {
                const mode = el.dataset.splitReveal;
                const words = el.textContent.trim().split(/\s+/);
                el.textContent = '';
                words.forEach((word, idx) => {
                    const mask = document.createElement('span');
                    mask.className = 'split-mask';
                    const inner = document.createElement('span');
                    inner.className = mode === '3d' ? 'split-word-3d' : 'split-word';
                    inner.style.setProperty('--word-delay', (idx * (mode === '3d' ? 50 : 18)) + 'ms');
                    inner.textContent = word;
                    mask.appendChild(inner);
                    el.appendChild(mask);
                    if (idx < words.length - 1) {
                        el.appendChild(document.createTextNode(' '));
                    }
                });
            });

            const welcomeBlock = document.getElementById('selamat-datang');
            if (welcomeBlock) {
                const syncWelcomeReveal = () => {
                    const rect = welcomeBlock.getBoundingClientRect();
                    const triggerY = window.innerHeight * 0.90;
                    if (rect.top <= triggerY) {
                        welcomeBlock.classList.add('is-revealed');
                    } else if (rect.top > window.innerHeight) {
                        welcomeBlock.classList.remove('is-revealed');
                    }
                };
                // Wait 2 frames so browser paints hidden translateY(115%) state before animating
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        syncWelcomeReveal();
                        window.addEventListener('scroll', syncWelcomeReveal, { passive: true });
                    });
                });
            }

            // Interactive Collections Showcase (Paper + Land Pattern: Hover / Click / Arrow Keys)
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
                    if (cCta.tagName === 'A' && cTabs[idx].dataset.ctaHref) {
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

            // Smooth Editorial Scroll Reveal
            const reveals = document.querySelectorAll('.reveal');
            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            io.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                reveals.forEach((el) => io.observe(el));
            } else {
                reveals.forEach((el) => el.classList.add('is-visible'));
            }
        })();
    </script>
</body>
</html>
