<?php
require_once 'config/config.php';
requireLogin();

require_once 'models/Penjualan.php';
require_once 'models/Barang.php';
require_once 'models/Grooming.php';
require_once 'models/Kandang.php';
require_once 'models/Inap.php';

$database = new Database();
$db = $database->getConnection();

$penjualanModel = new Penjualan($db);
$barangModel = new Barang($db);
$groomingModel = new Grooming($db);
$kandangModel = new Kandang($db);
$inapModel = new Inap($db);

$role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

// Data Analitik
$totalPenjualanHari = $penjualanModel->getTotalPenjualanHari();
$totalPenjualanBulan = $penjualanModel->getTotalPenjualanBulan();
$totalTransaksiHari = $penjualanModel->getTotalTransaksiHari();
$totalProduk = $barangModel->getTotalBarang();
$stokMenipis = $barangModel->getStokMenipis(5);
$occupancy = $kandangModel->getOccupancyStats();

// Antrean Grooming Aktif
$activeQueues = $groomingModel->readAll('aktif');

// Transaksi Terbaru
$recentSales = $penjualanModel->readRecent(5);
$recentRows = $recentSales->fetchAll(PDO::FETCH_ASSOC);

// Pendapatan 7 Hari Terakhir (untuk grafik utama)
$dailyChart = [];
$dailyMap = [];
$stmtDaily = $db->query(
    "SELECT DATE(tgl_penjualan) AS tgl, COALESCE(SUM(total_bayar), 0) AS omzet, COUNT(*) AS trx
     FROM penjualan
     WHERE tgl_penjualan >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(tgl_penjualan)"
);
foreach ($stmtDaily->fetchAll(PDO::FETCH_ASSOC) as $dr) {
    $dailyMap[$dr['tgl']] = ['omzet' => (float)$dr['omzet'], 'trx' => (int)$dr['trx']];
}
$maxDailyOmzet = 0.0;
for ($d = 6; $d >= 0; $d--) {
    $ts = strtotime("-{$d} days");
    $key = date('Y-m-d', $ts);
    $val = $dailyMap[$key]['omzet'] ?? 0.0;
    if ($val > $maxDailyOmzet) {
        $maxDailyOmzet = $val;
    }
    $dailyChart[] = [
        'key' => $key,
        'label' => date('d/m', $ts),
        'omzet' => $val,
        'trx' => $dailyMap[$key]['trx'] ?? 0,
        'is_today' => $d === 0,
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analitik - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
</head>
<body>
    <div class="main-container">
        <!-- Sidebar Adminator -->
        <?php require_once 'sidebar.php'; ?>

        <main class="main-content">
            <?php require_once 'topbar.php'; ?>

            <div class="content">
                <!-- Page Header & Actions (Adminator Spec 4.2) -->
                <div class="page-header">
                    <div>
                        <h1 class="page-title">
                            <i class="bi bi-speedometer2"></i> Dashboard Analitik & Operasional
                        </h1>
                        <nav class="breadcrumb-nav">
                            <span>PetCare</span> / <span class="active">Overview Operasional Hari Ini</span>
                        </nav>
                    </div>
                    <div class="page-actions">
                        <a href="perawatan_dokter.php" class="btn btn-secondary">
                            <i class="bi bi-heart-pulse-fill"></i> Klinik Dokter
                        </a>
                        <a href="penjualan.php" class="btn btn-primary">
                            <i class="bi bi-cart-plus-fill"></i> Transaksi Kasir
                        </a>
                        <a href="booking_inap.php" class="btn btn-secondary">
                            <i class="bi bi-building"></i> Reservasi Hotel
                        </a>
                    </div>
                </div>

                <!-- KPI Metric Cards -->
                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-details">
                            <span class="stat-label">Omzet Hari Ini</span>
                            <div class="stat-value mono"><?php echo formatCurrency($totalPenjualanHari); ?></div>
                            <span style="font-size: 12px; color: var(--muted-foreground);">
                                <?php echo (int)$totalTransaksiHari; ?> transaksi hari ini
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-details">
                            <span class="stat-label">Omzet Bulan Ini</span>
                            <div class="stat-value mono"><?php echo formatCurrency($totalPenjualanBulan); ?></div>
                            <span style="font-size: 12px; color: var(--muted-foreground);">
                                Periode <?php echo date('M Y'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-details">
                            <span class="stat-label">Okupansi Kamar Hotel</span>
                            <div class="stat-value mono"><?php echo (int)($occupancy['terisi'] ?? 0); ?> / <?php echo (int)($occupancy['total'] ?? 0); ?> Kamar</div>
                            <span style="font-size: 12px; color: var(--muted-foreground);">
                                <?php echo (int)($occupancy['tersedia'] ?? 0); ?> kamar tersedia
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-details">
                            <span class="stat-label">Stok Menipis (&le; 5)</span>
                            <div class="stat-value mono"><?php echo (int)$stokMenipis; ?> Item</div>
                            <a href="stok.php?filter=low_stock" style="font-size: 12px; font-weight: 500; color: <?php echo $stokMenipis > 0 ? 'var(--color-danger)' : 'var(--color-primary)'; ?>;">
                                Cek monitoring stok
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Primary Chart: Omzet 7 Hari Terakhir -->
                <div class="data-card" style="margin-bottom: 24px;">
                    <div class="data-card-header">
                        <h2 class="data-card-title">Pendapatan 7 Hari Terakhir</h2>
                        <a href="laporan_penjualan.php" style="font-size: 12px; font-weight: 500;">Lihat laporan</a>
                    </div>
                    <div class="data-card-body">
                        <div class="rev-chart-bars" role="img" aria-label="Grafik batang pendapatan 7 hari terakhir">
                            <?php foreach ($dailyChart as $day):
                                $pct = $maxDailyOmzet > 0 ? max(4, (int)round(($day['omzet'] / $maxDailyOmzet) * 100)) : 4;
                                $shortVal = $day['omzet'] >= 1000000
                                    ? number_format($day['omzet'] / 1000000, 1, ',', '.') . 'jt'
                                    : ($day['omzet'] >= 1000 ? number_format($day['omzet'] / 1000, 0, ',', '.') . 'rb' : '0');
                                $isHi = $day['is_today'] || ($maxDailyOmzet > 0 && $day['omzet'] === $maxDailyOmzet);
                            ?>
                            <div class="rev-bar-col <?php echo $isHi ? 'is-highlight' : ''; ?>" title="<?php echo $day['label'] . ': ' . formatCurrency($day['omzet']) . ' (' . $day['trx'] . ' transaksi)'; ?>">
                                <span class="rev-bar-val"><?php echo $shortVal; ?></span>
                                <div class="rev-bar-track">
                                    <div class="rev-bar-fill" style="height: <?php echo $pct; ?>%;"></div>
                                </div>
                                <span class="rev-bar-label"><?php echo $day['label']; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Grid Data Table Cards -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 20px;">
                    <!-- Card 1: Antrean Grooming Berjalan -->
                    <div class="data-card">
                        <div class="data-card-header">
                            <h3 class="data-card-title">Antrean Grooming Hari Ini</h3>
                            <div class="data-card-tools">
                                <a href="antrean_grooming.php" class="btn btn-sm btn-primary">
                                    Antrean Baru
                                </a>
                            </div>
                        </div>
                        <div class="data-card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Pasien Anabul</th>
                                            <th>Layanan</th>
                                            <th>Waktu Masuk</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $hasQueue = false;
                                        while ($q = $activeQueues->fetch(PDO::FETCH_ASSOC)): 
                                            $hasQueue = true;
                                            $st = $q['status_pengerjaan'];
                                            $badgeClass = ($st === 'Antre') ? 'badge-warning' : 
                                                         (($st === 'Mandi') ? 'badge-info' : 
                                                         (($st === 'Pengeringan') ? 'badge-purple' : 'badge-success'));
                                        ?>
                                        <tr>
                                            <td>
                                                <div style="font-weight: 600; color: var(--text-primary);">
                                                    <?php echo htmlspecialchars($q['nama_hewan']); ?>
                                                </div>
                                                <small class="text-muted"><?php echo htmlspecialchars($q['nama_customer']); ?></small>
                                            </td>
                                            <td>
                                                <span style="font-weight: 600; color: var(--text-secondary);">
                                                    <?php echo htmlspecialchars($q['nama_layanan']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <i class="bi bi-clock"></i> <?php echo formatTanggalWaktu($q['waktu_masuk']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $badgeClass; ?>">
                                                    <?php echo str_replace('_', ' ', $st); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>

                                        <?php if (!$hasQueue): ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 40px 20px;">
                                                <div class="empty-state" style="padding: 0;">
                                                    <i class="bi bi-check2-circle" style="font-size: 38px; color: #10b981;"></i>
                                                    <h4>Semua Anabul Selesai Dirawat</h4>
                                                    <p>Tidak ada antrean pengerjaan aktif saat ini. Anda dapat mendaftarkan hewan baru.</p>
                                                    <div style="margin-top: 14px;">
                                                        <a href="antrean_grooming.php" class="btn btn-sm btn-secondary">
                                                            <i class="bi bi-clipboard-plus"></i> Buka Antrean Salon
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="data-card-footer">
                            <span class="text-muted">
                                <i class="bi bi-arrow-repeat"></i> Alur: Antre &rarr; Mandi &rarr; Kering &rarr; Selesai
                            </span>
                            <a href="antrean_grooming.php" style="font-weight: 700; font-size: 12px;">
                                Kelola Antrean &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Card 2: Transaksi Penjualan Terkini -->
                    <div class="data-card">
                        <div class="data-card-header">
                                <h3 class="data-card-title">
                                    <i class="bi bi-receipt text-primary"></i> Transaksi Kasir Terkini
                                </h3>
                                <div class="data-card-tools">
                                    <a href="penjualan.php" class="btn btn-sm btn-primary">
                                        <i class="bi bi-plus-lg"></i> Kasir Baru
                                    </a>
                                </div>
                            </div>
                            <div class="data-card-body" style="padding: 0;">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>No. Faktur</th>
                                                <th>Pelanggan</th>
                                                <th>Kasir</th>
                                                <th>Total</th>
                                                <th style="text-align: right;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentRows as $s): ?>
                                            <tr>
                                                <td class="mono" style="white-space: nowrap; font-size: 12px; color: var(--muted-foreground);">
                                                    <?php echo htmlspecialchars($s['no_faktur']); ?>
                                                </td>
                                                <td><strong><?php echo htmlspecialchars($s['nama_customer']); ?></strong></td>
                                                <td><small class="text-muted"><?php echo htmlspecialchars($s['kasir']); ?></small></td>
                                                <td class="mono" style="white-space: nowrap;"><strong style="color: var(--color-success);"><?php echo formatCurrency($s['total_bayar']); ?></strong></td>
                                                <td style="text-align: right;">
                                                    <a href="struk.php?id=<?php echo $s['id_penjualan']; ?>" target="_blank" class="btn btn-sm btn-secondary" title="Cetak Struk">
                                                        <i class="bi bi-printer"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>

                                            <?php if (empty($recentRows)): ?>
                                            <tr>
                                                <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 40px 20px;">
                                                    <div class="empty-state" style="padding: 0;">
                                                        <h4>Belum Ada Transaksi Kasir</h4>
                                                        <p>Mulai catat transaksi penjualan barang atau layanan melalui Kasir POS.</p>
                                                        <div style="margin-top: 14px;">
                                                            <a href="penjualan.php" class="btn btn-sm btn-primary">Buka Kasir POS</a>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="data-card-footer">
                                <span class="text-muted">Menampilkan <?php echo count($recentRows); ?> transaksi terbaru</span>
                                <a href="laporan_penjualan.php" style="font-weight: 600; font-size: 12px;">
                                    Laporan Lengkap
                                </a>
                            </div>
                        </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Adminator Micro-Interactions JS -->
    <script src="assets/js/adminator.js"></script>
</body>
</html>
