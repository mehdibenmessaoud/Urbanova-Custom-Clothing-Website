<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'suggestion_images';
$pdo = (new Database())->getPdo();

$message = '';
$error = '';

// Helper: convert PHP size string (e.g. "40M") to bytes
function phpSizeToBytes($s) {
    $s = trim($s);
    $last = strtolower($s[strlen($s)-1]);
    $value = (int)$s;
    switch($last) {
        case 'g':
            $value *= 1024;
        case 'm':
            $value *= 1024;
        case 'k':
            $value *= 1024;
    }
    return $value;
}

// Compute server upload/post limits (bytes)
$server_post_max = phpSizeToBytes(ini_get('post_max_size'));
$server_upload_max = phpSizeToBytes(ini_get('upload_max_filesize'));
$max_post_bytes = min($server_post_max, $server_upload_max);

// If PHP reports a too-large POST via CONTENT_LENGTH, add a friendly error
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['CONTENT_LENGTH'])) {
    $contentLength = (int) $_SERVER['CONTENT_LENGTH'];
    if ($contentLength > $max_post_bytes) {
        $error = "Upload failed: total upload size (" . number_format($contentLength) . " bytes) exceeds server limit of " . number_format($max_post_bytes) . " bytes. Please upload fewer or smaller files, or increase post_max_size/upload_max_filesize in php.ini.";
    }
}

// Debug: Log POST data for troubleshooting
if ($_POST) {
    error_log("POST data received: " . print_r($_POST, true));
}

$base_suggestions_dir = __DIR__ . '/../../uploads/suggestions/';

// Ensure base suggestions directory exists
if (!is_dir($base_suggestions_dir)) {
    mkdir($base_suggestions_dir, 0755, true);
}

// Load categories (subfolders)
$categories = [];
$dirContents = scandir($base_suggestions_dir);
foreach ($dirContents as $entry) {
    if ($entry === '.' || $entry === '..') continue;
    if (is_dir($base_suggestions_dir . $entry)) {
        $categories[] = $entry;
    }
}

// Selected category from POST (upload) or GET (view)
$selected_category = '';
if (!empty($_POST['category'])) {
    $selected_category = preg_replace('/[^A-Za-z0-9_\\-]/', '', $_POST['category']);
} elseif (!empty($_GET['category'])) {
    $selected_category = preg_replace('/[^A-Za-z0-9_\\-]/', '', $_GET['category']);
}

// Handle add / update / delete category actions
if ($_POST['action'] ?? '' === 'add_category') {
    $new_cat = $_POST['new_category'] ?? '';
    $new_cat = preg_replace('/[^A-Za-z0-9_\\-]/', '', trim($new_cat));
    if ($new_cat === '') {
        $error = 'Invalid category name.';
    } else {
        $cat_path = $base_suggestions_dir . $new_cat;
        if (!is_dir($cat_path)) {
            if (mkdir($cat_path, 0755, true)) {
                $message = "Category '$new_cat' created.";
                $categories[] = $new_cat;
                $selected_category = $new_cat;
            } else {
                $error = "Failed to create category folder '$new_cat'.";
            }
        } else {
            $error = "Category '$new_cat' already exists.";
        }
    }
}

if ($_POST['action'] ?? '' === 'update_category') {
    $old = preg_replace('/[^A-Za-z0-9_\\-]/', '', $_POST['old_category'] ?? '');
    $new = preg_replace('/[^A-Za-z0-9_\\-]/', '', $_POST['new_category_name'] ?? '');
    if ($old === '' || $new === '') {
        $error = 'Invalid category names.';
    } else {
        $old_path = $base_suggestions_dir . $old;
        $new_path = $base_suggestions_dir . $new;
        if (!is_dir($old_path)) {
            $error = "Category '$old' does not exist.";
        } elseif (is_dir($new_path)) {
            $error = "Category '$new' already exists.";
        } else {
            if (rename($old_path, $new_path)) {
                $message = "Category renamed from '$old' to '$new'.";
                // Refresh categories
                $categories = array_values(array_diff($categories, [$old]));
                $categories[] = $new;
                $selected_category = $new;
            } else {
                $error = "Failed to rename category.";
            }
        }
    }
}

