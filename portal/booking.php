<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/Kandang.php';
require_once dirname(__DIR__) . '/models/Barang.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);
$inapModel = new Inap($db);
$kandangModel = new Kandang($db);
$barangModel = new Barang($db);
$groomingModel = new Grooming($db);

$customer_id = (int)$_SESSION['customer_id'];
$preselected_pet = (int)($_GET['pet_id'] ?? 0);
$active_tab = in_array($_POST['booking_type'] ?? ($_GET['tab'] ?? 'hotel'), ['hotel', 'grooming', 'dokter'], true)
    ? ($_POST['booking_type'] ?? ($_GET['tab'] ?? 'hotel'))
    : 'hotel';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $message_type = 'destructive';
    } else {
        $booking_type = $_POST['booking_type'] ?? 'hotel';
        $id_hewan = (int)($_POST['id_hewan'] ?? 0);

        // Verifikasi kepemilikan hewan (cegah IDOR)
        $pet = $hewanModel->readOne($id_hewan);
        if (!$pet || (int)$pet['id_customer'] !== $customer_id) {
            $message = 'Anabul yang dipilih tidak valid untuk akun Anda.';
            $message_type = 'destructive';
        } elseif ($booking_type === 'hotel') {
            $ukuran_kamar = trim($_POST['ukuran_kamar'] ?? '');
            $id_kandang = (int)($_POST['id_kandang'] ?? 0);
            if ($ukuran_kamar !== '') {
                $id_kandang = 0;
                foreach ($kandangModel->readAll(true)->fetchAll(PDO::FETCH_ASSOC) as $availCage) {
                    if (strcasecmp($availCage['ukuran'] ?? '', $ukuran_kamar) === 0) {
                        $id_kandang = (int)$availCage['id_kandang'];
                        break;
                    }
                }
            }
            $tgl_masuk = $_POST['tgl_masuk'] ?? '';
            $tgl_estimasi = $_POST['tgl_estimasi_keluar'] ?? '';
            $opsi_pakan = ($_POST['opsi_pakan'] ?? '') === 'Disediakan_Toko' ? 'Disediakan_Toko' : 'Bawa_Mandiri';

            if ($id_kandang <= 0) {
                $message = 'Kamar tipe tersebut sedang penuh. Silakan pilih tipe kamar lain.';
                $message_type = 'destructive';
            } else {
                $id = $inapModel->createBooking([
                    'id_hewan' => $id_hewan,
                    'id_kandang' => $id_kandang,
                    'tgl_masuk' => $tgl_masuk,
                    'tgl_estimasi_keluar' => $tgl_estimasi,
                    'opsi_pakan' => $opsi_pakan,
                    'uang_muka_dp' => 0,
                    'status_inap' => 'Booking',
                ]);

                if ($id) {
                    header('Location: booking_berhasil.php?tipe=hotel&id=' . (int)$id);
                    exit();
                } else {
                    $message = 'Gagal mengajukan reservasi kamar.';
                    $message_type = 'destructive';
                }
            }
        } elseif ($booking_type === 'grooming') {
            $id_layanan = (int)($_POST['id_barang_layanan'] ?? 0);
            $catatan = trim($_POST['catatan_kondisi'] ?? '');

            $queueId = $groomingModel->createQueue([
                'id_hewan' => $id_hewan,
                'id_barang_layanan' => $id_layanan,
                'status_pengerjaan' => 'Antre',
                'catatan_kondisi' => $catatan,
            ]);

            if ($queueId) {
                header('Location: booking_berhasil.php?tipe=grooming&id=' . (int)$queueId);
                exit();
            } else {
                $message = 'Gagal mengajukan booking grooming.';
                $message_type = 'destructive';
            }
        } elseif ($booking_type === 'dokter') {
            require_once dirname(__DIR__) . '/models/PemeriksaanDokter.php';
            $dokterModel = new PemeriksaanDokter($db);
            $keluhan = trim($_POST['keluhan'] ?? '');
            $tgl_periksa = !empty($_POST['tgl_pemeriksaan'])
                ? str_replace('T', ' ', $_POST['tgl_pemeriksaan']) . ':00'
                : date('Y-m-d H:i:s');

            if ($keluhan === '') {
                $message = 'Mohon tuliskan keluhan atau alasan kunjungan dokter.';
                $message_type = 'destructive';
            } else {
                $docId = $dokterModel->create([
                    'id_hewan' => $id_hewan,
                    'keluhan' => $keluhan,
                    'tgl_pemeriksaan' => $tgl_periksa,
                    'biaya_pemeriksaan' => 50000.00,
                    'status_pemeriksaan' => 'Menunggu',
                ]);

                if ($docId) {
                    header('Location: booking_berhasil.php?tipe=dokter&id=' . (int)$docId);
                    exit();
                } else {
                    $message = 'Gagal mengajukan konsultasi dokter.';
                    $message_type = 'destructive';
                }
            }
        }
    }
}

