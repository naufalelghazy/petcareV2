<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/PemeriksaanDokter.php';
require_once __DIR__ . '/layout_shell.php';

// Handle Portal Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['customer_id'], $_SESSION['customer_nama'], $_SESSION['customer_telepon']);
    header('Location: ../login.php');
    exit();
}

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);
$dokterModel = new PemeriksaanDokter($db);

$customer_id = (int)$_SESSION['customer_id'];
$my_pets = $customerModel->getPets($customer_id);
$active_groomings = $groomingModel->getTrackByCustomer($customer_id);
$active_stays = $inapModel->getCustomerBookings($customer_id);

$ongoingGroomings = array_values(array_filter($active_groomings, function ($g) {
    return ($g['status_pengerjaan'] ?? '') !== 'Selesai';
}));

$ongoingStays = array_values(array_filter($active_stays, function ($s) {
    return in_array($s['status_inap'] ?? '', ['Booking', 'Check-In'], true);
}));

$ongoingVets = [];
foreach ($my_pets as $p) {
    foreach ($dokterModel->getByPet((int)$p['id_hewan']) as $v) {
        if (($v['status_pemeriksaan'] ?? '') !== 'Selesai') {
            $v['nama_hewan'] = $p['nama_hewan'];
            $ongoingVets[] = $v;
        }
    }
}

// Map pet active status for horizontal pet cards
$petActiveMap = [];
foreach ($ongoingGroomings as $g) {
    $petActiveMap[(int)($g['id_hewan'] ?? 0)] = ['label' => 'Grooming', 'cls' => 'sh-badge-primary'];
}
foreach ($ongoingStays as $s) {
    $pid = (int)($s['id_hewan'] ?? 0);
    if (!isset($petActiveMap[$pid])) {
        $petActiveMap[$pid] = ['label' => 'Pet Hotel', 'cls' => 'sh-badge-primary'];
    }
}

$hasActiveAlert = !empty($ongoingGroomings) || !empty($ongoingStays) || !empty($ongoingVets);

portal_render_head('Beranda Portal Pelanggan');
portal_render_shell_start('index', 'Beranda', ['has_active_alert' => $hasActiveAlert]);
?>

<!-- 4-Column Quick Service Tiles -->
<section aria-label="Akses cepat layanan">
    <div class="mp-quick-grid" id="mp-quick-grid">
        <a href="booking.php?tab=dokter" class="mp-quick-tile" data-search-item="dokter konsultasi klinik vaksin pemeriksaan">
            <span class="mp-quick-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/>
                    <path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/>
                    <circle cx="20" cy="10" r="2"/>
                </svg>
            </span>
            <span class="mp-quick-label">Dokter</span>
        </a>

        <a href="booking.php?tab=grooming" class="mp-quick-tile" data-search-item="grooming salon mandi spa bulu potong kuku">
            <span class="mp-quick-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="6" cy="6" r="3"/>
                    <circle cx="6" cy="18" r="3"/>
                    <line x1="20" y1="4" x2="8.12" y2="15.88"/>
                    <line x1="14.47" y1="14.48" x2="20" y2="20"/>
                    <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                </svg>
            </span>
            <span class="mp-quick-label">Grooming</span>
        </a>

        <a href="booking.php?tab=hotel" class="mp-quick-tile" data-search-item="hotel inap kandang penitipan kamar ac">
            <span class="mp-quick-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 10.5L12 3l9 7.5"/>
                    <path d="M5 9.5V20h14V9.5"/>
                    <path d="M9 20v-5a3 3 0 0 1 6 0v5"/>
                </svg>
            </span>
            <span class="mp-quick-label">Pet Hotel</span>
        </a>

        <a href="track.php" class="mp-quick-tile" data-search-item="lacak tracker live status grooming antrean">
            <span class="mp-quick-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <polyline points="12 7 12 12 15.5 14"/>
                </svg>
            </span>
            <span class="mp-quick-label">Lacak Live</span>
        </a>
    </div>
</section>

