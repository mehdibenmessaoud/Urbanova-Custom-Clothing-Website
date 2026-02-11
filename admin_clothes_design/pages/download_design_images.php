<?php
// admin_clothes_design/pages/download_design_images.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/error.log');
ini_set('memory_limit', '1024M');
ob_clean();

$design_id = isset($_GET['design_id']) ? (int)$_GET['design_id'] : 0;
if (!$design_id) {
    http_response_code(400);
    echo 'Missing design_id.';
    exit;
}

// Fetch design data
$pdo = (new Database())->getPdo();
$stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
$stmt->execute([$design_id]);
$design = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$design) {
    http_response_code(404);
    echo 'Design not found.';
    exit;
}

// Prepare files for ZIP (only pre-generated PNGs)
$files = [];
if (!empty($design['front_preview']) && file_exists(__DIR__ . '/../../' . $design['front_preview'])) {
    $files[] = [__DIR__ . '/../../' . $design['front_preview'], 'front_preview.png'];
}
if (!empty($design['back_preview']) && file_exists(__DIR__ . '/../../' . $design['back_preview'])) {
    $files[] = [__DIR__ . '/../../' . $design['back_preview'], 'back_preview.png'];
}
if (!empty($design['front_zone']) && file_exists(__DIR__ . '/../../' . $design['front_zone'])) {
    $files[] = [__DIR__ . '/../../' . $design['front_zone'], 'front_zone.png'];
}
if (!empty($design['back_zone']) && file_exists(__DIR__ . '/../../' . $design['back_zone'])) {
    $files[] = [__DIR__ . '/../../' . $design['back_zone'], 'back_zone.png'];
}

// Create ZIP
$tmp_dir = sys_get_temp_dir() . '/design_download_' . uniqid();
if (!mkdir($tmp_dir, 0777, true)) {
    http_response_code(500);
    echo 'Failed to create temp dir.';
    exit;
}
$zip_path = "$tmp_dir/design_images_{$design_id}.zip";
$zip = new ZipArchive();
if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
    http_response_code(500);
    echo 'Failed to create ZIP.';
    exit;
}
foreach ($files as $file) {
    if (is_array($file)) {
        $zip->addFile($file[0], $file[1]);
    } else {
        $zip->addFile($file, basename($file));
    }
}
$zip->close();

// Output ZIP for download
if (file_exists($zip_path)) {
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="design_images_' . $design_id . '.zip"');
    header('Content-Length: ' . filesize($zip_path));
    flush();
    readfile($zip_path);
} else {
    error_log('ZIP file not found: ' . $zip_path);
    http_response_code(500);
    echo 'ZIP file not found.';
}
// Cleanup temp files (after download)
if (file_exists($zip_path)) @unlink($zip_path);
@rmdir($tmp_dir);
exit; 