if ($_POST['action'] ?? '' === 'delete_category') {
    $del = preg_replace('/[^A-Za-z0-9_\\-]/', '', $_POST['delete_category'] ?? '');
    if ($del === '') {
        $error = 'Invalid category.';
    } else {
        $del_path = $base_suggestions_dir . $del;
        if (!is_dir($del_path)) {
            $error = "Category '$del' not found.";
        } else {
            // Only allow deletion if directory is empty
            $files = array_diff(scandir($del_path), ['.', '..']);
            if (count($files) > 0) {
                $error = "Category '$del' is not empty. Please remove images first.";
            } else {
                if (rmdir($del_path)) {
                    $message = "Category '$del' deleted.";
                    $categories = array_values(array_diff($categories, [$del]));
                    $selected_category = '';
                } else {
                    $error = "Failed to delete category '$del'.";
                }
            }
        }
    }
}

// Handle file upload
if ($_POST['action'] ?? '' === 'upload') {
    $upload_dir = $base_suggestions_dir . ($selected_category ? $selected_category . '/' : '');
    
    // Create category directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (isset($_FILES['suggestion_images']) && !empty($_FILES['suggestion_images']['name'][0])) {
        $uploaded_count = 0;
        $failed_count = 0;
        
        foreach ($_FILES['suggestion_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['suggestion_images']['error'][$key] === UPLOAD_ERR_OK) {
                $file_name = $_FILES['suggestion_images']['name'][$key];
                $file_size = $_FILES['suggestion_images']['size'][$key];
                $file_type = $_FILES['suggestion_images']['type'][$key];
                
                // Validate file type
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($file_type, $allowed_types)) {
                    $error .= "File '$file_name' is not a valid image type.<br>";
                    $failed_count++;
                    continue;
                }
                
                // Validate file size (15MB max)
                if ($file_size > 15 * 1024 * 1024) {
                    $error .= "File '$file_name' is too large (max 15MB).<br>";
                    $failed_count++;
                    continue;
                }
                
                // Keep original filename but make it unique
                $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                $file_base = pathinfo($file_name, PATHINFO_FILENAME);
                $sanitized_base = preg_replace('/[^A-Za-z0-9_\-\s]/', '_', $file_base);


                $unique_filename = $sanitized_base . '_' . uniqid() . '.' . $file_extension;
                $destination = $upload_dir . $unique_filename;

                
                // Move uploaded file
                if (move_uploaded_file($tmp_name, $destination)) {
                    $uploaded_count++;
                } else {
                    $error .= "Failed to upload '$file_name'.<br>";
                    $failed_count++;
                }
            } else {
                $error .= "Error uploading file: " . $_FILES['suggestion_images']['name'][$key] . "<br>";
                $failed_count++;
            }
        }
        
        if ($uploaded_count > 0) {
            $message = "Successfully uploaded $uploaded_count image(s).";
        }
        if ($failed_count > 0) {
            $error .= "Failed to upload $failed_count image(s).";
        }
    } else {
        $error = "Please select at least one image to upload.";
    }
}

// Handle file deletion
if ($_POST['action'] ?? '' === 'delete') {
    $file_name = $_POST['file_name'] ?? '';
    $file_category = preg_replace('/[^A-Za-z0-9_\\-]/', '', $_POST['file_category'] ?? '');
    
    // Validate filename to prevent directory traversal
    if (empty($file_name) || strpos($file_name, '/') !== false || strpos($file_name, '\\') !== false) {
        $error = "Invalid filename provided.";
    } else {
        $file_path = $base_suggestions_dir . ($file_category ? $file_category . '/' : '') . $file_name;
        
        if (file_exists($file_path) && is_file($file_path)) {
            if (unlink($file_path)) {
                $message = "Image '$file_name' deleted successfully.";
            } else {
                $error = "Failed to delete image '$file_name'.";
            }
        } else {
            $error = "Image '$file_name' not found or is not a file.";
        }
    }
}

