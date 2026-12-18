<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Grooming.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once __DIR__ . '/layout_shell.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);
$groomingModel = new Grooming($db);
$inapModel = new Inap($db);

$customer_id = (int)$_SESSION['customer_id'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $message_type = 'destructive';
    } else {
        $action = $_POST['action'] ?? '';
        $allowedSpecies = ['Kucing', 'Anjing', 'Kelinci', 'Lainnya'];
        $spesies = in_array($_POST['spesies'] ?? '', $allowedSpecies, true) ? $_POST['spesies'] : 'Kucing';

        if ($action === 'create') {
            $data = [
                'id_customer' => $customer_id,
                'nama_hewan' => trim($_POST['nama_hewan'] ?? ''),
                'spesies' => $spesies,
                'ras' => trim($_POST['ras'] ?? ''),
                'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                'catatan_alergi' => trim($_POST['catatan_alergi'] ?? ''),
                'catatan_kebiasaan' => trim($_POST['catatan_kebiasaan'] ?? ''),
            ];

            if ($data['nama_hewan'] === '') {
                $message = 'Nama anabul wajib diisi.';
                $message_type = 'destructive';
            } elseif ($hewanModel->create($data)) {
                $message = 'Profil anabul berhasil ditambahkan ke akun Anda.';
                $message_type = 'success';
            } else {
                $message = 'Gagal menyimpan profil anabul.';
                $message_type = 'destructive';
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id_hewan'] ?? 0);
            $pet = $hewanModel->readOne($id);
            if ($pet && (int)$pet['id_customer'] === $customer_id) {
                $data = [
                    'nama_hewan' => trim($_POST['nama_hewan'] ?? ''),
                    'spesies' => $spesies,
                    'ras' => trim($_POST['ras'] ?? ''),
                    'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                    'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                    'catatan_alergi' => trim($_POST['catatan_alergi'] ?? ''),
                    'catatan_kebiasaan' => trim($_POST['catatan_kebiasaan'] ?? ''),
                ];
                if ($hewanModel->update($id, $data)) {
                    $message = 'Data anabul berhasil diperbarui.';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui data anabul.';
                    $message_type = 'destructive';
                }
            } else {
                $message = 'Data anabul tidak ditemukan pada akun Anda.';
                $message_type = 'destructive';
            }
        }
    }
}

$my_pets = $customerModel->getPets($customer_id);
$groomings = $groomingModel->getTrackByCustomer($customer_id);
$stays = $inapModel->getCustomerBookings($customer_id);
$token = csrfToken();

// Build real upcoming schedule items for horizontal cards (Right Reference Screen)
$upcomingSchedules = [];
$petActiveCount = [];

foreach ($groomings as $g) {
    if (($g['status_pengerjaan'] ?? '') !== 'Selesai') {
        $pid = (int)($g['id_hewan'] ?? 0);
        $petActiveCount[$pid] = ($petActiveCount[$pid] ?? 0) + 1;
        $ts = strtotime($g['waktu_masuk'] ?? 'now');
        $upcomingSchedules[] = [
            'month' => date('M', $ts),
            'day' => date('d', $ts),
            'title' => $g['nama_layanan'] ?: 'Salon Grooming',
            'pet' => $g['nama_hewan'] ?? '',
            'time' => date('H:i', $ts),
            'href' => 'track.php?pet_id=' . $pid,
        ];
    }
}

foreach ($stays as $s) {
    if (in_array($s['status_inap'] ?? '', ['Booking', 'Check-In'], true)) {
        $pid = (int)($s['id_hewan'] ?? 0);
        $petActiveCount[$pid] = ($petActiveCount[$pid] ?? 0) + 1;
        $ts = strtotime($s['tgl_masuk'] ?? 'now');
        $upcomingSchedules[] = [
            'month' => date('M', $ts),
            'day' => date('d', $ts),
            'title' => 'Pet Hotel ' . ($s['nomor_kandang'] ?? ''),
            'pet' => $s['nama_hewan'] ?? '',
            'time' => date('H:i', $ts),
            'href' => 'booking.php?tab=hotel',
        ];
    }
}

$addBtnHtml = '<button type="button" class="mp-icon-btn mp-icon-btn-surface" id="btn-open-add" aria-label="Tambah anabul baru">'
    . '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">'
    . '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></button>';

portal_render_head('Anabul Saya');
portal_render_shell_start('my_pets', 'Anabul Saya', ['right_action_html' => $addBtnHtml]);
?>

