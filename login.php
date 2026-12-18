<?php
require_once 'config/config.php';

// Redirect otomatis jika sudah login
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
if (isCustomerLoggedIn()) {
    header('Location: portal/index.php');
    exit();
}

$active_tab = (isset($_GET['tab']) && $_GET['tab'] === 'register') ? 'register' : 'login';
$error_message = '';
$identifier_value = '';
$reg_values = [
    'nama_customer' => '',
    'telepon' => '',
    'alamat' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth_action = $_POST['auth_action'] ?? 'login';
    $active_tab = ($auth_action === 'register') ? 'register' : 'login';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $database = new Database();
        $db = $database->getConnection();

        if (!$db) {
            $error_message = 'Koneksi database gagal. Periksa layanan MySQL Anda.';
        } elseif ($auth_action === 'login') {
            $identifier = trim($_POST['identifier'] ?? '');
            $password = $_POST['password'] ?? '';
            $identifier_value = $identifier;

            if ($identifier === '' || $password === '') {
                $error_message = 'Username atau nomor WhatsApp serta password wajib diisi.';
            } else {
                // 1. Cek akun staf POS (admin / kasir)
                $userModel = new User($db);
                if ($userModel->login($identifier, $password)) {
                    session_regenerate_id(true);
                    unset($_SESSION['customer_id'], $_SESSION['customer_nama'], $_SESSION['customer_telepon']);

                    $_SESSION['user_id'] = $userModel->id;
                    $_SESSION['username'] = $userModel->username;
                    $_SESSION['nama_lengkap'] = $userModel->nama;
                    $_SESSION['user_role'] = $userModel->role;

                    header('Location: dashboard.php');
                    exit();
                }

                // 2. Cek akun pelanggan portal (berdasarkan nomor WhatsApp / telepon)
                $customerModel = new Customer($db);
                $customer = $customerModel->loginPortal($identifier, $password);
                if ($customer) {
                    session_regenerate_id(true);
                    unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['user_role']);

                    $_SESSION['customer_id'] = $customer['id_customer'];
                    $_SESSION['customer_nama'] = $customer['nama_customer'];
                    $_SESSION['customer_telepon'] = $customer['telepon'];

                    header('Location: portal/index.php');
                    exit();
                }

                $error_message = 'Akun tidak ditemukan atau password salah. Pastikan username staf atau nomor WhatsApp pelanggan benar.';
            }
        } elseif ($auth_action === 'register') {
            $nama = trim($_POST['nama_customer'] ?? '');
            $telepon = trim($_POST['telepon'] ?? '');
            $password = $_POST['password'] ?? '';
            $alamat = trim($_POST['alamat'] ?? '');

            $reg_values = [
                'nama_customer' => $nama,
                'telepon' => $telepon,
                'alamat' => $alamat,
            ];

            if ($nama === '' || $telepon === '' || $password === '') {
                $error_message = 'Nama lengkap, nomor WhatsApp, dan password wajib diisi.';
            } elseif (strlen($password) < 6) {
                $error_message = 'Password minimal 6 karakter.';
            } else {
                $customerModel = new Customer($db);
                $cleanPhone = $customerModel->normalizePhone($telepon);
                if ($customerModel->findByPhone($cleanPhone)) {
                    $error_message = 'Nomor WhatsApp sudah terdaftar. Silakan masuk menggunakan tab Masuk.';
                } else {
                    try {
                        $newId = $customerModel->create([
                            'nama_customer' => $nama,
                            'telepon' => $cleanPhone,
                            'password' => $password,
                            'alamat' => $alamat,
                        ]);

                        if ($newId) {
                            session_regenerate_id(true);
                            unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['user_role']);

                            $_SESSION['customer_id'] = $newId;
                            $_SESSION['customer_nama'] = $nama;
                            $_SESSION['customer_telepon'] = $cleanPhone;

                            header('Location: portal/index.php');
                            exit();
                        }
                        $error_message = 'Pendaftaran gagal. Nomor WhatsApp mungkin sudah terdaftar.';
                    } catch (PDOException $e) {
                        $error_message = 'Nomor WhatsApp sudah terdaftar. Silakan masuk menggunakan tab Masuk.';
                    }
                }
            }
        }
    }
}

