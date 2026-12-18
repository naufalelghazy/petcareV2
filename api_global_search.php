<?php
require_once 'config/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized', 'results' => []]);
    exit();
}

$q = trim((string)($_GET['q'] ?? ''));
if ($q === '') {
    echo json_encode(['query' => '', 'results' => []]);
    exit();
}

$role = $_SESSION['user_role'] ?? 'guest';
$results = [];

// 1. Quick page / module matches (role-filtered)
$pages = [
    ['title' => 'Dashboard Analitik', 'sub' => 'Ringkasan metrik & omzet', 'url' => 'dashboard.php', 'kw' => 'dashboard analitik omzet grafik', 'roles' => ['admin', 'kasir', 'dokter', 'groomer']],
    ['title' => 'Kasir Penjualan', 'sub' => 'Transaksi POS ritel & layanan', 'url' => 'penjualan.php', 'kw' => 'kasir pos penjualan bayar struk checkout', 'roles' => ['admin', 'kasir']],
    ['title' => 'Perawatan Dokter', 'sub' => 'Rekam medis & pemeriksaan klinik', 'url' => 'perawatan_dokter.php', 'kw' => 'dokter klinik diagnosa terapi rekam medis', 'roles' => ['admin', 'dokter']],
    ['title' => 'Pet Hotel & Inap', 'sub' => 'Reservasi kandang & check-in/out', 'url' => 'booking_inap.php', 'kw' => 'hotel inap booking kandang menginap overstay', 'roles' => ['admin', 'kasir']],
    ['title' => 'Antrean Grooming', 'sub' => 'Progres antre, mandi, pengeringan', 'url' => 'antrean_grooming.php', 'kw' => 'grooming mandi cukur salon antrean', 'roles' => ['admin', 'kasir', 'groomer']],
    ['title' => 'Pelanggan & Anabul', 'sub' => 'Data pemilik & profil hewan', 'url' => 'customer.php', 'kw' => 'pelanggan customer anabul hewan pemilik alergi', 'roles' => ['admin', 'kasir']],
    ['title' => 'Konversi Repack', 'sub' => 'Pecah pakan karung ke eceran', 'url' => 'repack.php', 'kw' => 'repack konversi karung pakan susut', 'roles' => ['admin']],
    ['title' => 'Monitoring Stok', 'sub' => 'Stok menipis & koreksi opname', 'url' => 'stok.php', 'kw' => 'stok opname inventori menipis', 'roles' => ['admin']],
    ['title' => 'Produk & Layanan', 'sub' => 'Katalog barang & tarif jasa', 'url' => 'barang.php', 'kw' => 'produk barang layanan jasa harga katalog', 'roles' => ['admin', 'kasir']],
    ['title' => 'Kamar Pet Hotel', 'sub' => 'Master ukuran & tarif kandang', 'url' => 'kandang.php', 'kw' => 'kamar kandang tarif pet hotel', 'roles' => ['admin']],
    ['title' => 'Kategori Produk', 'sub' => 'Pengelompokan barang & layanan', 'url' => 'kategori.php', 'kw' => 'kategori produk', 'roles' => ['admin']],
    ['title' => 'Pengadaan Pasokan', 'sub' => 'Pembelian stok dari vendor', 'url' => 'pembelian.php', 'kw' => 'pengadaan pembelian kulakan stok masuk', 'roles' => ['admin']],
    ['title' => 'Data Vendor', 'sub' => 'Daftar supplier & kontak', 'url' => 'vendor.php', 'kw' => 'vendor supplier pemasok', 'roles' => ['admin']],
    ['title' => 'Laporan Penjualan', 'sub' => 'Riwayat faktur & pendapatan', 'url' => 'laporan_penjualan.php', 'kw' => 'laporan penjualan transaksi faktur omzet', 'roles' => ['admin', 'kasir']],
    ['title' => 'Laporan Pengadaan', 'sub' => 'Riwayat pembelian pasokan', 'url' => 'laporan_pembelian.php', 'kw' => 'laporan pengadaan pembelian', 'roles' => ['admin']],
    ['title' => 'Staf & Pengguna', 'sub' => 'Akun admin, kasir, dokter, groomer', 'url' => 'users.php', 'kw' => 'staf user pengguna akun role', 'roles' => ['admin']],
    ['title' => 'Pengaturan Sistem', 'sub' => 'Profil toko, denda, footer struk', 'url' => 'pengaturan.php', 'kw' => 'pengaturan toko setting denda tema', 'roles' => ['admin']],
];