$my_pets = $customerModel->getPets($customer_id);
$cages = $kandangModel->readAll(true)->fetchAll(PDO::FETCH_ASSOC);
$tierOrder = ['Small' => 1, 'Medium' => 2, 'Large' => 3, 'VIP' => 4];
$room_tiers = [];
foreach ($cages as $cg) {
    $tier = trim($cg['ukuran'] ?? '');
    if ($tier === '') {
        continue;
    }
    if (!isset($room_tiers[$tier])) {
        $room_tiers[$tier] = [
            'ukuran' => $tier,
            'tarif_per_malam' => (float)$cg['tarif_per_malam'],
            'available_count' => 0,
        ];
    }
    $room_tiers[$tier]['available_count']++;
    if ((float)$cg['tarif_per_malam'] < $room_tiers[$tier]['tarif_per_malam']) {
        $room_tiers[$tier]['tarif_per_malam'] = (float)$cg['tarif_per_malam'];
    }
}
uksort($room_tiers, function ($a, $b) use ($tierOrder) {
    return ($tierOrder[$a] ?? 99) <=> ($tierOrder[$b] ?? 99);
});
$room_tiers = array_values($room_tiers);
$all_services = $barangModel->getServices()->fetchAll(PDO::FETCH_ASSOC);
$grooming_services = array_values(array_filter($all_services, function ($srv) {
    $kode = strtoupper($srv['kode_barang'] ?? '');
    $kat = strtolower($srv['nama_kategori'] ?? '');
    return str_starts_with($kode, 'GRM') || str_contains($kat, 'grooming');
}));
if (empty($grooming_services)) {
    $grooming_services = $all_services;
}
$my_bookings = $inapModel->getCustomerBookings($customer_id);
$token = csrfToken();

$selectedPetObj = null;
foreach ($my_pets as $p) {
    if ((int)$p['id_hewan'] === $preselected_pet) {
        $selectedPetObj = $p;
        break;
    }
}
if (!$selectedPetObj && !empty($my_pets)) {
    $selectedPetObj = $my_pets[0];
}

portal_render_head('Booking Layanan');
portal_render_shell_start('booking', 'Booking Layanan');
?>

<?php if ($message !== ''): ?>
    <div class="sh-alert sh-alert-<?php echo $message_type === 'success' ? 'success' : 'destructive'; ?>" role="status">
        <strong><?php echo $message_type === 'success' ? 'Berhasil:' : 'Perhatian:'; ?></strong>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<?php if (empty($my_pets)): ?>
    <div class="sh-empty">
        <h3>Daftarkan Anabul Dulu</h3>
        <p>Tambahkan profil anabul Anda agar catatan alergi terbaca otomatis saat booking.</p>
        <a href="my_pets.php" class="sh-btn sh-btn-primary">+ Tambah Anabul</a>
    </div>
