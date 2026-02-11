<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

// Ensure user is logged in
require_login();

header('Content-Type: application/json');

try {
    $suggestionsFolder = '../uploads/suggestions/';
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // If caller requests only categories list
    if (!empty($_GET['list_categories'])) {
        $categories = [];
        if (is_dir($suggestionsFolder)) {
            $entries = scandir($suggestionsFolder);
            foreach ($entries as $e) {
                if ($e === '.' || $e === '..') continue;
                if (is_dir($suggestionsFolder . $e)) {
                    $categories[] = $e;
                }
            }
        }
        echo json_encode(['success' => true, 'categories' => $categories]);
        exit;
    }

    $images = [];

    // If a category is specified, list images inside that folder
    $category = '';
    if (!empty($_GET['category'])) {
        $category = preg_replace('/[^A-Za-z0-9_\-]/', '', $_GET['category']);
    }

    if (!is_dir($suggestionsFolder)) {
        echo json_encode(['success' => true, 'images' => []]);
        exit;
    }

    if ($category) {
        $folder = $suggestionsFolder . $category . '/';
        if (is_dir($folder)) {
            $files = scandir($folder);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($extension, $allowedExtensions) && is_file($folder . $file)) {
                    $images[] = [
                        'url' => 'uploads/suggestions/' . $category . '/' . $file,
                        'name' => pathinfo($file, PATHINFO_FILENAME) . '_' . pathinfo($file, PATHINFO_EXTENSION),
                        'extension' => $extension,
                        'size' => filesize($folder . $file)
                    ];
                }
            }
        }
    } else {
        // No category: return images in root and in subfolders (include category field in url)
        $entries = scandir($suggestionsFolder);
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $path = $suggestionsFolder . $entry;
            if (is_file($path)) {
                $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if (in_array($extension, $allowedExtensions)) {
                    $images[] = [
                        'url' => 'uploads/suggestions/' . $entry,
                        'name' => pathinfo($entry, PATHINFO_FILENAME),
                        'extension' => $extension,
                        'size' => filesize($path)
                    ];
                }
            } elseif (is_dir($path)) {
                $subfiles = scandir($path);
                foreach ($subfiles as $file) {
                    if ($file === '.' || $file === '..') continue;
                    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    if (in_array($extension, $allowedExtensions) && is_file($path . '/' . $file)) {
                        $images[] = [
                            'url' => 'uploads/suggestions/' . $entry . '/' . $file,
                            'name' => pathinfo($file, PATHINFO_FILENAME),
                            'extension' => $extension,
                            'size' => filesize($path . '/' . $file),
                            'category' => $entry
                        ];
                    }
                }
            }
        }
    }

    echo json_encode([
        'success' => true,
        'images' => $images
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading suggested images: ' . $e->getMessage()
    ]);
}
?> 