<?php if ($message !== ''): ?>
    <div class="sh-alert sh-alert-<?php echo $message_type === 'success' ? 'success' : 'destructive'; ?>" role="status">
        <strong><?php echo $message_type === 'success' ? 'Berhasil:' : 'Perhatian:'; ?></strong>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<?php if (!empty($my_pets)): ?>
    <!-- Pet Care Hero Cards (Reference Right Screen Top) -->
    <section class="mp-list-stack" aria-label="Daftar profil anabul">
        <?php foreach ($my_pets as $pet):
            $pid = (int)$pet['id_hewan'];
            $activeCnt = $petActiveCount[$pid] ?? 0;
        ?>
            <article class="mp-pet-hero">
                <div class="mp-pet-hero-top">
                    <div class="mp-pet-hero-info">
                        <h2 class="mp-pet-hero-name"><a href="pet_detail.php?id=<?php echo $pid; ?>" style="color: inherit; text-decoration: none;"><?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?></a></h2>
                        <p class="mp-pet-hero-meta">
                            <?php echo htmlspecialchars($pet['ras'] ?: 'Mix / Domestik', ENT_QUOTES, 'UTF-8'); ?><br>
                            Lahir: <span class="mono"><?php echo $pet['tanggal_lahir'] ? formatTanggal($pet['tanggal_lahir']) : '-'; ?></span><br>
                            Berat: <span class="mono"><?php echo $pet['berat_badan'] ? htmlspecialchars($pet['berat_badan'], ENT_QUOTES, 'UTF-8') . ' kg' : '-'; ?></span>
                        </p>
                        <div style="margin-top: 8px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <?php if ($activeCnt > 0): ?>
                                <span class="sh-badge sh-badge-solid"><?php echo $activeCnt; ?> Layanan Aktif</span>
                            <?php else: ?>
                                <span style="font-size: 12px; font-weight: 500; color: var(--muted-foreground);"><?php echo htmlspecialchars($pet['spesies'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <button
                                type="button"
                                class="sh-btn sh-btn-outline sh-btn-sm btn-edit-pet"
                                data-pet="<?php echo htmlspecialchars(json_encode($pet), ENT_QUOTES, 'UTF-8'); ?>"
                                style="min-height: 32px; padding: 0 12px; font-size: 12px;"
                            >
                                Edit
                            </button>
                            <a
                                href="pet_detail.php?id=<?php echo $pid; ?>"
                                class="sh-btn sh-btn-outline sh-btn-sm"
                                style="min-height: 32px; padding: 0 12px; font-size: 12px;"
                            >
                                Detail
                            </a>
                        </div>
                    </div>

                    <div class="mp-pet-hero-visual">
                        <img
                            src="<?php echo htmlspecialchars(portal_pet_avatar($pet['spesies'] ?? '', $pet['ras'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($pet['nama_hewan'], ENT_QUOTES, 'UTF-8'); ?>"
                            loading="lazy"
                        >
                    </div>
                </div>

                <?php if (petcareHasRealAllergy($pet['catatan_alergi'] ?? '')): ?>
                    <div class="sh-allergy-box">
                        Alergi: <?php echo htmlspecialchars($pet['catatan_alergi'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pet['catatan_kebiasaan'])): ?>
                    <div class="sh-note-box">
                        Kebiasaan: <?php echo htmlspecialchars($pet['catatan_kebiasaan'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div style="display: flex; gap: 8px; margin-top: auto; padding-top: 4px;">
                    <a href="booking.php?pet_id=<?php echo $pid; ?>" class="sh-btn sh-btn-primary sh-btn-sm" style="flex: 1;">Booking Layanan</a>
                    <a href="track.php?pet_id=<?php echo $pid; ?>" class="sh-btn sh-btn-outline sh-btn-sm" style="flex: 1;">Lacak Salon</a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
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
        <h3>Belum Ada Profil Anabul</h3>
        <p>Tambahkan anabul pertama Anda untuk mulai memesan hotel, salon grooming, atau konsultasi dokter hewan.</p>
        <button type="button" class="sh-btn sh-btn-primary" id="btn-empty-add">+ Tambah Anabul Pertama</button>
    </div>
<?php endif; ?>

<!-- Upcoming Schedule Horizontal Cards (Reference Right Screen Middle) -->
<?php if (!empty($upcomingSchedules)): ?>
<section aria-label="Jadwal mendatang">
    <div class="mp-sec-head">
        <h2 class="mp-sec-title">Jadwal Mendatang</h2>
        <a href="booking.php" class="mp-sec-link">Lihat Semua</a>
    </div>

    <div class="mp-hscroll">
        <?php foreach ($upcomingSchedules as $sc): ?>
            <article class="mp-sched-card">
                <div class="mp-sched-top">
                    <span class="mp-sched-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                    </span>
                    <div class="mp-sched-date">
                        <span class="mp-sched-month"><?php echo htmlspecialchars($sc['month'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="mp-sched-day mono"><?php echo htmlspecialchars($sc['day'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>

                <div>
                    <h3 class="mp-sched-title"><?php echo htmlspecialchars($sc['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mp-sched-pet"><?php echo htmlspecialchars($sc['pet'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="mp-sched-foot">
                    <span class="mp-sched-time mono"><?php echo htmlspecialchars($sc['time'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <a href="<?php echo htmlspecialchars($sc['href'], ENT_QUOTES, 'UTF-8'); ?>" class="mp-circle-cta" style="width: 32px; height: 32px;" aria-label="Buka detail jadwal">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <polyline points="9 18 15 12 9 6"/>
                        </svg>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Native Bottom Sheet Dialog for Add / Edit Pet -->
<dialog id="petDialog" class="sh-dialog" aria-labelledby="modalTitle">
    <div class="sh-dialog-handle" aria-hidden="true"></div>
    <div class="sh-dialog-head">
        <div>
            <h3 id="modalTitle">Tambah Anabul Baru</h3>
            <p class="sh-card-desc">Isi data dasar dan alergi agar tim merawat dengan aman.</p>
        </div>
        <button type="button" class="sh-dialog-close" id="btn-close-dialog" aria-label="Tutup dialog">&times;</button>
    </div>

    <div class="sh-dialog-body">
        <form method="POST" class="sh-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id_hewan" id="id_hewan" value="">

            <!-- Live Pet Character Preview -->
            <div class="mp-pet-preview-bar">
                <img src="../assets/images/pets/cat_domestic.jpg" alt="Karakter anabul" id="petPreviewImg" class="mp-pet-preview-img">
                <div>
                    <div class="mp-pet-preview-title" id="petPreviewName">Anabul Baru</div>
                    <div class="mp-pet-preview-sub" id="petPreviewMeta">Kucing &bull; Domestik / Kampung</div>
                </div>
            </div>

            <div class="sh-field-row">
                <div class="sh-field">
                    <label for="nama_hewan" class="sh-label">Nama Anabul</label>
                    <input type="text" id="nama_hewan" name="nama_hewan" class="sh-input" required placeholder="Contoh: Milo">
                </div>
                <div class="sh-field">
                    <label for="spesies" class="sh-label">Spesies</label>
                    <select id="spesies" name="spesies" class="sh-select">
                        <option value="Kucing">Kucing</option>
                        <option value="Anjing">Anjing</option>
                        <option value="Kelinci">Kelinci</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
            </div>

            <div class="sh-field-row">
                <div class="sh-field">
                    <label for="ras" class="sh-label">Ras</label>
                    <select id="ras" name="ras" class="sh-select">
                        <option value="Domestik / Kampung">Domestik / Kampung</option>
                        <option value="Persia">Persia</option>
                        <option value="Anggora">Anggora</option>
                        <option value="British Shorthair">British Shorthair</option>
                        <option value="Scottish Fold">Scottish Fold</option>
                        <option value="Himalaya">Himalaya</option>
                        <option value="Maine Coon">Maine Coon</option>
                        <option value="Ragdoll">Ragdoll</option>
                        <option value="Bengal">Bengal</option>
                        <option value="Siam">Siam</option>
                        <option value="Sphynx">Sphynx</option>
                        <option value="Munchkin">Munchkin</option>
                        <option value="Mix / Campuran">Mix / Campuran</option>
                    </select>
                </div>
                <div class="sh-field">
                    <label for="berat_badan" class="sh-label">Berat (kg)</label>
                    <input type="number" step="0.1" min="0" id="berat_badan" name="berat_badan" class="sh-input" placeholder="4.2">
                </div>
            </div>

            <div class="sh-field">
                <label for="tanggal_lahir" class="sh-label">Tanggal Lahir / Perkiraan</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="sh-input">
            </div>

            <div class="sh-field">
                <label for="catatan_alergi" class="sh-label" style="color: var(--destructive);">Catatan Alergi / Pantangan</label>
                <input type="text" id="catatan_alergi" name="catatan_alergi" class="sh-input" placeholder="Contoh: Alergi ayam, sensitif shampo wangi">
            </div>

            <div class="sh-field">
                <label for="catatan_kebiasaan" class="sh-label">Kebiasaan Khusus</label>
                <textarea id="catatan_kebiasaan" name="catatan_kebiasaan" rows="2" class="sh-textarea" placeholder="Suka dielus dagu, takut suara blower keras..."></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 4px;">
                <button type="button" class="sh-btn sh-btn-outline" id="btn-cancel-dialog" style="flex: 1;">Batal</button>
                <button type="submit" class="sh-btn sh-btn-primary" style="flex: 1.4;">Simpan Profil</button>
            </div>
        </form>
    </div>
</dialog>

<?php
$script = <<<'JS'
<script>
(function () {
    const dlg = document.getElementById('petDialog');
    const titleEl = document.getElementById('modalTitle');
    const actionEl = document.getElementById('formAction');
    const idEl = document.getElementById('id_hewan');
    const namaEl = document.getElementById('nama_hewan');
    const spesiesEl = document.getElementById('spesies');
    const rasEl = document.getElementById('ras');
    const beratEl = document.getElementById('berat_badan');
    const tglEl = document.getElementById('tanggal_lahir');
    const alergiEl = document.getElementById('catatan_alergi');
    const kebiasaanEl = document.getElementById('catatan_kebiasaan');

    const BREED_OPTIONS = {
        Kucing: [
            'Domestik / Kampung',
            'Persia',
            'Anggora',
            'British Shorthair',
            'Scottish Fold',
            'Himalaya',
            'Maine Coon',
            'Ragdoll',
            'Bengal',
            'Siam',
            'Sphynx',
            'Munchkin',
            'Mix / Campuran'
        ],
        Anjing: [
            'Poodle',
            'Pomeranian',
            'Shih Tzu',
            'Golden Retriever',
            'Siberian Husky',
            'Chihuahua',
            'Beagle',
            'Corgi',
            'French Bulldog',
            'Pug',
            'Maltese',
            'Bichon Frise',
            'Labrador Retriever',
            'Mix / Campuran'
        ],
        Kelinci: [
            'Holland Lop',
            'Netherland Dwarf',
            'Anggora',
            'Rex',
            'Fuzzy Lop',
            'Flemish Giant',
            'Lokal / Campuran'
        ],
        Lainnya: [
            'Domestik / Umum',
            'Mix / Campuran',
            'Lainnya'
        ]
    };

    function populateBreeds(species, selectedBreed) {
        const list = BREED_OPTIONS[species] || BREED_OPTIONS.Lainnya;
        rasEl.innerHTML = '';
        list.forEach((breed) => {
            const opt = document.createElement('option');
            opt.value = breed;
            opt.textContent = breed;
            rasEl.appendChild(opt);
        });
        const trimmed = (selectedBreed || '').trim();
        if (trimmed && !list.includes(trimmed)) {
            const customOpt = document.createElement('option');
            customOpt.value = trimmed;
            customOpt.textContent = trimmed;
            rasEl.appendChild(customOpt);
        }
        rasEl.value = trimmed || list[0];
        updatePetPreview();
    }

    const previewImg = document.getElementById('petPreviewImg');
    const previewName = document.getElementById('petPreviewName');
    const previewMeta = document.getElementById('petPreviewMeta');

    function resolveAvatarPath(species, breed) {
        const sp = (species || '').toLowerCase();
        const br = (breed || '').toLowerCase();
        if (sp === 'anjing') {
            const dogMap = [
                ['poodle', 'dog_poodle.jpg'],
                ['pomeranian', 'dog_pomeranian.jpg'],
                ['shih', 'dog_shih_tzu.jpg'],
                ['golden', 'dog_golden.jpg'],
                ['husky', 'dog_husky.jpg'],
                ['chihuahua', 'dog_chihuahua.jpg'],
                ['beagle', 'dog_beagle.jpg'],
                ['corgi', 'dog_corgi.jpg'],
                ['french', 'dog_french_bulldog.jpg'],
                ['bulldog', 'dog_french_bulldog.jpg'],
                ['pug', 'dog_pug.jpg'],
                ['maltese', 'dog_maltese.jpg'],
                ['bichon', 'dog_bichon_frise.jpg'],
                ['labrador', 'dog_labrador.jpg'],
                ['mix', 'dog_mix.jpg'],
                ['campuran', 'dog_mix.jpg']
            ];
            for (const [kw, file] of dogMap) {
                if (br.includes(kw)) return '../assets/images/pets/' + file;
            }
            return '../assets/images/pets/dog_golden.jpg';
        }
        if (sp === 'kelinci') {
            const rabbitMap = [
                ['holland', 'rabbit_holland_lop.jpg'],
                ['netherland', 'rabbit_netherland_dwarf.jpg'],
                ['dwarf', 'rabbit_netherland_dwarf.jpg'],
                ['anggora', 'rabbit_anggora.jpg'],
                ['rex', 'rabbit_rex.jpg'],
                ['fuzzy', 'rabbit_fuzzy_lop.jpg'],
                ['flemish', 'rabbit_flemish_giant.jpg'],
                ['giant', 'rabbit_flemish_giant.jpg'],
                ['lokal', 'rabbit_lokal.jpg'],
                ['campuran', 'rabbit_lokal.jpg']
            ];
            for (const [kw, file] of rabbitMap) {
                if (br.includes(kw)) return '../assets/images/pets/' + file;
            }
            return '../assets/images/pets/rabbit_holland_lop.jpg';
        }
        const catMap = [
            ['persia', 'cat_persia.jpg'],
            ['anggora', 'cat_anggora.jpg'],
            ['british', 'cat_british_shorthair.jpg'],
            ['scottish', 'cat_scottish_fold.jpg'],
            ['himalaya', 'cat_himalaya.jpg'],
            ['maine', 'cat_maine_coon.jpg'],
            ['ragdoll', 'cat_ragdoll.jpg'],
            ['bengal', 'cat_bengal.jpg'],
            ['siam', 'cat_siam.jpg'],
            ['sphynx', 'cat_sphynx.jpg'],
            ['munchkin', 'cat_munchkin.jpg'],
            ['mix', 'cat_mix.jpg'],
            ['campuran', 'cat_mix.jpg']
        ];
        for (const [kw, file] of catMap) {
            if (br.includes(kw)) return '../assets/images/pets/' + file;
        }
        return '../assets/images/pets/cat_domestic.jpg';
    }

    function updatePetPreview() {
        const sp = spesiesEl ? spesiesEl.value : 'Kucing';
        const br = rasEl ? rasEl.value : '';
        const nm = namaEl ? namaEl.value.trim() : '';
        if (previewImg) previewImg.src = resolveAvatarPath(sp, br);
        if (previewName) previewName.textContent = nm || 'Anabul Baru';
        if (previewMeta) previewMeta.textContent = sp + (br ? ' • ' + br : '');
    }

    if (spesiesEl) {
        spesiesEl.addEventListener('change', () => populateBreeds(spesiesEl.value, ''));
    }
    if (rasEl) {
        rasEl.addEventListener('change', updatePetPreview);
    }
    if (namaEl) {
        namaEl.addEventListener('input', updatePetPreview);
    }

    function openAdd() {
        titleEl.textContent = 'Tambah Anabul Baru';
        actionEl.value = 'create';
        idEl.value = '';
        namaEl.value = '';
        spesiesEl.value = 'Kucing';
        populateBreeds('Kucing', '');
        beratEl.value = '';
        tglEl.value = '';
        alergiEl.value = '';
        kebiasaanEl.value = '';
        updatePetPreview();
        if (dlg && !dlg.open) dlg.showModal();
    }

    function openEdit(pet) {
        titleEl.textContent = 'Edit Profil ' + (pet.nama_hewan || '');
        actionEl.value = 'update';
        idEl.value = pet.id_hewan || '';
        namaEl.value = pet.nama_hewan || '';
        const sp = pet.spesies || 'Kucing';
        spesiesEl.value = sp;
        populateBreeds(sp, pet.ras || '');
        beratEl.value = pet.berat_badan || '';
        tglEl.value = pet.tanggal_lahir || '';
        alergiEl.value = pet.catatan_alergi || '';
        kebiasaanEl.value = pet.catatan_kebiasaan || '';
        updatePetPreview();
        if (dlg && !dlg.open) dlg.showModal();
    }

    const addBtn = document.getElementById('btn-open-add');
    const emptyAddBtn = document.getElementById('btn-empty-add');
    if (addBtn) addBtn.addEventListener('click', openAdd);
    if (emptyAddBtn) emptyAddBtn.addEventListener('click', openAdd);

    document.querySelectorAll('.btn-edit-pet').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                openEdit(JSON.parse(btn.dataset.pet));
            } catch (e) {}
        });
    });

    const closeBtn = document.getElementById('btn-close-dialog');
    const cancelBtn = document.getElementById('btn-cancel-dialog');
    if (closeBtn) closeBtn.addEventListener('click', () => dlg.close());
    if (cancelBtn) cancelBtn.addEventListener('click', () => dlg.close());
    if (dlg) dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
})();
</script>
JS;
portal_render_shell_end($script);
?>
