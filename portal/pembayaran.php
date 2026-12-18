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
$metode = strtolower(trim((string)($_GET['metode'] ?? '')));
if (!in_array($metode, ['', 'qris', 'va', 'klinik', 'qris_expired'], true)) {
    $metode = '';
}

$invoice = null;
if ($id > 0 && $tipe === 'hotel') {
    $inapModel = new Inap($db);
    $row = $inapModel->readOne($id);
    if ($row && (int)($row['id_customer'] ?? 0) === $customer_id) {
        $bill = $inapModel->calculateBill($id);
        $lines = [
            ['label' => 'Kamar ' . ($row['ukuran'] ?? '-') . ' (' . (int)($bill['durasi_hari'] ?? 1) . ' malam)', 'value' => (float)($bill['biaya_kamar'] ?? 0)],
        ];
        if (!empty($bill['biaya_pakan'])) {
            $lines[] = ['label' => 'Pakan disediakan klinik', 'value' => (float)$bill['biaya_pakan']];
        }
        if (!empty($bill['denda_overstay'])) {
            $lines[] = ['label' => 'Denda overstay (' . (int)$bill['jam_overstay'] . ' jam)', 'value' => (float)$bill['denda_overstay']];
        }
        if (!empty($bill['uang_muka_dp'])) {
            $lines[] = ['label' => 'Uang muka (DP)', 'value' => -(float)$bill['uang_muka_dp']];
        }
        $invoice = [
            'tipe' => 'hotel',
            'id' => $id,
            'code' => 'INV-HTL-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'title' => 'Pet Hotel - Kamar ' . ($row['nomor_kandang'] ?? '-'),
            'pet_name' => $row['nama_hewan'] ?? 'Anabul',
            'spesies' => $row['spesies'] ?? '',
            'ras' => $row['ras'] ?? '',
            'schedule' => formatTanggalWaktu($row['tgl_masuk'] ?? null) . ' s/d ' . formatTanggal($row['tgl_estimasi_keluar'] ?? null),
            'lines' => $lines,
            'total' => (float)($bill['sisa_bayar'] ?? 0),
            'is_paid' => ($row['status_inap'] ?? '') === 'Selesai',
            'receipt_href' => 'riwayat.php?tab=struk',
            'track_href' => 'booking.php?tab=hotel',
        ];
    }
} elseif ($id > 0 && $tipe === 'grooming') {
    $groomingModel = new Grooming($db);
    $row = $groomingModel->readOne($id);
    if ($row && (int)($row['id_customer'] ?? 0) === $customer_id) {
        $amount = (float)($row['tarif_layanan'] ?? 0);
        $invoice = [
            'tipe' => 'grooming',
            'id' => $id,
            'code' => 'INV-GRM-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'title' => $row['nama_layanan'] ?? 'Salon Grooming',
            'pet_name' => $row['nama_hewan'] ?? 'Anabul',
            'spesies' => $row['spesies'] ?? '',
            'ras' => $row['ras'] ?? '',
            'schedule' => formatTanggalWaktu($row['waktu_masuk'] ?? null),
            'lines' => [
                ['label' => $row['nama_layanan'] ?? 'Layanan Grooming', 'value' => $amount],
            ],
            'total' => $amount,
            'is_paid' => ($row['status_pengerjaan'] ?? '') === 'Selesai',
            'receipt_href' => 'riwayat.php?tab=struk',
            'track_href' => 'track.php?pet_id=' . (int)($row['id_hewan'] ?? 0),
        ];
    }
} elseif ($id > 0 && $tipe === 'dokter') {
    $dokterModel = new PemeriksaanDokter($db);
    $row = $dokterModel->readOne($id);
    if ($row && (int)($row['id_customer'] ?? 0) === $customer_id) {
        $amount = (float)($row['biaya_pemeriksaan'] ?? 0);
        $idPenjualan = !empty($row['id_penjualan']) ? (int)$row['id_penjualan'] : 0;
        $invoice = [
            'tipe' => 'dokter',
            'id' => $id,
            'code' => 'INV-DOK-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT),
            'title' => 'Konsultasi Dokter Hewan',
            'pet_name' => $row['nama_hewan'] ?? 'Anabul',
            'spesies' => $row['spesies'] ?? '',
            'ras' => $row['ras'] ?? '',
            'schedule' => formatTanggalWaktu($row['tgl_pemeriksaan'] ?? null),
            'lines' => [
                ['label' => 'Biaya pemeriksaan dokter', 'value' => $amount],
            ],
            'total' => $amount,
            'is_paid' => $idPenjualan > 0,
            'receipt_href' => $idPenjualan > 0 ? '../struk.php?id=' . $idPenjualan : 'riwayat.php?tab=struk',
            'track_href' => 'riwayat.php?tab=booking',
        ];
    }
}