// Handle bulk deletion
if ($_POST['action'] ?? '' === 'bulk_delete') {
    $selected_files = $_POST['selected_files'] ?? [];
    $selected_files_categories = $_POST['selected_files_categories'] ?? [];
    $deleted_count = 0;
    $failed_count = 0;
    
    foreach ($selected_files as $idx => $file_name) {
        $file_category = isset($selected_files_categories[$idx]) ? preg_replace('/[^A-Za-z0-9_\\-]/', '', $selected_files_categories[$idx]) : '';
        // Validate filename to prevent directory traversal
        if (empty($file_name) || strpos($file_name, '/') !== false || strpos($file_name, '\\') !== false) {
            $failed_count++;
            continue;
        }
        
        $file_path = $base_suggestions_dir . ($file_category ? $file_category . '/' : '') . $file_name;
        if (file_exists($file_path) && is_file($file_path) && unlink($file_path)) {
            $deleted_count++;
        } else {
            $failed_count++;
        }
    }
    
    if ($deleted_count > 0) {
        $message = "Successfully deleted $deleted_count image(s).";
    }
    if ($failed_count > 0) {
        $error = "Failed to delete $failed_count image(s).";
    }
}

// Build list of suggestion images for the selected category (or all when none)
$suggestion_images = [];
if ($selected_category) {
    $dir = $base_suggestions_dir . $selected_category . '/';
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && is_file($dir . $file)) {
                $file_path = $dir . $file;
                $suggestion_images[] = [
                    'name' => $file,
                    'size' => filesize($file_path),
                    'modified' => filemtime($file_path),
                    'url' => '/Urbanova/uploads/suggestions/' . $selected_category . '/' . $file,
                    'category' => $selected_category
                ];
            }
        }
    }
} else {
    // When no category selected, list images in root and in subfolders grouped by category
    $files = scandir($base_suggestions_dir);
    foreach ($files as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $path = $base_suggestions_dir . $entry;
        if (is_file($path)) {
            $suggestion_images[] = [
                'name' => $entry,
                'size' => filesize($path),
                'modified' => filemtime($path),
                'url' => '/Urbanova/uploads/suggestions/' . $entry,
                'category' => ''
            ];
        } elseif (is_dir($path)) {
            $subfiles = scandir($path);
            foreach ($subfiles as $file) {
                if ($file === '.' || $file === '..') continue;
                if (is_file($path . '/' . $file)) {
                    $suggestion_images[] = [
                        'name' => $file,
                        'size' => filesize($path . '/' . $file),
                        'modified' => filemtime($path . '/' . $file),
                        'url' => '/Urbanova/uploads/suggestions/' . $entry . '/' . $file,
                        'category' => $entry
                    ];
                }
            }
        }
    }
}

// Sort by modification time (newest first)
usort($suggestion_images, function($a, $b) {
    return $b['modified'] - $a['modified'];
});



