<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';
require_once 'models/Barang.php';
require_once 'models/Customer.php';
require_once 'models/Hewan.php';
require_once 'models/Grooming.php';
require_once 'models/Inap.php';
require_once 'models/PemeriksaanDokter.php';

$database = new Database();
$db = $database->getConnection();
$penjualanModel = new Penjualan($db);
$barangModel = new Barang($db);
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);
$dokterModel = new PemeriksaanDokter($db);

$message = '';
$message_type = '';

// Handle Checkout Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $id_customer = (int)$_POST['id_customer'];
    $id_user = (int)$_SESSION['user_id'];
    $cartData = json_decode($_POST['cart_data'], true);
    $hewan_id = !empty($_POST['id_hewan']) ? (int)$_POST['id_hewan'] : null;
    $catatan_grooming = $_POST['catatan_grooming'] ?? '';

    if (empty($cartData) || !is_array($cartData)) {
        $message = 'Keranjang belanja masih kosong!';
        $message_type = 'error';
    } else {
        $result = $penjualanModel->processCheckout(
            $id_customer,
            $id_user,
            $cartData,
            $hewan_id,
            $catatan_grooming
        );

        if ($result['success']) {
            header('Location: struk.php?id=' . $result['id_penjualan']);
            exit();
        } else {
            $message = 'Gagal memproses transaksi: ' . $result['error'];
            $message_type = 'error';
        }
    }
}

$customers = $customerModel->readAll()->fetchAll(PDO::FETCH_ASSOC);
$products = $barangModel->readAll()->fetchAll(PDO::FETCH_ASSOC);
$allPets = $hewanModel->readAll()->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah item per kategori katalog
$catCounts = [
    'all' => count($products),
    'retail' => 0,
    'repack' => 0,
    'jasa' => 0,
    'medis' => 0,
    'kandang' => 0,
];
foreach ($products as &$prodRef) {
    $t = $prodRef['tipe_item'] ?? 'retail';
    if ((isset($prodRef['id_kategori']) && (int)$prodRef['id_kategori'] === 7) || strpos((string)($prodRef['kode_barang'] ?? ''), 'VET-') === 0) {
        $t = 'medis';
    }
    $prodRef['_card_type'] = $t;
    if (isset($catCounts[$t])) {
        $catCounts[$t]++;
    }
}
unset($prodRef);

// Ambil antrean layanan aktif untuk strip Order Line (Grooming, Pet Hotel, Klinik)
$orderLine = [];
$lineCounts = ['all' => 0, 'grooming' => 0, 'hotel' => 0, 'klinik' => 0];

foreach ($groomingModel->readAll('aktif')->fetchAll(PDO::FETCH_ASSOC) as $g) {
    $lineCounts['grooming']++;
    $lineCounts['all']++;
    $orderLine[] = [
        'group' => 'grooming',
        'tone' => 'sky',
        'code' => '#GRM-' . str_pad((string)$g['id_grooming'], 3, '0', STR_PAD_LEFT),
        'right_label' => $g['nama_hewan'] ?? '',
        'title' => $g['nama_layanan'] ?? 'Salon Grooming',
        'meta' => formatTanggalWaktu($g['waktu_masuk'] ?? null),
        'status' => str_replace('_', ' ', $g['status_pengerjaan'] ?? 'Antre'),
        'id_customer' => (int)($g['id_customer'] ?? 0),
        'id_hewan' => (int)($g['id_hewan'] ?? 0),
    ];
}

foreach ($inapModel->readAll()->fetchAll(PDO::FETCH_ASSOC) as $s) {
    if (!in_array($s['status_inap'] ?? '', ['Booking', 'Check-In'], true)) {
        continue;
    }
    $lineCounts['hotel']++;
    $lineCounts['all']++;
    $orderLine[] = [
        'group' => 'hotel',
        'tone' => 'amber',
        'code' => 'Kamar ' . ($s['nomor_kandang'] ?? '-'),
        'right_label' => $s['nama_hewan'] ?? '',
        'title' => 'Pet Hotel (' . ($s['ukuran'] ?? '-') . ')',
        'meta' => formatTanggal($s['tgl_masuk'] ?? null),
        'status' => $s['status_inap'],
        'id_customer' => (int)($s['id_customer'] ?? 0),
        'id_hewan' => (int)($s['id_hewan'] ?? 0),
    ];
}

