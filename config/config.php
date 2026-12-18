<?php
// Konfigurasi umum aplikasi PetCare
date_default_timezone_set('Asia/Jakarta');
if (!defined('BASE_URL')) {
    $env_url = getenv('BASE_URL') ?: ($_ENV['BASE_URL'] ?? null);
    if (!empty($env_url)) {
        define('BASE_URL', rtrim($env_url, '/') . '/');
    } elseif (isset($_SERVER['HTTP_HOST'])) {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
        $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base_path = preg_replace('#/(portal|assets/css|config)(/.*)?$#', '', rtrim($script_dir, '/'));
        $base_path = ($base_path === '' || $base_path === '.') ? '/' : '/' . ltrim($base_path, '/') . '/';
        define('BASE_URL', $proto . $_SERVER['HTTP_HOST'] . $base_path);
    } else {
        define('BASE_URL', 'http://localhost/petcareV2/');
    }
}
if (!defined('APP_NAME')) {
    define('APP_NAME', 'PetCare');
}

// Konfigurasi session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

// Autoload classes
spl_autoload_register(function ($class_name) {
    $directories = [
        __DIR__ . '/../classes/',
        __DIR__ . '/../models/',
        __DIR__ . '/../controllers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Include database connection
require_once __DIR__ . '/database.php';

// Helper functions staf internal
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit();
    }
}

// Helper functions pelanggan (portal mandiri)
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id']) && isset($_SESSION['customer_nama']);
}

function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data ?? '');
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function formatCurrency($amount) {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function formatTanggalWaktu($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    return date('d/m/Y H:i', $time);
}

function formatTanggal($date) {
    if (!$date) return '-';
    $time = strtotime($date);
    return date('d/m/Y', $time);
}

/**
 * Resolve illustration avatar path for a pet based on species and breed.
 */
function resolvePetAvatar($spesies, $ras = '', $prefix = '') {
    $sp = strtolower(trim((string)$spesies));
    $br = strtolower(trim((string)$ras));

    $maps = [
        'anjing' => [
            'default' => 'dog_golden.jpg',
            'breeds' => [
                'poodle' => 'dog_poodle.jpg',
                'pomeranian' => 'dog_pomeranian.jpg',
                'shih' => 'dog_shih_tzu.jpg',
                'golden' => 'dog_golden.jpg',
                'husky' => 'dog_husky.jpg',
                'chihuahua' => 'dog_chihuahua.jpg',
                'beagle' => 'dog_beagle.jpg',
                'corgi' => 'dog_corgi.jpg',
                'french' => 'dog_french_bulldog.jpg',
                'bulldog' => 'dog_french_bulldog.jpg',
                'pug' => 'dog_pug.jpg',
                'maltese' => 'dog_maltese.jpg',
                'bichon' => 'dog_bichon_frise.jpg',
                'labrador' => 'dog_labrador.jpg',
                'mix' => 'dog_mix.jpg',
                'campuran' => 'dog_mix.jpg',
            ],
        ],
        'kelinci' => [
            'default' => 'rabbit_holland_lop.jpg',
            'breeds' => [
                'holland' => 'rabbit_holland_lop.jpg',
                'netherland' => 'rabbit_netherland_dwarf.jpg',
                'dwarf' => 'rabbit_netherland_dwarf.jpg',
                'anggora' => 'rabbit_anggora.jpg',
                'rex' => 'rabbit_rex.jpg',
                'fuzzy' => 'rabbit_fuzzy_lop.jpg',
                'flemish' => 'rabbit_flemish_giant.jpg',
                'giant' => 'rabbit_flemish_giant.jpg',
                'lokal' => 'rabbit_lokal.jpg',
                'campuran' => 'rabbit_lokal.jpg',
            ],
        ],
        'kucing' => [
            'default' => 'cat_domestic.jpg',
            'breeds' => [
                'persia' => 'cat_persia.jpg',
                'anggora' => 'cat_anggora.jpg',
                'british' => 'cat_british_shorthair.jpg',
                'scottish' => 'cat_scottish_fold.jpg',
                'himalaya' => 'cat_himalaya.jpg',
                'maine' => 'cat_maine_coon.jpg',
                'ragdoll' => 'cat_ragdoll.jpg',
                'bengal' => 'cat_bengal.jpg',
                'siam' => 'cat_siam.jpg',
                'sphynx' => 'cat_sphynx.jpg',
                'munchkin' => 'cat_munchkin.jpg',
                'mix' => 'cat_mix.jpg',
                'campuran' => 'cat_mix.jpg',
            ],
        ],
    ];

    $group = $maps[$sp] ?? $maps['kucing'];
    $file = $group['default'];
    if ($br !== '') {
        foreach ($group['breeds'] as $kw => $candidate) {
            if (str_contains($br, $kw)) {
                $file = $candidate;
                break;
            }
        }
    }

    return $prefix . 'assets/images/pets/' . $file;
}

/**
 * Render clean inline Lucide-style SVG icon to avoid raw Unicode emoji UI slop.
 */
function petcareSvgIcon($name, $size = 15, $class = '') {
    $icons = [
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'box' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>',
        'paw' => '<circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/>',
        'note' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'log-in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'building' => '<rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>',
        'store' => '<path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5m8.774-10.69a1.12 1.12 0 0 0-1.549 0a2.5 2.5 0 0 1-3.451 0a1.12 1.12 0 0 0-1.548 0a2.5 2.5 0 0 1-3.452 0a1.12 1.12 0 0 0-1.549 0a2.5 2.5 0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 4.192a2.5 2.5 0 0 1-3.774 3.244"/><path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/>',
        'palette' => '<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
        'save' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
        'scale' => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
        'printer' => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect width="12" height="8" x="6" y="14" rx="1"/>',
    ];
    $body = $icons[$name] ?? '';
    if ($body === '') return '';
    $s = (int)$size;
    $cls = $class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"' : '';
    return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:inline-block;vertical-align:-0.15em;flex-shrink:0;">' . $body . '</svg>';
}

/**
 * Determine whether a pet allergy note describes an actual allergy (not "Tidak ada alergi" or "-").
 */
function petcareHasRealAllergy($note) {
    $clean = strtolower(trim((string)$note));
    if ($clean === '') {
        return false;
    }
    $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clean);
    $clean = trim(preg_replace('/\s+/', ' ', $clean));
    if ($clean === '') {
        return false;
    }
    $nonAllergies = [
        'tidak ada',
        'tidak ada alergi',
        'tiada',
        'tiada alergi',
        'nihil',
        'normal',
        'none',
        'no',
        'no allergy',
        'no allergies',
        'aman',
        'belum ada',
        'kosong',
    ];
    return !in_array($clean, $nonAllergies, true);
}
