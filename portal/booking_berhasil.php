<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/PemeriksaanDokter.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customer_id = (int)$_SESSION['customer_id'];

$tipe = strtolower(trim((string)($_GET['tipe'] ?? '')));
$id = (int)($_GET['id'] ?? 0);

$booking = null;
if ($id > 0 && $tipe === 'hotel') {
    $inapModel = new Inap($db);
    $row = $inapModel->readOne($id);
    if ($row && (int)($row['id_customer'] ?? 0) === $customer_id) {
        $bill = $inapModel->calculateBill($id);
        $booking = [
            'tipe' => 'hotel',
            'id' => $id,
            'code' => 'BK-HTL-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'service' => 'Pet Hotel - Kamar ' . ($row['nomor_kandang'] ?? '-') . ' (' . ($row['ukuran'] ?? '-') . ')',
            'pet_name' => $row['nama_hewan'] ?? 'Anabul',
            'spesies' => $row['spesies'] ?? '',
            'ras' => $row['ras'] ?? '',
            'schedule' => formatTanggalWaktu($row['tgl_masuk'] ?? null) . ' s/d ' . formatTanggal($row['tgl_estimasi_keluar'] ?? null),
            'note' => 'Pakan: ' . str_replace('_', ' ', (string)($row['opsi_pakan'] ?? 'Bawa_Mandiri')),
            'status' => (string)($row['status_inap'] ?? 'Booking'),
            'amount' => (float)($bill['sisa_bayar'] ?? 0),
            'dp' => (float)($bill['uang_muka_dp'] ?? 0),
            'detail_href' => 'booking.php?tab=hotel',
        ];
    }
} elseif ($id > 0 && $tipe === 'grooming') {
    $groomingModel = new Grooming($db);
    $row = $groomingModel->readOne($id);
    if ($row && (int)($row['id_customer'] ?? 0) === $customer_id) {
        $booking = [
            'tipe' => 'grooming',
            'id' => $id,
            'code' => 'BK-GRM-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'service' => $row['nama_layanan'] ?? 'Salon Grooming',
            'pet_name' => $row['nama_hewan'] ?? 'Anabul',
            'spesies' => $row['spesies'] ?? '',
            'ras' => $row['ras'] ?? '',
            'schedule' => formatTanggalWaktu($row['waktu_masuk'] ?? null),
            'note' => trim((string)($row['catatan_kondisi'] ?? '')),
            'status' => str_replace('_', ' ', (string)($row['status_pengerjaan'] ?? 'Antre')),
            'amount' => (float)($row['tarif_layanan'] ?? 0),
            'dp' => 0.0,
            'detail_href' => 'track.php?pet_id=' . (int)($row['id_hewan'] ?? 0),
        ];
    }
} elseif ($id > 0 && $tipe === 'dokter') {
    $dokterModel = new PemeriksaanDokter($db);
    $row = $dokterModel->readOne($id);
    if ($row && (int)($row['id_customer'] ?? 0) === $customer_id) {
        $booking = [
            'tipe' => 'dokter',
            'id' => $id,
            'code' => 'BK-DOK-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'service' => 'Konsultasi Dokter Hewan',
            'pet_name' => $row['nama_hewan'] ?? 'Anabul',
            'spesies' => $row['spesies'] ?? '',
            'ras' => $row['ras'] ?? '',
            'schedule' => formatTanggalWaktu($row['tgl_pemeriksaan'] ?? null),
            'note' => trim((string)($row['keluhan'] ?? '')),
            'status' => (string)($row['status_pemeriksaan'] ?? 'Menunggu'),
            'amount' => (float)($row['biaya_pemeriksaan'] ?? 0),
            'dp' => 0.0,
            'detail_href' => 'riwayat.php?tab=booking',
        ];
    }
}

if (!$booking) {
    http_response_code(404);
    portal_render_head('Konfirmasi Booking');
    portal_render_shell_start('booking', 'Konfirmasi Booking');
    echo '<div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:24px;padding:32px 18px;text-align:center;">';
    echo '<h2 style="margin:0 0 8px;font-size:18px;color:#0F172A;">Data booking tidak ditemukan</h2>';
    echo '<p style="margin:0 0 18px;font-size:13.5px;color:#475569;">Booking tidak tersedia atau bukan milik akun Anda.</p>';
    echo '<a href="riwayat.php?tab=booking" style="display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 22px;border-radius:9999px;background:#0277A8;color:#FFFFFF;text-decoration:none;font-weight:600;font-size:13.5px;">Lihat Riwayat Booking</a>';
    echo '</div>';
    portal_render_shell_end();
    exit();
}

$avatar = portal_pet_avatar($booking['spesies'], $booking['ras']);
$payUrl = 'pembayaran.php?tipe=' . rawurlencode($booking['tipe']) . '&id=' . (int)$booking['id'];

