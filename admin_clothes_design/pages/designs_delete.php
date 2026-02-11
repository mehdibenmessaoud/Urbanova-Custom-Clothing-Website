<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$auth = new AdminAuth();
$auth->requireAdmin();

$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    // Fetch image filenames and JSON before deleting
    $stmt = $pdo->prepare('SELECT front_preview, back_preview, front_json, back_json FROM designs WHERE id = ?');
    $stmt->execute([$id]);
    $design = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($design) {
        // 1. Delete preview images
        foreach (['front_preview', 'back_preview'] as $imgCol) {
            if (!empty($design[$imgCol])) {
                $relativePath = ltrim($design[$imgCol], '/\\');
                $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
                $filePath = __DIR__ . '/../../' . $relativePath;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        }
        // 2. Parse canvas JSON and delete all referenced image files in uploads/designs/
        foreach (['front_json', 'back_json'] as $jsonCol) {
            if (!empty($design[$jsonCol])) {
                $json = json_decode($design[$jsonCol], true);
                if (isset($json['objects']) && is_array($json['objects'])) {
                    foreach ($json['objects'] as $obj) {
                        if (isset($obj['type']) && $obj['type'] === 'image' && !empty($obj['src'])) {
                            if (strpos($obj['src'], '/uploads/designs/') !== false) {
                                $parts = parse_url($obj['src']);
                                $relPath = isset($parts['path']) ? ltrim($parts['path'], '/\\') : '';
                                $relPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relPath);
                                if (stripos($relPath, 'Urbanova' . DIRECTORY_SEPARATOR) === 0) {
                                    $relPath = substr($relPath, strlen('Urbanova' . DIRECTORY_SEPARATOR));
                                }
                                $imgFile = __DIR__ . '/../../' . $relPath;
                                if (file_exists($imgFile)) {
                                    unlink($imgFile);
                                }
                            }
                        }
                    }
                }
            }
        }
    }
    // Now delete the design from the database
    $stmt = $pdo->prepare('DELETE FROM designs WHERE id = ?');
    $stmt->execute([$id]);
    $_SESSION['flash_message'] = 'Design deleted successfully!';
    $_SESSION['flash_type'] = 'success';
}
header('Location: designs.php');
exit; 
