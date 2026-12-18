<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/PemeriksaanDokter.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$hewanModel = new Hewan($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);
$dokterModel = new PemeriksaanDokter($db);

$customer_id = (int)$_SESSION['customer_id'];
$pet_id = (int)($_GET['id'] ?? 0);
$pet = $pet_id > 0 ? $hewanModel->readOne($pet_id) : false;

if (!$pet || (int)($pet['id_customer'] ?? 0) !== $customer_id) {
    http_response_code(404);
    portal_render_head('Detail Anabul');
    portal_render_shell_start('my_pets', 'Detail Anabul');
    echo '<div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:24px;padding:32px 18px;text-align:center;">';
    echo '<h2 style="margin:0 0 8px;font-size:18px;color:#0F172A;">Profil anabul tidak ditemukan</h2>';
    echo '<p style="margin:0 0 18px;font-size:13.5px;color:#475569;">Data anabul tidak tersedia atau bukan milik akun Anda.</p>';
    echo '<a href="my_pets.php" style="display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 22px;border-radius:9999px;background:#0277A8;color:#FFFFFF;text-decoration:none;font-weight:600;font-size:13.5px;">Kembali ke Anabul Saya</a>';
    echo '</div>';
    portal_render_shell_end();
    exit();
}

$avatar = portal_pet_avatar($pet['spesies'] ?? '', $pet['ras'] ?? '');
$hasAllergy = petcareHasRealAllergy($pet['catatan_alergi'] ?? '');
$birthText = !empty($pet['tanggal_lahir']) ? date('d/m/Y', strtotime($pet['tanggal_lahir'])) : '-';
$weightText = !empty($pet['berat_badan']) ? number_format((float)$pet['berat_badan'], 2, ',', '.') . ' kg' : '-';

$activeSchedules = [];
foreach ($groomingModel->getTrackByCustomer($customer_id) as $g) {
    if ((int)($g['id_hewan'] ?? 0) === $pet_id && ($g['status_pengerjaan'] ?? '') !== 'Selesai') {
        $activeSchedules[] = [
            'title' => $g['nama_layanan'] ?? 'Salon Grooming',
            'sub' => 'Tahap: ' . ($g['status_pengerjaan'] ?? 'Antre'),
            'time' => !empty($g['waktu_masuk']) ? date('d/m/Y H:i', strtotime($g['waktu_masuk'])) : '-',
            'cta' => 'Lacak',
            'href' => 'track.php',
        ];
    }
}
foreach ($inapModel->getCustomerBookings($customer_id) as $s) {
    if ((int)($s['id_hewan'] ?? 0) === $pet_id && in_array($s['status_inap'] ?? '', ['Booking', 'Check-In'], true)) {
        $activeSchedules[] = [
            'title' => 'Pet Hotel • Kamar ' . ($s['nomor_kandang'] ?? '-'),
            'sub' => 'Status: ' . ($s['status_inap'] ?? '-'),
            'time' => !empty($s['tgl_masuk']) ? date('d/m/Y H:i', strtotime($s['tgl_masuk'])) : '-',
            'cta' => $s['status_inap'] === 'Booking' ? 'Bayar' : 'Detail',
            'href' => $s['status_inap'] === 'Booking' ? 'pembayaran.php?tipe=hotel&id=' . (int)$s['id_inap'] : 'riwayat.php',
        ];
    }
}

$medicalHistory = $dokterModel->getByPet($pet_id);

