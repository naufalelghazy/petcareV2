<?php
require_once 'config/config.php';
require_once 'config/news_data.php';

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
    // Tetap render artikel dengan nama aplikasi default
}

$is_staff = isLoggedIn();
$is_customer = isCustomerLoggedIn();
$categories = getNewsCategories();

$slug = trim((string)($_GET['slug'] ?? ''));
$article = $slug !== '' ? getNewsBySlug($slug) : null;

if ($article === null) {
    http_response_code(404);
}

$related = [];
if ($article !== null) {
    foreach (getAllNews() as $candidate) {
        if ($candidate['slug'] !== $article['slug']) {
            $related[] = $candidate;
        }
        if (count($related) >= 3) {
            break;
        }
    }
}

$page_title = $article !== null
    ? $article['title'] . ' - ' . $store['nama_toko']
    : 'Berita Tidak Ditemukan - ' . $store['nama_toko'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#E0F2FE">
    <meta name="description" content="<?php echo htmlspecialchars($article['excerpt'] ?? 'Artikel berita perawatan hewan peliharaan di PetCare.', ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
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
                <a href="berita.php" class="pill-action-link is-active">Berita</a>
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
            <?php if ($article === null): ?>
                <div class="news-empty">
                    <h1 class="news-page-title">Artikel tidak ditemukan</h1>
                    <p>Tautan berita yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
                    <a href="berita.php" class="btn-pill-black">Kembali ke Berita Terbaru</a>
                </div>
            <?php else: ?>
                <nav class="news-breadcrumb" aria-label="Breadcrumb">
                    <a href="index.php">Beranda</a>
                    <span aria-hidden="true">&gt;</span>
                    <a href="berita.php">Berita Terbaru</a>
                    <span aria-hidden="true">&gt;</span>
                    <span aria-current="page"><?php echo htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                </nav>

                <article class="article-shell">
                    <header class="article-head">
                        <div class="article-meta-row">
                            <span class="news-badge news-badge--<?php echo htmlspecialchars($article['category'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($categories[$article['category']] ?? 'Berita', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <time class="news-card-date" datetime="<?php echo htmlspecialchars($article['date'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(formatNewsDate($article['date']), ENT_QUOTES, 'UTF-8'); ?>
                            </time>
                            <span class="news-card-date"><?php echo htmlspecialchars($article['read_time'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <h1 class="article-title"><?php echo htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                        <p class="article-lead"><?php echo htmlspecialchars($article['excerpt'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </header>

                    <figure class="article-hero-media">
                        <img src="<?php echo htmlspecialchars($article['image'], ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?php echo htmlspecialchars($article['image_alt'], ENT_QUOTES, 'UTF-8'); ?>">
                    </figure>

                    <div class="article-content">
                        <?php if (!empty($article['intro'])): ?>
                            <div class="article-intro">
                                <?php foreach ($article['intro'] as $intro_p): ?>
                                    <p><?php echo htmlspecialchars($intro_p, ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($article['sections'] as $section): ?>
                            <section class="article-section">
                                <h2><?php echo htmlspecialchars($section['heading'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                <?php foreach ($section['paragraphs'] ?? [] as $p): ?>
                                    <p><?php echo htmlspecialchars($p, ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endforeach; ?>
                                <?php if (!empty($section['bullets'])): ?>
                                    <ul>
                                        <?php foreach ($section['bullets'] as $b): ?>
                                            <li><?php echo htmlspecialchars($b, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </section>
                        <?php endforeach; ?>
                    </div>

                    <div class="article-cta-box">
                        <div>
                            <h2>Butuh konsultasi atau jadwal perawatan?</h2>
                            <p>Pesan pemeriksaan dokter hewan, grooming higienis, atau kamar pet hotel langsung dari portal pelanggan.</p>
                        </div>
                        <a href="<?php echo $is_customer ? 'portal/booking.php' : 'login.php'; ?>" class="btn-pill-black">
                            <?php echo $is_customer ? 'Buat Reservasi' : 'Masuk Portal'; ?>
                        </a>
                    </div>
                </article>

                <?php if (!empty($related)): ?>
                    <section class="article-related" aria-label="Berita lainnya">
                        <div class="band-row-head">
                            <h2 class="band-title">Berita Lainnya</h2>
                            <a href="berita.php" class="btn-outline-rect">Lihat Semua</a>
                        </div>
                        <div class="news-grid news-grid--3">
                            <?php foreach ($related as $item): ?>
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
                                            <?php echo htmlspecialchars($categories[$item['category']] ?? 'Berita', ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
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
