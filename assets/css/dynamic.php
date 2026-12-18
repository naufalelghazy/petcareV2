<?php
// Dynamic CSS Generator synced with PetCare shadcn/ui POS Theme
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();
$pengaturan = new Pengaturan($db);

$allSettings = $pengaturan->getAll();

$savedPrimary = trim($allSettings['warna_primary'] ?? '');
// Migrate legacy default #0284c7 smoothly to PetCare primary #0277A8 while respecting custom admin overrides
$warna_primary = ($savedPrimary === '' || strtolower($savedPrimary) === '#0284c7') ? '#0277A8' : $savedPrimary;
$warna_secondary = trim($allSettings['warna_secondary'] ?? '') ?: '#0369A1';
$warna_success = trim($allSettings['warna_success'] ?? '') ?: '#047857';
$warna_danger = trim($allSettings['warna_danger'] ?? '') ?: '#DC2626';
$warna_warning = trim($allSettings['warna_warning'] ?? '') ?: '#D97706';
$warna_info = trim($allSettings['warna_info'] ?? '') ?: '#0277A8';

function hexToRgba($hex, $alpha = 0.12) {
    $hex = ltrim(trim((string)$hex), '#');
    if (strlen($hex) === 3) {
        $r = hexdec($hex[0] . $hex[0]);
        $g = hexdec($hex[1] . $hex[1]);
        $b = hexdec($hex[2] . $hex[2]);
    } elseif (strlen($hex) === 6) {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    } else {
        return "rgba(2, 119, 168, $alpha)";
    }
    return "rgba($r, $g, $b, $alpha)";
}

header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
?>
/* Dynamic PetCare shadcn/ui Token Overrides */
:root {
    --color-primary: <?php echo htmlspecialchars($warna_primary, ENT_QUOTES, 'UTF-8'); ?>;
    --color-primary-dark: <?php echo htmlspecialchars($warna_secondary, ENT_QUOTES, 'UTF-8'); ?>;
    --color-primary-soft: <?php echo hexToRgba($warna_primary, 0.12); ?>;
    --primary: var(--color-primary);
    --primary-hover: var(--color-primary-dark);
    --ring: var(--color-primary);
    --color-success: <?php echo htmlspecialchars($warna_success, ENT_QUOTES, 'UTF-8'); ?>;
    --color-success-soft: <?php echo hexToRgba($warna_success, 0.12); ?>;
    --color-warning: <?php echo htmlspecialchars($warna_warning, ENT_QUOTES, 'UTF-8'); ?>;
    --color-warning-soft: <?php echo hexToRgba($warna_warning, 0.14); ?>;
    --color-danger: <?php echo htmlspecialchars($warna_danger, ENT_QUOTES, 'UTF-8'); ?>;
    --color-danger-soft: <?php echo hexToRgba($warna_danger, 0.12); ?>;
    --color-info: <?php echo htmlspecialchars($warna_info, ENT_QUOTES, 'UTF-8'); ?>;
    --color-info-soft: <?php echo hexToRgba($warna_info, 0.12); ?>;
}