portal_render_head('Detail ' . ($pet['nama_hewan'] ?? 'Anabul'));
portal_render_shell_start('my_pets', 'Detail Anabul', [
    'right_action_html' => '<a href="my_pets.php" class="pd-edit-pill">Edit Profil</a>',
]);
?>
<style>
    .pd-edit-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 9999px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        color: #0F172A;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 12px;
        text-decoration: none;
        white-space: nowrap;
    }
    .pd-card {
        border-radius: 24px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 18px;
        margin-bottom: 18px;
        display: grid;
        gap: 14px;
    }
    .pd-identity {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .pd-avatar {
        width: 80px;
        height: 80px;
        border-radius: 16px;
        background: #E0F2FE;
        border: 1px solid #BAE6FD;
        object-fit: cover;
        flex-shrink: 0;
    }
    .pd-name {
        margin: 0 0 4px;
        font-size: 20px;
        font-weight: 700;
        color: #0F172A;
    }
    .pd-meta {
        margin: 0;
        font-size: 13px;
        color: #475569;
        line-height: 1.45;
    }
    .pd-allergy {
        border-radius: 16px;
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #B91C1C;
        padding: 12px 14px;
        font-size: 13px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.45;
    }
    .pd-note {
        font-size: 13px;
        color: #475569;
        margin: 0;
        line-height: 1.45;
    }
    .pd-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .pd-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        border-radius: 9999px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        color: #0F172A;
    }
    .pd-btn--primary {
        background: #0277A8;
        border-color: #0277A8;
        color: #FFFFFF;
    }
    .pd-sec-title {
        margin: 0 0 12px;
        font-size: 17px;
        font-weight: 600;
        color: #0F172A;
    }
    .pd-active-card {
        border-radius: 20px;
        background: #F0F9FF;
        border: 1px solid #BAE6FD;
        padding: 16px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .pd-active-card h3 {
        margin: 0 0 2px;
        font-size: 14.5px;
        font-weight: 600;
        color: #0F172A;
    }
    .pd-active-card p {
        margin: 0;
        font-size: 12.5px;
        color: #475569;
    }
    .pd-active-cta {
        border-radius: 9999px;
        background: #0277A8;
        color: #FFFFFF;
        font-size: 12px;
        font-weight: 600;
        padding: 7px 14px;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pd-med-card {
        border-radius: 20px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 16px;
        margin-bottom: 10px;
        display: grid;
        gap: 6px;
    }
    .pd-med-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .pd-med-badge {
        border-radius: 9999px;
        background: #E0F2FE;
        color: #0369A1;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
    }
    .pd-med-badge--done { background: #ECFDF5; color: #047857; }
    .pd-empty {
        border-radius: 20px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        padding: 20px 16px;
        text-align: center;
        font-size: 13px;
        color: #64748B;
        margin-bottom: 16px;
    }
</style>

<section class="pd-card" aria-label="Identitas anabul">
    <div class="pd-identity">
        <img src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>" class="pd-avatar">
        <div style="min-width: 0;">
            <h2 class="pd-name"><?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="pd-meta"><?php echo htmlspecialchars($pet['spesies'], ENT_QUOTES, 'UTF-8'); ?> &bull; <?php echo htmlspecialchars($pet['ras'] ?: 'Mix', ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="pd-meta" style="font-variant-numeric: tabular-nums;">Berat: <?php echo $weightText; ?> &bull; Lahir: <?php echo $birthText; ?></p>
        </div>
    </div>

    <?php if ($hasAllergy): ?>
        <div class="pd-allergy">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <span><strong>Alergi:</strong> <?php echo htmlspecialchars($pet['catatan_alergi'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty(trim((string)($pet['catatan_kebiasaan'] ?? '')))): ?>
        <p class="pd-note"><strong>Catatan:</strong> <?php echo htmlspecialchars($pet['catatan_kebiasaan'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <div class="pd-actions">
        <a href="booking.php?pet_id=<?php echo $pet_id; ?>" class="pd-btn pd-btn--primary">Booking Layanan</a>
        <a href="track.php" class="pd-btn">Lacak Live</a>
    </div>
</section>

<section aria-label="Jadwal aktif">
    <h2 class="pd-sec-title">Jadwal Aktif</h2>
    <?php if (empty($activeSchedules)): ?>
        <div class="pd-empty">Belum ada jadwal aktif untuk <?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>.</div>
    <?php else: ?>
        <?php foreach ($activeSchedules as $sch): ?>
            <article class="pd-active-card">
                <div>
                    <h3><?php echo htmlspecialchars($sch['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo htmlspecialchars($sch['sub'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p style="font-variant-numeric: tabular-nums; margin-top:2px;"><?php echo htmlspecialchars($sch['time'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <a href="<?php echo htmlspecialchars($sch['href'], ENT_QUOTES, 'UTF-8'); ?>" class="pd-active-cta"><?php echo htmlspecialchars($sch['cta'], ENT_QUOTES, 'UTF-8'); ?></a>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<section style="margin-top: 18px;" aria-label="Riwayat vaksin dan medis">
    <h2 class="pd-sec-title">Riwayat Vaksin &amp; Medis</h2>
    <?php if (empty($medicalHistory)): ?>
        <div class="pd-empty">Belum ada rekam medis yang tercatat.</div>
    <?php else: ?>
        <?php foreach ($medicalHistory as $med):
            $isDone = ($med['status_pemeriksaan'] ?? '') === 'Selesai';
        ?>
            <article class="pd-med-card">
                <div class="pd-med-top">
                    <span style="font-size:12px; color:#64748B; font-variant-numeric: tabular-nums;">
                        <?php echo !empty($med['tgl_pemeriksaan']) ? date('d/m/Y H:i', strtotime($med['tgl_pemeriksaan'])) : '-'; ?>
                    </span>
                    <span class="pd-med-badge<?php echo $isDone ? ' pd-med-badge--done' : ''; ?>">
                        <?php echo htmlspecialchars($med['status_pemeriksaan'] ?? 'Menunggu', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>
                <div style="font-size:14.5px; font-weight:600; color:#0F172A;">
                    <?php echo htmlspecialchars(!empty($med['diagnosa']) ? $med['diagnosa'] : ($med['keluhan'] ?? 'Pemeriksaan Rutin'), ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <?php if (!empty($med['tindakan_terapi'])): ?>
                    <div style="font-size:13px; color:#475569;">Terapi: <?php echo htmlspecialchars($med['tindakan_terapi'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if (!empty($med['resep_obat'])): ?>
                    <div style="font-size:12.5px; color:#64748B;">Resep: <?php echo htmlspecialchars($med['resep_obat'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php portal_render_shell_end(); ?>