include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">
                    <i class="fas fa-images"></i> Manage Suggestion Images
                </h1>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Categories CRUD -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-folder"></i> Categories</h5>
                    <div>
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#renameCategoryModal">Rename Category</button>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteCategoryModal">Delete Category</button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($categories)): ?>
                        <div class="text-muted">No categories yet. Create one in the upload area.</div>
                    <?php else: ?>
                        <div class="row g-2">
                            <?php foreach ($categories as $cat): ?>
                                <div class="col-auto">
                                    <button class="btn btn-sm <?php echo ($selected_category === $cat) ? 'btn-primary' : 'btn-outline-primary'; ?>" onclick="window.location.href='?category=' + encodeURIComponent('<?php echo rawurlencode($cat); ?>')">
                                        <?php echo htmlspecialchars($cat); ?>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="small text-muted">Tip: Click a category to filter images in the listing below.</div>
                </div>
            </div>



            <!-- Upload Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-upload"></i> Upload Suggestion Images
                    </h5>
                </div>
                <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                                <input type="hidden" name="action" value="upload">

                                <div class="row g-2 mb-3">
                                    <div class="col-md-6">
                                        <label for="category_select" class="form-label">Category</label>
                                        <select id="category_select" name="category" class="form-select">
                                            <option value="">-- Select category (optional) --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php if ($selected_category === $cat) echo 'selected'; ?>><?php echo htmlspecialchars($cat); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="new_category" class="form-label">Create new category</label>
                                        <div class="input-group">
                                            <input type="text" id="new_category" name="new_category" class="form-control" placeholder="e.g. anime">
                                            <button type="submit" name="action" value="add_category" class="btn btn-outline-secondary">Create</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="suggestion_images" class="form-label">Select Images</label>
                                    <input type="file" class="form-control" id="suggestion_images" name="suggestion_images[]" 
                                           multiple accept="image/*">
                                    <div class="form-text">
                                        You can select multiple images. Supported formats: JPG, PNG, GIF, WebP. Max size: 15MB per image.
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div id="imagePreview" class="row g-2"></div>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Upload Images
                                </button>
                            </form>
                </div>
            </div>

            <!-- Images List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> Suggestion Images (<?php echo count($suggestion_images); ?>)
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" id="selectAll" onchange="selectAll()">
                            <label class="form-check-label small" for="selectAll">Select all</label>
                        </div>
                        <?php if (count($suggestion_images) > 0): ?>
                            <button type="button" class="btn btn-danger btn-sm" onclick="bulkDelete()">
                                <i class="fas fa-trash"></i> Delete Selected
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (count($suggestion_images) === 0): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-images fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No suggestion images found</h5>
                            <p class="text-muted">Upload some images to get started.</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" id="bulkDeleteForm">
                            <input type="hidden" name="action" value="bulk_delete">
                            
                            <div class="row g-3">
                                <?php foreach ($suggestion_images as $idx => $image): ?>
                                    <div class="col-md-3 col-sm-4 col-6">
                                        <div class="card h-100">
                                            <div class="card-body p-2">
                                                <div class="form-check">
                               <input class="form-check-input" type="checkbox" 
                                   name="selected_files[]" value="<?php echo htmlspecialchars($image['name']); ?>"
                                   data-category="<?php echo htmlspecialchars($image['category'] ?? ''); ?>"
                                   id="check_<?php echo md5($image['name'] . ($image['category'] ?? '')); ?>">
                                                    <label class="form-check-label" for="check_<?php echo md5($image['name'] . ($image['category'] ?? '')); ?>">
                                                        <img src="<?php echo htmlspecialchars($image['url']); ?>" 
                                                             class="img-fluid rounded" 
                                                             style="max-height: 150px; width: 100%; object-fit: cover;"
                                                             alt="<?php echo htmlspecialchars($image['name']); ?>"
                                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                                             onload="this.nextElementSibling.style.display='none';">
                                                        <div style="display:none; background:#f8f9fa; border:1px solid #dee2e6; height:150px; display:flex; align-items:center; justify-content:center; color:#6c757d;">
                                                            <small>Image not found</small>
                                                        </div>
                                                    </label>
                                                </div>
                                                
                                                <div class="mt-2">
                                                    <small class="text-muted d-block">
                                                        <?php echo htmlspecialchars($image['name']); ?>
                                                    </small>
                                                    <small class="text-muted d-block">
                                                        <?php echo number_format($image['size'] / 1024, 1); ?> KB
                                                    </small>
                                                    <small class="text-muted d-block">
                                                        <?php echo date('M j, Y g:i A', $image['modified']); ?>
                                                    </small>
                                                    <?php if (!empty($image['category'])): ?>
                                                        <small class="text-muted d-block">Category: <?php echo htmlspecialchars($image['category']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="mt-2 d-flex gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            onclick="copyImageUrl('<?php echo htmlspecialchars($image['url']); ?>')">
                                                        <i class="fas fa-copy"></i> Copy URL
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            onclick="deleteImage('<?php echo htmlspecialchars($image['name']); ?>', '<?php echo htmlspecialchars($image['category'] ?? ''); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this image?</p>
                <p class="text-muted" id="deleteFileName"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="file_name" id="deleteFileInput">
                    <input type="hidden" name="file_category" id="deleteFileCategoryInput">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Rename Category Modal -->
<div class="modal fade" id="renameCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rename Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_category">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select category to rename</label>
                        <select name="old_category" class="form-select" required>
                            <option value="">-- Select category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New category name</label>
                        <input type="text" name="new_category_name" class="form-control" placeholder="e.g. anime" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Rename</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Category Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="delete_category">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select category to delete</label>
                        <select name="delete_category" class="form-select" required>
                            <option value="">-- Select category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-warning small">Note: Category must be empty to be deleted. Remove images first or delete them from this interface.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Image preview functionality
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('suggestion_images');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            if (preview) {
                preview.innerHTML = '';
                
                for (let i = 0; i < e.target.files.length; i++) {
                    const file = e.target.files[i];
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const div = document.createElement('div');
                            div.className = 'col-md-3 col-sm-4 col-6';
                            div.innerHTML = `
                                <div class="card">
                                    <img src="${e.target.result}" class="card-img-top" style="height: 150px; object-fit: cover;" 
                                         alt="${file.name}" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                    <div style="display:none; background:#f8f9fa; border:1px solid #dee2e6; height:150px; display:flex; align-items:center; justify-content:center; color:#6c757d;">
                                        <small>Preview failed</small>
                                    </div>
                                    <div class="card-body p-2">
                                        <small class="text-muted">${file.name}</small>
                                        <br><small class="text-muted">${(file.size / 1024).toFixed(1)} KB</small>
                                    </div>
                                </div>
                            `;
                            preview.appendChild(div);
                        };
                        reader.onerror = function() {
                            console.error('Error reading file:', file.name);
                        };
                        reader.readAsDataURL(file);
                    }
                }
            }
        });

        // Client-side: prevent submitting a form that will exceed server POST/upload limits
        // MAX_POST_BYTES is provided by PHP above
        const uploadForm = document.getElementById('uploadForm');
        const MAX_POST_BYTES = <?php echo isset($max_post_bytes) ? (int)$max_post_bytes : (15 * 1024 * 1024); ?>;
        const MAX_FILE_BYTES = <?php echo 15 * 1024 * 1024; ?>; // 15MB per-file limit enforced server-side

        function formatBytesJS(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024, dm = 2;
            const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        if (uploadForm) {
            uploadForm.addEventListener('submit', function(e) {
                const input = document.getElementById('suggestion_images');
                if (!input) return;
                const files = input.files;
                if (!files || files.length === 0) return;

                let total = 0;
                for (let i = 0; i < files.length; i++) {
                    total += files[i].size;
                    if (files[i].size > MAX_FILE_BYTES) {
                        e.preventDefault();
                        alert('File "' + files[i].name + '" is too large. Maximum per-file size is ' + formatBytesJS(MAX_FILE_BYTES) + '.');
                        return false;
                    }
                }

                if (total > MAX_POST_BYTES) {
                    e.preventDefault();
                    alert('Total selected files size (' + formatBytesJS(total) + ") exceeds server POST/upload limit of " + formatBytesJS(MAX_POST_BYTES) + '. Please select fewer or smaller files.');
                    return false;
                }
            });
        }
    }
});