portal_render_head('Konfirmasi Booking');
portal_render_shell_start('booking', 'Konfirmasi Booking', [
    'right_action_html' => '<span class="bb-code-pill">' . htmlspecialchars($booking['code'], ENT_QUOTES, 'UTF-8') . '</span>',
]);
?>
<style>
    .bb-code-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 9999px;
        background: #E0F2FE;
        color: #0369A1;
        font-family: 'JetBrains Mono', monospace;
        font-size: 11px;
        font-weight: 600;
        padding: 5px 10px;
        white-space: nowrap;
    }
    .bb-hero {
        text-align: center;
        padding: 18px 12px 22px;
    }
    .bb-check-ring {
        width: 72px;
        height: 72px;
        border-radius: 9999px;
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }
    .bb-hero h2 {
        margin: 0 0 6px;
        font-size: 22px;
        font-weight: 700;
        color: #0F172A;
    }
    .bb-hero p {
        margin: 0 auto;
        max-width: 300px;
        font-size: 13.5px;
        color: #475569;
        line-height: 1.5;
    }
    .bb-card {
        border-radius: 24px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 18px;
        display: grid;
        gap: 14px;
        margin-bottom: 18px;
    }
    .bb-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 12px;
        border-bottom: 1px solid #F1F5F9;
    }
    .bb-pet-row {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .bb-avatar {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: #E0F2FE;
        object-fit: cover;
        flex-shrink: 0;
    }
    .bb-pet-name {
        margin: 0 0 2px;
        font-size: 16px;
        font-weight: 700;
        color: #0F172A;
    }
    .bb-service {
        margin: 0;
        font-size: 12.5px;
        color: #475569;
    }
    .bb-status-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 9999px;
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
        font-size: 11.5px;
        font-weight: 600;
        padding: 4px 10px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .bb-rows {
        display: grid;
        gap: 10px;
    }
    .bb-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
    }
    .bb-row-label { color: #64748B; }
    .bb-row-value {
        color: #0F172A;
        font-weight: 600;
        text-align: right;
    }
    .bb-total-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 12px;
        border-top: 1px solid #F1F5F9;
        font-size: 14px;
        font-weight: 700;
        color: #0F172A;
    }
    .bb-total-val {
        color: #0277A8;
        font-size: 17px;
        font-variant-numeric: tabular-nums;
    }
    .bb-actions {
        display: grid;
        gap: 10px;
    }
    .bb-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 46px;
        border-radius: 9999px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
    }
    .bb-btn--primary {
        background: #0277A8;
        color: #FFFFFF;
    }
    .bb-btn--soft {
        background: #E0F2FE;
        color: #0369A1;
    }
</style>

<section class="bb-hero" aria-label="Status konfirmasi booking">
    <span class="bb-check-ring" aria-hidden="true">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6L9 17l-5-5"/>
        </svg>
    </span>
    <h2>Booking Berhasil!</h2>
    <p>Jadwal <?php echo htmlspecialchars($booking['pet_name'], ENT_QUOTES, 'UTF-8'); ?> sudah tercatat. Lanjutkan ke pembayaran atau bayar di klinik saat kedatangan.</p>
</section>

<section class="bb-card" aria-label="Ringkasan booking">
    <div class="bb-card-head">
        <div class="bb-pet-row">
            <img src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($booking['pet_name'], ENT_QUOTES, 'UTF-8'); ?>" class="bb-avatar">
            <div style="min-width:0;">
                <h3 class="bb-pet-name"><?php echo htmlspecialchars($booking['pet_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="bb-service"><?php echo htmlspecialchars($booking['service'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
        <span class="bb-status-pill"><?php echo htmlspecialchars($booking['status'], ENT_QUOTES, 'UTF-8'); ?></span>
    </div>

    <div class="bb-rows">
        <div class="bb-row">
            <span class="bb-row-label">Kode Booking</span>
            <span class="bb-row-value mono"><?php echo htmlspecialchars($booking['code'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="bb-row">
            <span class="bb-row-label">Jadwal</span>
            <span class="bb-row-value" style="font-variant-numeric: tabular-nums;"><?php echo htmlspecialchars($booking['schedule'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php if ($booking['note'] !== ''): ?>
            <div class="bb-row">
                <span class="bb-row-label">Catatan</span>
                <span class="bb-row-value"><?php echo htmlspecialchars($booking['note'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>
        <?php if ($booking['dp'] > 0): ?>
            <div class="bb-row">
                <span class="bb-row-label">DP Tercatat</span>
                <span class="bb-row-value" style="font-variant-numeric: tabular-nums;"><?php echo formatCurrency($booking['dp']); ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="bb-total-row">
        <span>Estimasi Tagihan</span>
        <span class="bb-total-val"><?php echo formatCurrency($booking['amount']); ?></span>
    </div>
</section>

<div class="bb-actions">
    <a href="<?php echo htmlspecialchars($payUrl, ENT_QUOTES, 'UTF-8'); ?>" class="bb-btn bb-btn--primary">Lanjut ke Pembayaran</a>
    <a href="index.php" class="bb-btn bb-btn--soft">Kembali ke Beranda</a>
</div>

<?php portal_render_shell_end(); ?>