if (!$invoice) {
    http_response_code(404);
    portal_render_head('Pembayaran');
    portal_render_shell_start('riwayat', 'Pembayaran');
    echo '<div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:24px;padding:32px 18px;text-align:center;">';
    echo '<h2 style="margin:0 0 8px;font-size:18px;color:#0F172A;">Tagihan tidak ditemukan</h2>';
    echo '<p style="margin:0 0 18px;font-size:13.5px;color:#475569;">Tagihan tidak tersedia atau bukan milik akun Anda.</p>';
    echo '<a href="riwayat.php?tab=booking" style="display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 22px;border-radius:9999px;background:#0277A8;color:#FFFFFF;text-decoration:none;font-weight:600;font-size:13.5px;">Kembali ke Riwayat</a>';
    echo '</div>';
    portal_render_shell_end();
    exit();
}

$settings = [];
if (class_exists('Pengaturan')) {
    try {
        $pengaturanModel = new Pengaturan($db);
        $settings = $pengaturanModel->getAll();
    } catch (Throwable $e) {
        $settings = [];
    }
}
$clinicAddress = $settings['alamat_toko'] ?? 'Alamat klinik tersedia di meja resepsionis.';
$clinicPhone = $settings['telepon_toko'] ?? '';

$baseUrl = 'pembayaran.php?tipe=' . rawurlencode($invoice['tipe']) . '&id=' . (int)$invoice['id'];
$pageHeading = 'Pembayaran';
if (!$invoice['is_paid'] && $metode === 'va') {
    $pageHeading = 'Virtual Account';
} elseif (!$invoice['is_paid'] && $metode === 'klinik') {
    $pageHeading = 'Bayar di Klinik';
}

$demoVaNumber = '8800 0000 ' . str_pad((string)$invoice['id'], 4, '0', STR_PAD_LEFT) . ' 0000';
$avatar = portal_pet_avatar($invoice['spesies'], $invoice['ras']);