// Delete single image
// Delete single image (accepts optional category)
function deleteImage(fileName, fileCategory = '') {
    document.getElementById('deleteFileName').textContent = fileName;
    document.getElementById('deleteFileInput').value = fileName;
    const catInput = document.getElementById('deleteFileCategoryInput');
    if (catInput) catInput.value = fileCategory;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Bulk delete
// Bulk delete — build a POST form dynamically including file categories
function bulkDelete() {
    const selectedFiles = Array.from(document.querySelectorAll('input[name="selected_files[]"]:checked'));
    if (selectedFiles.length === 0) {
        alert('Please select at least one image to delete.');
        return;
    }

    if (!confirm(`Are you sure you want to delete ${selectedFiles.length} selected image(s)?`)) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'bulk_delete';
    form.appendChild(actionInput);

    selectedFiles.forEach(cb => {
        const fileName = cb.value;
        const category = cb.dataset.category || '';
        const in1 = document.createElement('input');
        in1.type = 'hidden';
        in1.name = 'selected_files[]';
        in1.value = fileName;
        form.appendChild(in1);

        const in2 = document.createElement('input');
        in2.type = 'hidden';
        in2.name = 'selected_files_categories[]';
        in2.value = category;
        form.appendChild(in2);
    });

    document.body.appendChild(form);
    form.submit();
}

// Copy image URL
function copyImageUrl(url) {
    navigator.clipboard.writeText(url).then(function() {
        // Show a temporary success message
        const button = event.target.closest('button');
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-check"></i> Copied!';
        button.classList.remove('btn-outline-primary');
        button.classList.add('btn-success');
        
        setTimeout(() => {
            button.innerHTML = originalText;
            button.classList.remove('btn-success');
            button.classList.add('btn-outline-primary');
        }, 2000);
    }).catch(function(err) {
        console.error('Could not copy text: ', err);
        alert('Failed to copy URL to clipboard.');
    });
}

// Select all functionality
function selectAll() {
    const selectAllCheckbox = document.getElementById('selectAll');
    if (!selectAllCheckbox) return;
    const checkboxes = document.querySelectorAll('.card-body .form-check-input');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?> 