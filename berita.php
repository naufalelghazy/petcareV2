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
    // Tetap tampilkan halaman berita dengan nama aplikasi default
}

$is_staff = isLoggedIn();
$is_customer = isCustomerLoggedIn();

$categories = getNewsCategories();
$active_cat = $_GET['kategori'] ?? 'all';
if ($active_cat !== 'all' && !array_key_exists($active_cat, $categories)) {
    $active_cat = 'all';
}

$sort = ($_GET['urut'] ?? 'terbaru') === 'terlama' ? 'terlama' : 'terbaru';
$search_query = trim((string)($_GET['q'] ?? ''));

$all_news = getAllNews();
$filtered = array_values(array_filter($all_news, static function (array $item) use ($active_cat, $search_query, $categories): bool {
    if ($active_cat !== 'all' && $item['category'] !== $active_cat) {
        return false;
    }
    if ($search_query !== '') {
        $needle = mb_strtolower($search_query);
        $haystack = mb_strtolower($item['title'] . ' ' . $item['excerpt'] . ' ' . ($categories[$item['category']] ?? ''));
        return mb_strpos($haystack, $needle) !== false;
    }
    return true;
}));

usort($filtered, static function (array $a, array $b) use ($sort): int {
    return $sort === 'terlama'
        ? strcmp($a['date'], $b['date'])
        : strcmp($b['date'], $a['date']);
});

$per_page = 8;
$total_items = count($filtered);
$total_pages = max(1, (int)ceil($total_items / $per_page));
$page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$items = array_slice($filtered, ($page - 1) * $per_page, $per_page);

function newsListUrl(string $cat, string $sort, int $page = 1): string
{
    $params = [];
    if ($cat !== 'all') {
        $params['kategori'] = $cat;
    }
    if ($sort !== 'terbaru') {
        $params['urut'] = $sort;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }
    return 'berita.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#E0F2FE">
    <meta name="description" content="Berita terbaru, tips perawatan, dan informasi kesehatan hewan peliharaan dari <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?>.">
    <title>Berita Terbaru - <?php echo htmlspecialchars($store['nama_toko'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css?v=27.9">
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
                <a href="berita.php" class="pill-action-link is-active" aria-current="page">Berita</a>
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
                <span aria-current="page">Berita Terbaru</span>
            </nav>

            <h1 class="news-page-title">Berita Terbaru</h1>

            <div class="news-toolbar">
                <div class="news-filter-row" role="tablist" aria-label="Filter kategori berita">
                    <a href="<?php echo htmlspecialchars(newsListUrl('all', $sort), ENT_QUOTES, 'UTF-8'); ?>"
                       class="news-filter-chip<?php echo $active_cat === 'all' ? ' is-active' : ''; ?>">Semua</a>
                    <?php foreach ($categories as $key => $label): ?>
                        <a href="<?php echo htmlspecialchars(newsListUrl($key, $sort), ENT_QUOTES, 'UTF-8'); ?>"
                           class="news-filter-chip<?php echo $active_cat === $key ? ' is-active' : ''; ?>">
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <form method="get" action="berita.php" class="news-sort-form">
                    <?php if ($active_cat !== 'all'): ?>
                        <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($active_cat, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                    <?php if ($search_query !== ''): ?>
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                    <label for="news-sort" class="news-sort-label">Urutkan</label>
                    <select id="news-sort" name="urut" class="news-sort-select" onchange="this.form.submit()">
                        <option value="terbaru"<?php echo $sort === 'terbaru' ? ' selected' : ''; ?>>Terbaru</option>
                        <option value="terlama"<?php echo $sort === 'terlama' ? ' selected' : ''; ?>>Terlama</option>
                    </select>
                </form>
            </div>

            <?php if ($search_query !== ''): ?>
                <p class="news-search-info">
                    Menampilkan hasil pencarian untuk <strong>&ldquo;<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>&rdquo;</strong>
                    (<?php echo $total_items; ?> artikel).
                    <a href="berita.php">Reset</a>
                </p>
            <?php endif; ?>

            <?php if (empty($items)): ?>
                <div class="news-empty">
                    <p>Belum ada artikel untuk kategori ini.</p>
                    <a href="berita.php" class="btn-pill-black">Lihat Semua Berita</a>
                </div>
            <?php else: ?>
                <div class="news-grid">
                    <?php foreach ($items as $item): ?>
                        <a class="news-card" href="berita_detail.php?slug=<?php echo urlencode($item['slug']); ?>">
                            <div class="news-card-media">
                                <img src="<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?php echo htmlspecialchars($item['image_alt'], ENT_QUOTES, 'UTF-8'); ?>"
                                     loading="lazy">
                            </div>
                            <div class="news-card-body">
                                <h2 class="news-card-title"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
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
            <?php endif; ?>

            <?php if ($total_pages > 1): ?>
                <nav class="news-pagination" aria-label="Navigasi halaman berita">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars(newsListUrl($active_cat, $sort, $page - 1), ENT_QUOTES, 'UTF-8'); ?>" class="news-page-btn" aria-label="Halaman sebelumnya">&lt;</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="<?php echo htmlspecialchars(newsListUrl($active_cat, $sort, $i), ENT_QUOTES, 'UTF-8'); ?>"
                           class="news-page-btn<?php echo $i === $page ? ' is-active' : ''; ?>"
                           <?php echo $i === $page ? 'aria-current="page"' : ''; ?>><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="<?php echo htmlspecialchars(newsListUrl($active_cat, $sort, $page + 1), ENT_QUOTES, 'UTF-8'); ?>" class="news-page-btn" aria-label="Halaman berikutnya">&gt;</a>
                    <?php endif; ?>
                </nav>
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