foreach ($dokterModel->readAll()->fetchAll(PDO::FETCH_ASSOC) as $v) {
    if (($v['status_pemeriksaan'] ?? '') === 'Selesai') {
        continue;
    }
    $lineCounts['klinik']++;
    $lineCounts['all']++;
    $orderLine[] = [
        'group' => 'klinik',
        'tone' => 'emerald',
        'code' => '#VET-' . str_pad((string)$v['id_pemeriksaan'], 3, '0', STR_PAD_LEFT),
        'right_label' => $v['nama_hewan'] ?? '',
        'title' => 'Klinik Dokter',
        'meta' => formatTanggalWaktu($v['tgl_pemeriksaan'] ?? null),
        'status' => $v['status_pemeriksaan'],
        'id_customer' => (int)($v['id_customer'] ?? 0),
        'id_hewan' => (int)($v['id_hewan'] ?? 0),
    ];
}

$catMeta = [
    'all' => ['label' => 'Semua Menu', 'icon' => 'bi-grid-fill'],
    'retail' => ['label' => 'Pakan & Ritel', 'icon' => 'bi-bag-heart-fill'],
    'repack' => ['label' => 'Repack Eceran', 'icon' => 'bi-box-seam-fill'],
    'jasa' => ['label' => 'Grooming', 'icon' => 'bi-scissors'],
    'medis' => ['label' => 'Klinik Dokter', 'icon' => 'bi-heart-pulse-fill'],
    'kandang' => ['label' => 'Pet Hotel', 'icon' => 'bi-building'],
];

