<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Customer.php';
require_once 'models/Hewan.php';

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);

$message = '';
$message_type = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        $message_type = 'error';
    } else {
        $action = $_POST['action'] ?? '';
        $allowedSpecies = ['Kucing', 'Anjing', 'Kelinci', 'Lainnya'];

        if ($action === 'create_customer') {
            $id = $customerModel->create($_POST);
            if ($id) {
                if (!empty($_POST['nama_hewan'])) {
                    $sp = in_array($_POST['spesies'] ?? '', $allowedSpecies, true) ? $_POST['spesies'] : 'Kucing';
                    $hewanModel->create([
                        'id_customer' => $id,
                        'nama_hewan' => trim($_POST['nama_hewan']),
                        'spesies' => $sp,
                        'ras' => trim($_POST['ras'] ?? ''),
                        'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                        'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                        'catatan_alergi' => trim($_POST['catatan_alergi'] ?? ''),
                        'catatan_kebiasaan' => trim($_POST['catatan_kebiasaan'] ?? '')
                    ]);
                }
                $message = 'Data pelanggan berhasil didaftarkan.';
                $message_type = 'success';
            } else {
                $message = 'Gagal mendaftarkan pelanggan.';
                $message_type = 'error';
            }
        } elseif ($action === 'add_pet') {
            $sp = in_array($_POST['spesies'] ?? '', $allowedSpecies, true) ? $_POST['spesies'] : 'Kucing';
            $petData = [
                'id_customer' => (int)($_POST['id_customer'] ?? 0),
                'nama_hewan' => trim($_POST['nama_hewan'] ?? ''),
                'spesies' => $sp,
                'ras' => trim($_POST['ras'] ?? ''),
                'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                'catatan_alergi' => trim($_POST['catatan_alergi'] ?? ''),
                'catatan_kebiasaan' => trim($_POST['catatan_kebiasaan'] ?? ''),
            ];
            if ($petData['nama_hewan'] !== '' && $hewanModel->create($petData)) {
                $message = 'Anabul hewan peliharaan berhasil ditambahkan.';
                $message_type = 'success';
            } else {
                $message = 'Gagal menambahkan profil hewan.';
                $message_type = 'error';
            }
        } elseif ($action === 'update_pet') {
            $id_hewan = (int)($_POST['id_hewan'] ?? 0);
            $sp = in_array($_POST['spesies'] ?? '', $allowedSpecies, true) ? $_POST['spesies'] : 'Kucing';
            $petData = [
                'nama_hewan' => trim($_POST['nama_hewan'] ?? ''),
                'spesies' => $sp,
                'ras' => trim($_POST['ras'] ?? ''),
                'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                'catatan_alergi' => trim($_POST['catatan_alergi'] ?? ''),
                'catatan_kebiasaan' => trim($_POST['catatan_kebiasaan'] ?? ''),
            ];
            if ($id_hewan > 0 && $petData['nama_hewan'] !== '' && $hewanModel->update($id_hewan, $petData)) {
                $message = 'Data anabul berhasil diperbarui.';
                $message_type = 'success';
            } else {
                $message = 'Gagal memperbarui profil hewan.';
                $message_type = 'error';
            }
        } elseif ($action === 'delete_customer') {
            $id = (int)$_POST['id_customer'];
            if ($customerModel->delete($id)) {
                $message = 'Data pelanggan berhasil dihapus.';
                $message_type = 'success';
            }
        } elseif ($action === 'delete_pet') {
            $id = (int)$_POST['id_hewan'];
            if ($hewanModel->delete($id)) {
                $message = 'Profil hewan berhasil dihapus.';
                $message_type = 'success';
            }
        }
    }
}

