<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Barang.php';
require_once 'models/KategoriBarang.php';

$database = new Database();
$db = $database->getConnection();
$barangModel = new Barang($db);
$kategoriModel = new KategoriBarang($db);

$message = '';
$message_type = '';

$iconChoices = [
    ['cls' => 'bi-bag-heart-fill', 'label' => 'Pakan'],
    ['cls' => 'bi-box-seam-fill', 'label' => 'Repack'],
    ['cls' => 'bi-basket2-fill', 'label' => 'Ritel'],
    ['cls' => 'bi-droplet-fill', 'label' => 'Shampo'],
    ['cls' => 'bi-scissors', 'label' => 'Grooming'],
    ['cls' => 'bi-heart-pulse-fill', 'label' => 'Klinik'],
    ['cls' => 'bi-capsule-pill', 'label' => 'Obat'],
    ['cls' => 'bi-shield-plus', 'label' => 'Vaksin'],
    ['cls' => 'bi-building', 'label' => 'Hotel'],
    ['cls' => 'bi-droplet', 'label' => 'Spa'],
    ['cls' => 'bi-gift-fill', 'label' => 'Snack'],
    ['cls' => 'bi-tag-fill', 'label' => 'Produk'],
];

function handleProductImageUpload(&$errorOut) {
    if (empty($_FILES['gambar_file']) || ($_FILES['gambar_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES['gambar_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorOut = 'Gagal mengunggah gambar produk.';
        return false;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $errorOut = 'Ukuran gambar maksimal 2 MB.';
        return false;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        $errorOut = 'Format gambar harus JPG, PNG, atau WEBP.';
        return false;
    }
    $uploadDir = __DIR__ . '/assets/uploads/products';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $filename = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $errorOut = 'Gagal menyimpan file gambar ke server.';
        return false;
    }
    return 'assets/uploads/products/' . $filename;
}

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        $message_type = 'error';
    } else {
        $action = $_POST['action'] ?? '';
        $roleNow = $_SESSION['user_role'] ?? '';

        if ($roleNow !== 'admin') {
            $message = 'Hanya admin yang dapat mengubah master produk.';
            $message_type = 'error';
        } elseif ($action === 'create' || $action === 'update') {
            $mediaMode = $_POST['media_mode'] ?? 'auto';
            $payload = $_POST;
            $uploadErr = '';

            if ($mediaMode === 'icon') {
                $payload['gambar'] = '';
                $payload['ikon'] = trim($_POST['ikon'] ?? '');
            } elseif ($mediaMode === 'image') {
                $payload['ikon'] = '';
                $uploadedPath = handleProductImageUpload($uploadErr);
                if ($uploadedPath === false) {
                    $message = $uploadErr;
                    $message_type = 'error';
                } elseif ($uploadedPath !== null) {
                    $payload['gambar'] = $uploadedPath;
                } else {
                    $urlInput = trim($_POST['gambar_url'] ?? '');
                    $existingImg = trim($_POST['existing_gambar'] ?? '');
                    $payload['gambar'] = $urlInput !== '' ? $urlInput : $existingImg;
                }
            } else {
                $payload['gambar'] = '';
                $payload['ikon'] = '';
            }

            if ($message === '') {
                if ($action === 'create') {
                    if ($barangModel->create($payload)) {
                        $message = 'Item produk / layanan berhasil ditambahkan.';
                        $message_type = 'success';
                    } else {
                        $message = 'Gagal menambahkan item. Pastikan kode barang unik.';
                        $message_type = 'error';
                    }
                } else {
                    $id = (int)$_POST['id_barang'];
                    if ($barangModel->update($id, $payload)) {
                        $message = 'Data produk / layanan berhasil diperbarui.';
                        $message_type = 'success';
                    } else {
                        $message = 'Gagal memperbarui data.';
                        $message_type = 'error';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id_barang'];
            if ($barangModel->delete($id)) {
                $message = 'Item berhasil dihapus.';
                $message_type = 'success';
            } else {
                $message = 'Gagal menghapus item (mungkin sudah ada transaksi terkait).';
                $message_type = 'error';
            }
        }
    }
}

$tipe_filter = $_GET['tipe'] ?? null;
$searchQuery = trim((string)($_GET['q'] ?? ''));
$itemsStmt = $barangModel->readAll($tipe_filter);
$itemsRows = [];
while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
    if ($searchQuery !== '') {
        $qLow = mb_strtolower($searchQuery, 'UTF-8');
        $hay = mb_strtolower(($it['nama_barang'] ?? '') . ' ' . ($it['kode_barang'] ?? ''), 'UTF-8');
        if (mb_strpos($hay, $qLow) === false) {
            continue;
        }
    }
    $itemsRows[] = $it;
}
$categories = $kategoriModel->readAll()->fetchAll(PDO::FETCH_ASSOC);
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Produk &amp; Layanan - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
    <style>
        .barang-table th,
        .barang-table td {
            padding: 10px 8px;
            font-size: 12.5px;
        }
        .barang-table .prod-name-col {
            max-width: 210px;
            line-height: 1.3;
        }
        .barang-table .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        .prod-cell-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .prod-thumb {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            object-fit: contain;
            background: var(--background);
            border: 1px solid var(--border);
            flex-shrink: 0;
        }
        .prod-icon-thumb {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: var(--color-primary-soft);
            color: var(--color-primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .media-picker-box {
            background: var(--background);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 14px;
            margin-bottom: 14px;
        }
        .media-picker-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .media-preview-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .media-preview-stage {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: var(--card);
            border: 1px solid var(--border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: var(--color-primary-dark);
            font-size: 21px;
            flex-shrink: 0;
        }
        .media-preview-stage img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .media-mode-tabs {
            display: inline-flex;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 3px;
            gap: 3px;
        }
        .media-mode-btn {
            border: none;
            background: transparent;
            color: var(--muted-foreground);
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.14s ease, color 0.14s ease;
        }
        .media-mode-btn.active {
            background: var(--color-primary);
            color: #FFFFFF;
        }
        .icon-picker-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
        }
        .icon-choice-btn {
            background: var(--card);
            border: 1.5px solid var(--border);
            border-radius: 10px;
            padding: 8px 4px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            color: var(--muted-foreground);
            transition: border-color 0.14s ease, background-color 0.14s ease, color 0.14s ease;
        }
        .icon-choice-btn i {
            font-size: 18px;
        }
        .icon-choice-btn span {
            font-size: 10px;
            font-weight: 600;
        }
        .icon-choice-btn:hover {
            border-color: #7DD3FC;
            color: var(--foreground);
        }
        .icon-choice-btn.active {
            border-color: var(--color-primary);
            background: var(--color-primary-soft);
            color: var(--color-primary-dark);
        }
        @media (max-width: 520px) {
            .icon-picker-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; 
        ?>
        <main class="main-content">
            <?php require_once 'topbar.php'; ?>

            <div class="content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title"><i class="bi bi-tags-fill"></i> Master Produk &amp; Layanan</h1>
                        <div class="breadcrumb-nav">Kelola Katalog Ritel Karung, Pakan Repack, Jasa Grooming &amp; Kamar</div>
                    </div>
                    <div class="page-actions">
                        <?php if ($role === 'admin'): ?>
                        <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="bi bi-plus-lg"></i> Tambah Item Baru</button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div style="display: flex; justify-content: flex-start; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 18px;">
                    <a href="barang.php" class="btn btn-sm <?php echo (empty($tipe_filter) && $searchQuery === '') ? 'btn-primary' : 'btn-secondary'; ?>">Semua Tipe</a>
                    <a href="barang.php?tipe=retail" class="btn btn-sm <?php echo ($tipe_filter === 'retail') ? 'btn-primary' : 'btn-secondary'; ?>">Ritel / Karung</a>
                    <a href="barang.php?tipe=repack" class="btn btn-sm <?php echo ($tipe_filter === 'repack') ? 'btn-primary' : 'btn-secondary'; ?>">Repack Eceran</a>
                    <a href="barang.php?tipe=jasa" class="btn btn-sm <?php echo ($tipe_filter === 'jasa') ? 'btn-primary' : 'btn-secondary'; ?>"><i class="bi bi-scissors"></i> Jasa Grooming</a>
                    <a href="barang.php?tipe=kandang" class="btn btn-sm <?php echo ($tipe_filter === 'kandang') ? 'btn-primary' : 'btn-secondary'; ?>"><i class="bi bi-building"></i> Item Kamar</a>
                    <?php if ($searchQuery !== ''): ?>
                        <span class="badge badge-info" style="margin-left: auto;">Filter: <?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?> (<?php echo count($itemsRows); ?>) <a href="barang.php" style="color: inherit; margin-left: 6px; font-weight: 700;">Reset</a></span>
                    <?php endif; ?>
                </div>

                <div class="data-card">
                    <div class="data-card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="table barang-table">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Produk / Layanan</th>
                                        <th>Kategori</th>
                                        <th>Tipe</th>
                                        <th>Berat (gr)</th>
                                        <th>Stok</th>
                                        <th>Harga Beli</th>
                                        <th>Harga Jual</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($itemsRows)): ?>
                                        <tr>
                                            <td colspan="9" style="text-align: center; color: #64748b; padding: 24px;">Tidak ada produk atau layanan yang cocok.</td>
                                        </tr>
                                    <?php else: ?>
                                    <?php foreach ($itemsRows as $row):
                                        $isVetRow = stripos((string)($row['kode_barang'] ?? ''), 'VET') === 0 || stripos((string)($row['nama_kategori'] ?? ''), 'dokter') !== false || stripos((string)($row['nama_kategori'] ?? ''), 'medis') !== false;
                                        $fallbackIcon = $row['tipe_item'] === 'repack'
                                            ? 'bi-box-seam-fill'
                                            : ($row['tipe_item'] === 'jasa'
                                                ? ($isVetRow ? 'bi-heart-pulse' : 'bi-scissors')
                                                : ($row['tipe_item'] === 'kandang' ? 'bi-building' : 'bi-bag-heart-fill'));
                                        $customImg = trim((string)($row['gambar'] ?? ''));
                                        $customIcon = trim((string)($row['ikon'] ?? ''));
                                    ?>
                                    <tr>
                                        <td style="white-space: nowrap;"><code class="mono"><?php echo htmlspecialchars($row['kode_barang'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                                        <td>
                                            <div class="prod-cell-wrap">
                                                <?php if ($customImg !== ''): ?>
                                                    <img src="<?php echo htmlspecialchars($customImg, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="prod-thumb" loading="lazy">
                                                <?php else: ?>
                                                    <span class="prod-icon-thumb" aria-hidden="true">
                                                        <i class="bi <?php echo htmlspecialchars($customIcon !== '' ? $customIcon : $fallbackIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <strong class="prod-name-col"><?php echo htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['nama_kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo ($row['tipe_item'] === 'retail') ? 'primary' : 
                                                     (($row['tipe_item'] === 'repack') ? 'warning' : 
                                                     (($row['tipe_item'] === 'jasa') ? 'info' : 'secondary')); 
                                            ?>">
                                                <?php echo ucfirst($row['tipe_item']); ?>
                                            </span>
                                        </td>
                                        <td class="mono" style="white-space: nowrap;"><?php echo $row['berat_gram'] ? number_format($row['berat_gram'], 0, ',', '.') . ' g' : '-'; ?></td>
                                        <td class="mono" style="white-space: nowrap;">
                                            <?php if ($row['tipe_item'] === 'jasa' || $row['tipe_item'] === 'kandang'): ?>
                                                <span style="color: var(--subtle-foreground);">Unlimited</span>
                                            <?php else: ?>
                                                <strong style="<?php echo ($row['stok'] <= 5) ? 'color: var(--color-danger);' : ''; ?>">
                                                    <?php echo $row['stok']; ?>
                                                </strong>
                                            <?php endif; ?>
                                        </td>
                                        <td class="mono" style="white-space: nowrap;"><?php echo formatCurrency($row['harga_beli']); ?></td>
                                        <td class="mono" style="white-space: nowrap;"><strong><?php echo formatCurrency($row['harga_jual']); ?></strong></td>
                                        <td style="white-space: nowrap;">
                                            <?php if ($role === 'admin'): ?>
                                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                <button type="button" class="btn btn-sm btn-secondary" onclick='openEditModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8"); ?>)'>Edit</button>
                                                <form method="POST" style="margin: 0;" onsubmit="return confirm('Hapus item ini?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id_barang" value="<?php echo (int)$row['id_barang']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                                </form>
                                            </div>
                                            <?php else: ?>
                                                <span style="color: var(--subtle-foreground);">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Form Tambah / Edit Produk -->
    <div id="itemModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 600px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 id="modalTitle" style="margin: 0; font-family: var(--font-display); font-size: 19px;">Tambah Produk / Layanan Baru</h3>
                <button type="button" onclick="closeModal()" aria-label="Tutup" style="background: none; border: none; font-size: 22px; color: var(--muted-foreground); cursor: pointer;">&times;</button>
            </div>
            <form method="POST" id="itemForm" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_barang" id="id_barang" value="">
                <input type="hidden" name="media_mode" id="media_mode" value="auto">
                <input type="hidden" name="ikon" id="selected_ikon" value="">
                <input type="hidden" name="existing_gambar" id="existing_gambar" value="">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label for="kode_barang">Kode / Barcode</label>
                        <input type="text" id="kode_barang" name="kode_barang" required class="form-control" placeholder="Contoh: RC-BABY-10KG">
                    </div>
                    <div class="form-group">
                        <label for="tipe_item">Tipe Item</label>
                        <select id="tipe_item" name="tipe_item" class="form-control">
                            <option value="retail">Ritel (Kemasan Pabrik / Karung)</option>
                            <option value="repack">Repack (Hasil Pecahan Eceran Toko)</option>
                            <option value="jasa">Jasa Grooming (Layanan Salon)</option>
                            <option value="kandang">Fasilitas Hotel (Kandang)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="nama_barang">Nama Produk / Layanan</label>
                    <input type="text" id="nama_barang" name="nama_barang" required class="form-control" placeholder="Contoh: Royal Canin Mother &amp; Babycat 10kg">
                </div>

                <!-- Pilihan Visual Produk: Otomatis / Pilih Ikon / Upload atau URL Gambar -->
                <div class="media-picker-box">
                    <div class="media-picker-head">
                        <div class="media-preview-row">
                            <div class="media-preview-stage" id="mediaPreviewStage" aria-hidden="true">
                                <i class="bi bi-bag-heart-fill"></i>
                            </div>
                            <div>
                                <div style="font-weight: 600; font-size: 13px; color: var(--foreground);">Visual Produk di Kasir</div>
                                <div id="mediaPreviewHint" style="font-size: 11.5px; color: var(--muted-foreground);">Otomatis sesuai kategori</div>
                            </div>
                        </div>

                        <div class="media-mode-tabs" role="tablist" aria-label="Pilih tipe visual produk">
                            <button type="button" class="media-mode-btn active" data-mode="auto" onclick="setMediaMode('auto')">Otomatis</button>
                            <button type="button" class="media-mode-btn" data-mode="icon" onclick="setMediaMode('icon')">Ikon</button>
                            <button type="button" class="media-mode-btn" data-mode="image" onclick="setMediaMode('image')">Gambar</button>
                        </div>
                    </div>

                    <div id="panelMediaIcon" hidden>
                        <div class="icon-picker-grid">
                            <?php foreach ($iconChoices as $ic): ?>
                                <button
                                    type="button"
                                    class="icon-choice-btn"
                                    data-icon="<?php echo $ic['cls']; ?>"
                                    onclick="pickProductIcon('<?php echo $ic['cls']; ?>')"
                                >
                                    <i class="bi <?php echo $ic['cls']; ?>"></i>
                                    <span><?php echo $ic['label']; ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div id="panelMediaImage" hidden>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="gambar_file">Upload Foto (JPG/PNG/WEBP)</label>
                                <input type="file" id="gambar_file" name="gambar_file" accept="image/jpeg,image/png,image/webp" class="form-control" onchange="previewUploadedImage(this)">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="gambar_url">Atau Tempel URL Gambar</label>
                                <input type="text" id="gambar_url" name="gambar_url" class="form-control" placeholder="https://..." oninput="previewUrlImage(this.value)">
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label for="id_kategori">Kategori</label>
                        <select id="id_kategori" name="id_kategori" required class="form-control">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['id_kategori']; ?>">
                                    <?php echo htmlspecialchars($cat['nama_kategori'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="berat_gram">Berat Bersih (gram)</label>
                        <input type="number" id="berat_gram" name="berat_gram" class="form-control" placeholder="10000" min="0">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="stok">Stok Awal</label>
                        <input type="number" id="stok" name="stok" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="harga_beli">Harga Beli (Rp)</label>
                        <input type="number" id="harga_beli" name="harga_beli" class="form-control" value="0" min="0" step="500">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="harga_jual">Harga Jual (Rp)</label>
                        <input type="number" id="harga_jual" name="harga_jual" required class="form-control" placeholder="0" min="0" step="500">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Item</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateMediaPreview(mode, iconCls, imgSrc) {
            const stage = document.getElementById('mediaPreviewStage');
            const hint = document.getElementById('mediaPreviewHint');
            if (!stage || !hint) return;

            if (mode === 'image' && imgSrc) {
                stage.innerHTML = '';
                const img = document.createElement('img');
                img.src = imgSrc;
                img.alt = 'Preview produk';
                img.onerror = () => { stage.innerHTML = '<i class="bi bi-image"></i>'; };
                stage.appendChild(img);
                hint.textContent = 'Menampilkan foto produk khusus';
            } else if (mode === 'icon' && iconCls) {
                stage.innerHTML = '<i class="bi ' + iconCls + '"></i>';
                hint.textContent = 'Menggunakan ikon terpilih';
            } else {
                stage.innerHTML = '<i class="bi bi-bag-heart-fill"></i>';
                hint.textContent = 'Otomatis sesuai kategori';
            }
        }

        function setMediaMode(mode) {
            document.getElementById('media_mode').value = mode;
            document.querySelectorAll('.media-mode-btn').forEach((btn) => {
                btn.classList.toggle('active', btn.dataset.mode === mode);
            });
            document.getElementById('panelMediaIcon').hidden = mode !== 'icon';
            document.getElementById('panelMediaImage').hidden = mode !== 'image';

            if (mode === 'icon') {
                const cur = document.getElementById('selected_ikon').value || 'bi-bag-heart-fill';
                pickProductIcon(cur);
            } else if (mode === 'image') {
                const urlVal = document.getElementById('gambar_url').value.trim();
                const existVal = document.getElementById('existing_gambar').value.trim();
                updateMediaPreview('image', '', urlVal || existVal);
            } else {
                updateMediaPreview('auto', '', '');
            }
        }

        function pickProductIcon(iconCls) {
            document.getElementById('selected_ikon').value = iconCls;
            document.querySelectorAll('.icon-choice-btn').forEach((btn) => {
                btn.classList.toggle('active', btn.dataset.icon === iconCls);
            });
            updateMediaPreview('icon', iconCls, '');
        }

        function previewUrlImage(val) {
            updateMediaPreview('image', '', val.trim());
        }

        function previewUploadedImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => updateMediaPreview('image', '', e.target.result);
                reader.readAsDataURL(input.files[0]);
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').innerText = 'Tambah Produk / Layanan Baru';
            document.getElementById('formAction').value = 'create';
            document.getElementById('id_barang').value = '';
            document.getElementById('kode_barang').value = '';
            document.getElementById('nama_barang').value = '';
            document.getElementById('tipe_item').value = 'retail';
            document.getElementById('berat_gram').value = '0';
            document.getElementById('stok').value = '0';
            document.getElementById('harga_beli').value = '0';
            document.getElementById('harga_jual').value = '';
            document.getElementById('selected_ikon').value = '';
            document.getElementById('existing_gambar').value = '';
            document.getElementById('gambar_url').value = '';
            document.getElementById('gambar_file').value = '';
            setMediaMode('auto');
            document.getElementById('itemModal').style.display = 'flex';
        }

        function openEditModal(item) {
            document.getElementById('modalTitle').innerText = 'Edit Data Produk / Layanan';
            document.getElementById('formAction').value = 'update';
            document.getElementById('id_barang').value = item.id_barang;
            document.getElementById('kode_barang').value = item.kode_barang;
            document.getElementById('nama_barang').value = item.nama_barang;
            document.getElementById('id_kategori').value = item.id_kategori;
            document.getElementById('tipe_item').value = item.tipe_item;
            document.getElementById('berat_gram').value = item.berat_gram || 0;
            document.getElementById('stok').value = item.stok || 0;
            document.getElementById('harga_beli').value = item.harga_beli || 0;
            document.getElementById('harga_jual').value = item.harga_jual || 0;
            document.getElementById('gambar_file').value = '';

            const imgVal = (item.gambar || '').trim();
            const iconVal = (item.ikon || '').trim();
            document.getElementById('existing_gambar').value = imgVal;
            document.getElementById('gambar_url').value = imgVal;
            document.getElementById('selected_ikon').value = iconVal;

            if (imgVal !== '') {
                setMediaMode('image');
            } else if (iconVal !== '') {
                setMediaMode('icon');
            } else {
                setMediaMode('auto');
            }

            document.getElementById('itemModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('itemModal').style.display = 'none';
        }
    </script>
    <script src="assets/js/adminator.js"></script>
</body>
</html>