function posResolveProductWebImage($product) {
    $code = strtoupper(trim((string)($product['kode_barang'] ?? '')));
    $name = strtolower((string)($product['nama_barang'] ?? ''));

    $byCode = [
        'RC-BABY-10KG' => 'https://images.openfoodfacts.org/images/products/900/357/931/1660/front_en.30.200.jpg',
        'RC-MAXI-15KG' => 'https://images.openfoodfacts.org/images/products/318/255/106/5404/front_fr.3.200.jpg',
        'WHISK-POUCH-TUNA' => 'https://images.openpetfoodfacts.org/images/products/306/589/007/1049/front_fr.25.200.jpg',
        'PEDIGREE-CAN-BEEF' => 'https://images.openpetfoodfacts.org/images/products/306/589/012/5377/front_fr.3.200.jpg',
        'SHP-ANTI-KUTU-250' => 'https://images.openbeautyfacts.org/images/products/480/011/836/6359/front_en.3.200.jpg',
        'RC-BABY-500G' => 'https://images.openpetfoodfacts.org/images/products/318/255/070/2423/front_fr.49.200.jpg',
        'RC-BABY-1KG' => 'https://images.openfoodfacts.org/images/products/900/357/931/1660/front_en.30.200.jpg',
        'RC-MAXI-1KG' => 'https://images.openpetfoodfacts.org/images/products/318/255/079/3612/front_id.39.200.jpg',
    ];
    if (isset($byCode[$code])) {
        return $byCode[$code];
    }

    if (str_contains($name, 'shampoo') || str_contains($name, 'shampo')) {
        return 'https://images.openbeautyfacts.org/images/products/480/011/836/6359/front_en.3.200.jpg';
    }
    if (str_contains($name, 'whiskas') || str_contains($name, 'pouch')) {
        return 'https://images.openpetfoodfacts.org/images/products/306/589/007/1049/front_fr.25.200.jpg';
    }
    if (str_contains($name, 'pedigree') || str_contains($name, 'can') || str_contains($name, 'kaleng')) {
        return 'https://images.openpetfoodfacts.org/images/products/306/589/012/5377/front_fr.3.200.jpg';
    }
    if (str_contains($name, 'dog') || str_contains($name, 'anjing') || str_contains($name, 'maxi')) {
        return 'https://images.openfoodfacts.org/images/products/318/255/106/5404/front_fr.3.200.jpg';
    }
    return 'https://images.openpetfoodfacts.org/images/products/318/255/070/2423/front_fr.49.200.jpg';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Penjualan - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
    <style>
        .pos-workspace {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 348px;
            gap: 16px;
            align-items: start;
        }

        .pos-center {
            display: flex;
            flex-direction: column;
            gap: 18px;
            min-width: 0;
        }

        /* Section 1: Antrean Layanan (Order Line Reference) */
        .pos-sec-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .pos-sec-title {
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 700;
            color: var(--foreground);
            margin: 0;
            letter-spacing: -0.015em;
        }

        .pos-line-pills {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .pos-line-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 11px;
            border-radius: 9999px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--muted-foreground);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .pos-line-pill.active {
            border-color: var(--color-primary);
            background: var(--color-primary-softer);
            color: var(--color-primary-dark);
        }

        .pos-pill-count {
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            border-radius: 9999px;
            background: var(--muted);
            color: var(--foreground);
            font-family: var(--font-mono);
            font-size: 10.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .pos-line-pill.active .pos-pill-count {
            background: var(--color-primary);
            color: #FFFFFF;
        }

        .pos-order-strip {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: thin;
        }

        .pos-ticket-card {
            flex: 0 0 204px;
            border-radius: 12px;
            padding: 10px 12px;
            border: 1px solid transparent;
            cursor: pointer;
            text-align: left;
            transition: transform 0.14s ease, box-shadow 0.15s ease;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .pos-ticket-card:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-subtle);
        }

        .pos-ticket-card.tone-sky {
            background: #E0F2FE;
            border-color: #BAE6FD;
        }

        .pos-ticket-card.tone-amber {
            background: #FEF3C7;
            border-color: #FDE68A;
        }

        .pos-ticket-card.tone-emerald {
            background: #ECFDF5;
            border-color: #A7F3D0;
        }

        .pos-ticket-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--foreground);
        }

        .pos-ticket-main {
            font-size: 13px;
            font-weight: 700;
            color: var(--foreground);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pos-ticket-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 2px;
        }

        .pos-ticket-time {
            font-size: 11px;
            color: var(--muted-foreground);
            font-family: var(--font-mono);
        }

        .pos-ticket-badge {
            padding: 2px 9px;
            border-radius: 9999px;
            font-size: 10.5px;
            font-weight: 700;
            color: #FFFFFF;
        }

        .tone-sky .pos-ticket-badge { background: var(--color-primary); }
        .tone-amber .pos-ticket-badge { background: #B45309; }
        .tone-emerald .pos-ticket-badge { background: #047857; }

        .pos-empty-strip {
            background: var(--card);
            border: 1px dashed var(--border-dark);
            border-radius: 12px;
            padding: 11px 14px;
            font-size: 12.5px;
            color: var(--muted-foreground);
        }

        /* Section 2: Category Cards Strip (Foodies Menu Reference) */
        .pos-search-inline {
            position: relative;
            width: 240px;
        }

        .pos-search-inline i {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--subtle-foreground);
            font-size: 13px;
            pointer-events: none;
        }

        .pos-search-inline input {
            height: 36px;
            min-height: 36px;
            padding-left: 32px;
            font-size: 12.5px;
            border-radius: 9999px;
            background: var(--card);
        }

        .pos-cat-grid {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            gap: 8px;
            margin-bottom: 16px;
            padding-bottom: 2px;
        }

        .pos-cat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 8px 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
            cursor: pointer;
            text-align: left;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .pos-cat-card:hover {
            border-color: #7DD3FC;
            background: var(--color-primary-softer);
        }

        .pos-cat-card.active {
            border-color: var(--color-primary);
            background: var(--color-primary-soft);
        }

        .pos-cat-ico {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: var(--background);
            color: var(--muted-foreground);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }

        .pos-cat-card.active .pos-cat-ico {
            background: var(--color-primary);
            color: #FFFFFF;
        }

        .pos-cat-text {
            min-width: 0;
        }

        .pos-cat-name {
            font-size: 12px;
            font-weight: 700;
            color: var(--foreground);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
        }

        .pos-cat-count {
            font-size: 11px;
            color: var(--muted-foreground);
            margin-top: 2px;
        }

        /* Section 3: Balanced Menu Product Cards Grid with Frameless Visuals */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
            gap: 13px;
            align-content: start;
        }

        .product-item-card {
            background: var(--card);
            border: 1.5px solid var(--border);
            border-radius: 14px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: var(--shadow-xs);
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .product-item-card:hover {
            border-color: #7DD3FC;
            box-shadow: var(--shadow-subtle);
        }

        .product-item-card.in-cart {
            border-color: var(--color-primary);
            background: var(--color-primary-softer);
            box-shadow: 0 3px 10px rgba(2, 119, 168, 0.1);
        }

        .pos-card-media {
            padding: 6px 0 4px;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer;
        }

        .product-item-card.in-cart .pos-card-media {
            background: transparent;
        }

        .pos-media-circle {
            width: 72px;
            height: 72px;
            border-radius: 9999px;
            object-fit: cover;
            border: none;
            box-shadow: none;
        }

        .pos-media-product {
            width: 74px;
            height: 74px;
            object-fit: contain;
            border: none;
            box-shadow: none;
        }

        .pos-media-icon-circle {
            width: 60px;
            height: 60px;
            border-radius: 9999px;
            background: var(--color-primary-soft);
            color: var(--color-primary-dark);
            border: none;
            box-shadow: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .pos-media-icon-circle.tone-repack {
            background: #FEF3C7;
            color: #B45309;
        }

        .pos-stock-pill {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--background);
            border: 1px solid var(--border);
            color: var(--muted-foreground);
            font-size: 10px;
            font-weight: 600;
            padding: 1px 7px;
            border-radius: 9999px;
        }

        .pos-card-body {
            flex: 1;
            cursor: pointer;
        }

        .pos-card-cat {
            font-size: 11px;
            font-weight: 600;
            color: var(--subtle-foreground);
            text-transform: capitalize;
        }

        .product-card-name {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 14px;
            color: var(--foreground);
            line-height: 1.28;
            margin-top: 2px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 36px;
        }

        .pos-card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding-top: 6px;
            border-top: 1px solid var(--border-light);
        }

        .product-card-price {
            font-family: var(--font-mono);
            font-size: 13.5px;
            font-weight: 700;
            color: var(--foreground);
        }

        .pos-stepper {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .pos-step-btn {
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            border: 1px solid var(--border-dark);
            background: var(--card);
            color: var(--foreground);
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
        }

        .pos-step-btn:hover {
            background: var(--muted);
        }

        .pos-step-btn.plus {
            background: var(--color-primary);
            border-color: var(--color-primary);
            color: #FFFFFF;
        }

        .pos-step-btn.plus:hover {
            background: var(--color-primary-dark);
        }

        .pos-step-qty {
            min-width: 18px;
            text-align: center;
            font-family: var(--font-mono);
            font-size: 12.5px;
            font-weight: 700;
            color: var(--foreground);
        }

        /* Section 4: Right Sticky Order Receipt & Checkout Panel */
        .cart-container {
            position: sticky;
            top: 76px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 96px);
        }

        .pos-cart-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-light);
            margin-bottom: 12px;
        }

        .pos-cart-title {
            font-family: var(--font-display);
            font-size: 17px;
            font-weight: 700;
            color: var(--foreground);
            margin: 0;
        }

        .pos-cart-sub {
            font-size: 11.5px;
            color: var(--subtle-foreground);
            margin-top: 2px;
        }

        .pos-icon-trash {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1px solid var(--color-danger-border);
            background: var(--color-danger-soft);
            color: var(--color-danger);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .pos-icon-trash:hover {
            background: #FEE2E2;
        }

        .pos-items-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 10px 0 6px;
            font-size: 13px;
            font-weight: 700;
            color: var(--foreground);
        }

        .cart-scroll {
            flex: 1;
            min-height: 110px;
            max-height: 220px;
            overflow-y: auto;
            padding-right: 4px;
            margin-bottom: 12px;
        }

        .pos-summary-box {
            border-top: 1px dashed var(--border-dark);
            padding-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .pos-sum-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            color: var(--muted-foreground);
        }

        .pos-sum-total {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            padding-top: 8px;
            margin-top: 4px;
            border-top: 1px solid var(--border-light);
            font-size: 14px;
            font-weight: 700;
            color: var(--foreground);
        }

        .pos-sum-total strong {
            font-family: var(--font-mono);
            font-size: 19px;
            color: var(--color-primary-dark);
        }

        /* Payment Method Cards (Cash / QRIS / Transfer) */
        .pos-pay-methods {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin: 12px 0 10px;
        }

        .pos-pay-btn {
            min-height: 38px;
            border-radius: 10px;
            border: 1.5px solid var(--border);
            background: var(--card);
            color: var(--muted-foreground);
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .pos-pay-btn.active {
            border-color: var(--color-primary);
            background: var(--color-primary-soft);
            color: var(--color-primary-dark);
        }

        .quick-cash-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px;
            margin-bottom: 10px;
        }

        .quick-cash-btn {
            padding: 6px 4px;
            border: 1px solid var(--border-dark);
            border-radius: 7px;
            background: var(--background);
            color: var(--foreground);
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .quick-cash-btn:hover {
            background: var(--color-primary-soft);
            border-color: var(--color-primary);
            color: var(--color-primary-dark);
        }

        .pos-service-drawer {
            display: none;
            background: var(--color-primary-softer);
            border: 1px solid #BAE6FD;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        @media (max-width: 1120px) {
            .pos-workspace {
                grid-template-columns: 1fr;
            }
            .cart-container {
                position: static;
                max-height: none;
            }
        }

        @media (max-width: 680px) {
            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .pos-search-inline {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php require_once 'sidebar.php'; ?>
        <main class="main-content">
            <?php require_once 'topbar.php'; ?>

            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div class="pos-workspace">
                    <!-- CENTER COLUMN: ORDER LINE + CATEGORY STRIP + PRODUCT CARDS -->
                    <div class="pos-center">
                        <!-- 1. Antrean Layanan Aktif (Order Line) -->
                        <section aria-label="Antrean layanan aktif">
                            <div class="pos-sec-bar">
                                <h1 class="pos-sec-title">Antrean Layanan</h1>
                                <div class="pos-line-pills" role="group" aria-label="Filter antrean layanan">
                                    <button type="button" class="pos-line-pill active" data-line="all" onclick="filterOrderLine('all')">
                                        <span>Semua</span>
                                        <span class="pos-pill-count"><?php echo $lineCounts['all']; ?></span>
                                    </button>
                                    <button type="button" class="pos-line-pill" data-line="grooming" onclick="filterOrderLine('grooming')">
                                        <span>Grooming</span>
                                        <span class="pos-pill-count"><?php echo $lineCounts['grooming']; ?></span>
                                    </button>
                                    <button type="button" class="pos-line-pill" data-line="hotel" onclick="filterOrderLine('hotel')">
                                        <span>Pet Hotel</span>
                                        <span class="pos-pill-count"><?php echo $lineCounts['hotel']; ?></span>
                                    </button>
                                    <button type="button" class="pos-line-pill" data-line="klinik" onclick="filterOrderLine('klinik')">
                                        <span>Klinik</span>
                                        <span class="pos-pill-count"><?php echo $lineCounts['klinik']; ?></span>
                                    </button>
                                </div>
                            </div>

                            <?php if (!empty($orderLine)): ?>
                                <div class="pos-order-strip" id="orderLineStrip">
                                    <?php foreach ($orderLine as $ol): ?>
                                        <button
                                            type="button"
                                            class="pos-ticket-card tone-<?php echo $ol['tone']; ?>"
                                            data-line-group="<?php echo $ol['group']; ?>"
                                            onclick="selectTicketCustomer(<?php echo (int)$ol['id_customer']; ?>, <?php echo (int)$ol['id_hewan']; ?>)"
                                            title="Klik untuk pilih pelanggan pada keranjang kasir"
                                        >
                                            <div class="pos-ticket-top">
                                                <span class="mono"><?php echo htmlspecialchars($ol['code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span><?php echo htmlspecialchars($ol['right_label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="pos-ticket-main"><?php echo htmlspecialchars($ol['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div class="pos-ticket-foot">
                                                <span class="pos-ticket-time"><?php echo htmlspecialchars($ol['meta'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="pos-ticket-badge"><?php echo htmlspecialchars($ol['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="pos-empty-strip">
                                    Belum ada antrean Grooming, Pet Hotel, atau Klinik aktif saat ini.
                                </div>
                            <?php endif; ?>
                        </section>

                        <!-- 2. Menu Produk & Layanan + Category Cards -->
                        <section aria-label="Katalog produk dan layanan">
                            <div class="pos-sec-bar">
                                <h2 class="pos-sec-title">Menu Produk &amp; Layanan</h2>
                                <div class="pos-search-inline">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <input
                                        type="text"
                                        id="searchBox"
                                        class="form-control"
                                        placeholder="Cari produk, barcode, jasa..."
                                        aria-label="Cari produk atau layanan"
                                        oninput="searchProducts(this.value)"
                                    >
                                </div>
                            </div>

                            <div class="pos-cat-grid" role="group" aria-label="Kategori produk">
                                <?php foreach ($catMeta as $key => $meta): ?>
                                    <button
                                        type="button"
                                        class="pos-cat-card filter-pill <?php echo $key === 'all' ? 'active' : ''; ?>"
                                        data-type="<?php echo $key; ?>"
                                        onclick="filterProducts('<?php echo $key; ?>')"
                                    >
                                        <span class="pos-cat-ico" aria-hidden="true"><i class="bi <?php echo $meta['icon']; ?>"></i></span>
                                        <span class="pos-cat-text">
                                            <span class="pos-cat-name" style="display: block;"><?php echo $meta['label']; ?></span>
                                            <span class="pos-cat-count" style="display: block;"><?php echo $catCounts[$key]; ?> item</span>
                                        </span>
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <!-- 3. Product Grid with Inline - 0 + Steppers -->
                            <div class="product-grid" id="productGrid">
                                <?php foreach ($products as $p):
                                    $cardType = $p['_card_type'];
                                    $catLabels = [
                                        'retail' => 'Pakan & Ritel',
                                        'repack' => 'Repack Eceran',
                                        'jasa' => 'Grooming',
                                        'medis' => 'Klinik Dokter',
                                        'kandang' => 'Pet Hotel',
                                    ];
                                    $catLabel = $catLabels[$cardType] ?? 'Produk';
                                    $prodJson = htmlspecialchars(json_encode([
                                        'id_barang' => (int)$p['id_barang'],
                                        'kode_barang' => $p['kode_barang'],
                                        'nama_barang' => $p['nama_barang'],
                                        'tipe_item' => $p['tipe_item'],
                                        'harga_jual' => (float)$p['harga_jual'],
                                        'stok' => (int)$p['stok'],
                                    ]), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <article
                                        class="product-item-card"
                                        data-id="<?php echo (int)$p['id_barang']; ?>"
                                        data-type="<?php echo $cardType; ?>"
                                        data-name="<?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-code="<?php echo htmlspecialchars($p['kode_barang'], ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <div class="pos-card-media" onclick='addToCart(<?php echo $prodJson; ?>)'>
                                            <?php
                                            $customImg = trim((string)($p['gambar'] ?? ''));
                                            $customIcon = trim((string)($p['ikon'] ?? ''));
                                            if ($customImg !== ''): ?>
                                                <img
                                                    src="<?php echo htmlspecialchars($customImg, ENT_QUOTES, 'UTF-8'); ?>"
                                                    alt="<?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    class="pos-media-product"
                                                    loading="lazy"
                                                    onerror="this.onerror=null;this.src='assets/images/hero_pet_care.jpg';"
                                                >
                                            <?php elseif ($customIcon !== '' && preg_match('/^bi-[a-z0-9-]+$/', $customIcon)): ?>
                                                <span class="pos-media-icon-circle <?php echo $cardType === 'repack' ? 'tone-repack' : ''; ?>" aria-hidden="true">
                                                    <i class="bi <?php echo htmlspecialchars($customIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
                                                </span>
                                            <?php elseif ($cardType === 'jasa'): ?>
                                                <img src="assets/images/grooming_spa_pet.jpg" alt="" class="pos-media-circle">
                                            <?php elseif ($cardType === 'kandang'): ?>
                                                <img src="assets/images/hotel_room_luxury.jpg" alt="" class="pos-media-circle">
                                            <?php elseif ($cardType === 'medis'): ?>
                                                <img src="assets/images/hero_pet_care.jpg" alt="" class="pos-media-circle">
                                            <?php else:
                                                $webImg = posResolveProductWebImage($p);
                                            ?>
                                                <img
                                                    src="<?php echo htmlspecialchars($webImg, ENT_QUOTES, 'UTF-8'); ?>"
                                                    alt="<?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    class="pos-media-product"
                                                    loading="lazy"
                                                    onerror="this.onerror=null;this.src='assets/images/hero_pet_care.jpg';"
                                                >
                                            <?php endif; ?>

                                            <span class="pos-stock-pill mono">
                                                <?php echo ($p['tipe_item'] === 'jasa') ? 'Layanan' : (($p['tipe_item'] === 'kandang') ? 'Kamar' : 'Stok ' . (int)$p['stok']); ?>
                                            </span>
                                        </div>

                                        <div class="pos-card-body" onclick='addToCart(<?php echo $prodJson; ?>)'>
                                            <div class="pos-card-cat"><?php echo $catLabel; ?></div>
                                            <div class="product-card-name" title="<?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        </div>

                                        <div class="pos-card-foot">
                                            <div class="product-card-price"><?php echo formatCurrency($p['harga_jual']); ?></div>
                                            <div class="pos-stepper">
                                                <button
                                                    type="button"
                                                    class="pos-step-btn"
                                                    aria-label="Kurangi <?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    onclick="decrementCartById(<?php echo (int)$p['id_barang']; ?>)"
                                                >-</button>
                                                <span class="pos-step-qty" data-qty-id="<?php echo (int)$p['id_barang']; ?>">0</span>
                                                <button
                                                    type="button"
                                                    class="pos-step-btn plus"
                                                    aria-label="Tambah <?php echo htmlspecialchars($p['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    onclick='addToCart(<?php echo $prodJson; ?>)'
                                                >+</button>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>

                    <!-- RIGHT COLUMN: ORDER RECEIPT & PAYMENT SUMMARY -->
                    <aside class="cart-container" aria-label="Ringkasan pesanan kasir">
                        <form method="POST" id="checkoutForm" onsubmit="return validateCheckout()" style="display: flex; flex-direction: column; height: 100%;">
                            <input type="hidden" name="action" value="checkout">
                            <input type="hidden" name="cart_data" id="cartInput" value="[]">

                            <div class="pos-cart-head">
                                <div>
                                    <h2 class="pos-cart-title">Pesanan Kasir</h2>
                                    <div class="pos-cart-sub mono">Kasir: <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Staf', ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                                <button type="button" class="pos-icon-trash" onclick="clearCart()" title="Kosongkan keranjang" aria-label="Kosongkan keranjang">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>

                            <div class="form-group" style="margin-bottom: 10px;">
                                <label for="id_customer">Pelanggan / Member</label>
                                <select id="id_customer" name="id_customer" required class="form-control" onchange="onCustomerChange(this.value)">
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?php echo (int)$c['id_customer']; ?>">
                                            <?php echo htmlspecialchars($c['nama_customer'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($c['telepon'], ENT_QUOTES, 'UTF-8'); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Conditional Grooming Pet & Note -->
                            <div id="serviceAlert" class="pos-service-drawer">
                                <div style="font-size: 12px; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 6px;">
                                    <i class="bi bi-scissors"></i> Registrasi Antrean Grooming
                                </div>
                                <div style="margin-bottom: 6px;">
                                    <label for="id_hewan" style="font-size: 11.5px; color: var(--muted-foreground);">Pilih Anabul</label>
                                    <select id="id_hewan" name="id_hewan" class="form-control" style="min-height: 34px; padding: 4px 10px; font-size: 12.5px;">
                                        <option value="">-- Pilih Anabul --</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="catatan_grooming" style="font-size: 11.5px; color: var(--muted-foreground);">Catatan Kondisi</label>
                                    <input type="text" id="catatan_grooming" name="catatan_grooming" class="form-control" placeholder="Kutu, jamur, sensitif..." style="min-height: 34px; padding: 4px 10px; font-size: 12.5px;">
                                </div>
                            </div>

                            <div class="pos-items-header">
                                <span>Item Pesanan</span>
                                <span class="badge badge-info mono" id="cartCountBadge">00</span>
                            </div>

                            <div class="cart-scroll" id="cartItems">
                                <div style="text-align: center; color: var(--subtle-foreground); padding: 26px 10px; font-size: 12.5px;">
                                    Belum ada item. Klik tombol <strong>+</strong> pada menu di samping.
                                </div>
                            </div>

                            <div class="pos-summary-box">
                                <div class="pos-sum-row">
                                    <span>Subtotal</span>
                                    <span class="mono" id="subtotalDisplay">Rp 0</span>
                                </div>
                                <div class="pos-sum-row">
                                    <span>Kembalian</span>
                                    <strong class="mono" id="kembalianDisplay" style="color: var(--color-success);">Rp 0</strong>
                                </div>
                                <div class="pos-sum-total">
                                    <span>Total Bayar</span>
                                    <strong id="totalBayarDisplay">Rp 0</strong>
                                </div>
                            </div>

                            <!-- Payment Method Cards -->
                            <div class="pos-pay-methods" role="group" aria-label="Metode pembayaran">
                                <button type="button" class="pos-pay-btn active" data-pay="tunai" onclick="setPaymentMethod('tunai')">
                                    <i class="bi bi-cash"></i> Tunai
                                </button>
                                <button type="button" class="pos-pay-btn" data-pay="qris" onclick="setPaymentMethod('qris')">
                                    <i class="bi bi-qr-code-scan"></i> QRIS
                                </button>
                                <button type="button" class="pos-pay-btn" data-pay="transfer" onclick="setPaymentMethod('transfer')">
                                    <i class="bi bi-credit-card"></i> Transfer
                                </button>
                            </div>

                            <div id="cashInputWrap">
                                <div class="form-group" style="margin-bottom: 8px;">
                                    <label for="nominalBayar" style="font-size: 12px;">Uang Diterima</label>
                                    <input type="number" id="nominalBayar" class="form-control mono" placeholder="0" min="0" oninput="calculateChange()">
                                </div>
                                <div class="quick-cash-row">
                                    <button type="button" class="quick-cash-btn" onclick="setQuickCash('pas')">Pas</button>
                                    <button type="button" class="quick-cash-btn" onclick="setQuickCash(50000)">50K</button>
                                    <button type="button" class="quick-cash-btn" onclick="setQuickCash(100000)">100K</button>
                                    <button type="button" class="quick-cash-btn" onclick="setQuickCash(200000)">200K</button>
                                </div>
                            </div>

                            <div style="display: flex; gap: 8px; margin-top: 4px;">
                                <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="clearCart()">Reset</button>
                                <button type="submit" class="btn btn-primary" style="flex: 2; min-height: 42px;">
                                    <i class="bi bi-printer"></i> Bayar &amp; Cetak
                                </button>
                            </div>
                        </form>
                    </aside>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/adminator.js"></script>
    <script src="assets/js/kasir.js?v=4.0"></script>
    <script>
        const allPetsData = <?php echo json_encode($allPets); ?>;
        let activePaymentMethod = 'tunai';

        function onCustomerChange(custId) {
            custId = parseInt(custId, 10);
            const petSelect = document.getElementById('id_hewan');
            if (!petSelect) return;
            petSelect.innerHTML = '<option value="">-- Pilih Anabul --</option>';

            const filteredPets = allPetsData.filter(p => parseInt(p.id_customer, 10) === custId);
            filteredPets.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id_hewan;
                opt.textContent = `${p.nama_hewan} (${p.spesies} - ${p.ras || 'Mix'})`;
                petSelect.appendChild(opt);
            });
        }

        function selectTicketCustomer(custId, petId) {
            const custSel = document.getElementById('id_customer');
            if (custSel && custId > 0) {
                custSel.value = String(custId);
                onCustomerChange(custId);
                if (petId > 0) {
                    const petSel = document.getElementById('id_hewan');
                    if (petSel) petSel.value = String(petId);
                }
            }
        }

        function filterOrderLine(group) {
            document.querySelectorAll('.pos-line-pill').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.line === group);
            });
            document.querySelectorAll('.pos-ticket-card').forEach(card => {
                card.style.display = (group === 'all' || card.dataset.lineGroup === group) ? '' : 'none';
            });
        }

        function setPaymentMethod(method) {
            activePaymentMethod = method;
            document.querySelectorAll('.pos-pay-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.pay === method);
            });
            const cashWrap = document.getElementById('cashInputWrap');
            const total = cart.reduce((sum, item) => sum + (item.harga_satuan * item.jumlah), 0);
            if (method === 'tunai') {
                if (cashWrap) cashWrap.style.display = '';
            } else {
                if (cashWrap) cashWrap.style.display = 'none';
                const bayarEl = document.getElementById('nominalBayar');
                if (bayarEl) bayarEl.value = total;
                calculateChange();
            }
        }

        function setQuickCash(val) {
            const total = cart.reduce((sum, item) => sum + (item.harga_satuan * item.jumlah), 0);
            document.getElementById('nominalBayar').value = (val === 'pas') ? total : val;
            calculateChange();
        }

        function validateCheckout() {
            if (cart.length === 0) {
                alert('Keranjang belanja masih kosong!');
                return false;
            }
            const total = cart.reduce((sum, item) => sum + (item.harga_satuan * item.jumlah), 0);
            if (activePaymentMethod !== 'tunai') {
                document.getElementById('nominalBayar').value = total;
                return true;
            }
            const bayar = parseFloat(document.getElementById('nominalBayar').value) || 0;
            if (bayar < total) {
                alert('Nominal pembayaran tunai kurang dari total bayar!');
                return false;
            }
            return true;
        }

        // Sync URL params (e.g., from Klinik Dokter checkout shortcut)
        const urlParams = new URLSearchParams(window.location.search);
        const paramCust = urlParams.get('cust');
        const paramPet = urlParams.get('pet');
        const paramVetFee = urlParams.get('vet_fee');

        if (paramCust) {
            document.getElementById('id_customer').value = paramCust;
            onCustomerChange(paramCust);
            if (paramPet) {
                setTimeout(() => {
                    document.getElementById('id_hewan').value = paramPet;
                }, 100);
            }
            if (paramVetFee && parseFloat(paramVetFee) > 0) {
                addToCart({
                    id_barang: 16,
                    kode_barang: 'VET-KONSUL',
                    nama_barang: 'Pemeriksaan & Tindakan Dokter Hewan',
                    tipe_item: 'jasa',
                    harga_jual: parseFloat(paramVetFee),
                    stok: 999
                });
            }
        } else {
            const firstCust = document.getElementById('id_customer').value;
            if (firstCust) {
                onCustomerChange(firstCust);
            }
        }
    </script>
</body>
</html>