$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#E0F2FE">
    <title>Masuk - <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css?v=26.7">
</head>
<body class="auth-body">
    <a href="#auth-main" class="skip-link">Lewati ke formulir masuk</a>

    <main id="auth-main" class="auth-shell">
        <section class="auth-aside" aria-label="Informasi sistem PetCare">
            <a href="index.php" class="pl-brand" style="padding-left: 0;">
                <span class="pl-emblem" aria-hidden="true">
                    <img src="assets/images/logo_petcare_mark.png" alt="" class="pl-emblem-img">
                </span>
                <span class="pl-wordmark pl-wordmark-dark"><?php echo htmlspecialchars(strtoupper(APP_NAME), ENT_QUOTES, 'UTF-8'); ?></span>
            </a>

            <div class="auth-aside-copy">
                <span class="eyebrow-text">Satu Pintu Masuk</span>
                <h1 class="auth-display">Akses Portal Pelanggan dan Kasir POS dari satu tempat.</h1>
                <p class="auth-lead">
                    Sistem mengenali jenis akun secara otomatis saat Anda masuk. Staf langsung diarahkan ke aplikasi POS, sedangkan pemilik anabul langsung masuk ke Portal Pelanggan.
                </p>
            </div>

            <div class="auth-routing-notes">
                <div class="routing-item">
                    <span class="routing-tag">Staf POS</span>
                    <p>Gunakan <strong>username staf</strong> (admin atau kasir) untuk masuk ke dashboard operasional, kasir, grooming, dan hotel.</p>
                </div>
                <div class="routing-item">
                    <span class="routing-tag routing-tag-amber">Pelanggan</span>
                    <p>Gunakan <strong>nomor WhatsApp</strong> terdaftar untuk booking layanan, pantau status grooming, dan kelola data anabul.</p>
                </div>
            </div>

            <a href="index.php" class="auth-back-link">Kembali ke Beranda</a>
        </section>

        <section class="auth-panel" aria-label="Formulir autentikasi">
            <div class="auth-mobile-head">
                <a href="index.php" class="pl-brand" style="padding-left: 0;">
                    <span class="pl-emblem" aria-hidden="true">
                        <img src="assets/images/logo_petcare_mark.png" alt="" class="pl-emblem-img">
                    </span>
                    <span class="pl-wordmark pl-wordmark-dark"><?php echo htmlspecialchars(strtoupper(APP_NAME), ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
                <a href="index.php" class="auth-mobile-home">Beranda</a>
            </div>

            <div class="auth-card">
                <div class="auth-tabs" role="tablist" aria-label="Pilih masuk atau daftar">
                    <button
                        type="button"
                        role="tab"
                        id="tab-login"
                        aria-controls="panel-login"
                        aria-selected="<?php echo $active_tab === 'login' ? 'true' : 'false'; ?>"
                        class="auth-tab <?php echo $active_tab === 'login' ? 'is-active' : ''; ?>"
                        data-tab="login"
                    >
                        Masuk
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-register"
                        aria-controls="panel-register"
                        aria-selected="<?php echo $active_tab === 'register' ? 'true' : 'false'; ?>"
                        class="auth-tab <?php echo $active_tab === 'register' ? 'is-active' : ''; ?>"
                        data-tab="register"
                    >
                        Daftar Pelanggan
                    </button>
                </div>

                <?php if ($error_message !== ''): ?>
                    <div class="auth-alert" role="alert">
                        <strong>Gagal:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div id="panel-login" role="tabpanel" aria-labelledby="tab-login" <?php echo $active_tab !== 'login' ? 'hidden' : ''; ?>>
                    <h2 class="auth-form-title">Masuk ke Akun Anda</h2>
                    <p class="auth-form-sub">Masukkan username staf POS atau nomor WhatsApp pelanggan.</p>

                    <form method="POST" action="login.php" class="auth-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="auth_action" value="login">

                        <div class="field-group">
                            <label for="login-identifier" class="field-label">Nomor WhatsApp / Nama atau Username Staf</label>
                            <input
                                type="text"
                                id="login-identifier"
                                name="identifier"
                                class="field-input"
                                autocomplete="username"
                                placeholder="No. WA atau username"
                                value="<?php echo htmlspecialchars($identifier_value, ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label for="login-password" class="field-label">Password</label>
                            <div class="password-wrap">
                                <input
                                    type="password"
                                    id="login-password"
                                    name="password"
                                    class="field-input"
                                    autocomplete="current-password"
                                    placeholder="Password akun"
                                    required
                                >
                                <button type="button" class="toggle-pass-btn" data-target="login-password" aria-label="Tampilkan atau sembunyikan password">
                                    Lihat
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn-amber btn-full">Masuk Sekarang</button>
                    </form>
                </div>

                <div id="panel-register" role="tabpanel" aria-labelledby="tab-register" <?php echo $active_tab !== 'register' ? 'hidden' : ''; ?>>
                    <h2 class="auth-form-title">Buat Akun Pelanggan</h2>
                    <p class="auth-form-sub">Daftar gratis untuk booking hotel, grooming, dan konsultasi dokter.</p>

                    <form method="POST" action="login.php?tab=register" class="auth-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="auth_action" value="register">

                        <div class="field-group">
                            <label for="reg-nama" class="field-label">Nama Lengkap</label>
                            <input
                                type="text"
                                id="reg-nama"
                                name="nama_customer"
                                class="field-input"
                                autocomplete="name"
                                placeholder="Nama pemilik anabul"
                                value="<?php echo htmlspecialchars($reg_values['nama_customer'], ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label for="reg-telepon" class="field-label">Nomor WhatsApp Aktif</label>
                            <input
                                type="tel"
                                id="reg-telepon"
                                name="telepon"
                                class="field-input"
                                autocomplete="tel"
                                placeholder="08xxxxxxxxxx"
                                value="<?php echo htmlspecialchars($reg_values['telepon'], ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label for="reg-password" class="field-label">Buat Password</label>
                            <div class="password-wrap">
                                <input
                                    type="password"
                                    id="reg-password"
                                    name="password"
                                    class="field-input"
                                    autocomplete="new-password"
                                    placeholder="Minimal 6 karakter"
                                    minlength="6"
                                    required
                                >
                                <button type="button" class="toggle-pass-btn" data-target="reg-password" aria-label="Tampilkan atau sembunyikan password">
                                    Lihat
                                </button>
                            </div>
                        </div>

                        <div class="field-group">
                            <label for="reg-alamat" class="field-label">Alamat (Opsional)</label>
                            <input
                                type="text"
                                id="reg-alamat"
                                name="alamat"
                                class="field-input"
                                autocomplete="street-address"
                                placeholder="Alamat tempat tinggal"
                                value="<?php echo htmlspecialchars($reg_values['alamat'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <button type="submit" class="btn-coral btn-full">Daftar & Masuk ke Portal</button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const tabs = document.querySelectorAll('.auth-tab');
            const panels = {
                login: document.getElementById('panel-login'),
                register: document.getElementById('panel-register')
            };

            function activateTab(name) {
                tabs.forEach((btn) => {
                    const active = btn.dataset.tab === name;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                Object.keys(panels).forEach((key) => {
                    panels[key].hidden = key !== name;
                });
            }

            tabs.forEach((btn) => {
                btn.addEventListener('click', () => activateTab(btn.dataset.tab));
            });

            document.querySelectorAll('.toggle-pass-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.dataset.target);
                    if (!input) return;
                    const showing = input.type === 'text';
                    input.type = showing ? 'password' : 'text';
                    btn.textContent = showing ? 'Lihat' : 'Tutup';
                });
            });
        })();
    </script>
</body>
</html>