<?php else: ?>
    <!-- Segmented Mobile Pill Tabs -->
    <div class="sh-tabs-list" role="tablist" aria-label="Pilih jenis layanan">
        <button type="button" role="tab" class="sh-tab-trigger <?php echo $active_tab === 'hotel' ? 'is-active' : ''; ?>" aria-selected="<?php echo $active_tab === 'hotel' ? 'true' : 'false'; ?>" data-btab="hotel">
            Pet Hotel
        </button>
        <button type="button" role="tab" class="sh-tab-trigger <?php echo $active_tab === 'grooming' ? 'is-active' : ''; ?>" aria-selected="<?php echo $active_tab === 'grooming' ? 'true' : 'false'; ?>" data-btab="grooming">
            Grooming
        </button>
        <button type="button" role="tab" class="sh-tab-trigger <?php echo $active_tab === 'dokter' ? 'is-active' : ''; ?>" aria-selected="<?php echo $active_tab === 'dokter' ? 'true' : 'false'; ?>" data-btab="dokter">
            Dokter
        </button>
    </div>

    <!-- Panel 1: Pet Hotel (Visual Card Selector) -->
    <section data-bpanel="hotel" <?php echo $active_tab !== 'hotel' ? 'hidden' : ''; ?>>
        <?php if (empty($cages)): ?>
            <div class="sh-empty">
                <h3>Semua Kamar Sedang Terisi</h3>
                <p>Saat ini belum ada kamar Pet Hotel yang kosong. Silakan cek kembali beberapa saat lagi.</p>
            </div>
        <?php else: ?>
            <form method="POST" class="sh-form" style="gap: 14px;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="booking_type" value="hotel">

                <div class="mp-list-row">
                    <h2 class="mp-grm-heading">Reservasi Pet Hotel</h2>
                    <span style="font-size: 13px; color: var(--muted-foreground);" class="mono"><?php echo count($cages); ?> kamar siap</span>
                </div>

                <!-- Distinct Dark Pet Selector Card -->
                <?php $selectedPetAvatar = portal_pet_avatar($selectedPetObj['spesies'] ?? '', $selectedPetObj['ras'] ?? ''); ?>
                <div class="mp-pet-picker">
                    <span class="mp-pet-picker-avatar">
                        <img src="<?php echo htmlspecialchars($selectedPetAvatar, ENT_QUOTES, 'UTF-8'); ?>" alt="" id="hotel-pet-avatar">
                    </span>
                    <div class="mp-pet-picker-info">
                        <div class="mp-pet-picker-eyebrow">Anabul Dipilih</div>
                        <div class="mp-pet-picker-name" id="hotel-pet-name">
                            <?php echo htmlspecialchars($selectedPetObj['nama_hewan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="mp-pet-picker-sub" id="hotel-pet-sub">
                            <?php
                            $hpRas = $selectedPetObj['ras'] ?: 'Mix / Domestik';
                            $hpBerat = !empty($selectedPetObj['berat_badan']) ? ' &bull; ' . htmlspecialchars($selectedPetObj['berat_badan'], ENT_QUOTES, 'UTF-8') . ' kg' : '';
                            echo htmlspecialchars($selectedPetObj['spesies'] ?? '', ENT_QUOTES, 'UTF-8') . ' &bull; ' . htmlspecialchars($hpRas, ENT_QUOTES, 'UTF-8') . $hpBerat;
                            ?>
                        </div>
                    </div>
                    <span class="mp-pet-picker-chevron" aria-hidden="true">
                        <span>Ganti</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </span>
                    <label for="hotel-pet" class="sr-only">Pilih Anabul Tamu</label>
                    <select id="hotel-pet" name="id_hewan" required class="mp-pet-picker-native">
                        <?php foreach ($my_pets as $pet):
                            $rasText = $pet['ras'] ?: 'Mix / Domestik';
                            $subText = $pet['spesies'] . ' • ' . $rasText . (!empty($pet['berat_badan']) ? ' • ' . $pet['berat_badan'] . ' kg' : '');
                            $petAva = portal_pet_avatar($pet['spesies'] ?? '', $pet['ras'] ?? '');
                        ?>
                            <option
                                value="<?php echo (int)$pet['id_hewan']; ?>"
                                data-name="<?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-sub="<?php echo htmlspecialchars($subText, ENT_QUOTES, 'UTF-8'); ?>"
                                data-avatar="<?php echo htmlspecialchars($petAva, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo ((int)$pet['id_hewan'] === (int)($selectedPetObj['id_hewan'] ?? 0)) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($pet['spesies'], ENT_QUOTES, 'UTF-8'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 2-Column Visual Room Tier Cards (Small, Medium, Large, VIP) -->
                <div class="mp-grm-section-label">Pilih Tipe Kamar Ber-AC</div>
                <div class="mp-room-grid" role="radiogroup" aria-label="Pilih tipe kamar pet hotel">
                    <?php foreach ($room_tiers as $idx => $tier):
                        $isVipRoom = strtoupper($tier['ukuran']) === 'VIP';
                    ?>
                        <label class="mp-grm-option">
                            <input
                                type="radio"
                                name="ukuran_kamar"
                                value="<?php echo htmlspecialchars($tier['ukuran'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-rate="<?php echo (float)$tier['tarif_per_malam']; ?>"
                                class="sr-only"
                                <?php echo $idx === 0 ? 'checked' : ''; ?>
                                required
                            >
                            <span class="mp-room-card">
                                <span class="mp-room-top">
                                    <span class="sh-badge <?php echo $isVipRoom ? 'sh-badge-solid' : 'sh-badge-primary'; ?>">
                                        <?php echo (int)$tier['available_count']; ?> tersedia
                                    </span>
                                    <span class="mp-grm-check" aria-hidden="true">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                    </span>
                                </span>
                                <span class="mp-room-code"><?php echo htmlspecialchars($tier['ukuran'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="mp-room-price">
                                    <?php echo formatCurrency($tier['tarif_per_malam']); ?> <small>/mlm</small>
                                </span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <!-- Interactive Check-In / Check-Out Stay Card -->
                <?php
                $defaultInTs = time();
                $defaultOutTs = strtotime('+2 days', $defaultInTs);
                $bulanId = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                $hariId = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
                $inDateTxt = date('d', $defaultInTs) . ' ' . $bulanId[(int)date('n', $defaultInTs) - 1];
                $inSubTxt = $hariId[(int)date('w', $defaultInTs)] . ', ' . date('H:i', $defaultInTs) . ' WIB';
                $outDateTxt = date('d', $defaultOutTs) . ' ' . $bulanId[(int)date('n', $defaultOutTs) - 1];
                $outSubTxt = $hariId[(int)date('w', $defaultOutTs)] . ', ' . date('H:i', $defaultOutTs) . ' WIB';
                $firstTierRate = !empty($room_tiers) ? (float)$room_tiers[0]['tarif_per_malam'] : 0;
                ?>
                <div class="mp-grm-section-label">Jadwal Menginap</div>
                <div class="mp-stay-card">
                    <div class="mp-stay-grid">
                        <div class="mp-stay-slot" id="slot-hotel-in">
                            <span class="mp-stay-eyebrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                Check-In
                            </span>
                            <div class="mp-stay-date" id="disp-hotel-in-date"><?php echo $inDateTxt; ?></div>
                            <div class="mp-stay-time" id="disp-hotel-in-time"><?php echo $inSubTxt; ?></div>
                            <label for="hotel-in" class="sr-only">Waktu Masuk (Check-In)</label>
                            <input type="datetime-local" id="hotel-in" name="tgl_masuk" required value="<?php echo date('Y-m-d\TH:i', $defaultInTs); ?>" class="mp-stay-native">
                        </div>

                        <span class="mp-stay-divider" aria-hidden="true">
                            &rarr;
                            <span id="disp-hotel-nights" class="sr-only">2 Malam</span>
                        </span>

                        <div class="mp-stay-slot" id="slot-hotel-out">
                            <span class="mp-stay-eyebrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                Check-Out
                            </span>
                            <div class="mp-stay-date" id="disp-hotel-out-date"><?php echo $outDateTxt; ?></div>
                            <div class="mp-stay-time" id="disp-hotel-out-time"><?php echo $outSubTxt; ?></div>
                            <label for="hotel-out" class="sr-only">Estimasi Keluar (Check-Out)</label>
                            <input type="datetime-local" id="hotel-out" name="tgl_estimasi_keluar" required value="<?php echo date('Y-m-d\TH:i', $defaultOutTs); ?>" class="mp-stay-native">
                        </div>
                    </div>

                    <div class="mp-stay-chips" role="group" aria-label="Pilih cepat durasi inap">
                        <button type="button" class="mp-dur-chip" data-nights="1">1 Malam</button>
                        <button type="button" class="mp-dur-chip is-active" data-nights="2">2 Malam</button>
                        <button type="button" class="mp-dur-chip" data-nights="3">3 Malam</button>
                        <button type="button" class="mp-dur-chip" data-nights="5">5 Malam</button>
                        <button type="button" class="mp-dur-chip" data-nights="7">7 Malam</button>
                    </div>

                    <div class="mp-stay-summary">
                        <span class="mp-stay-summary-label" id="disp-hotel-est-label">Estimasi (2 malam)</span>
                        <span class="mp-stay-summary-total" id="disp-hotel-est-total"><?php echo formatCurrency($firstTierRate * 2); ?></span>
                    </div>
                </div>

                <!-- Visual Feed Option Cards -->
                <div class="mp-grm-section-label">Pilihan Pakan</div>
                <div class="mp-room-grid" role="radiogroup" aria-label="Pilihan pakan selama inap">
                    <label class="mp-grm-option">
                        <input type="radio" name="opsi_pakan" value="Bawa_Mandiri" class="sr-only" checked>
                        <span class="mp-room-card">
                            <span class="mp-room-top">
                                <span class="sh-badge sh-badge-success">Gratis</span>
                                <span class="mp-grm-check" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                </span>
                            </span>
                            <span class="mp-room-code" style="font-size: 14.5px;">Bawa Mandiri</span>
                            <span class="mp-grm-sub">Pakan dari rumah</span>
                        </span>
                    </label>

                    <label class="mp-grm-option">
                        <input type="radio" name="opsi_pakan" value="Disediakan_Toko" class="sr-only">
                        <span class="mp-room-card">
                            <span class="mp-room-top">
                                <span class="sh-badge sh-badge-primary">Harian</span>
                                <span class="mp-grm-check" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                </span>
                            </span>
                            <span class="mp-room-code" style="font-size: 14.5px;">Dari PetCare</span>
                            <span class="mp-room-price" style="font-size: 12px;">+Rp 20.000 <small>/hari</small></span>
                        </span>
                    </label>
                </div>

                <button type="submit" class="sh-btn sh-btn-primary sh-btn-full" style="min-height: 50px; font-size: 15px;">
                    <span>Ajukan Reservasi Hotel</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                </button>
            </form>
        <?php endif; ?>
    </section>

    <!-- Panel 2: Salon Grooming (Simplified Card Selector) -->
    <section data-bpanel="grooming" <?php echo $active_tab !== 'grooming' ? 'hidden' : ''; ?>>
        <form method="POST" class="sh-form" style="gap: 14px;">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="booking_type" value="grooming">

            <h2 class="mp-grm-heading">Pilih Layanan Grooming</h2>

            <!-- Distinct Dark Pet Selector Card -->
            <?php $selectedPetAvatar = portal_pet_avatar($selectedPetObj['spesies'] ?? '', $selectedPetObj['ras'] ?? ''); ?>
            <div class="mp-pet-picker">
                <span class="mp-pet-picker-avatar">
                    <img src="<?php echo htmlspecialchars($selectedPetAvatar, ENT_QUOTES, 'UTF-8'); ?>" alt="" id="grm-pet-avatar">
                </span>
                <div class="mp-pet-picker-info">
                    <div class="mp-pet-picker-eyebrow">Anabul Dipilih</div>
                    <div class="mp-pet-picker-name" id="grm-pet-name">
                        <?php echo htmlspecialchars($selectedPetObj['nama_hewan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="mp-pet-picker-sub" id="grm-pet-sub">
                        <?php
                        $pRas = $selectedPetObj['ras'] ?: 'Mix / Domestik';
                        $pBerat = !empty($selectedPetObj['berat_badan']) ? ' &bull; ' . htmlspecialchars($selectedPetObj['berat_badan'], ENT_QUOTES, 'UTF-8') . ' kg' : '';
                        echo htmlspecialchars($selectedPetObj['spesies'] ?? '', ENT_QUOTES, 'UTF-8') . ' &bull; ' . htmlspecialchars($pRas, ENT_QUOTES, 'UTF-8') . $pBerat;
                        ?>
                    </div>
                </div>
                <span class="mp-pet-picker-chevron" aria-hidden="true">
                    <span>Ganti</span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </span>
                <label for="grm-pet" class="sr-only">Pilih Anabul</label>
                <select id="grm-pet" name="id_hewan" required class="mp-pet-picker-native">
                    <?php foreach ($my_pets as $pet):
                        $rasText = $pet['ras'] ?: 'Mix / Domestik';
                        $subText = $pet['spesies'] . ' • ' . $rasText . (!empty($pet['berat_badan']) ? ' • ' . $pet['berat_badan'] . ' kg' : '');
                        $petAva = portal_pet_avatar($pet['spesies'] ?? '', $pet['ras'] ?? '');
                    ?>
                        <option
                            value="<?php echo (int)$pet['id_hewan']; ?>"
                            data-name="<?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-sub="<?php echo htmlspecialchars($subText, ENT_QUOTES, 'UTF-8'); ?>"
                            data-avatar="<?php echo htmlspecialchars($petAva, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo ((int)$pet['id_hewan'] === (int)($selectedPetObj['id_hewan'] ?? 0)) ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($pet['spesies'], ENT_QUOTES, 'UTF-8'); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mp-grm-section-label">Pilih Paket</div>

            <!-- Selectable Grooming Service Cards -->
            <div class="mp-grm-list" role="radiogroup" aria-label="Pilih paket layanan grooming">
                <?php foreach ($grooming_services as $idx => $srv):
                    $rawName = trim($srv['nama_barang'] ?? '');
                    $title = $rawName;
                    $subtitle = 'Layanan salon grooming higienis';
                    if (preg_match('/^(.+?)\s*\((.+)\)$/', $rawName, $m)) {
                        $title = trim($m[1]);
                        $subtitle = trim($m[2]);
                    }
                    $kode = strtoupper($srv['kode_barang'] ?? '');
                    $isVip = str_contains($kode, 'VIP') || str_contains(strtolower($title), 'vip') || str_contains(strtolower($title), 'lengkap');
                    $isMed = str_contains($kode, 'KUTU') || str_contains(strtolower($title), 'kutu') || str_contains(strtolower($title), 'jamur');
                ?>
                    <label class="mp-grm-option">
                        <input
                            type="radio"
                            name="id_barang_layanan"
                            value="<?php echo (int)$srv['id_barang']; ?>"
                            class="sr-only"
                            <?php echo $idx === 0 ? 'checked' : ''; ?>
                            required
                        >
                        <span class="mp-grm-card">
                            <span class="mp-grm-icon" aria-hidden="true">
                                <?php if ($isVip): ?>
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="6" cy="6" r="3"/>
                                        <circle cx="6" cy="18" r="3"/>
                                        <line x1="20" y1="4" x2="8.12" y2="15.88"/>
                                        <line x1="14.47" y1="14.48" x2="20" y2="20"/>
                                        <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                                    </svg>
                                <?php elseif ($isMed): ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                                    </svg>
                                <?php else: ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/>
                                        <line x1="10" x2="8" y1="5" y2="7"/>
                                        <line x1="2" x2="22" y1="12" y2="12"/>
                                    </svg>
                                <?php endif; ?>
                            </span>
                            <span class="mp-grm-body">
                                <span class="mp-grm-title" style="display: block;"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="mp-grm-sub" style="display: block;"><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="mp-grm-price" style="display: block;"><?php echo formatCurrency($srv['harga_jual']); ?></span>
                            </span>
                            <span class="mp-grm-check" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <!-- Collapsible Optional Note -->
            <details class="mp-note-toggle">
                <summary>
                    <span>+ Tambah catatan khusus (opsional)</span>
                </summary>
                <label for="grm-note" class="sr-only">Catatan kondisi khusus</label>
                <textarea id="grm-note" name="catatan_kondisi" class="sh-textarea" placeholder="Bulu kusut di belakang telinga, potong kuku tipis..."></textarea>
            </details>

            <button type="submit" class="sh-btn sh-btn-primary sh-btn-full" style="min-height: 50px; font-size: 15px;">
                <span>Lanjut Pesan Grooming</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </button>
        </form>
    </section>

    <!-- Panel 3: Dokter Hewan (Visual Mobile Selector) -->
    <?php
    $vetNowTs = time();
    $vetBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $vetHari = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
    $vetDateTxt = date('d', $vetNowTs) . ' ' . $vetBulan[(int)date('n', $vetNowTs) - 1] . ' ' . date('Y', $vetNowTs);
    $vetSubTxt = $vetHari[(int)date('w', $vetNowTs)] . ', ' . date('H:i', $vetNowTs) . ' WIB';
    ?>
    <section data-bpanel="dokter" <?php echo $active_tab !== 'dokter' ? 'hidden' : ''; ?>>
        <form method="POST" class="sh-form" style="gap: 14px;">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="booking_type" value="dokter">

            <div class="mp-list-row">
                <h2 class="mp-grm-heading">Konsultasi Dokter</h2>
                <span class="sh-badge sh-badge-primary">Klinik</span>
            </div>

            <!-- Distinct Dark Pet Selector Card -->
            <div class="mp-pet-picker">
                <span class="mp-pet-picker-avatar">
                    <img src="<?php echo htmlspecialchars($selectedPetAvatar, ENT_QUOTES, 'UTF-8'); ?>" alt="" id="vet-pet-avatar">
                </span>
                <div class="mp-pet-picker-info">
                    <div class="mp-pet-picker-eyebrow">Anabul Pasien</div>
                    <div class="mp-pet-picker-name" id="vet-pet-name">
                        <?php echo htmlspecialchars($selectedPetObj['nama_hewan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="mp-pet-picker-sub" id="vet-pet-sub">
                        <?php
                        $vpRas = $selectedPetObj['ras'] ?: 'Mix / Domestik';
                        $vpBerat = !empty($selectedPetObj['berat_badan']) ? ' &bull; ' . htmlspecialchars($selectedPetObj['berat_badan'], ENT_QUOTES, 'UTF-8') . ' kg' : '';
                        echo htmlspecialchars($selectedPetObj['spesies'] ?? '', ENT_QUOTES, 'UTF-8') . ' &bull; ' . htmlspecialchars($vpRas, ENT_QUOTES, 'UTF-8') . $vpBerat;
                        ?>
                    </div>
                </div>
                <span class="mp-pet-picker-chevron" aria-hidden="true">
                    <span>Ganti</span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </span>
                <label for="vet-pet" class="sr-only">Pilih Anabul Pasien</label>
                <select id="vet-pet" name="id_hewan" required class="mp-pet-picker-native">
                    <?php foreach ($my_pets as $pet):
                        $rasText = $pet['ras'] ?: 'Mix / Domestik';
                        $subText = $pet['spesies'] . ' • ' . $rasText . (!empty($pet['berat_badan']) ? ' • ' . $pet['berat_badan'] . ' kg' : '');
                        $petAva = portal_pet_avatar($pet['spesies'] ?? '', $pet['ras'] ?? '');
                    ?>
                        <option
                            value="<?php echo (int)$pet['id_hewan']; ?>"
                            data-name="<?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-sub="<?php echo htmlspecialchars($subText, ENT_QUOTES, 'UTF-8'); ?>"
                            data-avatar="<?php echo htmlspecialchars($petAva, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo ((int)$pet['id_hewan'] === (int)($selectedPetObj['id_hewan'] ?? 0)) ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($pet['spesies'], ENT_QUOTES, 'UTF-8'); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Visual Visit Schedule Card -->
            <div class="mp-grm-section-label">Waktu Kunjungan</div>
            <div class="mp-stay-card">
                <div class="mp-visit-wrap">
                    <div class="mp-stay-slot mp-visit-slot" id="slot-vet-date">
                        <div>
                            <span class="mp-stay-eyebrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                Jadwal Pemeriksaan
                            </span>
                            <div class="mp-stay-date" id="disp-vet-date"><?php echo $vetDateTxt; ?></div>
                            <div class="mp-stay-time" id="disp-vet-time"><?php echo $vetSubTxt; ?></div>
                        </div>
                        <span class="sh-badge sh-badge-primary">Ubah</span>
                        <label for="vet-date" class="sr-only">Waktu Kunjungan</label>
                        <input type="datetime-local" id="vet-date" name="tgl_pemeriksaan" required value="<?php echo date('Y-m-d\TH:i', $vetNowTs); ?>" class="mp-stay-native">
                    </div>
                </div>

                <div class="mp-stay-chips" role="group" aria-label="Pilih cepat waktu kunjungan">
                    <button type="button" class="mp-dur-chip is-active" data-vet-preset="now">Hari Ini</button>
                    <button type="button" class="mp-dur-chip" data-vet-preset="tom-09">Besok 09:00</button>
                    <button type="button" class="mp-dur-chip" data-vet-preset="tom-14">Besok 14:00</button>
                    <button type="button" class="mp-dur-chip" data-vet-preset="tom-17">Besok 17:00</button>
                </div>

                <div class="mp-stay-summary">
                    <span class="mp-stay-summary-label">Biaya Konsultasi Dasar</span>
                    <span class="mp-stay-summary-total">Rp 50.000</span>
                </div>
            </div>

            <!-- Keluhan / Tujuan with Quick Symptom Chips -->
            <div class="mp-grm-section-label">Keluhan / Tujuan Kunjungan</div>
            <div class="mp-keluhan-card">
                <div class="mp-keluhan-chips" role="group" aria-label="Pilih cepat tujuan pemeriksaan">
                    <button type="button" class="mp-dur-chip" data-vet-symptom="Pemeriksaan kesehatan rutin">Cek Kesehatan</button>
                    <button type="button" class="mp-dur-chip" data-vet-symptom="Vaksinasi rutin">Vaksinasi</button>
                    <button type="button" class="mp-dur-chip" data-vet-symptom="Gatal kulit / jamur">Gatal / Jamur</button>
                    <button type="button" class="mp-dur-chip" data-vet-symptom="Nafsu makan menurun">Nafsu Makan Turun</button>
                    <button type="button" class="mp-dur-chip" data-vet-symptom="Perawatan luka">Perawatan Luka</button>
                </div>
                <label for="vet-keluhan" class="sr-only">Keluhan atau tujuan pemeriksaan</label>
                <textarea id="vet-keluhan" name="keluhan" required class="sh-textarea" placeholder="Ceritakan gejala, durasi sakit, atau kebutuhan vaksin anabul..."></textarea>
            </div>

            <button type="submit" class="sh-btn sh-btn-primary sh-btn-full" style="min-height: 50px; font-size: 15px;">
                <span>Daftar Jadwal Dokter</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </button>
        </form>
    </section>

    <!-- Mobile Cards: Riwayat Reservasi Hotel (Shown on Hotel tab) -->
    <section aria-label="Riwayat reservasi pet hotel" data-bpanel="hotel" <?php echo $active_tab !== 'hotel' ? 'hidden' : ''; ?>>
        <div class="mp-sec-head">
            <h2 class="mp-sec-title">Riwayat Reservasi Hotel</h2>
            <span class="sh-badge sh-badge-secondary mono"><?php echo count($my_bookings); ?></span>
        </div>

        <?php if (!empty($my_bookings)): ?>
            <div class="mp-list-stack">
                <?php foreach ($my_bookings as $b):
                    $st = $b['status_inap'];
                    $badgeCls = $st === 'Check-In' ? 'sh-badge-success' : ($st === 'Booking' ? 'sh-badge-primary' : ($st === 'Batal' ? 'sh-badge-destructive' : 'sh-badge-secondary'));
                ?>
                    <article class="mp-list-card">
                        <div class="mp-list-row">
                            <strong style="font-size: 15px;"><?php echo htmlspecialchars($b['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span class="sh-badge <?php echo $badgeCls; ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="mp-list-row" style="font-size: 12.5px; color: var(--muted-foreground);">
                            <span class="mono">Kamar <?php echo htmlspecialchars($b['nomor_kandang'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($b['ukuran'], ENT_QUOTES, 'UTF-8'); ?>)</span>
                            <span><?php echo htmlspecialchars(str_replace('_', ' ', $b['opsi_pakan']), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="sh-note-box mono" style="font-size: 12px;">
                            <?php echo formatTanggalWaktu($b['tgl_masuk']); ?> s/d <?php echo formatTanggalWaktu($b['tgl_estimasi_keluar']); ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sh-note-box" style="text-align: center; padding: 18px;">
                Belum ada riwayat reservasi Pet Hotel pada akun Anda.
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php
$script = <<<'JS'
<script>
(function () {
    const tabs = Array.from(document.querySelectorAll('[data-btab]'));
    const panels = Array.from(document.querySelectorAll('[data-bpanel]'));

    function switchBookingTab(key) {
        tabs.forEach((t) => {
            const active = t.dataset.btab === key;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => { p.hidden = p.dataset.bpanel !== key; });
    }

    tabs.forEach((t, idx) => {
        t.addEventListener('click', () => switchBookingTab(t.dataset.btab));
        t.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                const next = e.key === 'ArrowRight'
                    ? (idx + 1) % tabs.length
                    : (idx - 1 + tabs.length) % tabs.length;
                tabs[next].focus();
                switchBookingTab(tabs[next].dataset.btab);
            }
        });
    });

    function bindPetPicker(selectId, nameId, subId, avatarId) {
        const sel = document.getElementById(selectId);
        const nameEl = document.getElementById(nameId);
        const subEl = document.getElementById(subId);
        const avaEl = document.getElementById(avatarId);
        if (!sel || !nameEl || !subEl) return;
        sel.addEventListener('change', () => {
            const opt = sel.options[sel.selectedIndex];
            if (!opt) return;
            nameEl.textContent = opt.dataset.name || opt.textContent;
            subEl.textContent = opt.dataset.sub || '';
            if (avaEl && opt.dataset.avatar) {
                avaEl.src = opt.dataset.avatar;
            }
        });
    }

    bindPetPicker('hotel-pet', 'hotel-pet-name', 'hotel-pet-sub', 'hotel-pet-avatar');
    bindPetPicker('grm-pet', 'grm-pet-name', 'grm-pet-sub', 'grm-pet-avatar');
    bindPetPicker('vet-pet', 'vet-pet-name', 'vet-pet-sub', 'vet-pet-avatar');

    const inInput = document.getElementById('hotel-in');
    const outInput = document.getElementById('hotel-out');
    const inDateEl = document.getElementById('disp-hotel-in-date');
    const inTimeEl = document.getElementById('disp-hotel-in-time');
    const outDateEl = document.getElementById('disp-hotel-out-date');
    const outTimeEl = document.getElementById('disp-hotel-out-time');
    const nightsEl = document.getElementById('disp-hotel-nights');
    const estLabelEl = document.getElementById('disp-hotel-est-label');
    const estTotalEl = document.getElementById('disp-hotel-est-total');
    const durChips = Array.from(document.querySelectorAll('.mp-dur-chip'));

    if (inInput && outInput) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const pad = (n) => String(n).padStart(2, '0');

        function toLocalInputValue(d) {
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
        }

        function formatRp(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function updateStayUI() {
            const dIn = new Date(inInput.value);
            let dOut = new Date(outInput.value);
            if (isNaN(dIn.getTime())) return;
            if (isNaN(dOut.getTime()) || dOut <= dIn) {
                dOut = new Date(dIn.getTime() + 86400000);
                outInput.value = toLocalInputValue(dOut);
            }

            if (inDateEl) inDateEl.textContent = pad(dIn.getDate()) + ' ' + months[dIn.getMonth()];
            if (inTimeEl) inTimeEl.textContent = days[dIn.getDay()] + ', ' + pad(dIn.getHours()) + ':' + pad(dIn.getMinutes()) + ' WIB';
            if (outDateEl) outDateEl.textContent = pad(dOut.getDate()) + ' ' + months[dOut.getMonth()];
            if (outTimeEl) outTimeEl.textContent = days[dOut.getDay()] + ', ' + pad(dOut.getHours()) + ':' + pad(dOut.getMinutes()) + ' WIB';

            const nights = Math.max(1, Math.ceil((dOut - dIn) / 86400000));
            if (nightsEl) nightsEl.textContent = nights + ' Malam';

            durChips.forEach((c) => c.classList.toggle('is-active', Number(c.dataset.nights) === nights));

            const checkedRoom = document.querySelector('input[name="ukuran_kamar"]:checked');
            const checkedFeed = document.querySelector('input[name="opsi_pakan"]:checked');
            const rate = checkedRoom ? Number(checkedRoom.dataset.rate || 0) : 0;
            const feedExtra = (checkedFeed && checkedFeed.value === 'Disediakan_Toko') ? 20000 : 0;
            const total = (rate + feedExtra) * nights;

            if (estLabelEl) estLabelEl.textContent = 'Estimasi (' + nights + ' malam)';
            if (estTotalEl) estTotalEl.textContent = formatRp(total);
        }

        inInput.addEventListener('change', updateStayUI);
        outInput.addEventListener('change', updateStayUI);

        ['slot-hotel-in', 'slot-hotel-out'].forEach((slotId, i) => {
            const slot = document.getElementById(slotId);
            const inp = i === 0 ? inInput : outInput;
            if (slot && inp) {
                slot.addEventListener('click', () => {
                    if (typeof inp.showPicker === 'function') {
                        try { inp.showPicker(); } catch (e) {}
                    }
                });
            }
        });

        durChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                const dIn = new Date(inInput.value);
                if (isNaN(dIn.getTime())) return;
                const addDays = Number(chip.dataset.nights || 1);
                const nextOut = new Date(dIn.getTime() + addDays * 86400000);
                outInput.value = toLocalInputValue(nextOut);
                updateStayUI();
            });
        });

        document.querySelectorAll('input[name="ukuran_kamar"], input[name="opsi_pakan"]').forEach((el) => {
            el.addEventListener('change', updateStayUI);
        });

        updateStayUI();
    }

    const vetInput = document.getElementById('vet-date');
    const vetDateEl = document.getElementById('disp-vet-date');
    const vetTimeEl = document.getElementById('disp-vet-time');
    const vetSlot = document.getElementById('slot-vet-date');
    const vetPresets = Array.from(document.querySelectorAll('[data-vet-preset]'));
    const vetKeluhan = document.getElementById('vet-keluhan');
    const symptomChips = Array.from(document.querySelectorAll('[data-vet-symptom]'));

    if (vetInput) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const pad = (n) => String(n).padStart(2, '0');
        const toVal = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());

        function updateVetDateUI() {
            const d = new Date(vetInput.value);
            if (isNaN(d.getTime())) return;
            if (vetDateEl) vetDateEl.textContent = pad(d.getDate()) + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
            if (vetTimeEl) vetTimeEl.textContent = days[d.getDay()] + ', ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ' WIB';
        }

        vetInput.addEventListener('change', () => {
            vetPresets.forEach((b) => b.classList.remove('is-active'));
            updateVetDateUI();
        });

        if (vetSlot) {
            vetSlot.addEventListener('click', () => {
                if (typeof vetInput.showPicker === 'function') {
                    try { vetInput.showPicker(); } catch (e) {}
                }
            });
        }

        vetPresets.forEach((btn) => {
            btn.addEventListener('click', () => {
                const now = new Date();
                const target = new Date(now);
                const key = btn.dataset.vetPreset;
                if (key === 'tom-09') { target.setDate(now.getDate() + 1); target.setHours(9, 0, 0, 0); }
                else if (key === 'tom-14') { target.setDate(now.getDate() + 1); target.setHours(14, 0, 0, 0); }
                else if (key === 'tom-17') { target.setDate(now.getDate() + 1); target.setHours(17, 0, 0, 0); }
                vetInput.value = toVal(target);
                vetPresets.forEach((b) => b.classList.toggle('is-active', b === btn));
                updateVetDateUI();
            });
        });

        updateVetDateUI();
    }

    if (vetKeluhan && symptomChips.length) {
        symptomChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                const txt = chip.dataset.vetSymptom || '';
                const current = vetKeluhan.value.trim();
                const parts = current ? current.split(/,\s*/).filter(Boolean) : [];
                const idx = parts.indexOf(txt);
                if (idx >= 0) {
                    parts.splice(idx, 1);
                    chip.classList.remove('is-active');
                } else {
                    parts.push(txt);
                    chip.classList.add('is-active');
                }
                vetKeluhan.value = parts.join(', ');
            });
        });
    }
})();
</script>
JS;
portal_render_shell_end($script);
?>
