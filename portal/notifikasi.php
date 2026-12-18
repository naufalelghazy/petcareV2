<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/PemeriksaanDokter.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customer_id = (int)$_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['portal_notif_read_at'] = time();
    }
    header('Location: notifikasi.php');
    exit();
}

$customerModel = new Customer($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);
$dokterModel = new PemeriksaanDokter($db);

$my_pets = $customerModel->getPets($customer_id);
$groomings = $groomingModel->getTrackByCustomer($customer_id);
$stays = $inapModel->getCustomerBookings($customer_id);

$readAt = (int)($_SESSION['portal_notif_read_at'] ?? 0);
$latest = [];
$previous = [];

foreach ($groomings as $g) {
    $status = (string)($g['status_pengerjaan'] ?? '');
    $ts = strtotime($g['waktu_masuk'] ?? 'now') ?: 0;
    $item = [
        'kind' => 'grooming',
        'title' => ($g['nama_hewan'] ?? 'Anabul') . ': ' . ($status ?: 'Antre'),
        'desc' => ($g['nama_layanan'] ?? 'Layanan Grooming') . ' sedang berada di tahap ' . ($status ?: 'Antre') . '.',
        'time' => !empty($g['waktu_masuk']) ? date('d/m/Y H:i', $ts) : '-',
        'cta_label' => 'Lacak Live',
        'cta_href' => 'track.php',
        'cta_primary' => $status !== 'Selesai',
        'unread' => $status !== 'Selesai' && $ts > $readAt,
        'ts' => $ts,
    ];
    if ($status !== 'Selesai') {
        $latest[] = $item;
    } else {
        $previous[] = $item;
    }
}

foreach ($stays as $s) {
    $status = (string)($s['status_inap'] ?? '');
    $ts = strtotime($s['tgl_masuk'] ?? 'now') ?: 0;
    $isActive = in_array($status, ['Booking', 'Check-In'], true);
    $item = [
        'kind' => 'hotel',
        'title' => 'Pet Hotel: ' . ($s['nama_hewan'] ?? 'Anabul') . ' (' . $status . ')',
        'desc' => 'Kamar ' . ($s['nomor_kandang'] ?? '-') . ' (' . ($s['ukuran'] ?? '-') . ').',
        'time' => !empty($s['tgl_masuk']) ? date('d/m/Y H:i', $ts) : '-',
        'cta_label' => $status === 'Booking' ? 'Lanjut ke Pembayaran' : 'Lihat Booking',
        'cta_href' => $status === 'Booking' ? 'pembayaran.php?tipe=hotel&id=' . (int)$s['id_inap'] : 'riwayat.php',
        'cta_primary' => $status === 'Booking',
        'unread' => $isActive && $ts > $readAt,
        'ts' => $ts,
    ];
    if ($isActive) {
        $latest[] = $item;
    } else {
        $previous[] = $item;
    }
}

foreach ($my_pets as $p) {
    foreach ($dokterModel->getByPet((int)$p['id_hewan']) as $v) {
        $status = (string)($v['status_pemeriksaan'] ?? '');
        $ts = strtotime($v['tgl_pemeriksaan'] ?? 'now') ?: 0;
        $item = [
            'kind' => 'dokter',
            'title' => 'Klinik: ' . ($p['nama_hewan'] ?? 'Anabul') . ' (' . $status . ')',
            'desc' => !empty($v['diagnosa']) ? 'Diagnosa: ' . $v['diagnosa'] : ($v['keluhan'] ?? 'Pemeriksaan dokter hewan.'),
            'time' => !empty($v['tgl_pemeriksaan']) ? date('d/m/Y H:i', $ts) : '-',
            'cta_label' => 'Detail Anabul',
            'cta_href' => 'pet_detail.php?id=' . (int)$p['id_hewan'],
            'cta_primary' => false,
            'unread' => $status !== 'Selesai' && $ts > $readAt,
            'ts' => $ts,
        ];
        if ($status !== 'Selesai') {
            $latest[] = $item;
        } else {
            $previous[] = $item;
        }
    }
}

usort($latest, static fn($a, $b) => $b['ts'] <=> $a['ts']);
usort($previous, static fn($a, $b) => $b['ts'] <=> $a['ts']);

$unreadCount = count(array_filter($latest, static fn($x) => !empty($x['unread'])));
$csrf = csrfToken();