$qLower = mb_strtolower($q, 'UTF-8');
$pageCount = 0;
foreach ($pages as $pg) {
    if (!in_array($role, $pg['roles'], true)) {
        continue;
    }
    $haystack = mb_strtolower($pg['title'] . ' ' . $pg['kw'], 'UTF-8');
    if (mb_strpos($haystack, $qLower) !== false) {
        $results[] = [
            'group' => 'Halaman',
            'title' => $pg['title'],
            'subtitle' => $pg['sub'],
            'url' => $pg['url'],
        ];
        if (++$pageCount >= 4) {
            break;
        }
    }
}

try {
    $db = (new Database())->getConnection();
    $kw = '%' . $q . '%';

    if (in_array($role, ['admin', 'kasir'], true)) {
        // 2. Pets (Anabul)
        $stmtPets = $db->prepare(
            "SELECT h.id_hewan, h.id_customer, h.nama_hewan, h.spesies, h.ras, c.nama_customer
             FROM hewan_peliharaan h
             JOIN customer c ON h.id_customer = c.id_customer
             WHERE h.nama_hewan LIKE :kw1 OR h.ras LIKE :kw2 OR h.spesies LIKE :kw3
             ORDER BY h.nama_hewan ASC
             LIMIT 5"
        );
        $stmtPets->execute([':kw1' => $kw, ':kw2' => $kw, ':kw3' => $kw]);
        foreach ($stmtPets->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $ras = trim((string)($p['ras'] ?? ''));
            $results[] = [
                'group' => 'Anabul',
                'title' => $p['nama_hewan'] . ' (' . $p['spesies'] . ')',
                'subtitle' => ($ras !== '' ? $ras . ' • ' : '') . 'Pemilik: ' . $p['nama_customer'],
                'url' => 'customer.php?q=' . urlencode($p['nama_hewan']) . '#cust-' . (int)$p['id_customer'],
            ];
        }

        // 3. Customers
        $stmtCust = $db->prepare(
            "SELECT id_customer, nama_customer, telepon, alamat
             FROM customer
             WHERE nama_customer LIKE :kw1 OR telepon LIKE :kw2 OR COALESCE(alamat, '') LIKE :kw3
             ORDER BY nama_customer ASC
             LIMIT 4"
        );
        $stmtCust->execute([':kw1' => $kw, ':kw2' => $kw, ':kw3' => $kw]);
        foreach ($stmtCust->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $results[] = [
                'group' => 'Pelanggan',
                'title' => $c['nama_customer'],
                'subtitle' => $c['telepon'] . (!empty($c['alamat']) ? ' • ' . $c['alamat'] : ''),
                'url' => 'customer.php?q=' . urlencode($c['nama_customer']) . '#cust-' . (int)$c['id_customer'],
            ];
        }

        // 4. Sales transactions
        $stmtSales = $db->prepare(
            "SELECT p.id_penjualan, p.no_faktur, p.tgl_penjualan, p.total_bayar, c.nama_customer
             FROM penjualan p
             LEFT JOIN customer c ON p.id_customer = c.id_customer
             WHERE p.no_faktur LIKE :kw1 OR COALESCE(c.nama_customer, '') LIKE :kw2 OR COALESCE(c.telepon, '') LIKE :kw3
             ORDER BY p.tgl_penjualan DESC
             LIMIT 4"
        );
        $stmtSales->execute([':kw1' => $kw, ':kw2' => $kw, ':kw3' => $kw]);
        foreach ($stmtSales->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $custLabel = !empty($s['nama_customer']) ? $s['nama_customer'] : 'Pelanggan Umum';
            $results[] = [
                'group' => 'Transaksi',
                'title' => $s['no_faktur'],
                'subtitle' => $custLabel . ' • ' . formatCurrency($s['total_bayar']) . ' (' . date('d/m/Y', strtotime($s['tgl_penjualan'])) . ')',
                'url' => 'struk.php?id=' . (int)$s['id_penjualan'],
            ];
        }

        // 5. Products & Services
        $stmtBarang = $db->prepare(
            "SELECT id_barang, kode_barang, nama_barang, tipe_item, stok, harga_jual
             FROM barang
             WHERE nama_barang LIKE :kw1 OR kode_barang LIKE :kw2
             ORDER BY nama_barang ASC
             LIMIT 4"
        );
        $stmtBarang->execute([':kw1' => $kw, ':kw2' => $kw]);
        foreach ($stmtBarang->fetchAll(PDO::FETCH_ASSOC) as $b) {
            $stockText = $b['tipe_item'] === 'jasa' || $b['tipe_item'] === 'kandang' ? ucfirst($b['tipe_item']) : 'Stok: ' . (int)$b['stok'];
            $results[] = [
                'group' => 'Produk & Jasa',
                'title' => $b['nama_barang'],
                'subtitle' => $b['kode_barang'] . ' • ' . formatCurrency($b['harga_jual']) . ' (' . $stockText . ')',
                'url' => 'barang.php?q=' . urlencode($b['nama_barang']),
            ];
        }
    }

    if (in_array($role, ['admin', 'kasir', 'groomer'], true)) {
        $stmtGroom = $db->prepare(
            "SELECT g.status_pengerjaan, h.nama_hewan, c.nama_customer, b.nama_barang
             FROM antrean_grooming g
             JOIN hewan_peliharaan h ON g.id_hewan = h.id_hewan
             JOIN customer c ON h.id_customer = c.id_customer
             JOIN barang b ON g.id_barang_layanan = b.id_barang
             WHERE h.nama_hewan LIKE :kw1 OR c.nama_customer LIKE :kw2 OR b.nama_barang LIKE :kw3
             ORDER BY g.waktu_masuk DESC
             LIMIT 3"
        );
        $stmtGroom->execute([':kw1' => $kw, ':kw2' => $kw, ':kw3' => $kw]);
        foreach ($stmtGroom->fetchAll(PDO::FETCH_ASSOC) as $gr) {
            $statusParam = $gr['status_pengerjaan'] === 'Selesai' ? 'Selesai' : 'aktif';
            $results[] = [
                'group' => 'Grooming',
                'title' => $gr['nama_hewan'] . ' - ' . $gr['nama_barang'],
                'subtitle' => str_replace('_', ' ', $gr['status_pengerjaan']) . ' • Pemilik: ' . $gr['nama_customer'],
                'url' => 'antrean_grooming.php?status=' . urlencode($statusParam),
            ];
        }
    }

    if (in_array($role, ['admin', 'dokter'], true)) {
        $stmtDoc = $db->prepare(
            "SELECT d.status_pemeriksaan, d.keluhan, h.nama_hewan, c.nama_customer
             FROM pemeriksaan_dokter d
             JOIN hewan_peliharaan h ON d.id_hewan = h.id_hewan
             JOIN customer c ON h.id_customer = c.id_customer
             WHERE h.nama_hewan LIKE :kw1 OR c.nama_customer LIKE :kw2 OR COALESCE(d.keluhan, '') LIKE :kw3 OR COALESCE(d.diagnosa, '') LIKE :kw4
             ORDER BY d.tgl_pemeriksaan DESC
             LIMIT 3"
        );
        $stmtDoc->execute([':kw1' => $kw, ':kw2' => $kw, ':kw3' => $kw, ':kw4' => $kw]);
        foreach ($stmtDoc->fetchAll(PDO::FETCH_ASSOC) as $dc) {
            $results[] = [
                'group' => 'Klinik Dokter',
                'title' => $dc['nama_hewan'] . ' (' . str_replace('_', ' ', $dc['status_pemeriksaan']) . ')',
                'subtitle' => $dc['nama_customer'] . (!empty($dc['keluhan']) ? ' • ' . $dc['keluhan'] : ''),
                'url' => 'perawatan_dokter.php',
            ];
        }
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mencari data.', 'results' => []]);
    exit();
}

echo json_encode([
    'query' => $q,
    'results' => $results,
]);
