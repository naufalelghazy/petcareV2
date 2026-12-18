<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Penjualan.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/PemeriksaanDokter.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$penjualanModel = new Penjualan($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);
$dokterModel = new PemeriksaanDokter($db);

$customer_id = (int)$_SESSION['customer_id'];
$history = $penjualanModel->getCustomerHistory($customer_id);
$my_pets = $customerModel->getPets($customer_id);
$groomings = $groomingModel->getTrackByCustomer($customer_id);
$stays = $inapModel->getCustomerBookings($customer_id);

// Gabungkan seluruh riwayat booking (Grooming, Pet Hotel, Dokter) terurut terbaru
$bookingItems = [];

foreach ($groomings as $g) {
    $st = $g['status_pengerjaan'] ?? 'Antre';
    $badgeCls = $st === 'Siap_Ambil' ? 'sh-badge-success' : ($st === 'Selesai' ? 'sh-badge-secondary' : 'sh-badge-primary');
    $bookingItems[] = [
        'ts' => strtotime($g['waktu_masuk'] ?? 'now'),
        'type' => 'Grooming',
        'title' => $g['nama_layanan'] ?? 'Salon Grooming',
        'pet' => ($g['nama_hewan'] ?? '') . (!empty($g['spesies']) ? ' (' . $g['spesies'] . ')' : ''),
        'date_text' => formatTanggalWaktu($g['waktu_masuk'] ?? null),
        'note' => trim($g['catatan_kondisi'] ?? ''),
        'status' => str_replace('_', ' ', $st),
        'badge_cls' => $badgeCls,
        'amount' => isset($g['tarif_layanan']) ? (float)$g['tarif_layanan'] : null,
        'action_href' => 'track.php?pet_id=' . (int)($g['id_hewan'] ?? 0),
        'action_label' => 'Lacak',
    ];
}

foreach ($stays as $s) {
    $st = $s['status_inap'] ?? 'Booking';
    $badgeCls = $st === 'Check-In' ? 'sh-badge-success' : ($st === 'Booking' ? 'sh-badge-primary' : ($st === 'Batal' ? 'sh-badge-destructive' : 'sh-badge-secondary'));
    $bookingItems[] = [
        'ts' => strtotime($s['tgl_masuk'] ?? 'now'),
        'type' => 'Pet Hotel',
        'title' => 'Tipe ' . ($s['ukuran'] ?? '-') . ' (Kamar ' . ($s['nomor_kandang'] ?? '-') . ')',
        'pet' => $s['nama_hewan'] ?? '',
        'date_text' => formatTanggalWaktu($s['tgl_masuk'] ?? null) . ' s/d ' . formatTanggal($s['tgl_estimasi_keluar'] ?? null),
        'note' => 'Pakan: ' . str_replace('_', ' ', $s['opsi_pakan'] ?? 'Bawa_Mandiri'),
        'status' => $st,
        'badge_cls' => $badgeCls,
        'amount' => !empty($s['total_biaya_inap']) ? (float)$s['total_biaya_inap'] : null,
        'action_href' => $st === 'Booking'
            ? 'pembayaran.php?tipe=hotel&id=' . (int)$s['id_inap']
            : 'booking_berhasil.php?tipe=hotel&id=' . (int)$s['id_inap'],
        'action_label' => $st === 'Booking' ? 'Bayar' : 'Detail',
    ];
}

foreach ($my_pets as $pet) {
    foreach ($dokterModel->getByPet((int)$pet['id_hewan']) as $v) {
        $st = $v['status_pemeriksaan'] ?? 'Menunggu';
        $badgeCls = $st === 'Selesai' ? 'sh-badge-success' : ($st === 'Pemeriksaan' ? 'sh-badge-primary' : 'sh-badge-secondary');
        $bookingItems[] = [
            'ts' => strtotime($v['tgl_pemeriksaan'] ?? 'now'),
            'type' => 'Dokter',
            'title' => 'Konsultasi Dokter Hewan',
            'pet' => ($pet['nama_hewan'] ?? '') . (!empty($pet['spesies']) ? ' (' . $pet['spesies'] . ')' : ''),
            'date_text' => formatTanggalWaktu($v['tgl_pemeriksaan'] ?? null),
            'note' => trim($v['keluhan'] ?? ''),
            'status' => $st,
            'badge_cls' => $badgeCls,
            'amount' => !empty($v['biaya_pemeriksaan']) ? (float)$v['biaya_pemeriksaan'] : null,
            'action_href' => 'booking.php?tab=dokter',
            'action_label' => 'Booking Lagi',
        ];
    }
}

usort($bookingItems, function ($a, $b) {
    return ($b['ts'] ?? 0) <=> ($a['ts'] ?? 0);
});

$reqTab = $_GET['tab'] ?? '';
if (in_array($reqTab, ['booking', 'struk'], true)) {
    $activeTab = $reqTab;
} else {
    $activeTab = (empty($history) && !empty($bookingItems)) ? 'booking' : 'struk';
}

portal_render_head('Riwayat & Struk');
portal_render_shell_start('riwayat', 'Riwayat & Struk');
?>

<!-- 2-Column Segmented Tabs: Riwayat Booking & Struk Lunas -->
<div class="sh-tabs-list sh-tabs-list-2" role="tablist" aria-label="Pilih kategori riwayat">
    <button
        type="button"
        role="tab"
        class="sh-tab-trigger <?php echo $activeTab === 'booking' ? 'is-active' : ''; ?>"
        aria-selected="<?php echo $activeTab === 'booking' ? 'true' : 'false'; ?>"
        data-rtab="booking"
    >
        Booking (<?php echo count($bookingItems); ?>)
    </button>
    <button
        type="button"
        role="tab"
        class="sh-tab-trigger <?php echo $activeTab === 'struk' ? 'is-active' : ''; ?>"
        aria-selected="<?php echo $activeTab === 'struk' ? 'true' : 'false'; ?>"
        data-rtab="struk"
    >
        Struk Lunas (<?php echo count($history); ?>)
    </button>