portal_render_head($pageHeading);
portal_render_shell_start('riwayat', $pageHeading, [
    'right_action_html' => '<span class="pb-inv-pill">' . htmlspecialchars($invoice['code'], ENT_QUOTES, 'UTF-8') . '</span>',
]);
?>
<style>
    .pb-inv-pill {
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
    .pb-card {
        border-radius: 24px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 18px;
        margin-bottom: 16px;
        display: grid;
        gap: 14px;
    }
    .pb-card h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #0F172A;
    }
    .pb-pet-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid #F1F5F9;
    }
    .pb-avatar {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: #E0F2FE;
        object-fit: cover;
        flex-shrink: 0;
    }
    .pb-lines { display: grid; gap: 8px; }
    .pb-line {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 13px;
        color: #475569;
    }
    .pb-line strong {
        color: #0F172A;
        font-variant-numeric: tabular-nums;
    }
    .pb-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 12px;
        border-top: 1px solid #F1F5F9;
        font-size: 14.5px;
        font-weight: 700;
        color: #0F172A;
    }
    .pb-total span:last-child {
        color: #0277A8;
        font-size: 18px;
        font-variant-numeric: tabular-nums;
    }
    .pb-demo-note {
        border-radius: 14px;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        color: #92400E;
        padding: 10px 12px;
        font-size: 12.5px;
        line-height: 1.45;
    }
    .pb-method-list { display: grid; gap: 10px; }
    .pb-method {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border-radius: 16px;
        border: 1.5px solid #E2E8F0;
        background: #FFFFFF;
        padding: 14px;
        cursor: pointer;
    }
    .pb-method:has(input:checked) {
        border-color: #0277A8;
        background: #F0F9FF;
    }
    .pb-method-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .pb-method-title {
        font-size: 14px;
        font-weight: 600;
        color: #0F172A;
    }
    .pb-method-sub {
        font-size: 12px;
        color: #64748B;
    }
    .pb-method input[type="radio"] {
        width: 18px;
        height: 18px;
        accent-color: #0277A8;
        flex-shrink: 0;
    }
    .pb-sticky-bar {
        position: sticky;
        bottom: 76px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 8px;
    }
    .pb-sticky-label {
        font-size: 11.5px;
        color: #64748B;
    }
    .pb-sticky-total {
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
        font-variant-numeric: tabular-nums;
    }
    .pb-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        padding: 0 20px;
        border-radius: 9999px;
        border: none;
        background: #0277A8;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
    }
    .pb-btn--full { width: 100%; box-sizing: border-box; }
    .pb-btn--soft { background: #E0F2FE; color: #0369A1; }
    .pb-btn--outline {
        background: #FFFFFF;
        color: #0F172A;
        border: 1px solid #E2E8F0;
    }
    .pb-banner {
        border-radius: 16px;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        color: #92400E;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 13px;
        margin-bottom: 16px;
    }
    .pb-timer {
        font-family: 'JetBrains Mono', monospace;
        font-weight: 700;
        font-size: 14px;
        color: #B45309;
    }
    .pb-qr-box {
        border-radius: 20px;
        border: 1px dashed #94A3B8;
        background: #F8FAFC;
        padding: 20px;
        text-align: center;
    }
    .pb-demo-tag {
        display: inline-block;
        border-radius: 9999px;
        background: #FEF3C7;
        color: #92400E;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        margin-top: 10px;
    }
    .pb-va-box {
        border-radius: 16px;
        border: 1px solid #CBD5E1;
        background: #F8FAFC;
        padding: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .pb-va-num {
        font-family: 'JetBrains Mono', monospace;
        font-size: 15px;
        font-weight: 700;
        color: #0F172A;
    }
    .pb-copy-btn {
        border-radius: 9999px;
        border: 1px solid #BAE6FD;
        background: #E0F2FE;
        color: #0369A1;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 12px;
        cursor: pointer;
    }
    .pb-hero {
        text-align: center;
        padding: 16px 12px 18px;
    }
    .pb-hero-ring {
        width: 72px;
        height: 72px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }
    .pb-hero-ring--ok { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
    .pb-hero-ring--err { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
    .pb-hero h2 { margin: 0 0 6px; font-size: 21px; color: #0F172A; }
    .pb-hero p { margin: 0 auto; max-width: 300px; font-size: 13.5px; color: #475569; line-height: 1.5; }
    .pb-steps {
        margin: 0;
        padding-left: 18px;
        display: grid;
        gap: 8px;
        font-size: 13px;
        color: #475569;
        line-height: 1.45;
    }
    .pb-actions { display: grid; gap: 10px; }
</style>

<?php if ($invoice['is_paid']): ?>
    <!-- State 31: Lunas -->
    <section class="pb-hero" aria-label="Status pembayaran lunas">
        <span class="pb-hero-ring pb-hero-ring--ok" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
        </span>
        <h2>Pembayaran Lunas!</h2>
        <p>Terima kasih, tagihan untuk <?php echo htmlspecialchars($invoice['pet_name'], ENT_QUOTES, 'UTF-8'); ?> telah terverifikasi.</p>
    </section>

    <section class="pb-card">
        <div class="pb-lines">
            <div class="pb-line"><span>No. Invoice</span><strong class="mono"><?php echo htmlspecialchars($invoice['code'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div class="pb-line"><span>Layanan</span><strong><?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div class="pb-line"><span>Total</span><strong><?php echo formatCurrency($invoice['total']); ?></strong></div>
        </div>
    </section>

    <div class="pb-actions">
        <a href="<?php echo htmlspecialchars($invoice['receipt_href'], ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--full">Lihat E-Receipt</a>
        <a href="index.php" class="pb-btn pb-btn--soft pb-btn--full">Kembali ke Beranda</a>
    </div>

<?php elseif ($metode === 'qris'): ?>
    <!-- State 27: Menunggu QRIS -->
    <div class="pb-banner" role="status">
        <span>Selesaikan dalam</span>
        <span class="pb-timer" id="pb-countdown" data-seconds="900">14:59</span>
    </div>

    <section class="pb-card">
        <h2 style="text-align:center;">Scan QRIS PetCare</h2>
        <div class="pb-qr-box">
            <svg width="180" height="180" viewBox="0 0 180 180" aria-label="Kode QR simulasi demo">
                <rect width="180" height="180" rx="12" fill="#FFFFFF" stroke="#CBD5E1"/>
                <rect x="16" y="16" width="44" height="44" rx="6" fill="none" stroke="#0F172A" stroke-width="6"/>
                <rect x="28" y="28" width="20" height="20" rx="2" fill="#0F172A"/>
                <rect x="120" y="16" width="44" height="44" rx="6" fill="none" stroke="#0F172A" stroke-width="6"/>
                <rect x="132" y="28" width="20" height="20" rx="2" fill="#0F172A"/>
                <rect x="16" y="120" width="44" height="44" rx="6" fill="none" stroke="#0F172A" stroke-width="6"/>
                <rect x="28" y="132" width="20" height="20" rx="2" fill="#0F172A"/>
                <rect x="74" y="22" width="10" height="10" fill="#0F172A"/>
                <rect x="92" y="22" width="10" height="10" fill="#0F172A"/>
                <rect x="74" y="42" width="10" height="10" fill="#0F172A"/>
                <rect x="92" y="54" width="10" height="10" fill="#0277A8"/>
                <rect x="22" y="76" width="10" height="10" fill="#0F172A"/>
                <rect x="44" y="76" width="10" height="10" fill="#0F172A"/>
                <rect x="74" y="76" width="32" height="32" rx="6" fill="#E0F2FE" stroke="#0277A8" stroke-width="3"/>
                <rect x="124" y="76" width="10" height="10" fill="#0F172A"/>
                <rect x="148" y="76" width="10" height="10" fill="#0F172A"/>
                <rect x="74" y="122" width="10" height="10" fill="#0F172A"/>
                <rect x="94" y="122" width="10" height="10" fill="#0F172A"/>
                <rect x="118" y="122" width="14" height="14" fill="#0F172A"/>
                <rect x="146" y="122" width="12" height="12" fill="#0F172A"/>
                <rect x="118" y="148" width="12" height="12" fill="#0F172A"/>
                <rect x="140" y="144" width="18" height="18" fill="#0F172A"/>
            </svg>
            <div><span class="pb-demo-tag">SIMULASI QRIS - DEMO</span></div>
        </div>
        <div class="pb-demo-note">Pratinjau UI saja. Integrasi payment gateway belum aktif, jadi pembayaran resmi dilakukan di kasir klinik.</div>
        <div class="pb-total">
            <span>Total Tagihan</span>
            <span><?php echo formatCurrency($invoice['total']); ?></span>
        </div>
    </section>

    <div class="pb-actions">
        <a href="<?php echo htmlspecialchars($baseUrl . '&metode=klinik', ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--full">Bayar di Klinik</a>
        <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--soft pb-btn--full">Ganti Metode Pembayaran</a>
    </div>

    <script>
        (function () {
            const el = document.getElementById('pb-countdown');
            if (!el) return;
            let left = parseInt(el.dataset.seconds || '900', 10);
            const timer = setInterval(() => {
                left -= 1;
                if (left <= 0) {
                    clearInterval(timer);
                    window.location.href = <?php echo json_encode($baseUrl . '&metode=qris_expired'); ?>;
                    return;
                }
                const m = String(Math.floor(left / 60)).padStart(2, '0');
                const s = String(left % 60).padStart(2, '0');
                el.textContent = m + ':' + s;
            }, 1000);
        })();
    </script>

<?php elseif ($metode === 'qris_expired'): ?>
    <!-- State 30: QRIS Kedaluwarsa -->
    <section class="pb-hero" aria-label="QRIS kedaluwarsa">
        <span class="pb-hero-ring pb-hero-ring--err" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
        </span>
        <h2>Waktu Pembayaran Habis</h2>
        <p>Batas waktu 15 menit untuk kode QRIS telah berakhir. Anda dapat memilih metode lain untuk melanjutkan.</p>
    </section>

    <section class="pb-card">
        <div class="pb-lines">
            <div class="pb-line"><span>No. Invoice</span><strong class="mono"><?php echo htmlspecialchars($invoice['code'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div class="pb-line"><span>Layanan</span><strong><?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div class="pb-line"><span>Total</span><strong><?php echo formatCurrency($invoice['total']); ?></strong></div>
        </div>
    </section>

    <div class="pb-actions">
        <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--full">Pilih Metode Lain / Bayar Ulang</a>
        <a href="riwayat.php?tab=booking" class="pb-btn pb-btn--soft pb-btn--full">Kembali ke Riwayat</a>
    </div>

<?php elseif ($metode === 'va'): ?>
    <!-- State 28: Virtual Account -->
    <div class="pb-banner" role="status">
        <span>Batas transfer</span>
        <span class="pb-timer">23:59:59</span>
    </div>

    <section class="pb-card">
        <h2>Nomor Virtual Account</h2>
        <div class="pb-va-box">
            <div>
                <div style="font-size:11.5px; color:#64748B; margin-bottom:2px;">DEMO - Konfirmasi Staf</div>
                <div class="pb-va-num" id="pb-va-number"><?php echo htmlspecialchars($demoVaNumber, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <button type="button" class="pb-copy-btn" id="pb-copy-va">Salin</button>
        </div>
        <div class="pb-demo-note">Nomor ini hanya contoh pratinjau UI. Jangan transfer ke nomor demo ini; konfirmasi pembayaran resmi di kasir klinik.</div>
        <div class="pb-total">
            <span>Total Tagihan</span>
            <span><?php echo formatCurrency($invoice['total']); ?></span>
        </div>
    </section>

    <section class="pb-card">
        <h2>Cara Pembayaran</h2>
        <ol class="pb-steps">
            <li>Buka aplikasi mobile banking atau ATM pilihan Anda.</li>
            <li>Pilih menu Transfer Virtual Account.</li>
            <li>Masukkan nomor Virtual Account resmi yang diberikan staf klinik.</li>
            <li>Simpan bukti pembayaran dan tunjukkan saat penjemputan anabul.</li>
        </ol>
    </section>

    <div class="pb-actions">
        <a href="<?php echo htmlspecialchars($baseUrl . '&metode=klinik', ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--full">Pilih Bayar di Klinik</a>
        <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--soft pb-btn--full">Ganti Metode Pembayaran</a>
    </div>

    <script>
        (function () {
            const btn = document.getElementById('pb-copy-va');
            const num = document.getElementById('pb-va-number');
            if (!btn || !num) return;
            btn.addEventListener('click', () => {
                const raw = num.textContent.replace(/\s+/g, '');
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(raw).then(() => {
                        btn.textContent = 'Disalin';
                        setTimeout(() => { btn.textContent = 'Salin'; }, 1600);
                    });
                }
            });
        })();
    </script>

<?php elseif ($metode === 'klinik'): ?>
    <!-- State 29: Bayar di Klinik -->
    <section class="pb-hero" aria-label="Konfirmasi bayar di klinik">
        <span class="pb-hero-ring pb-hero-ring--ok" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
        </span>
        <h2>Bayar di Kasir Klinik</h2>
        <p>Tunjukkan kode invoice saat kedatangan atau penjemputan <?php echo htmlspecialchars($invoice['pet_name'], ENT_QUOTES, 'UTF-8'); ?>.</p>
    </section>

    <section class="pb-card">
        <div class="pb-lines">
            <div class="pb-line"><span>No. Invoice</span><strong class="mono"><?php echo htmlspecialchars($invoice['code'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div class="pb-line"><span>Layanan</span><strong><?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div class="pb-line"><span>Status</span><strong style="color:#B45309;">Bayar di Kasir</strong></div>
            <div class="pb-line"><span>Lokasi</span><strong style="text-align:right;"><?php echo htmlspecialchars($clinicAddress, ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <?php if ($clinicPhone !== ''): ?>
                <div class="pb-line"><span>Telepon</span><strong><?php echo htmlspecialchars($clinicPhone, ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <?php endif; ?>
        </div>
        <div class="pb-total">
            <span>Estimasi Bayar</span>
            <span><?php echo formatCurrency($invoice['total']); ?></span>
        </div>
    </section>

    <div class="pb-actions">
        <a href="<?php echo htmlspecialchars($invoice['track_href'], ENT_QUOTES, 'UTF-8'); ?>" class="pb-btn pb-btn--full">Pantau Lacak Live</a>
        <a href="index.php" class="pb-btn pb-btn--soft pb-btn--full">Kembali ke Beranda</a>
    </div>

<?php else: ?>
    <!-- State 26: Checkout -->
    <section class="pb-card" aria-label="Ringkasan pesanan">
        <h2>Ringkasan Pesanan</h2>
        <div class="pb-pet-row">
            <img src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($invoice['pet_name'], ENT_QUOTES, 'UTF-8'); ?>" class="pb-avatar">
            <div style="min-width:0;">
                <div style="font-size:15px; font-weight:700; color:#0F172A;"><?php echo htmlspecialchars($invoice['pet_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div style="font-size:12.5px; color:#475569;"><?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div style="font-size:11.5px; color:#64748B; font-variant-numeric: tabular-nums;"><?php echo htmlspecialchars($invoice['schedule'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>
        <div class="pb-lines">
            <?php foreach ($invoice['lines'] as $ln): ?>
                <div class="pb-line">
                    <span><?php echo htmlspecialchars($ln['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <strong><?php echo $ln['value'] < 0 ? '-' . formatCurrency(abs($ln['value'])) : formatCurrency($ln['value']); ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="pb-total">
            <span>Total Bayar</span>
            <span><?php echo formatCurrency($invoice['total']); ?></span>
        </div>
    </section>

    <form method="GET" action="pembayaran.php">
        <input type="hidden" name="tipe" value="<?php echo htmlspecialchars($invoice['tipe'], ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="id" value="<?php echo (int)$invoice['id']; ?>">

        <section class="pb-card" aria-label="Pilih metode pembayaran">
            <h2>Metode Pembayaran</h2>
            <div class="pb-method-list">
                <label class="pb-method">
                    <span class="pb-method-left">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0277A8" stroke-width="1.9"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2"/></svg>
                        <span>
                            <div class="pb-method-title">QRIS (Simulasi Demo)</div>
                            <div class="pb-method-sub">Pratinjau pembayaran cepat</div>
                        </span>
                    </span>
                    <input type="radio" name="metode" value="qris" checked>
                </label>

                <label class="pb-method">
                    <span class="pb-method-left">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0277A8" stroke-width="1.9"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        <span>
                            <div class="pb-method-title">Virtual Account (Demo)</div>
                            <div class="pb-method-sub">Pratinjau transfer bank</div>
                        </span>
                    </span>
                    <input type="radio" name="metode" value="va">
                </label>

                <label class="pb-method">
                    <span class="pb-method-left">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#047857" stroke-width="1.9"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                        <span>
                            <div class="pb-method-title">Bayar di Klinik</div>
                            <div class="pb-method-sub">Bayar langsung di kasir saat datang</div>
                        </span>
                    </span>
                    <input type="radio" name="metode" value="klinik">
                </label>
            </div>
            <div class="pb-demo-note">QRIS dan Virtual Account pada halaman ini berstatus pratinjau demo. Pembayaran resmi diproses di kasir klinik PetCare.</div>
        </section>

        <div class="pb-sticky-bar">
            <div>
                <div class="pb-sticky-label">Total Bayar</div>
                <div class="pb-sticky-total"><?php echo formatCurrency($invoice['total']); ?></div>
            </div>
            <button type="submit" class="pb-btn">Bayar Sekarang</button>
        </div>
    </form>
<?php endif; ?>

<?php portal_render_shell_end(); ?>