<!-- Featured Primary Card: Jadwal Aktif (Reference Centerpiece) -->
<section aria-label="Jadwal aktif">
    <div class="mp-sec-head">
        <h2 class="mp-sec-title">Jadwal Aktif</h2>
        <a href="<?php echo !empty($ongoingGroomings) ? 'track.php' : 'booking.php'; ?>" class="mp-sec-link">Lihat Semua</a>
    </div>

    <?php if (!empty($ongoingGroomings)):
        $g = $ongoingGroomings[0];
        $statusLabel = str_replace('_', ' ', $g['status_pengerjaan']);
    ?>
        <a href="track.php" class="mp-featured-card">
            <div class="mp-featured-top">
                <img src="../assets/images/grooming_spa_pet.jpg" alt="Salon grooming PetCare" class="mp-featured-thumb">
                <div class="mp-featured-info">
                    <h3 class="mp-featured-title"><?php echo htmlspecialchars($g['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mp-featured-sub"><?php echo htmlspecialchars($g['nama_layanan'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mp-featured-meta">Tahap: <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <div class="mp-featured-strip">
                <span class="mp-strip-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span class="mono"><?php echo formatTanggalWaktu($g['waktu_masuk']); ?></span>
                </span>
                <span class="mp-strip-item">
                    <span>Pantau Live</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                </span>
            </div>
        </a>
    <?php elseif (!empty($ongoingStays)):
        $stay = $ongoingStays[0];
    ?>
        <a href="booking.php?tab=hotel" class="mp-featured-card">
            <div class="mp-featured-top">
                <img src="../assets/images/hotel_room_luxury.jpg" alt="Kamar Pet Hotel PetCare" class="mp-featured-thumb">
                <div class="mp-featured-info">
                    <h3 class="mp-featured-title"><?php echo htmlspecialchars($stay['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mp-featured-sub">Pet Hotel Kamar <?php echo htmlspecialchars($stay['nomor_kandang'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($stay['ukuran'], ENT_QUOTES, 'UTF-8'); ?>)</p>
                    <p class="mp-featured-meta">Status: <?php echo htmlspecialchars($stay['status_inap'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <div class="mp-featured-strip">
                <span class="mp-strip-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span class="mono"><?php echo formatTanggal($stay['tgl_masuk']); ?></span>
                </span>
                <span class="mp-strip-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 14"/>
                    </svg>
                    <span class="mono">s/d <?php echo formatTanggal($stay['tgl_estimasi_keluar']); ?></span>
                </span>
            </div>
        </a>
    <?php elseif (!empty($ongoingVets)):
        $vet = $ongoingVets[0];
    ?>
        <a href="booking.php?tab=dokter" class="mp-featured-card">
            <div class="mp-featured-top">
                <img src="../assets/images/hero_pet_care.jpg" alt="Klinik dokter hewan PetCare" class="mp-featured-thumb">
                <div class="mp-featured-info">
                    <h3 class="mp-featured-title"><?php echo htmlspecialchars($vet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mp-featured-sub">Konsultasi Dokter Hewan</p>
                    <p class="mp-featured-meta">Status: <?php echo htmlspecialchars($vet['status_pemeriksaan'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <div class="mp-featured-strip">
                <span class="mp-strip-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span class="mono"><?php echo formatTanggalWaktu($vet['tgl_pemeriksaan']); ?></span>
                </span>
                <span class="mp-strip-item">
                    <span>Detail Jadwal</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                </span>
            </div>
        </a>
    <?php else: ?>
        <a href="booking.php" class="mp-featured-card">
            <div class="mp-featured-top">
                <img src="../assets/images/hero_pet_care.jpg" alt="Layanan PetCare" class="mp-featured-thumb">
                <div class="mp-featured-info">
                    <h3 class="mp-featured-title">Belum Ada Jadwal Aktif</h3>
                    <p class="mp-featured-sub">Pesan salon grooming, pet hotel, atau dokter hewan.</p>
                    <p class="mp-featured-meta"><?php echo count($my_pets); ?> anabul terdaftar pada akun Anda</p>
                </div>
            </div>
            <div class="mp-featured-strip">
                <span class="mp-strip-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span>Booking Online Cepat</span>
                </span>
                <span class="mp-strip-item">
                    <span>Buat Jadwal</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                </span>
            </div>
        </a>
    <?php endif; ?>
</section>

<!-- Horizontal Scrollable My Pets (Reference Bottom Left: Buddy & Milo) -->
<section aria-label="Anabul terdaftar">
    <div class="mp-sec-head">
        <h2 class="mp-sec-title">Anabul Saya</h2>
        <a href="my_pets.php" class="mp-sec-link">Lihat Semua</a>
    </div>

    <?php if (!empty($my_pets)): ?>
        <div class="mp-hscroll" id="mp-pets-scroll">
            <?php foreach ($my_pets as $pet):
                $pid = (int)$pet['id_hewan'];
                $hasAllergy = petcareHasRealAllergy($pet['catatan_alergi'] ?? '');
                if (isset($petActiveMap[$pid])) {
                    $statusBadge = $petActiveMap[$pid];
                } elseif ($hasAllergy) {
                    $statusBadge = ['label' => 'Ada Alergi', 'cls' => 'sh-badge-destructive'];
                } else {
                    $statusBadge = ['label' => 'Terdaftar', 'cls' => 'sh-badge-success'];
                }
                $searchKeywords = strtolower(trim(($pet['nama_hewan'] ?? '') . ' ' . ($pet['spesies'] ?? '') . ' ' . ($pet['ras'] ?? '')));
            ?>
                <article class="mp-pet-mini" data-search-item="<?php echo htmlspecialchars($searchKeywords, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="mp-pet-mini-top">
                        <div class="mp-pet-avatar-box">
                            <img
                                src="<?php echo htmlspecialchars(portal_pet_avatar($pet['spesies'] ?? '', $pet['ras'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                                loading="lazy"
                            >
                        </div>

                        <div class="mp-pet-mini-body">
                            <h3 class="mp-pet-mini-name"><?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="mp-pet-mini-breed"><?php echo htmlspecialchars($pet['ras'] ?: 'Mix / Domestik', ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="mp-pet-mini-meta mono">
                                <?php echo $pet['berat_badan'] ? htmlspecialchars($pet['berat_badan'], ENT_QUOTES, 'UTF-8') . ' kg' : htmlspecialchars($pet['spesies'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <span class="sh-badge <?php echo $statusBadge['cls']; ?>"><?php echo htmlspecialchars($statusBadge['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>

                    <div class="mp-pet-mini-actions">
                        <a href="track.php?pet_id=<?php echo $pid; ?>" class="sh-btn sh-btn-outline sh-btn-sm" style="flex: 1;">Lihat Status</a>
                        <a href="booking.php?pet_id=<?php echo $pid; ?>" class="mp-circle-cta" aria-label="Booking layanan untuk <?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="sh-empty">
            <div class="sh-empty-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                    <circle cx="8" cy="8.5" r="2.2"/>
                    <circle cx="16" cy="8.5" r="2.2"/>
                    <circle cx="5.2" cy="13.5" r="1.9"/>
                    <circle cx="18.8" cy="13.5" r="1.9"/>
                    <path d="M12 11.2c-2.7 0-4.7 2.2-4.7 4.7 0 2 1.4 3.1 3 3.1.9 0 1.3-.3 1.7-.3s.8.3 1.7.3c1.6 0 3-1.1 3-3.1 0-2.5-2-4.7-4.7-4.7z"/>
                </svg>
            </div>
            <h3>Belum Ada Anabul</h3>
            <p>Tambahkan profil anabul Anda agar booking layanan dan catatan alergi tersimpan otomatis.</p>
            <a href="my_pets.php" class="sh-btn sh-btn-primary sh-btn-sm">+ Tambah Anabul</a>
        </div>
    <?php endif; ?>
</section>

<?php
portal_render_shell_end();
?>
