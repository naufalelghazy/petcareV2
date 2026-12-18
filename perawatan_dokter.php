<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/PemeriksaanDokter.php';
require_once 'models/Hewan.php';
require_once 'models/Customer.php';
require_once 'models/User.php';
require_once 'models/Barang.php';

$database = new Database();
$db = $database->getConnection();
$dokterModel = new PemeriksaanDokter($db);
$hewanModel = new Hewan($db);
$customerModel = new Customer($db);
$userModel = new User($db);
$barangModel = new Barang($db);

$message = '';
$message_type = '';

$current_role = $_SESSION['user_role'];
$current_user_id = $_SESSION['user_id'];

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_queue') {
        $id_hewan = (int)$_POST['id_hewan'];
        $keluhan = sanitizeInput($_POST['keluhan'] ?? '');
        $suhu = !empty($_POST['suhu_tubuh']) ? (float)$_POST['suhu_tubuh'] : null;
        $berat = !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null;
        $biaya = !empty($_POST['biaya_pemeriksaan']) ? (float)$_POST['biaya_pemeriksaan'] : 50000.00;

        $id = $dokterModel->create([
            'id_hewan' => $id_hewan,
            'id_user_dokter' => $current_user_id,
            'keluhan' => $keluhan,
            'suhu_tubuh' => $suhu,
            'berat_badan_terkini' => $berat,
            'biaya_pemeriksaan' => $biaya,
            'status_pemeriksaan' => 'Menunggu'
        ]);

        if ($id) {
            $message = 'Pasien anabul berhasil didaftarkan ke antrean perawatan dokter!';
            $message_type = 'success';
        } else {
            $message = 'Gagal mendaftarkan antrean dokter.';
            $message_type = 'error';
        }
    } elseif ($action === 'update_diagnosa') {
        $id = (int)$_POST['id_pemeriksaan'];
        $diagnosa = sanitizeInput($_POST['diagnosa'] ?? '');
        $tindakan = sanitizeInput($_POST['tindakan_terapi'] ?? '');
        $resep = sanitizeInput($_POST['resep_obat'] ?? '');
        $suhu = !empty($_POST['suhu_tubuh']) ? (float)$_POST['suhu_tubuh'] : null;
        $berat = !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null;
        $biaya = !empty($_POST['biaya_pemeriksaan']) ? (float)$_POST['biaya_pemeriksaan'] : 0.00;
        $status = $_POST['status_pemeriksaan'] ?? 'Selesai';

        if ($dokterModel->update($id, [
            'id_user_dokter' => $current_user_id,
            'diagnosa' => $diagnosa,
            'tindakan_terapi' => $tindakan,
            'resep_obat' => $resep,
            'suhu_tubuh' => $suhu,
            'berat_badan_terkini' => $berat,
            'biaya_pemeriksaan' => $biaya,
            'status_pemeriksaan' => $status
        ])) {
            $message = 'Hasil pemeriksaan dokter & resep medis berhasil disimpan!';
            $message_type = 'success';
        } else {
            $message = 'Gagal menyimpan rekam medis dokter.';
            $message_type = 'error';
        }
    } elseif ($action === 'update_status') {
        $id = (int)$_POST['id_pemeriksaan'];
        $status = $_POST['status'];
        if ($dokterModel->updateStatus($id, $status)) {
            $message = "Status pemeriksaan diperbarui ke: $status";
            $message_type = 'success';
        }
    }
}

