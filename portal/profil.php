<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);
$pengaturanModel = new Pengaturan($db);

$customer_id = (int)$_SESSION['customer_id'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sesi formulir tidak valid. Muat ulang halaman.';
        $message_type = 'error';
    } else {
        $nama = trim((string)($_POST['nama_customer'] ?? ''));
        $telepon = $customerModel->normalizePhone($_POST['telepon'] ?? '');
        $alamat = trim((string)($_POST['alamat'] ?? ''));

        if ($nama === '' || $telepon === '') {
            $message = 'Nama lengkap dan nomor WhatsApp wajib diisi.';
            $message_type = 'error';
        } else {
            $ok = $customerModel->update($customer_id, [
                'nama_customer' => $nama,
                'telepon' => $telepon,
                'alamat' => $alamat,
            ]);
            if ($ok) {
                $_SESSION['customer_nama'] = $nama;
                $_SESSION['customer_telepon'] = $telepon;
                $message = 'Data kontak berhasil disimpan.';
                $message_type = 'success';
            } else {
                $message = 'Gagal memperbarui profil akun.';
                $message_type = 'error';
            }
        }
    }
}

$profile = $customerModel->readOne($customer_id) ?: [
    'nama_customer' => $_SESSION['customer_nama'] ?? 'Pelanggan',
    'telepon' => $_SESSION['customer_telepon'] ?? '',
    'alamat' => '',
];
$my_pets = $customerModel->getPets($customer_id);
$groomings = $groomingModel->getTrackByCustomer($customer_id);
$stays = $inapModel->getCustomerBookings($customer_id);

$activeCount = count(array_filter($groomings, static fn($g) => ($g['status_pengerjaan'] ?? '') !== 'Selesai'))
    + count(array_filter($stays, static fn($s) => in_array($s['status_inap'] ?? '', ['Booking', 'Check-In'], true)));
$historyCount = count($groomings) + count($stays);

$settings = [];
try {
    $settings = $pengaturanModel->getAll();
} catch (Throwable $e) {
    $settings = [];
}
$clinicName = $settings['nama_toko'] ?? APP_NAME;
$clinicAddress = $settings['alamat_toko'] ?? '';
$clinicPhone = $settings['telepon_toko'] ?? '';

$initials = portal_initials($profile['nama_customer']);
$csrf = csrfToken();