$searchQuery = trim((string)($_GET['q'] ?? ''));
$customersList = $customerModel->readAll();
$customerRows = [];
while ($rowC = $customersList->fetch(PDO::FETCH_ASSOC)) {
    $rowPets = $customerModel->getPets($rowC['id_customer']);
    if ($searchQuery !== '') {
        $qLow = mb_strtolower($searchQuery, 'UTF-8');
        $matched = mb_strpos(mb_strtolower($rowC['nama_customer'] . ' ' . $rowC['telepon'] . ' ' . ($rowC['alamat'] ?? ''), 'UTF-8'), $qLow) !== false;
        if (!$matched) {
            foreach ($rowPets as $rp) {
                $petText = mb_strtolower(($rp['nama_hewan'] ?? '') . ' ' . ($rp['spesies'] ?? '') . ' ' . ($rp['ras'] ?? ''), 'UTF-8');
                if (mb_strpos($petText, $qLow) !== false) {
                    $matched = true;
                    break;
                }
            }
        }
        if (!$matched) {
            continue;
        }
    }
    $rowC['_pets'] = $rowPets;
    $customerRows[] = $rowC;
}
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Pelanggan & Hewan - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
    <style>
        .customer-card {
            background: var(--card);
            border-radius: var(--radius-lg);
            padding: 18px 20px;
            margin-bottom: 14px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-card);
        }
        .customer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-light);
            padding-bottom: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .pet-badge-list {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        .pet-chip {
            background: var(--background);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 12px 16px;
            font-size: 13px;
            width: 360px;
            min-height: 184px;
            flex: 0 0 360px;
            max-width: 100%;
            display: flex;
            flex-direction: column;
        }
        .pet-chip-notes {
            flex: 1;
            margin-top: 8px;
        }
        .pet-chip-top {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .pet-chip-avatar {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            object-fit: cover;
            flex-shrink: 0;
            background: #E0F2FE;
        }
        .pet-chip-info {
            flex: 1;
            min-width: 0;
        }
        .pet-chip-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed var(--border);
        }
        .pet-modal-preview {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--color-primary-softer);
            border: 1px solid #BAE6FD;
            border-radius: var(--radius-md);
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .pet-modal-preview img {
            width: 54px;
            height: 54px;
            border-radius: 12px;
            object-fit: cover;
            background: #E0F2FE;
            flex-shrink: 0;
        }
        .allergy-alert {
            background: var(--color-danger-soft);
            color: var(--color-danger-dark);
            border: 1px solid var(--color-danger-border);
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            margin-top: 6px;
            font-weight: 600;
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
                        <h1 class="page-title"><i class="bi bi-people-fill"></i> Master Pelanggan & Anabul</h1>
                        <div class="breadcrumb-nav">Data Kontak Pemilik, Riwayat Vaksin & Catatan Khusus Alergi Hewan</div>
                    </div>
                    <div class="page-actions">
                        <button class="btn btn-primary" onclick="openAddCustomerModal()"><i class="bi bi-person-plus-fill"></i> Registrasi Pelanggan & Anabul</button>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Pencarian Pelanggan & Anabul -->
                <div class="data-card" style="margin-bottom: 18px;">
                    <div class="data-card-body" style="padding: 14px 18px;">
                        <form method="GET" action="customer.php" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div style="position: relative; flex: 1; min-width: 240px;">
                                <i class="bi bi-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #64748b; pointer-events: none;"></i>
                                <input
                                    type="search"
                                    name="q"
                                    value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Cari nama pelanggan, nomor telepon, atau nama anabul..."
                                    aria-label="Cari pelanggan atau anabul"
                                    class="form-control"
                                    style="padding-left: 36px;"
                                >
                            </div>
                            <button type="submit" class="btn btn-primary">Cari</button>
                            <?php if ($searchQuery !== ''): ?>
                                <a href="customer.php" class="btn btn-secondary">Reset</a>
                            <?php endif; ?>
                            <span style="font-size: 0.85rem; color: #64748b; margin-left: auto;">
                                <?php echo count($customerRows); ?> pelanggan
                            </span>
                        </form>
                    </div>
                </div>

                <!-- Daftar Pelanggan dan Hewan -->
                <div class="customer-list">
                    <?php if (empty($customerRows)): ?>
                        <div class="customer-card" style="text-align: center; color: #64748b;">
                            Tidak ada data pelanggan atau anabul yang cocok.
                        </div>
                    <?php else: ?>
                    <?php 
                    foreach ($customerRows as $c): 
                        $pets = $c['_pets'];
                    ?>
                    <div class="customer-card" id="cust-<?php echo (int)$c['id_customer']; ?>">
                        <div class="customer-header">
                            <div>
                                <h3 style="margin: 0; font-size: 1.15rem; color: #0f172a; display: inline-flex; align-items: center; gap: 6px;">
                                    <?php echo petcareSvgIcon('user', 17); ?> <?php echo htmlspecialchars($c['nama_customer']); ?>
                                </h3>
                                <div style="font-size: 0.85rem; color: #64748b; margin-top: 4px; display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                    <span style="display: inline-flex; align-items: center; gap: 4px;"><?php echo petcareSvgIcon('phone', 14); ?> <?php echo htmlspecialchars($c['telepon']); ?></span>
                                    <?php $alamatClean = trim((string)($c['alamat'] ?? '')); ?>
                                    <?php if ($alamatClean !== ''): ?>
                                    <span>&bull;</span>
                                    <span style="display: inline-flex; align-items: center; gap: 4px;"><?php echo petcareSvgIcon('home', 14); ?> <?php echo htmlspecialchars($alamatClean); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn btn-sm btn-info" onclick="openAddPetModal(<?php echo $c['id_customer']; ?>, '<?php echo htmlspecialchars(addslashes($c['nama_customer'])); ?>')">
                                    + Tambah Anabul
                                </button>
                                <?php if ($role === 'admin'): ?>
                                <form method="POST" style="margin: 0;" onsubmit="return confirm('Hapus pelanggan beserta profil hewan miliknya?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="delete_customer">
                                    <input type="hidden" name="id_customer" value="<?php echo $c['id_customer']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Anabul List -->
                        <div>
                            <div style="font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">
                                Anabul Peliharaan (<?php echo count($pets); ?> ekor):
                            </div>
                            <?php if (count($pets) > 0): ?>
                                <div class="pet-badge-list">
                                    <?php foreach ($pets as $p):
                                        $petImg = resolvePetAvatar($p['spesies'] ?? '', $p['ras'] ?? '');
                                    ?>
                                    <div class="pet-chip">
                                        <div class="pet-chip-top">
                                            <img
                                                src="<?php echo htmlspecialchars($petImg, ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="<?php echo htmlspecialchars($p['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                                                class="pet-chip-avatar"
                                                loading="lazy"
                                            >
                                            <div class="pet-chip-info">
                                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                                    <strong style="font-size: 1rem; color: #0f172a;">
                                                        <?php echo htmlspecialchars($p['nama_hewan']); ?>
                                                    </strong>
                                                    <span class="badge badge-info" style="font-size: 0.75rem;">
                                                        <?php echo htmlspecialchars($p['spesies']); ?>
                                                    </span>
                                                </div>
                                                <div style="font-size: 0.85rem; color: #64748b; margin-top: 3px;">
                                                    Ras: <?php echo htmlspecialchars($p['ras'] ?? '-'); ?> &bull; Berat: <?php echo $p['berat_badan'] ? $p['berat_badan'].' kg' : '-'; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="pet-chip-notes">
                                            <?php if (petcareHasRealAllergy($p['catatan_alergi'] ?? '')): ?>
                                            <div class="allergy-alert" style="margin-top: 0; display: flex; align-items: flex-start; gap: 6px;">
                                                <span style="margin-top: 2px;"><?php echo petcareSvgIcon('alert', 14); ?></span>
                                                <span>Alergi: <?php echo htmlspecialchars($p['catatan_alergi']); ?></span>
                                            </div>
                                            <?php endif; ?>

                                            <?php if (!empty($p['catatan_kebiasaan'])): ?>
                                            <div style="font-size: 0.8rem; color: #475569; margin-top: 6px;">
                                                Catatan: <?php echo htmlspecialchars($p['catatan_kebiasaan']); ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="pet-chip-actions">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-secondary js-edit-pet-btn"
                                                data-owner="<?php echo htmlspecialchars($c['nama_customer'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-pet="<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <?php if ($role === 'admin'): ?>
                                            <form method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Hapus profil hewan ini?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                                <input type="hidden" name="action" value="delete_pet">
                                                <input type="hidden" name="id_hewan" value="<?php echo (int)$p['id_hewan']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" aria-label="Hapus <?php echo htmlspecialchars($p['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span style="font-size: 0.85rem; color: #94a3b8;">Belum ada hewan terdaftar.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Registrasi Pelanggan & Hewan -->
    <div id="addCustomerModal" class="modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="modal-content" style="background: white; border-radius: 12px; width: 100%; max-width: 550px; padding: 25px; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0;">Registrasi Pelanggan Baru</h3>
                <button type="button" onclick="closeCustomerModal()" style="background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="create_customer">

                <h4 style="margin: 0 0 10px 0; color: #0284c7; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px;">Data Pemilik</h4>
                <div class="form-group" style="margin-bottom: 10px;">
                    <label>Nama Lengkap Pelanggan</label>
                    <input type="text" name="nama_customer" required class="form-control" placeholder="Nama pemilik">
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <label>Nomor Telepon / WhatsApp (Juga login portal)</label>
                    <input type="text" name="telepon" required class="form-control" placeholder="08xxxxxxxxxx">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Alamat Tinggal</label>
                    <textarea name="alamat" rows="2" class="form-control" placeholder="Alamat pelanggan..."></textarea>
                </div>

                <h4 style="margin: 15px 0 10px 0; color: #0284c7; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px;">Data Anabul Pertama (Opsional)</h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                    <div class="form-group">
                        <label>Nama Hewan</label>
                        <input type="text" name="nama_hewan" class="form-control" placeholder="Nama anabul">
                    </div>
                    <div class="form-group">
                        <label>Spesies</label>
                        <select name="spesies" class="form-control">
                            <option value="Kucing">Kucing</option>
                            <option value="Anjing">Anjing</option>
                            <option value="Kelinci">Kelinci</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                    <div class="form-group">
                        <label>Ras Hewan</label>
                        <input type="text" name="ras" class="form-control" placeholder="Contoh: Persia, Pomeranian">
                    </div>
                    <div class="form-group">
                        <label>Berat Badan (kg)</label>
                        <input type="number" step="0.1" name="berat_badan" class="form-control" placeholder="4.5">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <label style="color: #b91c1c;">Catatan Alergi / Sensitivitas</label>
                    <input type="text" name="catatan_alergi" class="form-control" placeholder="Alergi ayam, seafood, shampo tertentu...">
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Catatan Kebiasaan / Karakter</label>
                    <input type="text" name="catatan_kebiasaan" class="form-control" placeholder="Ramah, penakut bunyi keras...">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeCustomerModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Registrasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah / Edit Pet -->
    <div id="addPetModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 520px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 id="petModalHeading" style="margin: 0; font-family: var(--font-display); font-size: 18px;">Tambah Anabul: <span id="petOwnerName"></span></h3>
                <button type="button" onclick="closePetModal()" aria-label="Tutup" style="background: none; border: none; font-size: 22px; color: var(--muted-foreground); cursor: pointer;">&times;</button>
            </div>
            <form method="POST" id="petForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" id="pet_form_action" value="add_pet">
                <input type="hidden" name="id_customer" id="pet_id_customer" value="">
                <input type="hidden" name="id_hewan" id="pet_id_hewan" value="">

                <div class="pet-modal-preview">
                    <img src="assets/images/pets/cat_domestic.jpg" alt="Karakter anabul" id="petModalPreviewImg">
                    <div>
                        <div id="petModalPreviewName" style="font-weight: 700; font-size: 14px; color: var(--foreground);">Anabul Baru</div>
                        <div id="petModalPreviewMeta" style="font-size: 12px; color: var(--muted-foreground); margin-top: 2px;">Kucing &bull; Domestik / Kampung</div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label for="pet_nama_hewan">Nama Hewan</label>
                        <input type="text" id="pet_nama_hewan" name="nama_hewan" required class="form-control" placeholder="Nama anabul">
                    </div>
                    <div class="form-group">
                        <label for="pet_spesies">Spesies</label>
                        <select id="pet_spesies" name="spesies" class="form-control">
                            <option value="Kucing">Kucing</option>
                            <option value="Anjing">Anjing</option>
                            <option value="Kelinci">Kelinci</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label for="pet_ras">Ras</label>
                        <select id="pet_ras" name="ras" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label for="pet_berat_badan">Berat (kg)</label>
                        <input type="number" step="0.1" min="0" id="pet_berat_badan" name="berat_badan" class="form-control" placeholder="4.2">
                    </div>
                </div>
                <div class="form-group">
                    <label for="pet_tanggal_lahir">Tanggal Lahir / Perkiraan</label>
                    <input type="date" id="pet_tanggal_lahir" name="tanggal_lahir" class="form-control">
                </div>
                <div class="form-group">
                    <label for="pet_catatan_alergi" style="color: var(--color-danger-dark);">Catatan Alergi</label>
                    <input type="text" id="pet_catatan_alergi" name="catatan_alergi" class="form-control" placeholder="Alergi khusus...">
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label for="pet_catatan_kebiasaan">Catatan Karakter</label>
                    <input type="text" id="pet_catatan_kebiasaan" name="catatan_kebiasaan" class="form-control" placeholder="Karakter...">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-secondary" onclick="closePetModal()">Batal</button>
                    <button type="submit" id="petSubmitBtn" class="btn btn-primary">Tambahkan Anabul</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const PET_BREEDS = {
            Kucing: [
                'Domestik / Kampung', 'Persia', 'Anggora', 'British Shorthair',
                'Scottish Fold', 'Himalaya', 'Maine Coon', 'Ragdoll',
                'Bengal', 'Siam', 'Sphynx', 'Munchkin', 'Mix / Campuran'
            ],
            Anjing: [
                'Poodle', 'Pomeranian', 'Shih Tzu', 'Golden Retriever',
                'Siberian Husky', 'Chihuahua', 'Beagle', 'Corgi',
                'French Bulldog', 'Pug', 'Maltese', 'Bichon Frise',
                'Labrador Retriever', 'Mix / Campuran'
            ],
            Kelinci: [
                'Holland Lop', 'Netherland Dwarf', 'Anggora', 'Rex',
                'Fuzzy Lop', 'Flemish Giant', 'Lokal / Campuran'
            ],
            Lainnya: ['Domestik / Umum', 'Mix / Campuran', 'Lainnya']
        };

        function resolveModalPetAvatar(species, breed) {
            const sp = (species || '').toLowerCase();
            const br = (breed || '').toLowerCase();
            if (sp === 'anjing') {
                const dogMap = [
                    ['poodle', 'dog_poodle.jpg'], ['pomeranian', 'dog_pomeranian.jpg'],
                    ['shih', 'dog_shih_tzu.jpg'], ['golden', 'dog_golden.jpg'],
                    ['husky', 'dog_husky.jpg'], ['chihuahua', 'dog_chihuahua.jpg'],
                    ['beagle', 'dog_beagle.jpg'], ['corgi', 'dog_corgi.jpg'],
                    ['french', 'dog_french_bulldog.jpg'], ['bulldog', 'dog_french_bulldog.jpg'],
                    ['pug', 'dog_pug.jpg'], ['maltese', 'dog_maltese.jpg'],
                    ['bichon', 'dog_bichon_frise.jpg'], ['labrador', 'dog_labrador.jpg'],
                    ['mix', 'dog_mix.jpg'], ['campuran', 'dog_mix.jpg']
                ];
                for (const [kw, file] of dogMap) if (br.includes(kw)) return 'assets/images/pets/' + file;
                return 'assets/images/pets/dog_golden.jpg';
            }
            if (sp === 'kelinci') {
                const rabbitMap = [
                    ['holland', 'rabbit_holland_lop.jpg'], ['netherland', 'rabbit_netherland_dwarf.jpg'],
                    ['dwarf', 'rabbit_netherland_dwarf.jpg'], ['anggora', 'rabbit_anggora.jpg'],
                    ['rex', 'rabbit_rex.jpg'], ['fuzzy', 'rabbit_fuzzy_lop.jpg'],
                    ['flemish', 'rabbit_flemish_giant.jpg'], ['giant', 'rabbit_flemish_giant.jpg'],
                    ['lokal', 'rabbit_lokal.jpg'], ['campuran', 'rabbit_lokal.jpg']
                ];
                for (const [kw, file] of rabbitMap) if (br.includes(kw)) return 'assets/images/pets/' + file;
                return 'assets/images/pets/rabbit_holland_lop.jpg';
            }
            const catMap = [
                ['persia', 'cat_persia.jpg'], ['anggora', 'cat_anggora.jpg'],
                ['british', 'cat_british_shorthair.jpg'], ['scottish', 'cat_scottish_fold.jpg'],
                ['himalaya', 'cat_himalaya.jpg'], ['maine', 'cat_maine_coon.jpg'],
                ['ragdoll', 'cat_ragdoll.jpg'], ['bengal', 'cat_bengal.jpg'],
                ['siam', 'cat_siam.jpg'], ['sphynx', 'cat_sphynx.jpg'],
                ['munchkin', 'cat_munchkin.jpg'], ['mix', 'cat_mix.jpg'], ['campuran', 'cat_mix.jpg']
            ];
            for (const [kw, file] of catMap) if (br.includes(kw)) return 'assets/images/pets/' + file;
            return 'assets/images/pets/cat_domestic.jpg';
        }

        function updatePetModalPreview() {
            const sp = document.getElementById('pet_spesies').value;
            const br = document.getElementById('pet_ras').value;
            const nm = document.getElementById('pet_nama_hewan').value.trim();
            document.getElementById('petModalPreviewImg').src = resolveModalPetAvatar(sp, br);
            document.getElementById('petModalPreviewName').textContent = nm || 'Anabul Baru';
            document.getElementById('petModalPreviewMeta').textContent = sp + (br ? ' • ' + br : '');
        }

        function populatePetModalBreeds(species, selectedBreed) {
            const rasEl = document.getElementById('pet_ras');
            const list = PET_BREEDS[species] || PET_BREEDS.Lainnya;
            rasEl.innerHTML = '';
            list.forEach((b) => {
                const opt = document.createElement('option');
                opt.value = b;
                opt.textContent = b;
                rasEl.appendChild(opt);
            });
            const trimmed = (selectedBreed || '').trim();
            if (trimmed && !list.includes(trimmed)) {
                const extra = document.createElement('option');
                extra.value = trimmed;
                extra.textContent = trimmed;
                rasEl.appendChild(extra);
            }
            rasEl.value = trimmed || list[0];
            updatePetModalPreview();
        }

        document.getElementById('pet_spesies').addEventListener('change', (e) => populatePetModalBreeds(e.target.value, ''));
        document.getElementById('pet_ras').addEventListener('change', updatePetModalPreview);
        document.getElementById('pet_nama_hewan').addEventListener('input', updatePetModalPreview);

        function openAddCustomerModal() {
            document.getElementById('addCustomerModal').style.display = 'flex';
        }
        function closeCustomerModal() {
            document.getElementById('addCustomerModal').style.display = 'none';
        }
        function openAddPetModal(custId, ownerName) {
            document.getElementById('petModalHeading').innerHTML = 'Tambah Anabul: <span id="petOwnerName"></span>';
            document.getElementById('petOwnerName').textContent = ownerName;
            document.getElementById('pet_form_action').value = 'add_pet';
            document.getElementById('pet_id_customer').value = custId;
            document.getElementById('pet_id_hewan').value = '';
            document.getElementById('pet_nama_hewan').value = '';
            document.getElementById('pet_spesies').value = 'Kucing';
            populatePetModalBreeds('Kucing', '');
            document.getElementById('pet_berat_badan').value = '';
            document.getElementById('pet_tanggal_lahir').value = '';
            document.getElementById('pet_catatan_alergi').value = '';
            document.getElementById('pet_catatan_kebiasaan').value = '';
            document.getElementById('petSubmitBtn').textContent = 'Tambahkan Anabul';
            document.getElementById('addPetModal').style.display = 'flex';
        }
        function openEditPetModal(pet, ownerName) {
            document.getElementById('petModalHeading').textContent = 'Edit Anabul: ' + (pet.nama_hewan || '') + (ownerName ? ' (' + ownerName + ')' : '');
            document.getElementById('pet_form_action').value = 'update_pet';
            document.getElementById('pet_id_customer').value = pet.id_customer || '';
            document.getElementById('pet_id_hewan').value = pet.id_hewan || '';
            document.getElementById('pet_nama_hewan').value = pet.nama_hewan || '';
            const sp = pet.spesies || 'Kucing';
            document.getElementById('pet_spesies').value = sp;
            populatePetModalBreeds(sp, pet.ras || '');
            document.getElementById('pet_berat_badan').value = pet.berat_badan || '';
            document.getElementById('pet_tanggal_lahir').value = pet.tanggal_lahir || '';
            document.getElementById('pet_catatan_alergi').value = pet.catatan_alergi || '';
            document.getElementById('pet_catatan_kebiasaan').value = pet.catatan_kebiasaan || '';
            document.getElementById('petSubmitBtn').textContent = 'Simpan Perubahan';
            document.getElementById('addPetModal').style.display = 'flex';
        }
        function closePetModal() {
            document.getElementById('addPetModal').style.display = 'none';
        }

        document.querySelectorAll('.js-edit-pet-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                try {
                    openEditPetModal(JSON.parse(btn.dataset.pet), btn.dataset.owner || '');
                } catch (e) {}
            });
        });
    </script>
    <script src="assets/js/adminator.js"></script>
</body>
</html>