$filter_status = $_GET['status'] ?? '';
$examinations = $dokterModel->readAll($filter_status ? $filter_status : null)->fetchAll(PDO::FETCH_ASSOC);
$allPets = $hewanModel->readAll()->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinik & Perawatan Dokter - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
    <style>
        .vet-badge-menunggu { background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }
        .vet-badge-pemeriksaan { background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; }
        .vet-badge-selesai { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }

        .btn-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-outline-primary {
            background: var(--card);
            color: var(--color-primary-dark) !important;
            border-color: #BAE6FD;
        }
        .btn-outline-primary:hover {
            background: var(--color-primary-soft);
            border-color: var(--color-primary);
        }
        .btn-outline-success {
            background: var(--card);
            color: var(--color-success) !important;
            border-color: var(--color-success-border);
        }
        .btn-outline-success:hover {
            background: var(--color-success-soft);
            border-color: var(--color-success);
        }
        .btn-outline-dark {
            background: var(--card);
            color: var(--foreground) !important;
            border-color: var(--border-dark);
        }
        .btn-outline-dark:hover {
            background: var(--muted);
        }

        /* Centered shadcn Modal Layout (Bootstrap CSS not loaded) */
        .modal.show {
            display: flex !important;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-y: auto;
        }
        .modal-dialog {
            width: 100%;
            max-width: 540px;
            margin: auto;
        }
        .modal-dialog.modal-lg {
            max-width: 680px;
        }
        .modal-dialog .modal-content {
            width: 100%;
            max-width: none;
            padding: 0;
            border-radius: var(--radius-xl);
            overflow: hidden;
        }
        .modal-header {
            padding: 16px 22px;
            background: var(--background);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .modal-title {
            margin: 0;
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 700;
            color: var(--foreground);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .modal-body {
            padding: 20px 22px;
            max-height: calc(90vh - 135px);
            overflow-y: auto;
        }
        .modal-footer {
            padding: 14px 22px;
            background: #FAFBFD;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn-close {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--muted-foreground);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            line-height: 1;
            flex-shrink: 0;
        }
        .btn-close::before {
            content: "\00D7";
        }
        .btn-close:hover {
            background: var(--muted);
            color: var(--foreground);
        }
        .row {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 12px;
        }
        .col-6 { grid-column: span 6 / span 6; }
        .col-4 { grid-column: span 4 / span 4; }
        .mb-3 { margin-bottom: 14px; }
        .py-2 { padding-top: 10px; padding-bottom: 10px; }
        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--foreground);
        }
        #diag_patient_info {
            display: block;
            line-height: 1.5;
        }
        @media (max-width: 580px) {
            .col-6, .col-4 {
                grid-column: span 12 / span 12;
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
                <div class="page-header">
                    <div>
                        <h1 class="page-title"><i class="bi bi-heart-pulse text-danger"></i> Perawatan Dokter & Rekam Medis</h1>
                        <div class="breadcrumb-nav">Pemeriksaan Klinis, Diagnosa Dokter, Terapi & Resep Obat Anabul</div>
                    </div>
                    <div class="page-actions">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalDaftarPasien">
                            <i class="bi bi-plus-circle"></i> Daftar Pasien Dokter
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Filter Tabs -->
                <div class="card mb-4">
                    <div class="card-body p-2 d-flex gap-2 flex-wrap">
                        <a href="perawatan_dokter.php" class="btn btn-sm <?php echo empty($filter_status) ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            Semua Pasien (<?php echo count($examinations); ?>)
                        </a>
                        <a href="perawatan_dokter.php?status=Menunggu" class="btn btn-sm <?php echo ($filter_status === 'Menunggu') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            Menunggu Antrean
                        </a>
                        <a href="perawatan_dokter.php?status=Pemeriksaan" class="btn btn-sm <?php echo ($filter_status === 'Pemeriksaan') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            Sedang Diperiksa
                        </a>
                        <a href="perawatan_dokter.php?status=Selesai" class="btn btn-sm <?php echo ($filter_status === 'Selesai') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            Selesai & Rekam Medis
                        </a>
                    </div>
                </div>

                <!-- Daftar Pasien Dokter -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Antrean & Riwayat Pemeriksaan Klinis</h5>
                        <span class="badge bg-secondary"><?php echo count($examinations); ?> Rekam Data</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No. & Waktu</th>
                                    <th>Pasien Anabul</th>
                                    <th>Pemilik / Kontak</th>
                                    <th>Keluhan Awal</th>
                                    <th>Diagnosa & Terapi</th>
                                    <th>Biaya Layanan</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($examinations)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="bi bi-clipboard2-pulse fs-1 d-block mb-2"></i>
                                            Belum ada pasien dalam antrean perawatan dokter.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($examinations as $idx => $ex): 
                                        $badgeClass = 'vet-badge-menunggu';
                                        if ($ex['status_pemeriksaan'] === 'Pemeriksaan') $badgeClass = 'vet-badge-pemeriksaan';
                                        if ($ex['status_pemeriksaan'] === 'Selesai') $badgeClass = 'vet-badge-selesai';
                                        $petAvatar = resolvePetAvatar($ex['spesies'] ?? '', $ex['ras'] ?? '');
                                    ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo $ex['id_pemeriksaan']; ?></strong><br>
                                            <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($ex['tgl_pemeriksaan'])); ?></small>
                                        </td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <img
                                                    src="<?php echo htmlspecialchars($petAvatar, ENT_QUOTES, 'UTF-8'); ?>"
                                                    alt="<?php echo htmlspecialchars($ex['nama_hewan']); ?>"
                                                    width="44"
                                                    height="44"
                                                    style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover; border: 1px solid #E2E8F0; background: #F8FAFC; flex-shrink: 0;"
                                                    loading="lazy"
                                                >
                                                <div style="min-width: 0;">
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($ex['nama_hewan']); ?></div>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($ex['spesies']); ?> &bull; <?php echo htmlspecialchars($ex['ras'] ?: 'Mix'); ?></small>
                                                    <?php if (!empty($ex['catatan_alergi'])): ?>
                                                        <div class="badge bg-danger-subtle text-danger mt-1" style="font-size: 11px; display: inline-flex; align-items: center; gap: 4px;">
                                                            <?php echo petcareSvgIcon('alert', 12); ?> Alergi: <?php echo htmlspecialchars($ex['catatan_alergi']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($ex['nama_customer']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($ex['customer_telepon']); ?></small>
                                        </td>
                                        <td style="max-width: 200px;">
                                            <div class="text-truncate" title="<?php echo htmlspecialchars($ex['keluhan']); ?>">
                                                <?php echo htmlspecialchars($ex['keluhan']); ?>
                                            </div>
                                            <?php if ($ex['suhu_tubuh']): ?>
                                                <small class="text-primary font-monospace">Suhu: <?php echo $ex['suhu_tubuh']; ?>°C</small>
                                            <?php endif; ?>
                                        </td>
                                        <td style="max-width: 220px;">
                                            <?php if (!empty($ex['diagnosa'])): ?>
                                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($ex['diagnosa']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($ex['tindakan_terapi'] ?? '-'); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic">Belum diperiksa</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-success">
                                                Rp <?php echo number_format($ex['biaya_pemeriksaan'], 0, ',', '.'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $badgeClass; ?> px-3 py-1">
                                                <?php echo $ex['status_pemeriksaan']; ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($ex['status_pemeriksaan'] === 'Menunggu'): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="id_pemeriksaan" value="<?php echo $ex['id_pemeriksaan']; ?>">
                                                        <input type="hidden" name="status" value="Pemeriksaan">
                                                        <button type="submit" class="btn btn-outline-primary" title="Mulai Periksa">
                                                            <i class="bi bi-play-circle"></i> Periksa
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <button type="button" class="btn btn-outline-success" 
                                                        onclick='openDiagnosaModal(<?php echo json_encode($ex); ?>)' title="Input Diagnosa & Tindakan">
                                                    <i class="bi bi-journal-medical"></i> Diagnosa
                                                </button>

                                                <a href="penjualan.php?cust=<?php echo $ex['id_customer']; ?>&pet=<?php echo $ex['id_hewan']; ?>&vet_fee=<?php echo $ex['biaya_pemeriksaan']; ?>" 
                                                   class="btn btn-outline-dark" title="Bayar di Kasir POS">
                                                    <i class="bi bi-cash-stack"></i> Kasir
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Pendaftaran Pasien Dokter -->
    <div class="modal fade" id="modalDaftarPasien" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="create_queue">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-heart-pulse text-danger"></i> Pendaftaran Pasien Dokter</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Pilih Anabul Pasien</label>
                            <select name="id_hewan" class="form-select" required>
                                <option value="">-- Pilih Pasien Anabul --</option>
                                <?php foreach ($allPets as $p): ?>
                                    <option value="<?php echo $p['id_hewan']; ?>">
                                        <?php echo htmlspecialchars($p['nama_hewan']); ?> (<?php echo $p['spesies']; ?> - Pemilik: <?php echo htmlspecialchars($p['nama_customer']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Keluhan Awal / Gejala Anabul</label>
                            <textarea name="keluhan" class="form-control" rows="3" required placeholder="Contoh: Tidak mau makan 2 hari, lemas, muntah kuning, ada luka di daun telinga..."></textarea>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Suhu Tubuh (°C)</label>
                                <input type="number" step="0.1" name="suhu_tubuh" class="form-control" placeholder="38.5">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Berat Badan (kg)</label>
                                <input type="number" step="0.01" name="berat_badan" class="form-control" placeholder="4.2">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tarif Pemeriksaan Dokter Dasar (Rp)</label>
                            <input type="number" name="biaya_pemeriksaan" class="form-control" value="50000">
                            <small class="text-muted">Biaya dapat disesuaikan kembali setelah diagnosa & tindakan medis selesai.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Daftarkan ke Antrean</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Input Diagnosa & Rekam Medis -->
    <div class="modal fade" id="modalDiagnosa" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="update_diagnosa">
                    <input type="hidden" name="id_pemeriksaan" id="diag_id_pemeriksaan">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title"><i class="bi bi-journal-medical text-primary"></i> Input Diagnosa & Terapi Dokter</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info py-2" id="diag_patient_info">
                            Pasien: <strong>-</strong>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Diagnosa Klinis Dokter</label>
                            <input type="text" name="diagnosa" id="diag_diagnosa" class="form-control" required placeholder="Contoh: Dermatitis Jamur / Scabies / Gastritis Ringan">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Tindakan Medis & Terapi yang Diberikan</label>
                            <textarea name="tindakan_terapi" id="diag_tindakan" class="form-control" rows="2" placeholder="Contoh: Pembersihan luka dengan antiseptik, injeksi antibiotik 0.5ml, infus ringer laktat..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Resep Obat Pulang / Terapi Rumah</label>
                            <textarea name="resep_obat" id="diag_resep" class="form-control" rows="2" placeholder="Contoh: Salep jamur 2x sehari, vitamin imun 1x sehari sesudah makan..."></textarea>
                        </div>
                        <div class="row">
                            <div class="col-4 mb-3">
                                <label class="form-label">Suhu Tubuh (°C)</label>
                                <input type="number" step="0.1" name="suhu_tubuh" id="diag_suhu" class="form-control">
                            </div>
                            <div class="col-4 mb-3">
                                <label class="form-label">Berat Badan (kg)</label>
                                <input type="number" step="0.01" name="berat_badan" id="diag_berat" class="form-control">
                            </div>
                            <div class="col-4 mb-3">
                                <label class="form-label">Total Biaya Medis (Rp)</label>
                                <input type="number" name="biaya_pemeriksaan" id="diag_biaya" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Status Pemeriksaan</label>
                            <select name="status_pemeriksaan" id="diag_status" class="form-select">
                                <option value="Pemeriksaan">Sedang Pemeriksaan</option>
                                <option value="Selesai" selected>Selesai (Siap Ditagihkan di Kasir)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-success">Simpan Rekam Medis</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/adminator.js"></script>
    <script>
        function openDiagnosaModal(data) {
            document.getElementById('diag_id_pemeriksaan').value = data.id_pemeriksaan;
            document.getElementById('diag_patient_info').innerHTML = 
                'Pasien: <strong>' + data.nama_hewan + ' (' + data.spesies + ')</strong> &bull; Pemilik: <strong>' + data.nama_customer + '</strong> &bull; Keluhan: <em>' + data.keluhan + '</em>';
            document.getElementById('diag_diagnosa').value = data.diagnosa || '';
            document.getElementById('diag_tindakan').value = data.tindakan_terapi || '';
            document.getElementById('diag_resep').value = data.resep_obat || '';
            document.getElementById('diag_suhu').value = data.suhu_tubuh || '';
            document.getElementById('diag_berat').value = data.berat_badan_terkini || '';
            document.getElementById('diag_biaya').value = data.biaya_pemeriksaan || 50000;
            if (data.status_pemeriksaan) {
                document.getElementById('diag_status').value = data.status_pemeriksaan;
            }

            var modal = new bootstrap.Modal(document.getElementById('modalDiagnosa'));
            modal.show();
        }
    </script>
</body>
</html>