$rightAction = '<form method="POST" style="margin:0;">'
    . '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') . '">'
    . '<input type="hidden" name="action" value="mark_all_read">'
    . '<button type="submit" class="np-read-btn">Tandai Dibaca</button>'
    . '</form>';

portal_render_head('Notifikasi');
portal_render_shell_start('index', 'Notifikasi', [
    'has_active_alert' => $unreadCount > 0,
    'right_action_html' => $rightAction,
]);
?>
<style>
    .np-read-btn {
        border: none;
        border-radius: 9999px;
        background: #E0F2FE;
        color: #0369A1;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        padding: 7px 12px;
        cursor: pointer;
        white-space: nowrap;
    }
    .np-section { margin-bottom: 22px; }
    .np-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }
    .np-head h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #0F172A;
    }
    .np-count-pill {
        border-radius: 9999px;
        background: #FEF2F2;
        color: #B91C1C;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
    }
    .np-stack { display: grid; gap: 12px; }
    .np-card {
        border-radius: 20px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 16px;
        display: grid;
        gap: 12px;
    }
    .np-card--unread {
        background: #F0F9FF;
        border-color: #BAE6FD;
    }
    .np-card-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .np-icon {
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: #E0F2FE;
        color: #0277A8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .np-icon--prev {
        background: #ECFDF5;
        color: #047857;
    }
    .np-icon--muted {
        background: #F1F5F9;
        color: #475569;
    }
    .np-body { min-width: 0; flex: 1; }
    .np-title {
        margin: 0 0 3px;
        font-size: 14.5px;
        font-weight: 600;
        color: #0F172A;
    }
    .np-desc {
        margin: 0 0 4px;
        font-size: 13px;
        line-height: 1.45;
        color: #475569;
    }
    .np-time {
        font-size: 11.5px;
        color: #64748B;
        font-variant-numeric: tabular-nums;
    }
    .np-cta {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        border-radius: 9999px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        background: #FFFFFF;
        color: #0277A8;
        border: 1px solid #BAE6FD;
    }
    .np-cta--primary {
        background: #0277A8;
        color: #FFFFFF;
        border-color: #0277A8;
    }
    .np-empty {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        padding: 28px 18px;
        text-align: center;
        color: #64748B;
        font-size: 13.5px;
    }
</style>

<section class="np-section" aria-label="Notifikasi terbaru">
    <div class="np-head">
        <h2>Terbaru</h2>
        <?php if ($unreadCount > 0): ?>
            <span class="np-count-pill"><?php echo $unreadCount; ?> baru</span>
        <?php endif; ?>
    </div>

    <?php if (empty($latest)): ?>
        <div class="np-empty">Belum ada aktivitas layanan aktif saat ini.</div>
    <?php else: ?>
        <div class="np-stack">
            <?php foreach ($latest as $n): ?>
                <article class="np-card<?php echo !empty($n['unread']) ? ' np-card--unread' : ''; ?>">
                    <div class="np-card-row">
                        <span class="np-icon" aria-hidden="true">
                            <?php if ($n['kind'] === 'hotel'): ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg>
                            <?php elseif ($n['kind'] === 'dokter'): ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
                            <?php else: ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                            <?php endif; ?>
                        </span>
                        <div class="np-body">
                            <h3 class="np-title"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="np-desc"><?php echo htmlspecialchars($n['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <span class="np-time"><?php echo htmlspecialchars($n['time'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                    <a href="<?php echo htmlspecialchars($n['cta_href'], ENT_QUOTES, 'UTF-8'); ?>" class="np-cta<?php echo !empty($n['cta_primary']) ? ' np-cta--primary' : ''; ?>">
                        <?php echo htmlspecialchars($n['cta_label'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="np-section" aria-label="Notifikasi sebelumnya">
    <div class="np-head">
        <h2>Sebelumnya</h2>
    </div>

    <?php if (empty($previous)): ?>
        <div class="np-empty">Belum ada riwayat notifikasi sebelumnya.</div>
    <?php else: ?>
        <div class="np-stack">
            <?php foreach (array_slice($previous, 0, 10) as $idx => $n): ?>
                <article class="np-card">
                    <div class="np-card-row">
                        <span class="np-icon <?php echo $idx % 2 === 0 ? 'np-icon--prev' : 'np-icon--muted'; ?>" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div class="np-body">
                            <h3 class="np-title"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="np-desc"><?php echo htmlspecialchars($n['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <span class="np-time"><?php echo htmlspecialchars($n['time'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php portal_render_shell_end(); ?>