</div>

<!-- Tab 1: Riwayat Booking (Grooming, Pet Hotel, Dokter) -->
<section data-rpanel="booking" <?php echo $activeTab !== 'booking' ? 'hidden' : ''; ?>>
    <div class="mp-list-row" style="margin-bottom: 12px; justify-content: flex-end;">
        <a href="booking.php" class="mp-sec-link">+ Booking Baru</a>
    </div>

    <?php if (!empty($bookingItems)): ?>
        <div class="mp-list-stack">
            <?php foreach ($bookingItems as $item): ?>
                <article class="mp-list-card">
                    <div class="mp-list-row">
                        <span class="sh-badge sh-badge-secondary"><?php echo htmlspecialchars($item['type'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="sh-badge <?php echo $item['badge_cls']; ?>"><?php echo htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <div>
                        <div style="font-family: var(--font-display); font-size: 16px; font-weight: 700; color: var(--foreground); line-height: 1.25;">
                            <?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div style="font-size: 12.5px; color: var(--muted-foreground); margin-top: 3px;">
                            Anabul: <strong><?php echo htmlspecialchars($item['pet'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <div class="mono" style="font-size: 12px; color: var(--subtle-foreground); margin-top: 2px;">
                            <?php echo htmlspecialchars($item['date_text'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>

                    <?php if ($item['note'] !== ''): ?>
                        <div class="sh-note-box" style="font-size: 12px;">
                            <?php echo htmlspecialchars($item['note'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="mp-list-row">
                        <div>
                            <?php if ($item['amount'] !== null && $item['amount'] > 0): ?>
                                <div class="mp-receipt-amount" style="font-size: 15px;"><?php echo formatCurrency($item['amount']); ?></div>
                            <?php else: ?>
                                <span style="font-size: 12px; color: var(--muted-foreground);">Bayar di kasir saat selesai</span>
                            <?php endif; ?>
                        </div>
                        <a href="<?php echo htmlspecialchars($item['action_href'], ENT_QUOTES, 'UTF-8'); ?>" class="sh-btn sh-btn-soft sh-btn-sm">
                            <?php echo htmlspecialchars($item['action_label'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="sh-empty">
            <div class="sh-empty-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <h3>Belum Ada Riwayat Booking</h3>
            <p>Pesanan salon grooming, pet hotel, atau konsultasi dokter Anda akan tercatat otomatis di sini.</p>
            <a href="booking.php" class="sh-btn sh-btn-primary sh-btn-sm">Buat Reservasi</a>
        </div>
    <?php endif; ?>
</section>

<!-- Tab 2: Struk Pembayaran Lunas (POS Penjualan) -->
<section data-rpanel="struk" <?php echo $activeTab !== 'struk' ? 'hidden' : ''; ?>>
    <div class="mp-list-row" style="margin-bottom: 12px; justify-content: flex-end;">
        <a href="booking.php" class="mp-sec-link">+ Booking Baru</a>
    </div>

    <?php if (!empty($history)): ?>
        <div class="mp-list-stack">
            <?php foreach ($history as $h): ?>
                <article class="mp-list-card">
                    <div class="mp-list-row">
                        <span class="sh-badge sh-badge-secondary mono"><?php echo htmlspecialchars($h['no_faktur'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="mono" style="font-size: 12px; color: var(--muted-foreground);"><?php echo formatTanggal($h['tgl_penjualan']); ?></span>
                    </div>

                    <div class="mp-list-row">
                        <div>
                            <div class="mp-receipt-amount"><?php echo formatCurrency($h['total_bayar']); ?></div>
                            <div style="font-size: 12px; color: var(--muted-foreground); margin-top: 2px;">
                                Kasir: <?php echo htmlspecialchars($h['kasir'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        </div>

                        <a href="../struk.php?id=<?php echo (int)$h['id_penjualan']; ?>" target="_blank" rel="noopener" class="sh-btn sh-btn-soft sh-btn-sm">
                            Lihat Struk
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="sh-empty">
            <div class="sh-empty-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 2v20l3-2 2.5 2 2.5-2 2.5 2 2.5-2 3 2V2H4z"/>
                    <line x1="8" y1="8" x2="16" y2="8"/>
                    <line x1="8" y1="12" x2="16" y2="12"/>
                </svg>
            </div>
            <h3>Belum Ada Struk Lunas</h3>
            <p>Struk pembayaran resmi akan muncul otomatis setelah transaksi diselesaikan di kasir PetCare.</p>
            <a href="booking.php" class="sh-btn sh-btn-primary sh-btn-sm">Buat Reservasi</a>
        </div>
    <?php endif; ?>
</section>

<?php
$script = <<<'JS'
<script>
(function () {
    const tabs = Array.from(document.querySelectorAll('[data-rtab]'));
    const panels = Array.from(document.querySelectorAll('[data-rpanel]'));

    function switchTab(key) {
        tabs.forEach((t) => {
            const active = t.dataset.rtab === key;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => { p.hidden = p.dataset.rpanel !== key; });
    }

    tabs.forEach((t, idx) => {
        t.addEventListener('click', () => switchTab(t.dataset.rtab));
        t.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                const next = e.key === 'ArrowRight'
                    ? (idx + 1) % tabs.length
                    : (idx - 1 + tabs.length) % tabs.length;
                tabs[next].focus();
                switchTab(tabs[next].dataset.rtab);
            }
        });
    });
})();
</script>
JS;
portal_render_shell_end($script);
?>