portal_render_head('Profil & Akun');
portal_render_shell_start('index', 'Profil & Akun', [
    'right_action_html' => '<span class="pf-verified-pill">Terverifikasi</span>',
]);
?>
<style>
    .pf-verified-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 9999px;
        background: #ECFDF5;
        color: #047857;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        white-space: nowrap;
    }
    .pf-alert {
        border-radius: 14px;
        padding: 12px 14px;
        margin-bottom: 14px;
        font-size: 13.5px;
        font-weight: 500;
    }
    .pf-alert--success { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
    .pf-alert--error { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
    .pf-hero-card {
        border-radius: 24px;
        background: #0277A8;
        color: #FFFFFF;
        padding: 18px;
        margin-bottom: 16px;
        display: grid;
        gap: 16px;
    }
    .pf-hero-top {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .pf-avatar {
        width: 56px;
        height: 56px;
        border-radius: 9999px;
        background: #FFFFFF;
        color: #0277A8;
        font-weight: 700;
        font-size: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .pf-name {
        margin: 0 0 2px;
        font-size: 18px;
        font-weight: 700;
        color: #FFFFFF;
    }
    .pf-phone {
        margin: 0;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.88);
        font-variant-numeric: tabular-nums;
    }
    .pf-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .pf-stat {
        border-radius: 16px;
        background: #0369A1;
        padding: 10px 8px;
        text-align: center;
        text-decoration: none;
        color: #FFFFFF;
    }
    .pf-stat strong {
        display: block;
        font-size: 18px;
        font-weight: 700;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .pf-stat span {
        display: block;
        font-size: 11px;
        color: rgba(255, 255, 255, 0.86);
        margin-top: 2px;
    }
    .pf-card {
        border-radius: 24px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 18px;
        margin-bottom: 16px;
    }
    .pf-card h2 {
        margin: 0 0 14px;
        font-size: 17px;
        font-weight: 600;
        color: #0F172A;
    }
    .pf-field { margin-bottom: 12px; }
    .pf-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }
    .pf-field input,
    .pf-field textarea {
        width: 100%;
        box-sizing: border-box;
        border-radius: 12px;
        border: 1px solid #CBD5E1;
        padding: 10px 12px;
        font-family: inherit;
        font-size: 14px;
        color: #0F172A;
        background: #FFFFFF;
    }
    .pf-btn {
        width: 100%;
        min-height: 44px;
        border: none;
        border-radius: 9999px;
        background: #0277A8;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }
    .pf-clinic-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 16px;
        font-size: 13.5px;
        color: #475569;
        line-height: 1.45;
    }
    .pf-actions {
        display: grid;
        gap: 10px;
    }
    .pf-btn-soft {
        background: #E0F2FE;
        color: #0369A1;
        min-height: 40px;
    }
    .pf-btn-danger {
        background: #FEF2F2;
        color: #B91C1C;
        min-height: 40px;
    }
</style>

<?php if ($message !== ''): ?>
    <div class="pf-alert pf-alert--<?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>" role="status">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<section class="pf-hero-card" aria-label="Ringkasan akun pelanggan">
    <div class="pf-hero-top">
        <span class="pf-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></span>
        <div>
            <h2 class="pf-name"><?php echo htmlspecialchars($profile['nama_customer'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="pf-phone"><?php echo htmlspecialchars($profile['telepon'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
    <div class="pf-stats">
        <a href="my_pets.php" class="pf-stat">
            <strong><?php echo count($my_pets); ?></strong>
            <span>Anabul</span>
        </a>
        <a href="track.php" class="pf-stat">
            <strong><?php echo $activeCount; ?></strong>
            <span>Jadwal Aktif</span>
        </a>
        <a href="riwayat.php" class="pf-stat">
            <strong><?php echo $historyCount; ?></strong>
            <span>Riwayat</span>
        </a>
    </div>
</section>

<section class="pf-card" aria-label="Data kontak pelanggan">
    <h2>Data Kontak</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="update_profile">

        <div class="pf-field">
            <label for="nama_customer">Nama Lengkap</label>
            <input type="text" id="nama_customer" name="nama_customer" required value="<?php echo htmlspecialchars($profile['nama_customer'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="pf-field">
            <label for="telepon">Nomor WhatsApp</label>
            <input type="tel" id="telepon" name="telepon" required value="<?php echo htmlspecialchars($profile['telepon'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="pf-field">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" rows="3"><?php echo htmlspecialchars($profile['alamat'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <button type="submit" class="pf-btn">Simpan Perubahan</button>
    </form>
</section>

<section class="pf-card" aria-label="Informasi klinik dan pintasan">
    <h2>Klinik <?php echo htmlspecialchars($clinicName, ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="pf-clinic-row">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0277A8" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        <div>
            <div><?php echo $clinicAddress !== '' ? htmlspecialchars($clinicAddress, ENT_QUOTES, 'UTF-8') : 'Informasi lokasi tersedia di resepsionis klinik.'; ?></div>
            <?php if ($clinicPhone !== ''): ?>
                <div style="margin-top:2px; font-variant-numeric: tabular-nums;">Telp: <?php echo htmlspecialchars($clinicPhone, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="pf-actions">
        <a href="../index.php" class="pf-btn pf-btn-soft">Kembali ke Beranda Website</a>
        <a href="index.php?action=logout" class="pf-btn pf-btn-danger">Keluar dari Akun</a>
    </div>
</section>

<?php portal_render_shell_end(); ?>
