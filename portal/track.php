<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$groomingModel = new Grooming($db);

$customer_id = (int)$_SESSION['customer_id'];
$filter_pet_id = (int)($_GET['pet_id'] ?? 0);
$groomings = $groomingModel->getTrackByCustomer($customer_id);

if ($filter_pet_id > 0) {
    $filtered = array_values(array_filter($groomings, function ($g) use ($filter_pet_id) {
        return (int)($g['id_hewan'] ?? 0) === $filter_pet_id;
    }));
    if (!empty($filtered)) {
        $groomings = $filtered;
    }
}

$steps = [
    'Antre' => ['num' => '1', 'label' => 'Antre', 'desc' => 'Terdaftar dan menunggu bilik salon'],
    'Mandi' => ['num' => '2', 'label' => 'Mandi', 'desc' => 'Pembersihan bulu dan perawatan shampo'],
    'Pengeringan' => ['num' => '3', 'label' => 'Pengeringan', 'desc' => 'Blower hangat dan penyisiran bulu'],
    'Siap_Ambil' => ['num' => '4', 'label' => 'Siap Ambil', 'desc' => 'Anabul wangi dan siap dijemput'],
    'Selesai' => ['num' => '5', 'label' => 'Selesai', 'desc' => 'Anabul telah pulang bersama pemilik'],
];

function getStepIndex($status) {
    $order = ['Antre' => 0, 'Mandi' => 1, 'Pengeringan' => 2, 'Siap_Ambil' => 3, 'Selesai' => 4];
    return $order[$status] ?? 0;
}

portal_render_head('Lacak Grooming');
portal_render_shell_start('track', 'Lacak Grooming');
?>

<?php if (!empty($groomings) || $filter_pet_id > 0): ?>
<div class="mp-list-row" id="liveTrackContainer">
    <?php if (!empty($groomings)): ?>
    <span class="sh-badge sh-badge-success">
        <span class="sh-live-dot" aria-hidden="true"></span>
        Update otomatis tiap 8 detik
    </span>
    <?php else: ?>
    <span></span>
    <?php endif; ?>
    <?php if ($filter_pet_id > 0): ?>
        <a href="track.php" class="mp-sec-link">Lihat Semua</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($groomings)): ?>
    <div class="mp-list-stack">
        <?php foreach ($groomings as $g):
            $curIdx = getStepIndex($g['status_pengerjaan']);
            $isReady = ($g['status_pengerjaan'] === 'Siap_Ambil');
            $isDone = ($g['status_pengerjaan'] === 'Selesai');
            $badgeCls = $isReady ? 'sh-badge-success' : ($isDone ? 'sh-badge-secondary' : 'sh-badge-primary');
            $petAvatar = portal_pet_avatar($g['spesies'] ?? '', $g['ras'] ?? '');
        ?>
            <article class="sh-card" <?php echo $isReady ? 'style="border-color: var(--success);"' : ''; ?>>
                <div class="sh-card-header">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1;">
                        <div class="mp-pet-avatar-box" style="width: 56px; height: 56px; border-radius: 12px;">
                            <img
                                src="<?php echo htmlspecialchars($petAvatar, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($g['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                                loading="lazy"
                            >
                        </div>
                        <div style="min-width: 0; flex: 1;">
                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <h2 class="sh-card-title"><?php echo htmlspecialchars($g['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                <span class="sh-badge sh-badge-secondary"><?php echo htmlspecialchars($g['spesies'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <p class="sh-card-desc"><?php echo htmlspecialchars($g['nama_layanan'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                    <span class="sh-badge <?php echo $badgeCls; ?>">
                        <?php echo $isReady ? 'Siap Jemput' : htmlspecialchars(str_replace('_', ' ', $g['status_pengerjaan']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>

                <div class="sh-card-content">
                    <div class="mp-stepper" role="list" aria-label="Tahap pengerjaan grooming">
                        <?php
                        $stepKeys = array_keys($steps);
                        $activeStepInfo = $steps[$g['status_pengerjaan']] ?? $steps['Antre'];
                        foreach ($stepKeys as $idx => $stKey):
                            $info = $steps[$stKey];
                            $cls = $idx < $curIdx ? 'is-done' : ($idx === $curIdx ? 'is-active' : '');
                        ?>
                            <div class="mp-step <?php echo $cls; ?>" role="listitem">
                                <span class="mp-step-dot" aria-hidden="true">
                                    <?php if ($idx < $curIdx): ?>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    <?php else: ?>
                                        <?php echo $info['num']; ?>
                                    <?php endif; ?>
                                </span>
                                <span class="mp-step-label"><?php echo $info['label']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mp-step-active-desc">
                        <strong><?php echo htmlspecialchars($activeStepInfo['label'], ENT_QUOTES, 'UTF-8'); ?>:</strong>
                        <?php echo htmlspecialchars($activeStepInfo['desc'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                    <div class="sh-note-box" style="display: flex; flex-direction: column; gap: 4px;">
                        <span>Masuk: <strong class="mono"><?php echo formatTanggalWaktu($g['waktu_masuk']); ?></strong></span>
                        <?php if (!empty($g['waktu_selesai'])): ?>
                            <span>Selesai: <strong class="mono"><?php echo formatTanggalWaktu($g['waktu_selesai']); ?></strong></span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($g['catatan_kondisi'])): ?>
                        <div class="sh-note-box" style="margin-top: 8px; background: var(--primary-softer); border-color: #BAE6FD; color: var(--primary-hover);">
                            Catatan: <?php echo htmlspecialchars($g['catatan_kondisi'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="sh-empty">
        <div class="sh-empty-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/>
                <polyline points="12 7 12 12 15 15"/>
            </svg>
        </div>
        <h3>Belum Ada Antrean Grooming</h3>
        <p>Saat anabul terdaftar di salon grooming, progres dari Antre hingga Siap Ambil akan tampil langsung di sini.</p>
        <a href="booking.php?tab=grooming" class="sh-btn sh-btn-primary sh-btn-sm">Booking Grooming</a>
    </div>
<?php endif; ?>

<?php
$script = '<script src="../assets/js/tracker.js"></script><script>initLiveTracker(8000);</script>';
portal_render_shell_end($script);
?>
