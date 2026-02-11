<?php
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/products.php';
require_once 'includes/color_helper.php';
$productsObj = new Products($pdo);
$categories = $productsObj->get_categories();
$allProducts = [];
foreach ($categories as $cat) {
    $allProducts[$cat['id']] = $productsObj->get_products($cat['id'], 100, 0, '');
}
require_login();
include 'includes/header.php';

// Get design ID for editing if provided
$edit_design_id = $_GET['edit'] ?? null;
$current_design = null;
$is_remix = false;

if ($edit_design_id) {
    // Try to load as owner first
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
    $stmt->execute([$edit_design_id, $_SESSION['user_id']]);
    $current_design = $stmt->fetch();

    if (!$current_design) {
        // Not owner: check if public and editable
        $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND is_public = 1 AND editable_by_others = 1");
        $stmt->execute([$edit_design_id]);
        $current_design = $stmt->fetch();
        if ($current_design) {
            $is_remix = true;
        } else {
            $_SESSION['error_message'] = 'Design not found or you do not have permission to edit it.';
            header('Location: designs.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $current_design ? 'Edit Design' : 'Create New Design' ?> - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.0/fabric.min.js"></script>
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,700|Montserrat:400,700|Lobster|Pacifico|Oswald|Raleway|Dancing+Script|Bebas+Neue|Indie+Flower|Playfair+Display|Merriweather|Fira+Sans|Quicksand|Ubuntu|Caveat|Shadows+Into+Light|PT+Sans|Source+Sans+Pro|Muli|Lato|Nunito|Poppins|Anton|Bangers|Orbitron|Permanent+Marker|Russo+One|Satisfy|Titillium+Web|Zilla+Slab&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
        }
        .design-studio {
            padding: 20px;
        }
        .studio-container {
            display: flex;
            gap: 20px;
            min-height: 80vh;
        }
        .tools-panel, .properties-panel {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            width: 280px;
            flex-shrink: 0;
        }
        .tool-button {
            margin-bottom: 10px;
            background: #007bff;
            color: white;
            border: none;
            padding: 12px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            text-align: left;
            font-size: 14px;
        }
        .tool-button:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        .tool-button.active {
            background: #28a745;
        }
        <style>
        .canvas-area {
            flex: 1;
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }
        
        .canvas-container {
            width: 100%;
            max-width: 100%;  /* prevents overflow */
            aspect-ratio: 3 / 4;
            margin: 0 auto;
            overflow: hidden; /* keeps content clipped if needed */
        }

        #designCanvas {
            width: 100%;
            height: 100%;
            display: block;
        }
        
        /* Create a responsive container using padding trick */
        .aspect-ratio-box {
            position: relative;
            width: 100%;
            padding-top: 133.33%; /* 3:4 Aspect Ratio */
        }
        
        canvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 8px;
        }
        
        /* Mobile Responsive Design */
        @media (max-width: 768px) {
            body {
                overflow-x: hidden;
            }
            
            .design-studio {
                padding: 0;
                height: 100vh;
                overflow: hidden;
            }
            
            /* Hide header on mobile */
            .design-studio .container-fluid > .d-flex {
                display: none !important;
            }
            
            .studio-container {
                flex-direction: column;
                gap: 0;
                height: 100vh;
                position: relative;
            }
            
            /* Hide all panels on mobile */
            .tools-panel, .properties-panel {
                display: none !important;
            }
            
            .canvas-area {
                order: 1;
                padding: 0;
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #f8f9fa;
                border-radius: 0;
                box-shadow: none;
                position: relative;
            }
            
            /* Hide all canvas area headers and buttons */
            .canvas-area > .d-flex,
            .canvas-area > .mb-3,
            .canvas-area > .action-buttons {
                display: none !important;
            }
            
            .canvas-container {
                width: 80vw;
                max-width: 80vw;
                height: auto;
                aspect-ratio: 3 / 4;
                margin: 0 auto;
                position: relative;
            }
            
            #designCanvas {
                width: 100% !important;
                height: 100% !important;
                max-width: 100%;
                max-height: 100%;
            }
            
            /* Circular navigation arrows */
            .mobile-nav-arrow {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                width: 50px;
                height: 50px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.9);
                border: 2px solid #007bff;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 100;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                transition: all 0.3s;
            }
            
            .mobile-nav-arrow:active {
                transform: translateY(-50%) scale(0.9);
            }
            
            .mobile-nav-arrow.left {
                left: 10px;
            }
            
            .mobile-nav-arrow.right {
                right: 10px;
            }
            
            .mobile-nav-arrow i {
                font-size: 20px;
                color: #007bff;
            }
            
            /* Fixed bottom toolbar */
            .mobile-bottom-toolbar {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 70px;
                background: white;
                border-top: 1px solid #e0e0e0;
                display: flex;
                align-items: center;
                justify-content: space-around;
                padding: 0 10px;
                z-index: 1000;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            }
            
            .mobile-toolbar-btn {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                background: none;
                border: none;
                padding: 8px 12px;
                cursor: pointer;
                transition: all 0.3s;
                flex: 1;
                max-width: 80px;
            }
            
            .mobile-toolbar-btn i {
                font-size: 24px;
                color: #333;
                margin-bottom: 4px;
            }
            
            .mobile-toolbar-btn span {
                font-size: 11px;
                color: #666;
                font-weight: 500;
            }
            
            .mobile-toolbar-btn:active {
                transform: scale(0.95);
            }
            
            .mobile-toolbar-btn.active i {
                color: #007bff;
            }
            
            .mobile-toolbar-btn.active span {
                color: #007bff;
            }
            
            /* Sub-buttons that appear above toolbar */
            .mobile-sub-buttons {
                position: fixed;
                bottom: 70px;
                left: 0;
                right: 0;
                background: white;
                border-top: 1px solid #e0e0e0;
                display: none;
                padding: 15px;
                z-index: 999;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
                animation: slideUp 0.3s ease;
            }
            
            .mobile-sub-buttons.show {
                display: flex;
                gap: 10px;
                justify-content: center;
            }
            
            @keyframes slideUp {
                from {
                    transform: translateY(100%);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }
            
            .mobile-sub-btn {
                flex: 1;
                max-width: 150px;
                padding: 12px 20px;
                background: #007bff;
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 14px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
            }
            
            .mobile-sub-btn:active {
                transform: scale(0.95);
                background: #0056b3;
            }
            
            .mobile-sub-btn i {
                font-size: 16px;
            }
            
            /* Mobile Edit Toolbar - 2 Level Design */
            .mobile-edit-toolbar {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: white;
                border-top: 1px solid #e0e0e0;
                z-index: 1001;
                display: none;
                flex-direction: column;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            }
            
            .mobile-edit-toolbar.show {
                display: flex;
            }
            
            /* Top level - Properties */
            .mobile-edit-top {
                padding: 8px 10px;
                background: #f8f9fa;
                border-bottom: 1px solid #e0e0e0;
                overflow-x: auto;
                overflow-y: hidden;
                white-space: nowrap;
                -webkit-overflow-scrolling: touch;
                max-height: 70px;
            }
            
            .mobile-edit-top::-webkit-scrollbar {
                height: 3px;
            }
            
            .mobile-edit-top::-webkit-scrollbar-thumb {
                background: #ccc;
                border-radius: 3px;
            }
            
            /* Compact property controls */
            .mobile-prop-row {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                margin-right: 12px;
                vertical-align: middle;
            }
            
            .mobile-prop-row label {
                font-size: 10px;
                color: #666;
                font-weight: 600;
                white-space: nowrap;
            }
            
            .mobile-prop-row input[type="text"],
            .mobile-prop-row input[type="number"],
            .mobile-prop-row select {
                padding: 4px 6px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 12px;
                width: 80px;
                background: white;
            }
            
            .mobile-prop-row input[type="color"] {
                width: 30px;
                height: 30px;
                border: 1px solid #ddd;
                border-radius: 4px;
                cursor: pointer;
                padding: 0;
            }
            
            .mobile-prop-row button {
                padding: 6px 10px;
                border: 1px solid #ddd;
                background: white;
                border-radius: 4px;
                font-size: 12px;
                cursor: pointer;
                transition: all 0.2s;
                white-space: nowrap;
            }
            
            .mobile-prop-row button.active {
                background: #007bff;
                color: white;
                border-color: #007bff;
            }
            
            .mobile-prop-row button i {
                font-size: 12px;
            }
            
            /* Bottom level - Main actions */
            .mobile-edit-bottom {
                height: 70px;
                display: flex;
                align-items: center;
                justify-content: space-around;
                padding: 0 10px;
            }
            
            .mobile-edit-btn {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                background: none;
                border: none;
                padding: 8px 12px;
                cursor: pointer;
                transition: all 0.3s;
                flex: 1;
                max-width: 80px;
            }
            
            .mobile-edit-btn i {
                font-size: 22px;
                color: #333;
                margin-bottom: 4px;
            }
            
            .mobile-edit-btn span {
                font-size: 10px;
                color: #666;
                font-weight: 500;
            }
            
            .mobile-edit-btn:active {
                transform: scale(0.95);
            }
            
            .mobile-edit-btn.delete i {
                color: #dc3545;
            }
            
            .mobile-edit-btn.delete span {
                color: #dc3545;
            }
            
            .mobile-edit-btn.done {
                background: #28a745;
                border-radius: 8px;
                color: white;
            }
            
            .mobile-edit-btn.done i,
            .mobile-edit-btn.done span {
                color: white;
            }
            
            /* Hide main toolbar when editing */
            .mobile-bottom-toolbar.hide {
                display: none !important;
            }
            
            .mobile-sub-buttons.hide {
                display: none !important;
            }
            
            /* Compact toggle switch */
            .mobile-mini-switch {
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
            
            .mobile-mini-switch input[type="checkbox"] {
                width: 32px;
                height: 18px;
            }
            
            .mobile-mini-switch label {
                font-size: 10px;
                color: #666;
                margin: 0;
            }
            
            /* Mobile Color Picker Modal */
            .mobile-color-modal {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 2000;
                display: none;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-color-modal.show {
                display: flex;
            }
            
            .mobile-color-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
            }
            
            .mobile-color-content {
                position: relative;
                background: white;
                border-radius: 12px;
                width: 90%;
                max-width: 400px;
                max-height: 70vh;
                display: flex;
                flex-direction: column;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            }
            
            .mobile-color-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 16px;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .mobile-color-header h6 {
                margin: 0;
                font-size: 16px;
                font-weight: 600;
                color: #333;
            }
            
            .mobile-color-close {
                background: none;
                border: none;
                font-size: 20px;
                color: #666;
                cursor: pointer;
                padding: 0;
                width: 30px;
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-color-body {
                padding: 20px;
                overflow-y: auto;
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
                gap: 15px;
                justify-items: center;
            }
            
            .mobile-color-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                cursor: pointer;
                transition: transform 0.2s;
            }
            
            .mobile-color-item:active {
                transform: scale(0.95);
            }
            
            .mobile-color-circle {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                border: 3px solid #ddd;
                transition: all 0.3s;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
            
            .mobile-color-item.active .mobile-color-circle {
                border-color: #007bff;
                border-width: 4px;
                box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
            }
            
            .mobile-color-name {
                margin-top: 8px;
                font-size: 11px;
                color: #666;
                text-align: center;
                font-weight: 500;
            }
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .action-button {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            flex: 1;
            min-width: 120px;
        }
        .btn-save {
            background: #28a745;
            color: white;
        }
        .btn-save:hover {
            background: #218838;
        }
        .btn-preview {
            background: #17a2b8;
            color: white;
        }
        .btn-preview:hover {
            background: #138496;
        }
        .btn-clear {
            background: #dc3545;
            color: white;
        }
        .btn-clear:hover {
            background: #c82333;
        }
        .property-group {
            margin-bottom: 20px;
            display: none;
        }
        .property-group.active {
            display: block;
        }
        .form-control, .form-select {
            margin-bottom: 10px;
        }
        .color-picker {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        .color-option {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s;
            position: relative;
        }
        .color-option:hover, .color-option.active {
            border-color: #333;
            transform: scale(1.1);
        }
        .color-option .color-name {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.3s;
            pointer-events: none;
        }
        .color-option:hover .color-name {
            opacity: 1;
        }
        
        .product-select-card {
            transition: all 0.3s;
            border: 2px solid transparent;
            cursor: pointer;
            height: 350px;
            display: flex;
            flex-direction: column;
        }
        
        .product-select-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: #007bff;
        }
        
        .product-select-card img {
            transition: all 0.3s;
            height: 200px;
            width: 100%;
            object-fit: contain;
            background-color: #f8f9fa;
            padding: 10px;
            flex-shrink: 0;
        }
        
        .product-select-card:hover img {
            transform: scale(1.05);
        }
        
        .product-select-card .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .product-select-card .card-title {
            margin-bottom: 0.5rem;
            font-size: 1rem;
            line-height: 1.2;
        }
        
        .product-select-card .card-text {
            font-size: 0.875rem;
            line-height: 1.3;
            margin-bottom: 0.5rem;
            flex: 1;
        }
        .size-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }
        .size-option {
            background: #f8f9fa;
            color: #333;
            border: 2px solid #dee2e6;
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            font-weight: 500;
        }
        .size-option:hover, .size-option.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        .design-info {
            background: #e9ecef;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert {
            border-radius: 10px;
        }
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        .spinner-border {
            width: 3rem;
            height: 3rem;
        }
        @media (max-width: 768px) {
            .studio-container {
                flex-direction: column;
            }
            .tools-panel, .properties-panel {
                width: 100%;
            }
        }
        /* Custom font dropdown tweaks */
        .custom-font-dropdown .form-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background: #fff;
            border: 1px solid #ced4da;
            border-radius: 8px;
            padding-right: 40px;
            min-height: 48px;
            box-shadow: none;
            position: relative;
        }
        .custom-font-dropdown .form-select::-ms-expand {
            display: none;
        }
        .custom-font-dropdown .form-select:after {
            display: none !important;
        }
        .custom-font-dropdown .fa-chevron-down {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
        }
        .custom-font-dropdown .form-select {
            /* Remove default arrow for all browsers */
            background-image: none !important;
        }
        #fontDropdownList {
            max-height: 400px !important;
            min-height: 250px;
        }
        .property-subtitle {
            font-size: 13px;
            color: #555;
            letter-spacing: 0.5px;
        }
        #textGradientOptions, #outlineGradientOptions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        /* Pan (move) canvas view when zoomed in */
        .canvas-container.panning, .canvas-container.panning canvas {
            cursor: grabbing !important;
        }
        .canvas-container.pan-ready, .canvas-container.pan-ready canvas {
            cursor: grab !important;
        }
        
        /* Mobile touch improvements */
        @media (max-width: 768px) {
            .canvas-container {
                /* Allow pan-y for vertical scrolling when not interacting with objects */
                touch-action: pan-y;
                -webkit-touch-callout: none;
                -webkit-user-select: none;
                -khtml-user-select: none;
                -moz-user-select: none;
                -ms-user-select: none;
                user-select: none;
                position: relative;
            }
            
            .canvas-container.interacting {
                /* Disable scrolling when interacting with objects */
                touch-action: none;
            }
            
            #designCanvas {
                touch-action: pan-y;
                -webkit-touch-callout: none;
                -webkit-user-select: none;
                -khtml-user-select: none;
                -moz-user-select: none;
                -ms-user-select: none;
                user-select: none;
            }
            
            /* Improve touch targets */
            .btn, .tool-button, .action-button {
                min-height: 44px;
                touch-action: manipulation;
            }
            
            /* Better touch feedback */
            .btn:active, .tool-button:active, .action-button:active {
                transform: scale(0.95);
            }
            
            /* Prevent zoom on input focus */
            input, select, textarea {
                font-size: 16px;
            }
            
            /* Hide old mobile FAB */
            .mobile-fab {
                display: none !important;
            }
            
            
            /* Mobile object selection indicator */
            .mobile-selection-hint {
                position: fixed;
                bottom: 150px;
                left: 50%;
                transform: translateX(-50%);
                background: rgba(0,0,0,0.8);
                color: white;
                padding: 10px 20px;
                border-radius: 20px;
                font-size: 14px;
                display: none;
                z-index: 999;
                animation: fadeInUp 0.3s;
            }
            
            /* Scroll indicator */
            .mobile-scroll-indicator {
                position: fixed;
                top: 50%;
                right: 10px;
                transform: translateY(-50%);
                background: rgba(0,123,255,0.8);
                color: white;
                padding: 8px;
                border-radius: 20px;
                font-size: 12px;
                display: none;
                z-index: 999;
                animation: fadeIn 0.2s;
            }
            
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateX(-50%) translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateX(-50%) translateY(0);
                }
            }
        }
        
        /* Loading animation for placeholder images */
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .placeholder-image {
            transition: all 0.3s ease;
        }
        .placeholder-image:hover {
            transform: scale(1.02);
        }
        
        /* Mobile instructions banner - hidden for clean design */
        .mobile-instructions {
            display: none;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 15px;
            text-align: center;
            font-size: 14px;
            line-height: 1.4;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
            
            /* Mobile canvas buttons */
            .mb-3 .btn {
                font-size: 16px;
                padding: 12px 20px;
            }
            
            /* Mobile Add Image Modal Improvements */
            #addImageModal .modal-dialog {
                max-width: 95%;
                width: 95%;
                margin: 10px auto;
            }
            
            #addImageModal .modal-header {
                padding: 15px;
            }
            
            #addImageModal .modal-body {
                padding: 15px 10px;
            }
            
            #addImageModal .nav-tabs {
                font-size: 14px;
            }
            
            #addImageModal .nav-link {
                padding: 10px 15px;
                font-size: 13px;
            }
            
            /* Upload button and controls */
            #addImageModal .d-flex.justify-content-between {
                flex-direction: column;
                gap: 10px;
                margin-bottom: 15px;
            }
            
            #uploadImageBtn {
                width: 100%;
                padding: 12px 20px;
                font-size: 16px;
                margin-bottom: 10px;
            }
            
            #addImageModal .d-flex.align-items-center {
                width: 100%;
                justify-content: space-between;
            }
            
            #addImageModal .form-label {
                margin-bottom: 0;
                font-size: 14px;
                white-space: nowrap;
            }
            
            #importedSortOrder,
            #suggestedSortOrder {
                font-size: 14px;
                padding: 8px 12px;
                flex: 1;
                max-width: 200px;
            }
            
            /* Search input */
            #addImageModal .input-group {
                width: 100% !important;
                margin-bottom: 10px;
            }
            
            #suggestedSearchInput {
                font-size: 14px;
            }
            
            /* Image grid */
            #importedImagesContainer .col-3,
            #suggestedImagesContainer .col-3 {
                flex: 0 0 50%;
                max-width: 50%;
                padding: 5px;
            }
            
            #importedImagesContainer img,
            #suggestedImagesContainer img {
                height: 120px !important;
            }
            
            /* Pagination */
            #addImageModal .pagination {
                font-size: 12px;
            }
            
            #addImageModal .page-link {
                padding: 6px 10px;
            }
        }
        
        .mobile-instructions strong {
            display: block;
            font-size: 15px;
            margin-bottom: 4px;
        }


        /* Hide mobile hints for clean design */
        .mobile-instructions strong {
            display: block;
            font-size: 15px;
            margin-bottom: 4px;
        }
        .mobile-selection-hint {
            display: none !important;
        }
        /* Hide both by default */
        .mobile-instructions,.mobile-selection-hint {
        display: none;
        }

        /* Show only on mobile screens (≤ 768px) */
        @media screen and (max-width: 768px) {
        .mobile-instructions,.mobile-selection-hint {
            display: block; /* or flex if needed */
        }
        }


    </style>
</head>
<body>
    <!-- Mobile Instructions Banner -->
    <div class="mobile-instructions">
        <strong><i class="fas fa-mobile-alt"></i> Mobile Design Tips</strong>
        Tap to select • Pinch corners to resize • Use two fingers to rotate
    </div>
    
    <div class="design-studio">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>
                    <i class="fas fa-palette"></i> 
                    <?= $current_design ? 'Edit Design: ' . htmlspecialchars($current_design['name']) : 'Create New Design' ?>
                </h1>
                <a href="<?= base_url('designs') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Designs
                </a>
            </div>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['error_message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <div class="studio-container">
                <!-- Tools Panel -->
                <aside class="tools-panel">
                    <h4><i class="fas fa-tools"></i> Design Tools</h4>
                    <div class="design-info">
                        <h6>Product Settings</h6>
                        <div class="mb-3">
                            <button class="tool-button w-100" id="selectProductBtn">
                                <i class="fas fa-box"></i> Select Product
                            </button>
                            <div id="selectedProductInfo" class="mt-2"><span id="productNameDisplay" class="fw-bold"></span></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Color</label>
                            <div class="color-picker" id="dynamicColorPicker">
                                <div class="text-muted small">Select a product to see available colors</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Size</label>
                            <div class="size-options">
                                <div class="size-option active" data-size="S">S</div>
                                <div class="size-option" data-size="M">M</div>
                                <div class="size-option" data-size="L">L</div>
                                <div class="size-option" data-size="XL">XL</div>
                            </div>
                        </div>
                    </div>
                    <h6>Layer Management</h6>
                    <ul class="list-group mb-3" id="layerList" style="max-height: 300px; overflow-y: auto;"></ul>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-secondary" id="moveLayerUpBtn" title="Move Up"><i class="fas fa-arrow-up"></i></button>
                        <button class="btn btn-sm btn-outline-secondary" id="moveLayerDownBtn" title="Move Down"><i class="fas fa-arrow-down"></i></button>
                        <button class="btn btn-sm btn-outline-danger" id="deleteLayerBtn" title="Delete Layer"><i class="fas fa-trash"></i></button>
                    </div>
                </aside>
                
                <!-- Canvas Area -->
                <main class="canvas-area">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4><i class="fas fa-edit"></i> Design Canvas</h4>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary active" id="frontViewBtn">Front</button>
                            <button type="button" class="btn btn-outline-primary" id="backViewBtn">Back</button>
                        </div>
                    </div>
                    <div class="mb-3 d-flex gap-2 flex-wrap">
                        <button class="btn btn-secondary" id="addTextBtn"><i class="fas fa-font"></i> Add Text</button>
                        <button class="btn btn-secondary" id="addImageBtn"><i class="fas fa-image"></i> Add Image</button>
                        <input type="file" id="imageInput" accept="image/*" style="display: none;">
                        <button class="btn btn-outline-danger" id="clearSelectedBtn"><i class="fas fa-trash"></i> Delete</button>
                    </div>
                    
                    <div class="canvas-container">
                        <canvas id="designCanvas"></canvas>
                        <!-- Mobile Navigation Arrows (only visible on mobile) -->
                        <div class="mobile-nav-arrow left d-md-none" id="mobileNavLeft">
                            <i class="fas fa-chevron-left"></i>
                        </div>
                        <div class="mobile-nav-arrow right d-md-none" id="mobileNavRight">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>

                    
                    <div class="action-buttons">
                        <button class="action-button btn-save" id="saveDesignBtn">
                            <i class="fas fa-save"></i> Save Design
                        </button>
                        <button class="action-button btn-preview" id="previewDesignBtn">
                            <i class="fas fa-eye"></i> Preview
                        </button>
                        <button class="action-button btn-clear" id="clearAllBtn">
                            <i class="fas fa-trash"></i> Clear All
                        </button>
                    </div>
                    
                    <div class="loading" id="loadingIndicator">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Processing...</p>
                    </div>
                </main>
                
                <!-- Properties Panel -->
                <aside class="properties-panel card shadow rounded p-4 mb-4" style="min-width:320px; max-width:400px; background:#f8f9fa; border:1px solid #e3e6ea;">
                    <h4 class="fw-bold mb-4 text-primary"><i class="fas fa-cog me-2"></i>Properties</h4>
                    <div class="property-group active mb-4 pb-3 border-bottom" id="textProperties">
                        <h6 class="fw-semibold text-secondary mb-3">Text Properties</h6>
                        <label for="textContent" class="form-label">Content</label>
                        <input type="text" class="form-control form-control-sm mb-3" id="textContent" placeholder="Enter text...">
                        <div class="property-subtitle mt-2 mb-1 fw-bold text-secondary">Style</div>
                        <div class="mb-3 btn-group" role="group" aria-label="Text style">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="boldBtn" title="Bold"><i class="fas fa-bold"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="italicBtn" title="Italic"><i class="fas fa-italic"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="underlineBtn" title="Underline"><i class="fas fa-underline"></i></button>
                        </div>
                        <div class="property-subtitle mt-2 mb-1 fw-bold text-secondary">Font</div>
                        <div class="custom-font-dropdown mb-3" id="customFontDropdown" tabindex="0" style="position: relative;">
                            <button type="button" class="form-select form-select-sm" id="fontDropdownBtn" style="width: 100%; text-align: left; font-family: Arial; position: relative;">
                                <span id="fontDropdownLabel" style="font-family: Arial;">Arial</span>
                                <i class="fas fa-chevron-down" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%);"></i>
                            </button>
                            <ul class="dropdown-menu w-100" id="fontDropdownList" style="display: none; max-height: 400px; min-height: 250px; overflow-y: auto; position: absolute; z-index: 1000; left: 0; right: 0;"></ul>
                        </div>
                        <div class="property-subtitle mt-2 mb-1 fw-bold text-secondary">Size</div>
                        <input type="number" class="form-control form-control-sm mb-3" id="fontSize" placeholder="Font size" value="20">
                        <div class="property-subtitle mt-2 mb-1 fw-bold text-secondary">Color</div>
                        <div class="mb-3" id="textColorControls">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="textGradientToggle">
                                <label class="form-check-label" for="textGradientToggle">Use Gradient</label>
                            </div>
                            <input type="color" class="form-control form-control-color d-inline-block mb-2" id="textColor" value="#000000" style="width: 40px;">
                            <div id="textGradientOptions" style="display: none;">
                                <div class="d-flex align-items-center mb-2 gap-2 flex-wrap">
                                    <label class="me-1">Start</label>
                                    <input type="color" id="textGradientStart" value="#000000" style="width: 40px;">
                                    <label class="ms-2 me-1">End</label>
                                    <input type="color" id="textGradientEnd" value="#ffffff" style="width: 40px;">
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="me-1">Direction</label>
                                    <select id="textGradientDirection" class="form-select form-select-sm d-inline-block" style="width: 120px;">
                                        <option value="horizontal">Horizontal</option>
                                        <option value="vertical">Vertical</option>
                                        <option value="diagonal">Diagonal</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="property-group active mb-4 pb-3 border-bottom" id="outlineGroup">
                        <div class="property-subtitle mt-2 mb-1 fw-bold text-secondary">Outline</div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="outlineEnableToggle" checked>
                            <label class="form-check-label" for="outlineEnableToggle">Enable Outline</label>
                        </div>
                        <div class="mb-3" id="outlineControls">
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <label class="mb-0" for="outlineColor">Color</label>
                                <input type="color" id="outlineColor" value="#000000" title="Outline Color" class="form-control form-control-color" style="width: 32px; height: 32px; padding: 0; border: none;">
                                <div class="form-check form-switch ms-2">
                                    <input class="form-check-input" type="checkbox" id="outlineGradientToggle">
                                    <label class="form-check-label" for="outlineGradientToggle">Use Gradient</label>
                                </div>
                            </div>
                            <div id="outlineGradientOptions" style="display: none;">
                                <div class="d-flex align-items-center mb-2 gap-2 flex-wrap">
                                    <label class="me-1">Start</label>
                                    <input type="color" id="outlineGradientStart" value="#000000" style="width: 32px;">
                                    <label class="ms-2 me-1">End</label>
                                    <input type="color" id="outlineGradientEnd" value="#ffffff" style="width: 32px;">
                                </div>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <label class="me-1">Direction</label>
                                    <select id="outlineGradientDirection" class="form-select form-select-sm d-inline-block" style="width: 120px;">
                                        <option value="horizontal">Horizontal</option>
                                        <option value="vertical">Vertical</option>
                                        <option value="diagonal">Diagonal</option>
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <label class="mb-0 ms-2" for="outlineWidth">Width</label>
                                <input type="number" id="outlineWidth" value="0" min="0" max="10" title="Outline Width" class="form-control form-control-sm" style="width: 48px;">
                            </div>
                        </div>
                    </div>
                    <div class="property-group mb-4 pb-3 border-bottom" id="imageProperties">
                        <h6 class="fw-semibold text-secondary mb-3">Image Properties</h6>
                        <input type="number" class="form-control form-control-sm mb-2" id="imageWidth" placeholder="Width">
                        <input type="number" class="form-control form-control-sm mb-2" id="imageHeight" placeholder="Height">
                    </div>
                    <div class="property-group" id="shapeProperties">
                        <h6 class="fw-semibold text-secondary mb-3">Shape Properties</h6>
                        <input type="number" class="form-control form-control-sm mb-2" id="shapeWidth" placeholder="Width">
                        <input type="number" class="form-control form-control-sm mb-2" id="shapeHeight" placeholder="Height">
                        <input type="color" class="form-control form-control-color" id="shapeColor" value="#ff0000">
                    </div>
                </aside>
            </div>
            
            <!-- Mobile Bottom Toolbar (only visible on mobile) -->
            <div class="mobile-bottom-toolbar d-md-none">
                <button class="mobile-toolbar-btn" id="mobileAddBtn">
                    <i class="fas fa-plus"></i>
                    <span>Add</span>
                </button>
                <button class="mobile-toolbar-btn" id="mobileProductBtn">
                    <i class="fas fa-box"></i>
                    <span>Product</span>
                </button>
                <button class="mobile-toolbar-btn" id="mobilePreviewBtn2">
                    <i class="fas fa-eye"></i>
                    <span>Preview</span>
                </button>
                <button class="mobile-toolbar-btn" id="mobileSaveBtn2">
                    <i class="fas fa-save"></i>
                    <span>Save</span>
                </button>
            </div>
            
            <!-- Mobile Sub-buttons (appears above toolbar when Add is clicked) -->
            <div class="mobile-sub-buttons d-md-none" id="mobileSubButtons">
                <button class="mobile-sub-btn" id="mobileAddTextBtn">
                    <i class="fas fa-font"></i>
                    <span>Add Text</span>
                </button>
                <button class="mobile-sub-btn" id="mobileAddImageBtn">
                    <i class="fas fa-image"></i>
                    <span>Add Image</span>
                </button>
            </div>
            
            <!-- Mobile Product Sub-buttons (appears above toolbar when Product is clicked) -->
            <div class="mobile-sub-buttons d-md-none" id="mobileProductSubButtons">
                <button class="mobile-sub-btn" id="mobileColorBtn">
                    <i class="fas fa-palette"></i>
                    <span>Color</span>
                </button>
                <button class="mobile-sub-btn" id="mobileChangeProductBtn">
                    <i class="fas fa-tshirt"></i>
                    <span>Change</span>
                </button>
            </div>
            
            <!-- Mobile Color Picker Modal -->
            <div class="mobile-color-modal d-md-none" id="mobileColorModal">
                <div class="mobile-color-overlay"></div>
                <div class="mobile-color-content">
                    <div class="mobile-color-header">
                        <h6>Select Color</h6>
                        <button class="mobile-color-close" id="mobileColorClose">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="mobile-color-body" id="mobileColorGrid">
                        <!-- Colors will be populated here -->
                    </div>
                </div>
            </div>
            
            <!-- Mobile Edit Toolbar (2-level, replaces main toolbar when editing) -->
            <div class="mobile-edit-toolbar d-md-none" id="mobileEditToolbar">
                <!-- Top Level: Properties (scrollable horizontally) -->
                <div class="mobile-edit-top" id="mobileEditTop">
                    <!-- Text Properties -->
                    <div id="mobileTextPropsRow" style="display: none;">
                        <div class="mobile-prop-row">
                            <label>Text</label>
                            <input type="text" id="mobileTextContent" placeholder="Text..." style="width: 100px;">
                        </div>
                        <div class="mobile-prop-row">
                            <button id="mobileBoldBtn" title="Bold"><i class="fas fa-bold"></i></button>
                            <button id="mobileItalicBtn" title="Italic"><i class="fas fa-italic"></i></button>
                            <button id="mobileUnderlineBtn" title="Underline"><i class="fas fa-underline"></i></button>
                        </div>
                        <div class="mobile-prop-row">
                            <label>Font</label>
                            <select id="mobileFontFamily" style="width: 100px;">
                                <option value="Arial">Arial</option>
                                <option value="Roboto">Roboto</option>
                                <option value="Montserrat">Montserrat</option>
                                <option value="Lobster">Lobster</option>
                                <option value="Pacifico">Pacifico</option>
                                <option value="Oswald">Oswald</option>
                                <option value="Raleway">Raleway</option>
                                <option value="Dancing Script">Dancing Script</option>
                                <option value="Bebas Neue">Bebas Neue</option>
                                <option value="Poppins">Poppins</option>
                                <option value="Anton">Anton</option>
                                <option value="Bangers">Bangers</option>
                            </select>
                        </div>
                        <div class="mobile-prop-row">
                            <label>Size</label>
                            <input type="number" id="mobileFontSize" value="20" style="width: 50px;">
                        </div>
                        <div class="mobile-prop-row">
                            <label>Color</label>
                            <input type="color" id="mobileTextColor" value="#000000">
                        </div>
                        <div class="mobile-prop-row">
                            <label>Outline</label>
                            <input type="color" id="mobileOutlineColor" value="#000000">
                        </div>
                        <div class="mobile-prop-row">
                            <label>Width</label>
                            <input type="number" id="mobileOutlineWidth" value="0" min="0" max="10" style="width: 50px;">
                        </div>
                    </div>
                    
                    <!-- Image Properties -->
                    <div id="mobileImagePropsRow" style="display: none;">
                        <div class="mobile-prop-row">
                            <label>Width</label>
                            <input type="number" id="mobileImageWidth" placeholder="Width" style="width: 70px;">
                        </div>
                        <div class="mobile-prop-row">
                            <label>Height</label>
                            <input type="number" id="mobileImageHeight" placeholder="Height" style="width: 70px;">
                        </div>
                    </div>
                </div>
                
                <!-- Bottom Level: Main Actions -->
                <div class="mobile-edit-bottom">
                    <button class="mobile-edit-btn" id="mobileEditCopy">
                        <i class="fas fa-copy"></i>
                        <span>Copy</span>
                    </button>
                    <button class="mobile-edit-btn" id="mobileEditBringFront">
                        <i class="fas fa-arrow-up"></i>
                        <span>Front</span>
                    </button>
                    <button class="mobile-edit-btn" id="mobileEditSendBack">
                        <i class="fas fa-arrow-down"></i>
                        <span>Back</span>
                    </button>
                    <button class="mobile-edit-btn delete" id="mobileEditDelete">
                        <i class="fas fa-trash"></i>
                        <span>Delete</span>
                    </button>
                    <button class="mobile-edit-btn done" id="mobileEditDone">
                        <i class="fas fa-check"></i>
                        <span>Done</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Design Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="previewContent"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="downloadPreview">Download</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Save Design Modal -->
    <div class="modal fade" id="saveDesignModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-save"></i> Save Design</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="saveDesignForm">
                    <!-- Design Information -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <h6 class="fw-bold text-primary mb-3">Design Information</h6>
                            <div class="mb-3">
                                <label for="designName" class="form-label">Design Name *</label>
                                <input type="text" class="form-control" id="designName" required placeholder="Enter a name for your design">
                            </div>
                            <div class="mb-3">
                                <label for="designTags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="designTags" placeholder="Enter tags separated by commas (e.g., summer, casual, vintage)">
                                <div class="form-text">Tags help others find your design in the shop</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <h6 class="fw-bold text-primary mb-3">Design Preview</h6>
                            <div id="saveDesignPreview" class="text-center">
                                <img id="savePreviewImage" src="" alt="Design Preview" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 8px;">
                                <p class="text-muted mt-2" id="savePreviewInfo"></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Visibility Settings -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="fw-bold text-primary mb-3">Visibility Settings</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="isPublic" checked>
                                        <label class="form-check-label" for="isPublic">
                                            <strong>Public Design</strong>
                                        </label>
                                        <div class="form-text">Make this design visible to everyone in the shop</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="editableByOthers">
                                        <label class="form-check-label" for="editableByOthers">
                                            <strong>Allow Remixing</strong>
                                        </label>
                                        <div class="form-text">Let others create variations of your design</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmSaveDesign">
                    <i class="fas fa-save"></i> Save Design
                </button>
            </div>
        </div>
        </div>
    </div>
    
    <!-- Product Selection Modal -->
    <div class="modal fade" id="productSelectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Select a Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="accordion" id="categoryAccordion">
                        <?php foreach ($categories as $cat): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading<?= $cat['id'] ?>">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $cat['id'] ?>" aria-expanded="false" aria-controls="collapse<?= $cat['id'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </button>
                            </h2>
                            <div id="collapse<?= $cat['id'] ?>" class="accordion-collapse collapse" aria-labelledby="heading<?= $cat['id'] ?>" data-bs-parent="#categoryAccordion">
                                <div class="accordion-body">
                                    <div class="row">
                                    <?php foreach ($allProducts[$cat['id']] as $prod): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="card product-select-card"
                                                 data-product-id="<?= $prod['id'] ?>"
                                                 data-product-name="<?= htmlspecialchars($prod['name']) ?>"
                                                 data-product-slug="<?= htmlspecialchars($prod['slug']) ?>"
                                                 data-product-category="<?= $cat['slug'] ?>">
                                                <img src="assets/images/<?= getCategoryFolder($cat['slug']) ?>/<?= htmlspecialchars($prod['slug']) ?>_black_front.png" 
                                                     class="card-img-top product-preview-image" 
                                                     alt="<?= htmlspecialchars($prod['name']) ?>"
                                                     onerror="this.src='assets/images/placeholder.jpg'; this.style.opacity='0.5';"
                                                     style="height: 200px; object-fit: contain;">
                                                <div class="card-body">
                                                    <h6 class="card-title"><?= htmlspecialchars($prod['name']) ?></h6>
                                                    <p class="mb-1 fw-bold text-success"><?= number_format($prod['price'], 2) ?> TND</p>
                                                    <p class="card-text small"><?= htmlspecialchars($prod['description']) ?></p>
                                                    <button class="btn btn-primary w-100 select-this-product">Select</button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Image Modal -->
    <div class="modal fade" id="addImageModal" tabindex="-1">
        <div class="modal-dialog modal-xl" style="max-width: 90%; width: 1200px;">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-image"></i> Add Image</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-header border-bottom-0 pb-0 bg-light">
                    <ul class="nav nav-tabs w-100" id="imageTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="imported-tab" data-bs-toggle="tab" data-bs-target="#imported" type="button" role="tab">
                                <i class="fas fa-folder-open"></i> Your Images
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="suggested-tab" data-bs-toggle="tab" data-bs-target="#suggested" type="button" role="tab">
                                <i class="fas fa-lightbulb"></i> Suggested Images
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="modal-body">
                    <div class="tab-content" id="imageTabsContent">
                        <!-- Imported Images Tab -->
                        <div class="tab-pane fade show active" id="imported" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <button class="btn btn-primary" id="uploadImageBtn">
                                    <i class="fas fa-upload"></i> Upload New Image
                                </button>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="form-label mb-0">Sort by:</label>
                                    <select class="form-select form-select-sm" id="importedSortOrder" style="width: auto;">
                                        <option value="newest">Newest First</option>
                                        <option value="oldest">Oldest First</option>
                                        <option value="name">Name A-Z</option>
                                        <option value="name_desc">Name Z-A</option>
                                        <option value="size">Size (Large to Small)</option>
                                        <option value="size_asc">Size (Small to Large)</option>
                                    </select>
                                </div>
                            </div>
                            <input type="file" id="imageInput" accept="image/*" style="display: none;">
                            <div id="importedImagesContainer" class="row g-3">
                                <!-- Placeholder images while loading -->
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                            </div>
                            <!-- Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-4" id="importedPagination" style="display: none !important;">
                                <div class="text-muted">
                                    Showing <span id="importedStart">1</span> to <span id="importedEnd">12</span> of <span id="importedTotal">0</span> images
                                </div>
                                <nav aria-label="Imported images pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item">
                                            <button class="page-link" id="importedPrev" disabled><i class="fas fa-chevron-left"></i></button>
                                        </li>
                                        <li class="page-item">
                                            <span class="page-link" id="importedPageInfo">Page 1</span>
                                        </li>
                                        <li class="page-item">
                                            <button class="page-link" id="importedNext"><i class="fas fa-chevron-right"></i></button>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        
                        <!-- Suggested Images Tab -->
                        <div class="tab-pane fade" id="suggested" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="mb-0 text-muted">Browse our collection of suggested images</h6>
                                    <small class="text-muted">Contribute to the community by uploading your own images!</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <!-- Add search input -->
                                    <div class="input-group" style="width: 200px;">
                                        <input type="text" class="form-control form-control-sm" id="suggestedSearchInput" placeholder="Search images...">
                                        <button class="btn btn-outline-secondary btn-sm" type="button" id="suggestedSearchBtn">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    <label class="form-label mb-0">Sort by:</label>
                                    <select class="form-select form-select-sm" id="suggestedSortOrder" style="width: auto;">
                                        <option value="name">Name A-Z</option>
                                        <option value="name_desc">Name Z-A</option>
                                        <option value="size">Size (Large to Small)</option>
                                        <option value="size_asc">Size (Small to Large)</option>
                                    </select>
                                </div>
                            </div>
                            <div id="suggestedImagesContainer" class="row g-3">
                                <!-- Placeholder images while loading -->
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                                <div class="col-3 col-md-2 col-lg-2">
                                    <div class="placeholder-image" style="width: 100%; height: 150px; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; border-radius: 8px;"></div>
                                </div>
                            </div>
                            <!-- Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-4" id="suggestedPagination" style="display: none !important;">
                                <div class="text-muted">
                                    Showing <span id="suggestedStart">1</span> to <span id="suggestedEnd">12</span> of <span id="suggestedTotal">0</span> images
                                </div>
                                <nav aria-label="Suggested images pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item">
                                            <button class="page-link" id="suggestedPrev" disabled><i class="fas fa-chevron-left"></i></button>
                                        </li>
                                        <li class="page-item">
                                            <span class="page-link" id="suggestedPageInfo">Page 1</span>
                                        </li>
                                        <li class="page-item">
                                            <button class="page-link" id="suggestedNext"><i class="fas fa-chevron-right"></i></button>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="loadingIndicator" style="
        display: none;
        position: fixed;
        z-index: 9999;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(255,255,255,0.7);
        text-align: center;
        padding-top: 20%;
        font-size: 2em;
        color: #333;
    ">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;"></div>
        <div>Loading design...</div>
    </div>

    <!-- Save overlay (blocks UI while saving design) -->
    <div id="saveOverlay" style="display:none; position:fixed; inset:0; background: rgba(0,0,0,0.5); z-index: 10000; align-items:center; justify-content:center;">
        <div style="background:#fff; padding:20px 24px; border-radius:10px; text-align:center; box-shadow:0 8px 30px rgba(0,0,0,0.25);">
            <div class="spinner-border text-primary" role="status" style="width:2.5rem; height:2.5rem;"></div>
            <div style="margin-top:12px; font-weight:600;">Saving design, please wait…</div>
            <div style="margin-top:6px; font-size:0.9rem; color:#666;">Do not close or navigate away until this completes.</div>
        </div>
    </div>
    
    <!-- Mobile Floating Action Buttons -->
    <div class="mobile-fab d-md-none">
        <button class="mobile-fab-btn" id="mobileSaveBtn" title="Save Design">
            <i class="fas fa-save"></i>
        </button>
        <button class="mobile-fab-btn secondary" id="mobilePreviewBtn" title="Preview">
            <i class="fas fa-eye"></i>
        </button>
    </div>
    
    <!-- Mobile Selection Hint -->
    <div class="mobile-selection-hint" id="mobileSelectionHint">
        <i class="fas fa-hand-pointer"></i> Tap object to select, pinch corners to resize
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script>
        // Expose categories to JS
        const CATEGORIES = <?php echo json_encode(array_column($categories, null, 'id')); ?>;
        let frontCanvas = new fabric.Canvas(null, { width: 550, height: 733 });
        let backCanvas = new fabric.Canvas(null, { width: 550, height: 733 });
        let visibleCanvas = new fabric.Canvas('designCanvas', { width: 550, height: 733 });
        
        // Design Zone Variables
        let designZone = null;
        let zoneRect = null;
        let currentView = 'front';
        let currentProduct = 'tshirt'; // Default product
        let currentColor = 'black';
        let selectedSize = 'M';
        let currentDesignId = <?= $current_design ? $current_design['id'] : 'null' ?>;
        let currentProductImage = null; // New variable for the selected product image
        let currentProductSlug = null;
        let selectedProductName = null; // Add this to store the selected product name
        let currentProductCategoryId = null; // Store selected product's category_id
        let currentProductCategorySlug = null; // Store selected product's category slug
        
        // --- [LOCK PRODUCT SELECTION WHEN EDITING] ---
        // Add a flag to indicate if editing an existing design
        const IS_EDITING = Boolean(<?= $current_design ? 'true' : 'false' ?>);
        // Add a flag for remix mode (from PHP $is_remix)
        const IS_REMIX = Boolean(<?= isset($is_remix) && $is_remix ? 'true' : 'false' ?>);
        
        // Add canvas ready event to ensure product image is loaded
        visibleCanvas.on('after:render', function() {
            // Check if we need to load a product image
            if (currentProductSlug && currentProductCategorySlug && currentSelectedColor) {
                const existingImages = visibleCanvas.getObjects().filter(obj => obj.isProductImage);
                if (existingImages.length === 0) {
                    console.log('Canvas ready, loading product image...');
                    loadSelectedProductImage(currentProductSlug, currentProductCategorySlug);
                }
            }
        });
        
        // Initialize canvases
        document.addEventListener('DOMContentLoaded', function() {
            // Set default category slug and id if not set
            if (!currentProductCategorySlug || !currentProductCategoryId) {
                const firstCat = Object.values(CATEGORIES)[0];
                if (firstCat) {
                    currentProductCategorySlug = firstCat.slug;
                    currentProductCategoryId = firstCat.id;
                }
            }
            initializeCanvases();
            setupEventListeners();
            setupMobileResponsiveness();
            
            <?php if ($current_design): ?>
            // Debug: output the size of the JSON
            console.log('PHP design JSON length:', <?= strlen(json_encode($current_design)) ?>);
            // Debug: output the first 200 chars
            console.log('PHP design JSON preview:', <?= json_encode(substr(json_encode($current_design), 0, 200)) ?>);
            // If the JSON is too large, fetch via AJAX
            if (<?= strlen(json_encode($current_design)) ?> > 50000) {
                // Use AJAX to fetch the design JSON
                fetch('ajax/load-design.php?id=<?= $current_design['id'] ?>')
                    .then(response => response.json())
                    .then(result => {
                        if (result.success && result.design) {
                            console.log('Loaded design via AJAX:', result.design);
                            loadDesign(result.design);
                        } else {
                            alert('Failed to load design via AJAX: ' + (result.message || 'Unknown error'));
                        }
                    });
            } else {
                // Load design immediately if editing
                loadDesign(<?= json_encode($current_design) ?>);
            }
            <?php else: ?>
            // For new designs, show product selection modal first
            // Don't load default product image - user must select a product
            setTimeout(function() {
                var modal = new bootstrap.Modal(document.getElementById('productSelectModal'), {
                    backdrop: 'static',
                    keyboard: false
                });
                modal.show();
                
                // Show helpful message
                const modalBody = document.querySelector('#productSelectModal .modal-body');
                const existingAlert = modalBody.querySelector('.alert');
                if (!existingAlert) {
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-info alert-dismissible fade show mb-3';
                    alertDiv.innerHTML = '<i class="fas fa-info-circle"></i> <strong>Welcome!</strong> Please select a product to start designing. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    modalBody.insertBefore(alertDiv, modalBody.firstChild);
                }
            }, 500);
            <?php endif; ?>

            // Populate font dropdown list
            const fontDropdownList = document.getElementById('fontDropdownList');
            const fontDropdownLabel = document.getElementById('fontDropdownLabel');
            if (fontDropdownList && fontDropdownList.children.length === 0) {
                const fonts = [
                    { name: 'Arial', style: 'Arial' },
                    { name: 'Times New Roman', style: "'Times New Roman', Times, serif" },
                    { name: 'Courier New', style: "'Courier New', Courier, monospace" },
                    { name: 'Georgia', style: 'Georgia, serif' },
                    { name: 'Verdana', style: 'Verdana, Geneva, sans-serif' },
                    { name: 'Impact', style: 'Impact, Charcoal, sans-serif' },
                    { name: 'Comic Sans MS', style: "'Comic Sans MS', cursive, sans-serif" },
                    { name: 'Trebuchet MS', style: "'Trebuchet MS', Helvetica, sans-serif" },
                    { name: 'Tahoma', style: 'Tahoma, Geneva, sans-serif' },
                    { name: 'Lucida Console', style: "'Lucida Console', Monaco, monospace" },
                    { name: 'Roboto', style: "'Roboto', sans-serif" },
                    { name: 'Montserrat', style: "'Montserrat', sans-serif" },
                    { name: 'Lobster', style: "'Lobster', cursive" },
                    { name: 'Pacifico', style: "'Pacifico', cursive" },
                    { name: 'Oswald', style: "'Oswald', sans-serif" },
                    { name: 'Raleway', style: "'Raleway', sans-serif" },
                    { name: 'Dancing Script', style: "'Dancing Script', cursive" },
                    { name: 'Bebas Neue', style: "'Bebas Neue', cursive" },
                    { name: 'Indie Flower', style: "'Indie Flower', cursive" },
                    { name: 'Playfair Display', style: "'Playfair Display', serif" },
                    { name: 'Merriweather', style: "'Merriweather', serif" },
                    { name: 'Fira Sans', style: "'Fira Sans', sans-serif" },
                    { name: 'Quicksand', style: "'Quicksand', sans-serif" },
                    { name: 'Ubuntu', style: "'Ubuntu', sans-serif" },
                    { name: 'Caveat', style: "'Caveat', cursive" },
                    { name: 'Shadows Into Light', style: "'Shadows Into Light', cursive" },
                    { name: 'PT Sans', style: "'PT Sans', sans-serif" },
                    { name: 'Source Sans Pro', style: "'Source Sans Pro', sans-serif" },
                    { name: 'Muli', style: "'Muli', sans-serif" },
                    { name: 'Lato', style: "'Lato', sans-serif" },
                    { name: 'Nunito', style: "'Nunito', sans-serif" },
                    { name: 'Poppins', style: "'Poppins', sans-serif" },
                    { name: 'Anton', style: "'Anton', sans-serif" },
                    { name: 'Bangers', style: "'Bangers', cursive" },
                    { name: 'Orbitron', style: "'Orbitron', sans-serif" },
                    { name: 'Permanent Marker', style: "'Permanent Marker', cursive" },
                    { name: 'Russo One', style: "'Russo One', sans-serif" },
                    { name: 'Satisfy', style: "'Satisfy', cursive" },
                    { name: 'Titillium Web', style: "'Titillium Web', sans-serif" },
                    { name: 'Zilla Slab', style: "'Zilla Slab', serif" }
                ];
                fonts.forEach(font => {
                    const li = document.createElement('li');
                    li.setAttribute('data-font', font.name);
                    li.style.fontFamily = font.style;
                    li.style.padding = '8px 16px';
                    li.style.cursor = 'pointer';
                    li.textContent = font.name;
                    fontDropdownList.appendChild(li);
                });
                // Attach event listeners after populating
                Array.from(fontDropdownList.children).forEach(function(item) {
                    item.addEventListener('mouseenter', function() {
                        const font = this.getAttribute('data-font');
                        const activeObject = visibleCanvas.getActiveObject();
                        if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                            activeObject.set({ fontFamily: font });
                            visibleCanvas.renderAll();
                        }
                        fontDropdownLabel.style.fontFamily = this.style.fontFamily;
                        fontDropdownLabel.textContent = font;
                    });
                    item.addEventListener('mouseleave', function() {
                        fontDropdownLabel.style.fontFamily = '';
                        fontDropdownLabel.textContent = '';
                    });
                    item.addEventListener('click', function() {
                        const font = this.getAttribute('data-font');
                        const activeObject = visibleCanvas.getActiveObject();
                        if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                            activeObject.set({ fontFamily: font });
                            visibleCanvas.renderAll();
                        }
                        fontDropdownLabel.style.fontFamily = this.style.fontFamily;
                        fontDropdownLabel.textContent = font;
                        fontDropdownList.style.display = 'none';
                    });
                });
            }

            // Sync size button UI with selectedSize
            document.querySelectorAll('.size-option').forEach(option => {
                option.classList.toggle('active', option.dataset.size === selectedSize);
            });

            // [LOCK PRODUCT SELECTION UI IF EDITING]
           
        });
        
        function initializeCanvases() {
            // Set up canvas events
            visibleCanvas.on('selection:created', updateProperties);
            visibleCanvas.on('selection:updated', updateProperties);
            visibleCanvas.on('selection:cleared', hideProperties);
            
            // Add design zone constraint events with real-time cropping
            visibleCanvas.on('object:moving', constrainToZoneWithCropping);
            visibleCanvas.on('object:scaling', constrainToZoneWithCropping);
            visibleCanvas.on('object:rotating', constrainToZoneWithCropping);
            visibleCanvas.on('object:added', constrainToZoneWithCropping);
            visibleCanvas.on('object:modified', constrainToZoneWithCropping);
            
            // Initialize canvas size
            resizeCanvas();
        }
        
        // Mobile responsiveness setup
        function setupMobileResponsiveness() {
            // Check if device is mobile
            const isMobile = window.innerWidth <= 768;
            
            if (isMobile) {
                // Enable touch gestures
                enableTouchGestures();
                
                // Set mobile-specific canvas settings
                setMobileCanvasSettings();
                
                // Add mobile-specific event listeners
                setupMobileEventListeners();
            }
            
            // Handle window resize
            window.addEventListener('resize', handleWindowResize);
        }
        
        // Enable touch gestures for mobile
        function enableTouchGestures() {
            // Enable touch gestures on canvas
            visibleCanvas.selection = true;
            visibleCanvas.preserveObjectStacking = true;
            
            // Improve touch interaction
            visibleCanvas.set({
                enableRetinaScaling: true,
                allowTouchScrolling: true
            });
            
            // Set touch-friendly selection settings
            visibleCanvas.on('mouse:down', function(opt) {
                if (opt.e.type === 'touchstart') {
                    // Prevent default touch behavior
                    opt.e.preventDefault();
                }
            });
        }
        
        // Set mobile-specific canvas settings
        function setMobileCanvasSettings() {
            // Adjust canvas size for mobile
            const canvasContainer = document.querySelector('.canvas-container');
            if (canvasContainer) {
                const containerWidth = canvasContainer.offsetWidth;
                const containerHeight = Math.round(containerWidth * 4 / 3);
                
                // Set canvas dimensions
                visibleCanvas.setWidth(containerWidth);
                visibleCanvas.setHeight(containerHeight);
                visibleCanvas.setZoom(1);
                
                // Center canvas content
                visibleCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
                visibleCanvas.renderAll();
            }
        }
        
        // Setup Mobile Edit Toolbar (2-level design)
        function setupMobileEditToolbar() {
            // Only setup on mobile
            if (window.innerWidth > 768) return;
            
            // Remove any existing listeners first to prevent duplicates
            visibleCanvas.off('selection:created');
            visibleCanvas.off('selection:updated');
            visibleCanvas.off('selection:cleared');
            
            const editToolbar = document.getElementById('mobileEditToolbar');
            const mainToolbar = document.getElementById('mobileBottomToolbar');
            const subButtons = document.getElementById('mobileSubButtons');
            const textPropsRow = document.getElementById('mobileTextPropsRow');
            const imagePropsRow = document.getElementById('mobileImagePropsRow');
            
            // Show edit toolbar when object is selected
            visibleCanvas.on('selection:created', function(e) {
                if (window.innerWidth <= 768 && e.selected && e.selected.length === 1) {
                    const obj = e.selected[0];
                    if (!obj.isProductImage) {
                        showMobileEditToolbar(obj);
                    }
                }
            });
            
            visibleCanvas.on('selection:updated', function(e) {
                if (window.innerWidth <= 768 && e.selected && e.selected.length === 1) {
                    const obj = e.selected[0];
                    if (!obj.isProductImage) {
                        showMobileEditToolbar(obj);
                    }
                }
            });
            
            // Hide edit toolbar when selection is cleared
            visibleCanvas.on('selection:cleared', function() {
                if (window.innerWidth <= 768) {
                    hideMobileEditToolbar();
                }
            });
            
            // Text Properties Event Listeners
            const mobileTextContent = document.getElementById('mobileTextContent');
            if (mobileTextContent) {
                mobileTextContent.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        activeObj.set('text', this.value);
                        visibleCanvas.renderAll();
                        updateLayerList();
                    }
                });
            }
            
            const mobileBoldBtn = document.getElementById('mobileBoldBtn');
            if (mobileBoldBtn) {
                mobileBoldBtn.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        const isBold = activeObj.fontWeight === 'bold';
                        activeObj.set('fontWeight', isBold ? 'normal' : 'bold');
                        this.classList.toggle('active', !isBold);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileItalicBtn = document.getElementById('mobileItalicBtn');
            if (mobileItalicBtn) {
                mobileItalicBtn.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        const isItalic = activeObj.fontStyle === 'italic';
                        activeObj.set('fontStyle', isItalic ? 'normal' : 'italic');
                        this.classList.toggle('active', !isItalic);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileUnderlineBtn = document.getElementById('mobileUnderlineBtn');
            if (mobileUnderlineBtn) {
                mobileUnderlineBtn.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        const isUnderline = activeObj.underline;
                        activeObj.set('underline', !isUnderline);
                        this.classList.toggle('active', !isUnderline);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileFontFamily = document.getElementById('mobileFontFamily');
            if (mobileFontFamily) {
                mobileFontFamily.addEventListener('change', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        activeObj.set('fontFamily', this.value);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileFontSize = document.getElementById('mobileFontSize');
            if (mobileFontSize) {
                mobileFontSize.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        activeObj.set('fontSize', parseInt(this.value) || 20);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileTextColor = document.getElementById('mobileTextColor');
            if (mobileTextColor) {
                mobileTextColor.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        activeObj.set('fill', this.value);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileOutlineColor = document.getElementById('mobileOutlineColor');
            if (mobileOutlineColor) {
                mobileOutlineColor.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        activeObj.set('stroke', this.value);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileOutlineWidth = document.getElementById('mobileOutlineWidth');
            if (mobileOutlineWidth) {
                mobileOutlineWidth.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'i-text') {
                        activeObj.set('strokeWidth', parseInt(this.value) || 0);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            // Image Properties
            const mobileImageWidth = document.getElementById('mobileImageWidth');
            if (mobileImageWidth) {
                mobileImageWidth.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'image') {
                        const scale = parseInt(this.value) / activeObj.width;
                        activeObj.set('scaleX', scale);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            const mobileImageHeight = document.getElementById('mobileImageHeight');
            if (mobileImageHeight) {
                mobileImageHeight.addEventListener('input', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && activeObj.type === 'image') {
                        const scale = parseInt(this.value) / activeObj.height;
                        activeObj.set('scaleY', scale);
                        visibleCanvas.renderAll();
                    }
                });
            }
            
            // Bottom toolbar actions
            const mobileEditCopy = document.getElementById('mobileEditCopy');
            if (mobileEditCopy) {
                mobileEditCopy.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && !activeObj.isProductImage) {
                        activeObj.clone(function(cloned) {
                            cloned.set({
                                left: cloned.left + 10,
                                top: cloned.top + 10
                            });
                            visibleCanvas.add(cloned);
                            visibleCanvas.setActiveObject(cloned);
                            visibleCanvas.renderAll();
                            updateLayerList();
                        });
                    }
                });
            }
            
            const mobileEditBringFront = document.getElementById('mobileEditBringFront');
            if (mobileEditBringFront) {
                mobileEditBringFront.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && !activeObj.isProductImage) {
                        visibleCanvas.bringToFront(activeObj);
                        visibleCanvas.renderAll();
                        updateLayerList();
                    }
                });
            }
            
            const mobileEditSendBack = document.getElementById('mobileEditSendBack');
            if (mobileEditSendBack) {
                mobileEditSendBack.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && !activeObj.isProductImage) {
                        visibleCanvas.sendBackwards(activeObj);
                        visibleCanvas.renderAll();
                        updateLayerList();
                    }
                });
            }
            
            const mobileEditDelete = document.getElementById('mobileEditDelete');
            if (mobileEditDelete) {
                mobileEditDelete.addEventListener('click', function() {
                    const activeObj = visibleCanvas.getActiveObject();
                    if (activeObj && !activeObj.isProductImage) {
                        visibleCanvas.remove(activeObj);
                        hideMobileEditToolbar();
                        updateLayerList();
                    }
                });
            }
            
            const mobileEditDone = document.getElementById('mobileEditDone');
            if (mobileEditDone) {
                mobileEditDone.addEventListener('click', function() {
                    visibleCanvas.discardActiveObject();
                    visibleCanvas.renderAll();
                    hideMobileEditToolbar();
                });
            }
        }
        
        // Show mobile edit toolbar
        function showMobileEditToolbar(obj) {
            const editToolbar = document.getElementById('mobileEditToolbar');
            const mainToolbar = document.querySelector('.mobile-bottom-toolbar');
            const subButtons = document.getElementById('mobileSubButtons');
            const textPropsRow = document.getElementById('mobileTextPropsRow');
            const imagePropsRow = document.getElementById('mobileImagePropsRow');
            
            // Hide main toolbar and sub-buttons
            if (mainToolbar) mainToolbar.classList.add('hide');
            if (subButtons) subButtons.classList.add('hide');
            
            // Show edit toolbar
            editToolbar.classList.add('show');
            
            // Hide all property rows
            textPropsRow.style.display = 'none';
            imagePropsRow.style.display = 'none';
            
            if (obj.type === 'i-text') {
                // Show text properties
                textPropsRow.style.display = 'inline-block';
                
                // Populate values
                document.getElementById('mobileTextContent').value = obj.text || '';
                document.getElementById('mobileFontFamily').value = obj.fontFamily || 'Arial';
                document.getElementById('mobileFontSize').value = obj.fontSize || 20;
                
                // Update style buttons
                document.getElementById('mobileBoldBtn').classList.toggle('active', obj.fontWeight === 'bold');
                document.getElementById('mobileItalicBtn').classList.toggle('active', obj.fontStyle === 'italic');
                document.getElementById('mobileUnderlineBtn').classList.toggle('active', obj.underline);
                
                // Color
                if (typeof obj.fill === 'string') {
                    document.getElementById('mobileTextColor').value = obj.fill;
                }
                
                // Outline
                if (obj.stroke) {
                    document.getElementById('mobileOutlineColor').value = obj.stroke;
                    document.getElementById('mobileOutlineWidth').value = obj.strokeWidth || 0;
                }
                
            } else if (obj.type === 'image') {
                // Show image properties
                imagePropsRow.style.display = 'inline-block';
                
                document.getElementById('mobileImageWidth').value = Math.round(obj.width * obj.scaleX);
                document.getElementById('mobileImageHeight').value = Math.round(obj.height * obj.scaleY);
            }
        }
        
        // Show mobile color picker
        function showMobileColorPicker() {
            const modal = document.getElementById('mobileColorModal');
            const colorGrid = document.getElementById('mobileColorGrid');
            const closeBtn = document.getElementById('mobileColorClose');
            const overlay = modal.querySelector('.mobile-color-overlay');
            
            // Get available colors from the current product
            if (!currentProductColors || currentProductColors.length === 0) {
                alert('No colors available for this product');
                return;
            }
            
            // Populate color grid
            let colorHTML = '';
            currentProductColors.forEach((color, index) => {
                const isActive = color.color_name === (currentSelectedColor ? currentSelectedColor.name : currentProductColors[0].color_name);
                colorHTML += `
                    <div class="mobile-color-item ${isActive ? 'active' : ''}" 
                         data-color-name="${color.color_name}"
                         data-color-code="${color.color_code || '#000000'}"
                         data-color-id="${color.id}">
                        <div class="mobile-color-circle" style="background-color: ${color.color_code || '#000000'}"></div>
                        <div class="mobile-color-name">${color.color_name}</div>
                    </div>
                `;
            });
            colorGrid.innerHTML = colorHTML;
            
            // Show modal
            modal.classList.add('show');
            
            // Add event listeners
            const colorItems = colorGrid.querySelectorAll('.mobile-color-item');
            colorItems.forEach(item => {
                item.addEventListener('click', function() {
                    const colorName = this.getAttribute('data-color-name');
                    const colorCode = this.getAttribute('data-color-code');
                    const colorId = this.getAttribute('data-color-id');
                    
                    // Update active state
                    colorItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Select the color (use existing selectColor function)
                    selectColor(colorName, colorCode);
                    
                    // Close modal after short delay
                    setTimeout(() => {
                        modal.classList.remove('show');
                    }, 300);
                });
            });
            
            // Close button
            if (closeBtn) {
                closeBtn.onclick = function() {
                    modal.classList.remove('show');
                };
            }
            
            // Close on overlay click
            if (overlay) {
                overlay.onclick = function() {
                    modal.classList.remove('show');
                };
            }
        }
        
        // Hide mobile edit toolbar
        function hideMobileEditToolbar() {
            const editToolbar = document.getElementById('mobileEditToolbar');
            const mainToolbar = document.querySelector('.mobile-bottom-toolbar');
            const subButtons = document.getElementById('mobileSubButtons');
            const mobileAddBtn = document.getElementById('mobileAddBtn');
            
            // Hide edit toolbar
            editToolbar.classList.remove('show');
            
            // Show main toolbar
            if (mainToolbar) mainToolbar.classList.remove('hide');
            
            // Reset sub-buttons and Add button state
            if (subButtons) {
                subButtons.classList.remove('show');
                subButtons.classList.remove('hide');
            }
            if (mobileAddBtn) {
                mobileAddBtn.classList.remove('active');
            }
        }
        
        // Setup mobile-specific event listeners
        function setupMobileEventListeners() {
            // Setup smart scroll detection
            setupSmartScrollDetection();
            
            // Mobile toolbar button handlers
            const mobileAddBtn = document.getElementById('mobileAddBtn');
            const mobileProductBtn = document.getElementById('mobileProductBtn');
            const mobilePreviewBtn2 = document.getElementById('mobilePreviewBtn2');
            const mobileSaveBtn2 = document.getElementById('mobileSaveBtn2');
            const mobileSubButtons = document.getElementById('mobileSubButtons');
            const mobileProductSubButtons = document.getElementById('mobileProductSubButtons');
            const mobileAddTextBtn = document.getElementById('mobileAddTextBtn');
            const mobileAddImageBtn = document.getElementById('mobileAddImageBtn');
            const mobileColorBtn = document.getElementById('mobileColorBtn');
            const mobileChangeProductBtn = document.getElementById('mobileChangeProductBtn');
            const mobileNavLeft = document.getElementById('mobileNavLeft');
            const mobileNavRight = document.getElementById('mobileNavRight');
            
            // Toggle sub-buttons when Add is clicked
            if (mobileAddBtn) {
                mobileAddBtn.addEventListener('click', function() {
                    // Hide product sub-buttons if open
                    if (mobileProductSubButtons) {
                        mobileProductSubButtons.classList.remove('show');
                    }
                    if (mobileProductBtn) {
                        mobileProductBtn.classList.remove('active');
                    }
                    
                    // Toggle add sub-buttons
                    if (mobileSubButtons.classList.contains('show')) {
                        mobileSubButtons.classList.remove('show');
                        mobileAddBtn.classList.remove('active');
                    } else {
                        mobileSubButtons.classList.add('show');
                        mobileAddBtn.classList.add('active');
                    }
                });
            }
            
            // Toggle product sub-buttons when Product is clicked
            if (mobileProductBtn) {
                mobileProductBtn.addEventListener('click', function() {
                    // Hide add sub-buttons if open
                    if (mobileSubButtons) {
                        mobileSubButtons.classList.remove('show');
                    }
                    if (mobileAddBtn) {
                        mobileAddBtn.classList.remove('active');
                    }
                    
                    // Toggle product sub-buttons
                    if (mobileProductSubButtons.classList.contains('show')) {
                        mobileProductSubButtons.classList.remove('show');
                        mobileProductBtn.classList.remove('active');
                    } else {
                        mobileProductSubButtons.classList.add('show');
                        mobileProductBtn.classList.add('active');
                    }
                });
            }
            
            // Add Text button
            if (mobileAddTextBtn) {
                mobileAddTextBtn.addEventListener('click', function() {
                    addText();
                    mobileSubButtons.classList.remove('show');
                    mobileAddBtn.classList.remove('active');
                });
            }
            
            // Add Image button
            if (mobileAddImageBtn) {
                mobileAddImageBtn.addEventListener('click', function() {
                    document.getElementById('addImageBtn').click();
                    mobileSubButtons.classList.remove('show');
                    mobileAddBtn.classList.remove('active');
                });
            }
            
            // Color button - Show color picker modal
            if (mobileColorBtn) {
                mobileColorBtn.addEventListener('click', function() {
                    showMobileColorPicker();
                    mobileProductSubButtons.classList.remove('show');
                    mobileProductBtn.classList.remove('active');
                });
            }
            
            // Change Product button
            if (mobileChangeProductBtn) {
                mobileChangeProductBtn.addEventListener('click', function() {
                    document.getElementById('selectProductBtn').click();
                    mobileProductSubButtons.classList.remove('show');
                    mobileProductBtn.classList.remove('active');
                });
            }
            
            // Preview button
            if (mobilePreviewBtn2) {
                mobilePreviewBtn2.addEventListener('click', previewDesign);
            }
            
            // Save button
            if (mobileSaveBtn2) {
                mobileSaveBtn2.addEventListener('click', saveDesign);
            }
            
            // Navigation arrows for switching views (front/back)
            if (mobileNavLeft) {
                mobileNavLeft.addEventListener('click', function() {
                    document.getElementById('frontViewBtn').click();
                });
            }
            
            if (mobileNavRight) {
                mobileNavRight.addEventListener('click', function() {
                    document.getElementById('backViewBtn').click();
                });
            }
            
            // Mobile Edit Toolbar handlers
            setupMobileEditToolbar();
            
            // Show mobile selection hint on first object added
            let hintShown = false;
            visibleCanvas.on('object:added', function(e) {
                if (!hintShown && !e.target.isProductImage && window.innerWidth <= 768) {
                    showMobileHint('Tap to select, drag to move, pinch corners to resize');
                    hintShown = true;
                }
            });
            
            // Show hint when object is selected
            visibleCanvas.on('selection:created', function(e) {
                if (window.innerWidth <= 768 && e.selected && e.selected.length === 1) {
                    const obj = e.selected[0];
                    if (!obj.isProductImage) {
                        showMobileHint('Drag to move • Pinch corners to resize • Rotate with 2 fingers', 2000);
                    }
                }
            });
            
            // Improve object selection hit area for mobile
            visibleCanvas.perPixelTargetFind = true;
            visibleCanvas.targetFindTolerance = 10; // Larger hit area
            
            // Increase control size for touch devices
            fabric.Object.prototype.set({
                borderColor: '#007bff',
                borderScaleFactor: 3,
                cornerSize: 24,
                cornerColor: '#007bff',
                cornerStrokeColor: '#ffffff',
                transparentCorners: false,
                cornerStyle: 'circle'
            });
            
            // Add touch-friendly controls
            const canvasArea = document.querySelector('.canvas-area');
            
            // Add pinch-to-zoom functionality
            let initialDistance = 0;
            let initialZoom = 1;
            
            canvasArea.addEventListener('touchstart', function(e) {
                if (e.touches.length === 2) {
                    initialDistance = getDistance(e.touches[0], e.touches[1]);
                    initialZoom = visibleCanvas.getZoom();
                }
            });
            
            canvasArea.addEventListener('touchmove', function(e) {
                if (e.touches.length === 2) {
                    e.preventDefault();
                    const currentDistance = getDistance(e.touches[0], e.touches[1]);
                    const scale = currentDistance / initialDistance;
                    const newZoom = Math.min(Math.max(initialZoom * scale, 0.5), 3);
                    
                    visibleCanvas.setZoom(newZoom);
                    visibleCanvas.renderAll();
                }
            });
            
            // Add double-tap to reset zoom
            let lastTap = 0;
            canvasArea.addEventListener('touchend', function(e) {
                const currentTime = new Date().getTime();
                const tapLength = currentTime - lastTap;
                if (tapLength < 500 && tapLength > 0) {
                    // Double tap detected
                    visibleCanvas.setZoom(1);
                    visibleCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
                    visibleCanvas.renderAll();
                }
                lastTap = currentTime;
            });
        }
        
        // Helper function to show mobile hints
        function showMobileHint(message, duration = 3000) {
            const hint = document.getElementById('mobileSelectionHint');
            if (hint && window.innerWidth <= 768) {
                hint.innerHTML = '<i class="fas fa-hand-pointer"></i> ' + message;
                hint.style.display = 'block';
                setTimeout(function() {
                    hint.style.display = 'none';
                }, duration);
            }
        }
        
        // Smart scroll detection for mobile
        function setupSmartScrollDetection() {
            if (window.innerWidth > 768) return; // Only for mobile
            
            const canvasContainer = document.querySelector('.canvas-container');
            const canvas = document.getElementById('designCanvas');
            
            let touchStartY = 0;
            let touchStartX = 0;
            let touchStartTime = 0;
            let isScrolling = null;
            let touchedObject = null;
            
            // Threshold values
            const SCROLL_THRESHOLD = 10; // pixels moved to determine scroll intent
            const TIME_THRESHOLD = 200; // ms to determine if it's a quick swipe
            const VERTICAL_RATIO = 1.5; // vertical movement must be 1.5x horizontal to be scroll
            
            canvas.addEventListener('touchstart', function(e) {
                if (e.touches.length > 1) {
                    // Multi-touch: always treat as object manipulation
                    canvasContainer.classList.add('interacting');
                    isScrolling = false;
                    return;
                }
                
                const touch = e.touches[0];
                touchStartY = touch.clientY;
                touchStartX = touch.clientX;
                touchStartTime = Date.now();
                isScrolling = null;
                
                // Check if touch started on an object
                const pointer = visibleCanvas.getPointer(e.touches[0]);
                const target = visibleCanvas.findTarget(e.touches[0], false);
                touchedObject = target && !target.isProductImage ? target : null;
                
                // If object is selected, prevent scrolling
                if (touchedObject) {
                    canvasContainer.classList.add('interacting');
                    isScrolling = false;
                }
            }, { passive: true });
            
            canvas.addEventListener('touchmove', function(e) {
                if (e.touches.length > 1) {
                    // Multi-touch gesture
                    return;
                }
                
                const touch = e.touches[0];
                const deltaY = Math.abs(touch.clientY - touchStartY);
                const deltaX = Math.abs(touch.clientX - touchStartX);
                
                // Determine scroll intent on first significant movement
                if (isScrolling === null && (deltaY > 5 || deltaX > 5)) {
                    // Check if there's an active object selection
                    const activeObject = visibleCanvas.getActiveObject();
                    
                    if (activeObject && !activeObject.isProductImage) {
                        // Object is selected: treat as manipulation
                        isScrolling = false;
                        canvasContainer.classList.add('interacting');
                    } else if (touchedObject) {
                        // Started on an object: treat as manipulation
                        isScrolling = false;
                        canvasContainer.classList.add('interacting');
                    } else {
                        // Check gesture direction
                        const isVertical = deltaY > deltaX * VERTICAL_RATIO;
                        const hasSignificantMovement = deltaY > SCROLL_THRESHOLD;
                        
                        if (isVertical && hasSignificantMovement) {
                            // Vertical scroll gesture detected
                            isScrolling = true;
                            canvasContainer.classList.remove('interacting');
                            // Allow the browser to handle scrolling
                            visibleCanvas.discardActiveObject();
                            visibleCanvas.renderAll();
                        } else if (deltaX > SCROLL_THRESHOLD || deltaY > SCROLL_THRESHOLD) {
                            // Horizontal or diagonal: treat as pan/manipulation
                            isScrolling = false;
                            canvasContainer.classList.add('interacting');
                        }
                    }
                }
                
                // If scrolling, prevent canvas interaction
                if (isScrolling === true) {
                    visibleCanvas.selection = false;
                    e.stopPropagation();
                } else if (isScrolling === false) {
                    visibleCanvas.selection = true;
                }
            }, { passive: true });
            
            canvas.addEventListener('touchend', function(e) {
                // Reset state
                setTimeout(function() {
                    canvasContainer.classList.remove('interacting');
                    visibleCanvas.selection = true;
                    isScrolling = null;
                    touchedObject = null;
                }, 100);
            }, { passive: true });
            
            canvas.addEventListener('touchcancel', function(e) {
                canvasContainer.classList.remove('interacting');
                visibleCanvas.selection = true;
                isScrolling = null;
                touchedObject = null;
            }, { passive: true });
            
            console.log('Smart scroll detection enabled for mobile');
        }
        
        // Helper function to calculate distance between two touch points
        function getDistance(touch1, touch2) {
            const dx = touch1.clientX - touch2.clientX;
            const dy = touch1.clientY - touch2.clientY;
            return Math.sqrt(dx * dx + dy * dy);
        }
        
        // Handle window resize
        function handleWindowResize() {
            const isMobile = window.innerWidth <= 768;
            
            if (isMobile) {
                // Recalculate canvas size for mobile
                setTimeout(() => {
                    setMobileCanvasSettings();
                    resizeCanvas();
                    // Only recreate design zone if it doesn't exist
                    if (designZone) {
                        const existingZoneRect = visibleCanvas.getObjects().find(obj => 
                            obj === zoneRect || 
                            (obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5)
                        );
                        const existingZoneText = visibleCanvas.getObjects().find(obj => 
                            obj.type === 'text' && obj.text === 'DESIGN ZONE'
                        );
                        
                        if (!existingZoneRect || !existingZoneText) {
                            createZoneVisualization();
                        }
                        forceClipAllObjectsToZone(visibleCanvas);
                    }
                }, 100);
            } else {
                // Reset to desktop settings
                resetToDesktopSettings();
                // Only recreate design zone if it doesn't exist
                if (designZone) {
                    const existingZoneRect = visibleCanvas.getObjects().find(obj => 
                        obj === zoneRect || 
                        (obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5)
                    );
                    const existingZoneText = visibleCanvas.getObjects().find(obj => 
                        obj.type === 'text' && obj.text === 'DESIGN ZONE'
                    );
                    
                    if (!existingZoneRect || !existingZoneText) {
                        createZoneVisualization();
                    }
                    forceClipAllObjectsToZone(visibleCanvas);
                }
            }
        }
        
        // Reset to desktop settings
        function resetToDesktopSettings() {
            visibleCanvas.setWidth(550);
            visibleCanvas.setHeight(550);
            visibleCanvas.setZoom(1);
            visibleCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
            visibleCanvas.renderAll();
        }
        
        // Enhanced canvas resize function
        function resizeCanvas() {
            const canvas = document.getElementById('designCanvas');
            const container = document.querySelector('.canvas-container');
            
            if (!canvas || !container) return;
            
            const isMobile = window.innerWidth <= 768;
            
            if (isMobile) {
                // Mobile responsive sizing
                const containerWidth = container.offsetWidth;
                const containerHeight = Math.round(containerWidth * 4 / 3);
                
                // Set canvas size
                canvas.width = containerWidth;
                canvas.height = containerHeight;
                
                // Update fabric canvas
                visibleCanvas.setWidth(containerWidth);
                visibleCanvas.setHeight(containerHeight);
                visibleCanvas.setZoom(1);
                visibleCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
                
                // Don't scale existing objects during view switching - this causes the bug
                // Objects should maintain their relative positions and sizes
                visibleCanvas.renderAll();
                console.log('Canvas resized for mobile:', containerWidth, 'x', containerHeight);
                
                // Recreate design zone with new scaling if it exists
                setTimeout(() => {
                    if (designZone) {
                        // Remove existing zone visualization first
                        removeZoneVisualization(visibleCanvas);
                        // Then create new one with proper scaling
                        createZoneVisualization(true, visibleCanvas);
                        forceClipAllObjectsToZone(visibleCanvas);
                    }
                }, 50);
            } else {
                // Desktop sizing (unchanged)
                canvas.width = 550;
                canvas.height = 733;
                
                visibleCanvas.setWidth(550);
                visibleCanvas.setHeight(733);
                visibleCanvas.setZoom(1);
                visibleCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
                visibleCanvas.renderAll();
                
                // Recreate design zone with desktop scaling if it exists
                setTimeout(() => {
                    if (designZone) {
                        // Remove existing zone visualization first
                        removeZoneVisualization(visibleCanvas);
                        // Then create new one with proper scaling
                        createZoneVisualization(true, visibleCanvas);
                        forceClipAllObjectsToZone(visibleCanvas);
                    }
                }, 50);
            }
        }
        
        // Design Zone Functions
        function loadDesignZone(productId) {
            if (!productId) return;
            
            // Prevent multiple zone loads for the same product
            if (designZone && currentProductId === productId) {
                console.log('Design zone already loaded for this product, skipping');
                return;
            }
            
            fetch(`ajax/get-design-zone.php?product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.zone) {
                        designZone = data.zone;
                        createZoneVisualization();
                        console.log('Design zone loaded:', designZone);
                        // --- Apply cropping to both canvases as soon as zone is loaded ---
                        if (frontCanvas) forceClipAllObjectsToZone(frontCanvas);
                        if (backCanvas) forceClipAllObjectsToZone(backCanvas);
                        if (visibleCanvas) forceClipAllObjectsToZone(visibleCanvas); // Ensure cropping is applied to visible canvas
                    } else {
                        designZone = null;
                        removeZoneVisualization();
                        console.log('No design zone found for product');
                    }
                })
                .catch(error => {
                    console.error('Error loading design zone:', error);
                    designZone = null;
                    removeZoneVisualization();
                });
        }
        
        // In createZoneVisualization, add a flag to control whether to add the zone to the canvas (and thus to the layer list)
        let showZoneInLayerList = true;
        function createZoneVisualization(showInLayerList = true, canvas = visibleCanvas) {
            if (!designZone || !canvas) return;
            
            // Check if zone visualization already exists on this canvas
            const existingZoneRect = canvas.getObjects().find(obj => 
                obj === zoneRect || 
                (obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5 && obj.name === 'DESIGN_ZONE_RECT')
            );
            const existingZoneText = canvas.getObjects().find(obj => 
                obj.type === 'text' && obj.text === 'DESIGN ZONE' && obj.name === 'DESIGN_ZONE_TEXT'
            );
            
            // If zone already exists on this canvas, don't create another one
            if (existingZoneRect && existingZoneText) {
                console.log('Design zone visualization already exists on canvas, skipping creation');
                return;
            }
            
            removeZoneVisualization(canvas);
            showZoneInLayerList = showInLayerList;
            
            // Calculate scaling factor for mobile
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile && canvas === visibleCanvas) {
                const containerWidth = canvas.getWidth();
                const containerHeight = canvas.getHeight();
                const scaleX = containerWidth / 550; // Original canvas width
                const scaleY = containerHeight / 733; // Original canvas height
                scale = Math.min(scaleX, scaleY);
            }
            
            // Create zone rectangle with proper scaling and exclude from layer list
            zoneRect = new fabric.Rect({
                left: designZone.x * scale,
                top: designZone.y * scale,
                width: designZone.width * scale,
                height: designZone.height * scale,
                fill: 'rgba(0, 123, 255, 0.1)',
                stroke: '#007bff',
                strokeWidth: 2 * scale,
                strokeDashArray: [5 * scale, 5 * scale],
                selectable: false,
                evented: false,
                hoverCursor: 'default',
                excludeFromLayerList: true, // This ensures it won't appear in layer management
                name: 'DESIGN_ZONE_RECT' // Add a name for better identification
            });
            
            // Add zone text with proper scaling and exclude from layer list
            const zoneText = new fabric.Text('DESIGN ZONE', {
                left: (designZone.x + 10) * scale,
                top: (designZone.y + 10) * scale,
                fontSize: 14 * scale,
                fill: '#007bff',
                fontWeight: 'bold',
                selectable: false,
                evented: false,
                excludeFromLayerList: true, // This ensures it won't appear in layer management
                name: 'DESIGN_ZONE_TEXT' // Add a name for better identification
            });
            
            // Add zone elements to canvas
            canvas.add(zoneRect);
                       canvas.add(zoneText);
            canvas.renderAll();
        }
        
        function removeZoneVisualization(canvas = visibleCanvas) {
            console.log('[DEBUG] removeZoneVisualization called');
            if (!canvas) return;
            
            const objectsBefore = canvas.getObjects().length;
            console.log('[DEBUG] Objects before removal:', objectsBefore);
            
            // Get current mobile scale for comparison
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile && canvas === visibleCanvas) {
                const containerWidth = canvas.getWidth();
                const containerHeight = canvas.getHeight();
                const scaleX = containerWidth / 550;
                const scaleY = containerHeight / 550;
                scale = Math.min(scaleX, scaleY);
            }
            
            canvas.getObjects().slice().forEach(obj => {
                let shouldRemove = false;
                
                // Check for zone rect by multiple criteria
                if (obj.type === 'rect' && obj.stroke === '#007bff') {
                    // Check for any dash array that could be zone-related
                    if (obj.strokeDashArray && obj.strokeDashArray.length > 0) {
                        const dashValue = obj.strokeDashArray[0];
                        // Check for original dash (5), scaled dash (5 * scale), or any reasonable dash value
                        if (Math.abs(dashValue - 5) < 0.1 || 
                            Math.abs(dashValue - (5 * scale)) < 0.1 ||
                            (dashValue > 2 && dashValue < 6)) { // Catch any reasonable dash values
                            shouldRemove = true;
                            console.log('[DEBUG] Removing zone rect with dashArray:', dashValue);
                        }
                    }
                }
                
                // Check for zone text
                if (obj.type === 'text' && obj.text === 'DESIGN ZONE') {
                    shouldRemove = true;
                    console.log('[DEBUG] Removing zone text');
                }
                
                // Also remove by reference
                if (obj === zoneRect) {
                    shouldRemove = true;
                    console.log('[DEBUG] Removing zoneRect by reference');
                }
                
                if (shouldRemove) {
                    console.log('[DEBUG] Removing object:', obj.type, obj.id || 'no-id');
                    canvas.remove(obj);
                }
            });
            
            // Remove clipping from all objects
            canvas.getObjects().forEach(obj => {
                if (!obj.isProductImage) {
                    obj.clipPath = null;
                }
            });
            
            if (canvas === visibleCanvas) zoneRect = null;
            canvas.renderAll();
            
            const objectsAfter = canvas.getObjects().length;
            console.log('[DEBUG] Objects after removal:', objectsAfter, 'Removed:', objectsBefore - objectsAfter);
        }
        
        function constrainToZone(e) {
            if (!designZone || !e.target) return;
            
            const obj = e.target;
            const zone = designZone;
            
            // Get object bounds
            const objBounds = obj.getBoundingRect();
            const objLeft = objBounds.left;
            const objTop = objBounds.top;
            const objRight = objLeft + objBounds.width;
            const objBottom = objTop + objBounds.height;
            
            // Zone bounds
            const zoneLeft = zone.x;
            const zoneTop = zone.y;
            const zoneRight = zone.x + zone.width;
            const zoneBottom = zone.y + zone.height;
            
            let needsUpdate = false;
            let newLeft = obj.left;
            let newTop = obj.top;
            
            // Constrain horizontal position
            if (objLeft < zoneLeft) {
                newLeft = zoneLeft + (obj.left - objLeft);
                needsUpdate = true;
            } else if (objRight > zoneRight) {
                newLeft = zoneRight - objBounds.width + (obj.left - objLeft);
                needsUpdate = true;
            }
            
            // Constrain vertical position
            if (objTop < zoneTop) {
                newTop = zoneTop + (obj.top - objTop);
                needsUpdate = true;
            } else if (objBottom > zoneBottom) {
                newTop = zoneBottom - objBounds.height + (obj.top - objTop);
                needsUpdate = true;
            }
            
            // Apply constraints
            if (needsUpdate) {
                obj.set({
                    left: newLeft,
                    top: newTop
                });
                visibleCanvas.renderAll();
            }
        }
        
        // Real-time cropping function
        function applyZoneClipping() {
            if (!designZone || !visibleCanvas) return;
            
            const zone = designZone;
            const objects = visibleCanvas.getObjects();
            
            // Calculate scaling factor for mobile
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile) {
                const containerWidth = visibleCanvas.getWidth();
                const containerHeight = visibleCanvas.getHeight();
                const scaleX = containerWidth / 550; // Original canvas width
                const scaleY = containerHeight / 733; // Original canvas height
                scale = Math.min(scaleX, scaleY);
            }
            
            objects.forEach(obj => {
                // Skip product image and zone visualization
                if (obj.isProductImage || obj === zoneRect || (obj.type === 'text' && obj.text === 'DESIGN ZONE')) {
                    return;
                }
                
                // Apply clipping path to constrain objects to zone with proper scaling
                const clipPath = new fabric.Rect({
                    left: zone.x * scale,
                    top: zone.y * scale,
                    width: zone.width * scale,
                    height: zone.height * scale,
                    absolutePositioned: true
                });
                
                obj.clipPath = clipPath;
            });
            
            visibleCanvas.renderAll();
        }
        
        // Enhanced constraint function with real-time cropping
        function constrainToZoneWithCropping(e) {
            if (!designZone || !e.target) return;
            
            const obj = e.target;
            const zone = designZone;
            
            // Skip product image and zone visualization
            if (obj.isProductImage || obj === zoneRect || (obj.type === 'text' && obj.text === 'DESIGN ZONE')) {
                return;
            }
            
            // Calculate scaling factor for mobile
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile) {
                const containerWidth = visibleCanvas.getWidth();
                const containerHeight = visibleCanvas.getHeight();
                const scaleX = containerWidth / 550; // Original canvas width
                const scaleY = containerHeight / 733; // Original canvas height
                scale = Math.min(scaleX, scaleY);
            }
            
            // Apply clipping path to the object with proper scaling
            const clipPath = new fabric.Rect({
                left: zone.x * scale,
                top: zone.y * scale,
                width: zone.width * scale,
                height: zone.height * scale,
                absolutePositioned: true
            });
            
            obj.clipPath = clipPath;
            visibleCanvas.renderAll();
        }
        
        function setupEventListeners() {
            // Product type buttons
            document.querySelectorAll('[data-product]').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('[data-product]').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentProduct = this.dataset.product;
                    loadProductImage();
                });
            });
            
            // Color options are now handled dynamically in loadProductColors()
            
            // Size options
            document.querySelectorAll('.size-option').forEach(option => {
                option.addEventListener('click', function() {
                    document.querySelectorAll('.size-option').forEach(o => o.classList.remove('active'));
                    this.classList.add('active');
                    selectedSize = this.dataset.size;
                });
            });
            
            // View buttons
            document.getElementById('frontViewBtn').addEventListener('click', () => switchView('front'));
            document.getElementById('backViewBtn').addEventListener('click', () => switchView('back'));
            
            // Product image loading check (function moved to top of script)
            
            // Tool buttons
            document.getElementById('addTextBtn').addEventListener('click', addText);
            document.getElementById('addImageBtn').addEventListener('click', () => {
                loadImageModal();
                $('#addImageModal').modal('show');
            });
            document.getElementById('clearSelectedBtn').addEventListener('click', clearSelected);
            
            // Action buttons
            document.getElementById('saveDesignBtn').addEventListener('click', saveDesign);
            document.getElementById('previewDesignBtn').addEventListener('click', previewDesign);
            document.getElementById('clearAllBtn').addEventListener('click', function() {
                console.log('Clear All button clicked');
                clearAll();
            });
            
            // File input
            document.getElementById('imageInput').addEventListener('change', handleImageUpload);
            
            // Property controls
            document.getElementById('textContent').addEventListener('input', updateSelectedText);
            // Real-time font preview on hover
            // Custom font dropdown logic
            (function() {
                const dropdown = document.getElementById('customFontDropdown');
                const btn = document.getElementById('fontDropdownBtn');
                const list = document.getElementById('fontDropdownList');
                const label = document.getElementById('fontDropdownLabel');
                let lastFont = null;
                let fontPreviewActive = false;
                let lastFontValue = null;
                // Open/close dropdown
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    list.style.display = list.style.display === 'block' ? 'none' : 'block';
                });
                // Close on outside click
                document.addEventListener('click', function(e) {
                    list.style.display = 'none';
                    // Restore font if preview was active
                    if (fontPreviewActive) {
                        const activeObject = visibleCanvas.getActiveObject();
                        if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                            activeObject.set({ fontFamily: lastFont });
                            visibleCanvas.renderAll();
                        }
                        fontPreviewActive = false;
                    }
                });
                // Font hover preview
                list.querySelectorAll('li').forEach(function(item) {
                    item.addEventListener('mouseenter', function() {
                        const font = this.getAttribute('data-font');
                        const activeObject = visibleCanvas.getActiveObject();
                        if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                            if (!fontPreviewActive) {
                                lastFont = activeObject.fontFamily;
                                fontPreviewActive = true;
                            }
                            activeObject.set({ fontFamily: font });
                            visibleCanvas.renderAll();
                        }
                        label.style.fontFamily = font;
                        label.textContent = font;
                    });
                    item.addEventListener('mouseleave', function() {
                        // Restore font on mouse leave if not selected
                        const activeObject = visibleCanvas.getActiveObject();
                        if (activeObject && fontPreviewActive && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                            activeObject.set({ fontFamily: lastFont });
                            visibleCanvas.renderAll();
                        }
                        label.style.fontFamily = lastFont || 'Arial';
                        label.textContent = lastFont || 'Arial';
                    });
                    item.addEventListener('click', function() {
                        const font = this.getAttribute('data-font');
                        const activeObject = visibleCanvas.getActiveObject();
                        if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                            activeObject.set({ fontFamily: font });
                            visibleCanvas.renderAll();
                        }
                        label.style.fontFamily = font;
                        label.textContent = font;
                        fontDropdownList.style.display = 'none';
                        fontPreviewActive = false;
                    });
                });
            })();
            document.getElementById('fontSize').addEventListener('input', updateSelectedText);
            document.getElementById('textColor').addEventListener('input', function() {
                const activeObject = visibleCanvas.getActiveObject();
                if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                    activeObject.set({ fill: this.value });
                    visibleCanvas.renderAll();
                }
            });
            
            // Bold button
            document.getElementById('boldBtn').addEventListener('click', function() {
                const activeObject = visibleCanvas.getActiveObject();
                if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                    activeObject.set({ fontWeight: activeObject.fontWeight === 'bold' ? 'normal' : 'bold' });
                    visibleCanvas.renderAll();
                    updateProperties();
                }
            });
            // Italic button
            document.getElementById('italicBtn').addEventListener('click', function() {
                const activeObject = visibleCanvas.getActiveObject();
                if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                    activeObject.set({ fontStyle: activeObject.fontStyle === 'italic' ? 'normal' : 'italic' });
                    visibleCanvas.renderAll();
                    updateProperties();
                }
            });
            // Underline button
            document.getElementById('underlineBtn').addEventListener('click', function() {
                const activeObject = visibleCanvas.getActiveObject();
                if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                    activeObject.set({ underline: !activeObject.underline });
                    visibleCanvas.renderAll();
                    updateProperties();
                }
            });
            // Outline color input
            document.getElementById('outlineColor').addEventListener('input', function() {
                const activeObject = visibleCanvas.getActiveObject();
                if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                    activeObject.set({ stroke: this.value });
                    visibleCanvas.renderAll();
                }
            });
            document.getElementById('outlineWidth').addEventListener('input', function() {
                const activeObject = visibleCanvas.getActiveObject();
                if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                    activeObject.set({ strokeWidth: parseInt(this.value) });
                    visibleCanvas.renderAll();
                }
            });
            
            // Gradient UI logic
            setupGradientUI();

            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Delete') {
                    e.preventDefault();
                    clearSelected();
                }
            });

            // Remove old product selection logic
            // Add new product selection modal logic
            document.getElementById('selectProductBtn').addEventListener('click', function() {
                var modal = new bootstrap.Modal(document.getElementById('productSelectModal'));
                modal.show();
            });
            document.querySelectorAll('.select-this-product').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    var card = e.target.closest('.product-select-card');
                    var prodName = card.getAttribute('data-product-name');
                    var prodSlug = card.getAttribute('data-product-slug');
                    var prodCat = card.getAttribute('data-product-category');
                    var prodId = card.getAttribute('data-product-id');
                    var prodCatId = null;
                    // Find category id by slug
                    for (const [catId, cat] of Object.entries(CATEGORIES)) {
                        if (cat.slug === prodCat) {
                            prodCatId = catId;
                            break;
                        }
                    }
                    document.getElementById('selectedProductInfo').innerHTML = '<strong>Selected:</strong> ' + prodName;
                    currentProduct = prodCat; // For image path
                    currentProductSlug = prodSlug;
                    selectedProductName = prodName;
                    currentProductCategoryId = prodCatId;
                    currentProductCategorySlug = prodCat;
                    currentProductId = prodId;
                    
                    // Clear existing design zone when switching products
                    if (designZone) {
                        removeZoneVisualization();
                        designZone = null;
                        zoneRect = null;
                    }
                    
                    // Load colors for the selected product
                    loadProductColors(prodId);
                    
                    // Load the product image immediately after selection
                    setTimeout(() => {
                        // Ensure canvas is ready before loading image
                        if (visibleCanvas) {
                            loadSelectedProductImage(prodSlug, prodCat);
                        } else {
                            console.warn('Canvas not ready, will load image on next view switch');
                        }
                    }, 200);
                    
                    // Duplicate images for all colors of this product
                    setTimeout(() => {
                        duplicateAllProductColors(prodId, prodSlug, prodCat);
                    }, 500);
                    
                    bootstrap.Modal.getInstance(document.getElementById('productSelectModal')).hide();
                });
            });
            document.getElementById('uploadImageBtn').addEventListener('click', () => document.getElementById('imageInput').click());
        }
        
        function removeDuplicateProductImages() {
            const productImageUrl = `assets/images/${currentProduct}/${currentProduct}_${currentColor}_${currentView}.png`;
            // Find all product images by src, isProductImage, or path pattern
            const productImages = visibleCanvas.getObjects('image').filter(obj => {
                if (obj.isProductImage) return true;
                if (obj.getSrc && obj.getSrc() === productImageUrl) return true;
                if (obj.getSrc && obj.getSrc().includes(`/${currentProduct}_${currentColor}_${currentView}.png`)) return true;
                return false;
            });
            
            // If more than one, remove all but the first (lowest in stack)
            if (productImages.length > 1) {
                console.log(`[removeDuplicateProductImages] Found ${productImages.length} product images, removing ${productImages.length - 1} duplicates`);
                for (let i = 1; i < productImages.length; i++) {
                    visibleCanvas.remove(productImages[i]);
                }
            }
            
            // Ensure the remaining product image is properly configured
            if (productImages.length > 0) {
                const remainingImage = productImages[0];
                remainingImage.set({
                    selectable: false,
                    evented: false,
                    isProductImage: true
                });
                visibleCanvas.sendToBack(remainingImage);
            }
        }
        
        function loadProductImage(skipZoneVisualization = false) {
            console.log('loadProductImage called with:', {
                currentProduct: currentProduct,
                currentProductSlug: currentProductSlug,
                currentSelectedColor: currentSelectedColor,
                currentView: currentView,
                skipZoneVisualization: skipZoneVisualization
            });
            
            if (!currentProduct) {
                console.log('No product selected yet');
                return;
            }
            
            // If we don't have a product slug, try to construct the path using the product name
            let productSlug = currentProductSlug;
            let categorySlug = currentProduct;
            
            if (!productSlug) {
                // Fallback: use the product name as slug
                productSlug = selectedProductName ? selectedProductName.toLowerCase().replace(/\s+/g, '-') : currentProduct;
                console.log('Using fallback product slug:', productSlug);
            }
            
            console.log('Loading product image for view switch:', productSlug, categorySlug);
            // During view switches, skip zone visualization to prevent duplicates
            const shouldSkipZone = skipZoneVisualization || (designZone && (currentView === 'front' || currentView === 'back'));
            loadSelectedProductImage(productSlug, categorySlug, shouldSkipZone);
        }

        function loadSelectedProductImage(productSlug, categorySlug, skipZoneVisualization = false, callback) {
            // Use the selected color from the dynamic color system
            const selectedColor = currentSelectedColor ? currentSelectedColor.name.toLowerCase() : 'black';
            
            // Load design zone for this product only if not already loaded
            if (currentProductId && !designZone) {
                loadDesignZone(currentProductId);
            }
            
            // If this is a view switch (not initial load), skip zone visualization
            const isViewSwitch = designZone && (currentView === 'front' || currentView === 'back');
            if (isViewSwitch) {
                skipZoneVisualization = true;
            }
            
            // Map category slug to folder name (same as PHP getCategoryFolder function)
            const folderMapping = {
                'tshirt': 't-shirts',
                't-shirt': 't-shirts',
                't-shirts': 't-shirts',
                'shirt': 't-shirts',
                'shirts': 't-shirts',
                'hoodie': 'hoodie',
                'hoodies': 'hoodie',
                'cap': 'caps',
                'caps': 'caps',
                'hat': 'caps',
                'hats': 'caps',
                'accessories': 'accessories',
                'accessory': 'accessories'
            };
            
            const folderName = folderMapping[categorySlug.toLowerCase()] || 't-shirts';
            const imagePath = `assets/images/${folderName}/${productSlug}_${selectedColor}_${currentView}.png`;
            console.log('=== Loading Product Image ===');
            console.log('Image path:', imagePath);
            console.log('Product slug:', productSlug);
            console.log('Category slug:', categorySlug);
            console.log('Mapped folder:', folderName);
            console.log('Selected color:', selectedColor);
            console.log('Current view:', currentView);
            console.log('Current selected color object:', currentSelectedColor);
            
            fabric.Image.fromURL(imagePath, function(img) {
                if (!img) {
                    console.error('Failed to load image:', imagePath);
                    
                    // Try fallback paths if the main path fails
                    const fallbackPaths = [
                        `assets/images/${folderName}/${categorySlug}_${selectedColor}_${currentView}.png`,
                        `assets/images/${folderName}/${productSlug}_black_${currentView}.png`,
                        `assets/images/${folderName}/${categorySlug}_black_${currentView}.png`
                    ];
                    
                    console.log('Trying fallback paths:', fallbackPaths);
                    
                    let fallbackIndex = 0;
                    function tryFallback() {
                        if (fallbackIndex >= fallbackPaths.length) {
                            console.error('All fallback paths failed');
                            alert('Base product image not found. Please select a product first.');
                            return;
                        }
                        
                        const fallbackPath = fallbackPaths[fallbackIndex];
                        console.log('Trying fallback path:', fallbackPath);
                        
                        fabric.Image.fromURL(fallbackPath, function(fallbackImg) {
                            if (fallbackImg) {
                                console.log('Fallback image loaded successfully:', fallbackPath);
                                addProductImageToCanvas(fallbackImg, skipZoneVisualization);
                            } else {
                                fallbackIndex++;
                                tryFallback();
                            }
                        }, { crossOrigin: 'anonymous' });
                    }
                    
                    tryFallback();
                    return;
                }
                
                addProductImageToCanvas(img, skipZoneVisualization);
                if (typeof callback === 'function') callback();
            }, { crossOrigin: 'anonymous' });
        }
        
        function addProductImageToCanvas(img, skipZoneVisualization = false) {
            // Remove any previous product image (robust)
            const existing = visibleCanvas.getObjects().filter(obj => obj.isProductImage || (obj.type === 'image' && obj.getSrc && (obj.getSrc().includes(`/${currentProduct}_${currentColor}_${currentView}.png`) || obj.getSrc().includes(`/${currentProductSlug}_${currentColor}_${currentView}.png`))));
            existing.forEach(obj => visibleCanvas.remove(obj));
            img.set({
                left: 0, top: 0,
                scaleX: visibleCanvas.width / img.width,
                scaleY: visibleCanvas.height / img.height,
                selectable: false,
                evented: false,
                isProductImage: true,
                lockMovementX: true,
                lockMovementY: true,
                lockScalingX: true,
                lockScalingY: true,
                lockRotation: true,
                hasControls: false,
                hasBorders: false
            });
            visibleCanvas.add(img);
            visibleCanvas.sendToBack(img);
            // Prevent selection by intercepting selection events
            img.on('selected', function() {
                visibleCanvas.discardActiveObject();
            });
            // Prevent product image from being set as active object
            visibleCanvas.on('selection:created', function(e) {
                if (e && e.selected && e.selected[0] && e.selected[0].isProductImage) {
                    visibleCanvas.discardActiveObject();
                }
            });
            // Recreate zone visualization after product image is added (unless skipped)
            if (designZone && !skipZoneVisualization) {
                // Only create zone visualization if it doesn't already exist
                const existingZoneRect = visibleCanvas.getObjects().find(obj => 
                    obj === zoneRect || 
                    (obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5)
                );
                const existingZoneText = visibleCanvas.getObjects().find(obj => 
                    obj.type === 'text' && obj.text === 'DESIGN ZONE'
                );
                
                if (!existingZoneRect || !existingZoneText) {
                    createZoneVisualization();
                }
            }
            visibleCanvas.renderAll();
            console.log('Product image loaded successfully');
        }
        function detectSourceBaseFromJSON(jsonData) {
    try {
        let maxRight = 0, maxBottom = 0;
        (jsonData.objects || []).forEach(obj => {
            const w = (obj.width || 0) * (obj.scaleX || 1);
            const h = (obj.height || 0) * (obj.scaleY || 1);
            const right = (obj.left || 0) + w;
            const bottom = (obj.top || 0) + h;
            if (right > maxRight) maxRight = right;
            if (bottom > maxBottom) maxBottom = bottom;
        });
        
        // Detect canvas dimensions based on content bounds
        // Legacy: 400x400, Old: 550x550, New: 550x733
        if (maxBottom > 600) {
            // New 3:4 aspect ratio canvas (550x733)
            return { width: 550, height: 733 };
        } else if (Math.max(maxRight, maxBottom) <= 420) {
            // Legacy square canvas (400x400)
            return { width: 400, height: 400 };
        } else {
            // Old square canvas (550x550)
            return { width: 550, height: 550 };
        }
    } catch (e) {
        return { width: 550, height: 733 };
    }
}
        
function syncVisibleCanvas() {
    console.log('[syncVisibleCanvas] Start loading design...');
    showLoading(true);
    visibleCanvas.clear();

    let jsonData = (currentView === 'front') ? frontCanvas.toJSON() : backCanvas.toJSON();
    if (jsonData.objects && jsonData.objects.length > 0) {
        // Remove any product image objects that might be in JSON
        const productImageUrl = currentProductSlug ? 
            `assets/images/${currentProduct}/${currentProductSlug}_${currentColor}_${currentView}.png` :
            `assets/images/${currentProduct}/${currentProduct}_${currentColor}_${currentView}.png`;

        jsonData.objects = jsonData.objects.filter(obj => {
            if (obj.isProductImage) return false;
            if (obj.type === 'image' && obj.src === productImageUrl) return false;
            if (obj.type === 'image' && obj.src && obj.src.includes(`/${currentProduct}_${currentColor}_${currentView}.png`)) return false;
            // Also exclude any serialized zone overlays if they slipped in
            if (obj.name === 'DESIGN_ZONE_RECT' || obj.name === 'DESIGN_ZONE_TEXT') return false;
            return true;
        });

        // Designs are saved normalized to a fixed 550x733 base in saveVisibleCanvas().
        // Using a heuristic detector here caused incorrect re-scaling on view switches
        // when objects didn't span the full canvas. Stick to the known base to avoid drift.
        const sourceDimensions = { width: 550, height: 733 };
        const sx = visibleCanvas.getWidth() / sourceDimensions.width;
        const sy = visibleCanvas.getHeight() / sourceDimensions.height;

        fabric.util.enlivenObjects(jsonData.objects, function(enlivenedObjects) {
            enlivenedObjects.forEach(obj => {
                // Strip clipPath; we reapply after objects are on canvas
                if (obj.clipPath) obj.clipPath = null;
                // Scale from saved base to current visible size
                obj.set({
                    left: (obj.left || 0) * sx,
                    top: (obj.top || 0) * sy,
                    scaleX: (obj.scaleX || 1) * sx,
                    scaleY: (obj.scaleY || 1) * sy
                });
                obj.setCoords && obj.setCoords();
                visibleCanvas.add(obj);
            });

            // Extra cleanup: ensure no stray product images remain
            const productImageUrl2 = currentProductSlug ? 
                `assets/images/${currentProduct}/${currentProductSlug}_${currentColor}_${currentView}.png` :
                `assets/images/${currentProduct}/${currentProduct}_${currentColor}_${currentView}.png`;

            visibleCanvas.getObjects('image').forEach(obj => {
                if (obj.getSrc && (obj.getSrc() === productImageUrl2 || obj.getSrc().includes(`/${currentProduct}_${currentColor}_${currentView}.png`))) {
                    visibleCanvas.remove(obj);
                }
            });

            // Wait for user images; then load product image and finish
            const images = visibleCanvas.getObjects('image');
            if (images.length === 0) {
                loadProductImage();
                visibleCanvas.renderAll();
                setupSelectionEvents();
                showLoading(false);
                console.log('[syncVisibleCanvas] Loading complete (no images).');
            } else {
                let start = Date.now();
                let done = false;
                function finish(reason) {
                    if (!done) {
                        done = true;
                        loadProductImage();
                        visibleCanvas.renderAll();
                        setupSelectionEvents();
                        showLoading(false);
                        console.log(`[syncVisibleCanvas] Finish loading: ${reason}`);
                    }
                }
                function checkImagesLoaded() {
                    let allLoaded = images.every(imgObj => imgObj._element && imgObj._element.complete);
                    if (allLoaded) {
                        finish('all images loaded');
                    } else if (Date.now() - start > 4000) {
                        finish('timeout');
                    } else {
                        setTimeout(checkImagesLoaded, 50);
                    }
                }
                visibleCanvas.once('after:render', () => finish('after:render event'));
                checkImagesLoaded();
            }
        });
    } else {
        loadProductImage();
        visibleCanvas.renderAll();
        setupSelectionEvents();
        showLoading(false);
        console.log('[syncVisibleCanvas] Loading complete (empty design).');
    }

    // Reapply clipping/zone visualization post-sync
    if (designZone) {
        applyZoneClipping();
        const existingZoneRect = visibleCanvas.getObjects().find(obj => 
            obj === zoneRect || 
            (obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5)
        );
        const existingZoneText = visibleCanvas.getObjects().find(obj => 
            obj.type === 'text' && obj.text === 'DESIGN ZONE'
        );
        if (!existingZoneRect || !existingZoneText) {
            createZoneVisualization();
        }
    }

    // Mobile vs desktop timing for resize/cleanup
    const isMobile = window.innerWidth <= 768;
    if (isMobile) {
        setTimeout(() => { removeDuplicateProductImages(); }, 50);
    } else {
        setTimeout(() => {
            resizeCanvas();
            removeDuplicateProductImages();
        }, 100);
    }
}
        
        function saveVisibleCanvas() {
    // Normalize design to 550x733 base and exclude product/zone visuals
    const BASE_W = 550, BASE_H = 733;
    const sx = BASE_W / visibleCanvas.getWidth();
    const sy = BASE_H / visibleCanvas.getHeight();

    const designObjects = visibleCanvas.getObjects().filter(obj => {
        if (obj.isProductImage) return false;
        // Exclude zone visualization overlays
        if (obj.name === 'DESIGN_ZONE_RECT' || obj.name === 'DESIGN_ZONE_TEXT') return false;
        // Exclude product images by URL pattern
        if (obj.type === 'image' && obj.getSrc && (
            obj.getSrc().includes(`/${currentProduct}_${currentColor}_${currentView}.png`) ||
            (currentProductSlug && obj.getSrc().includes(`/${currentProductSlug}_${currentColor}_${currentView}.png`))
        )) return false;
        return true;
    });

    const tempCanvas = new fabric.Canvas(null, { width: 550, height: 733 });
    designObjects.forEach(orig => {
        const obj = fabric.util.object.clone(orig);
        // Strip any existing clipPath; we'll reapply after loading in visible canvas
        if (obj.clipPath) obj.clipPath = null;

        // Normalize coordinates and scale to 550 base
        obj.left = (obj.left || 0) * sx;
        obj.top = (obj.top || 0) * sy;
        obj.scaleX = (obj.scaleX || 1) * sx;
        obj.scaleY = (obj.scaleY || 1) * sy;
        obj.setCoords && obj.setCoords();

        tempCanvas.add(obj);
    });

    const jsonData = tempCanvas.toJSON();
    if (currentView === 'front') {
        frontCanvas.loadFromJSON(jsonData, () => frontCanvas.renderAll());
    } else {
        backCanvas.loadFromJSON(jsonData, () => backCanvas.renderAll());
    }
}
        
        function switchView(view) {
            // Save current canvas state before switching
            saveVisibleCanvas();
            
            // On mobile, preserve object states before switching
            const isMobile = window.innerWidth <= 768;
            if (isMobile) {
                preserveObjectsForMobileViewSwitch();
            }
            
            currentView = view;
            
            if (isMobile) {
                // For mobile, we need to ensure the canvas is properly sized before syncing
                // and prevent the resizeCanvas function from interfering with view switching
                const canvas = document.getElementById('designCanvas');
                const container = document.querySelector('.canvas-container');
                
                if (canvas && container) {
                    const containerWidth = container.offsetWidth;
                    const containerHeight = Math.min(containerWidth, window.innerHeight * 0.6);
                    
                    // Temporarily set canvas size without triggering resize events
                    canvas.width = containerWidth;
                    canvas.height = Math.round(containerWidth * 4 / 3);
                    visibleCanvas.setWidth(containerWidth);
                    visibleCanvas.setHeight(Math.round(containerWidth * 4 / 3));
                }
            }
            
            // Sync the canvas with the new view
            syncVisibleCanvas();
            
            // Update UI
            document.getElementById('frontViewBtn').classList.toggle('active', view === 'front');
            document.getElementById('backViewBtn').classList.toggle('active', view === 'back');
            hideProperties();
            
            // Ensure product image is loaded after view switch
            setTimeout(() => {
                ensureProductImageOnViewChange();
                
                // Also duplicate images for the current color if we have one
                if (currentSelectedColor && currentProductId && currentProductSlug && currentProductCategorySlug) {
                    duplicateColorImages(currentSelectedColor.name);
                }
                
                // On mobile, ensure proper scaling and zone positioning after view switch
                if (isMobile && designZone) {
                    // Force a proper resize and zone recreation after view switch
                    setTimeout(() => {
                        resizeCanvas();
                        // Recreate zone visualization with proper scaling - but only if it doesn't exist
                        if (designZone) {
                            const existingZoneRect = visibleCanvas.getObjects().find(obj => 
                                obj === zoneRect || 
                                (obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5 && obj.name === 'DESIGN_ZONE_RECT')
                            );
                            const existingZoneText = visibleCanvas.getObjects().find(obj => 
                                obj.type === 'text' && obj.text === 'DESIGN ZONE' && obj.name === 'DESIGN_ZONE_TEXT'
                            );
                            
                            if (!existingZoneRect || !existingZoneText) {
                                createZoneVisualization(true, visibleCanvas);
                            }
                            forceClipAllObjectsToZone(visibleCanvas);
                        }
                        // Restore object states after mobile view switch
                        restoreObjectsAfterMobileViewSwitch();
                        
                        // Re-setup mobile edit toolbar after view switch
                        if (window.innerWidth <= 768) {
                            setupMobileEditToolbar();
                        }
                    }, 200);
                } else {
                    // For desktop, also re-setup mobile toolbar in case window is resized
                    if (window.innerWidth <= 768) {
                        setTimeout(() => {
                            setupMobileEditToolbar();
                        }, 150);
                    }
                }
            }, 100);
        }
        
        function setupSelectionEvents() {
            // Only setup desktop selection events if not on mobile
            if (window.innerWidth > 768) {
                visibleCanvas.off('selection:created');
                visibleCanvas.off('selection:updated');
                visibleCanvas.off('selection:cleared');
                visibleCanvas.on('selection:created', updateProperties);
                visibleCanvas.on('selection:updated', updateProperties);
                visibleCanvas.on('selection:cleared', hideProperties);
            } else {
                // On mobile, re-setup the mobile edit toolbar
                setupMobileEditToolbar();
            }
        }
        
        function addText() {
            const text = new fabric.IText('Double click to edit', {
                fontFamily: 'Arial',
                fontSize: 20,
                fill: '#000000',
                stroke: '#000000',
                strokeWidth: 0
            });
            // Center text in the middle of the canvas
            const canvasW = visibleCanvas.width;
            const canvasH = visibleCanvas.height;
            text.left = canvasW / 2 - 50; // 50 is half of a typical text width
            text.top = canvasH / 2 - 10; // 10 is half of a typical text height
            visibleCanvas.add(text);
            visibleCanvas.setActiveObject(text);

            // Apply zone clipping to the new text
            if (designZone) {
                constrainToZoneWithCropping({ target: text });
            }

            updateProperties();
        }
        
        function handleImageUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('image', file);

            showLoading(true);

            fetch('ajax/upload-design-image.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                showLoading(false);
                if (data.success && data.url) {
                    // Refresh the imported images section to show the new image
                    loadImportedImages();
                    // Show success message
                    alert('Image uploaded successfully! You can now click on it to add to your design.');
                } else {
                    alert('Image upload failed: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                showLoading(false);
                alert('Image upload error: ' + err.message);
            });
        }
        
        function clearSelected() {
            const activeObject = visibleCanvas.getActiveObject();
            if (activeObject) {
                if (activeObject.type === 'activeSelection') {
                    // Multiple objects selected
                    const activeSelection = activeObject;
                    activeSelection.forEachObject(function(obj) {
                        visibleCanvas.remove(obj);
                    });
                } else {
                    // Single object selected
                    visibleCanvas.remove(activeObject);
                }
                visibleCanvas.discardActiveObject();
                visibleCanvas.renderAll();
                hideProperties();
            } else {
                alert('No object selected. Please select an object to delete.');
            }
        }
        
        function clearAll() {
            if (confirm('Are you sure you want to clear all designs from both front and back views? This action cannot be undone.')) {
                console.log('Clearing all designs...');
                
                // Clear the visible canvas first
                visibleCanvas.clear();
                
                // Clear both front and back canvases
                frontCanvas.clear();
                backCanvas.clear();
                
                // Reload product image to the visible canvas
                loadProductImage();
                
                // Hide properties panel
                hideProperties();
                
                // Refresh layer list
                refreshLayerList();
                
                console.log('All designs cleared successfully');
                alert('All designs have been cleared.');
            }
        }
        
        function updateProperties() {
            const activeObject = visibleCanvas.getActiveObject();
            if (!activeObject) {
                hideProperties();
                return;
            }
            
            // Hide all property groups
            document.querySelectorAll('.property-group').forEach(group => {
                group.classList.remove('active');
            });
            
            if (activeObject.type === 'i-text' || activeObject.type === 'text') {
                document.getElementById('textProperties').classList.add('active');
                document.getElementById('outlineGroup').classList.add('active');
                document.getElementById('textContent').value = activeObject.text;
                document.getElementById('fontDropdownLabel').style.fontFamily = activeObject.fontFamily;
                document.getElementById('fontSize').value = activeObject.fontSize;
                document.getElementById('textColor').value = activeObject.fill;
                document.getElementById('boldBtn').classList.toggle('active', activeObject.fontWeight === 'bold');
                document.getElementById('italicBtn').classList.toggle('active', activeObject.fontStyle === 'italic');
                document.getElementById('underlineBtn').classList.toggle('active', !!activeObject.underline);
                document.getElementById('outlineColor').value = activeObject.stroke || '#000000';
                document.getElementById('outlineWidth').value = activeObject.strokeWidth || 0;

                // Gradient UI sync
                document.getElementById('textGradientToggle').checked = !!activeObject.fill && !!activeObject.fill.colorStops;
                document.getElementById('textGradientOptions').style.display = document.getElementById('textGradientToggle').checked ? '' : 'none';
                document.getElementById('textColor').style.display = document.getElementById('textGradientToggle').checked ? 'none' : 'inline-block';
                document.getElementById('outlineGradientToggle').checked = !!activeObject.stroke && !!activeObject.stroke.colorStops;
                document.getElementById('outlineGradientOptions').style.display = document.getElementById('outlineGradientToggle').checked ? '' : 'none';
                document.getElementById('outlineColor').style.display = document.getElementById('outlineGradientToggle').checked ? 'none' : 'inline-block';
                // Try to sync gradient values if present
                if (activeObject.fill && activeObject.fill.colorStops) {
                    document.getElementById('textGradientStart').value = activeObject.fill.colorStops[0].color;
                    document.getElementById('textGradientEnd').value = activeObject.fill.colorStops[1].color;
                    // Direction guess (not perfect)
                }
                if (activeObject.stroke && activeObject.stroke.colorStops) {
                    document.getElementById('outlineGradientStart').value = activeObject.stroke.colorStops[0].color;
                    document.getElementById('outlineGradientEnd').value = activeObject.stroke.colorStops[1].color;
                }
            } else if (activeObject.type === 'image') {
                document.getElementById('imageProperties').classList.add('active');
                document.getElementById('imageWidth').value = activeObject.width;
                document.getElementById('imageHeight').value = activeObject.height;
            } else if (activeObject.type === 'rect' || activeObject.type === 'circle') {
                document.getElementById('shapeProperties').classList.add('active');
                document.getElementById('shapeWidth').value = activeObject.width;
                document.getElementById('shapeHeight').value = activeObject.height;
                document.getElementById('shapeColor').value = activeObject.fill;
            }
        }
        
        function hideProperties() {
            document.querySelectorAll('.property-group').forEach(group => {
                group.classList.remove('active');
            });
        }
        
        function updateSelectedText() {
            const activeObject = visibleCanvas.getActiveObject();
            if (activeObject && (activeObject.type === 'i-text' || activeObject.type === 'text')) {
                // Update the text content from the input
                activeObject.set({ text: document.getElementById('textContent').value });
                // Fill (base text)
                const fillGradient = getGradientForText(activeObject, 'fill');
                if (fillGradient) {
                    activeObject.set({ fill: fillGradient });
                } else {
                    activeObject.set({ fill: document.getElementById('textColor').value });
                }
                // Outline
                const strokeGradient = getGradientForText(activeObject, 'stroke');
                if (strokeGradient) {
                    activeObject.set({ stroke: strokeGradient });
                } else {
                    activeObject.set({ stroke: document.getElementById('outlineColor').value });
                }
                const outlineEnabled = document.getElementById('outlineEnableToggle').checked;
                activeObject.set({
                    strokeWidth: outlineEnabled ? parseInt(document.getElementById('outlineWidth').value) : 0,
                    fontWeight: document.getElementById('boldBtn').classList.contains('active') ? 'bold' : 'normal',
                    fontStyle: document.getElementById('italicBtn').classList.contains('active') ? 'normal' : 'italic',
                    underline: document.getElementById('underlineBtn').classList.contains('active'),
                    fontFamily: document.getElementById('fontDropdownLabel').style.fontFamily,
                    fontSize: parseInt(document.getElementById('fontSize').value)
                });
                visibleCanvas.renderAll();
            }
        }
        
        async function saveDesign() {
            // Hide zone visualization during save
            removeZoneVisualization();

            // Apply clipping to all objects before save
            if (designZone) {
                applyZoneClipping();
            }

            saveVisibleCanvas();

            // Check if there are elements in the layer list (only for new designs)
            <?php if (!$current_design): ?>
            const layerList = document.getElementById('layerList');
            const hasContent = layerList && layerList.children.length > 0;
            if (!hasContent) {
                alert('Please add some content to your design before saving (text, images, etc.).');
                // Restore zone visualization
                if (designZone) {
                    createZoneVisualization();
                }
                return;
            }
            // If design has content but no product is selected
            if (!selectedProductName || !currentProductCategoryId) {
                alert('Please select a product before saving your design.');
                // Restore zone visualization
                if (designZone) {
                    createZoneVisualization();
                }
                return;
            }
            <?php endif; ?>

            // Prepare preview for the modal (with clipping applied)
            // Prepare preview for the modal (with clipping applied)
            // Export at higher resolution using Fabric.js multiplier
            const dataURL = visibleCanvas.toDataURL({
                format: 'png',      // keep lossless quality
                multiplier: 3       // increase to 2x, 3x, or 4x for sharper export
            });

            

            const productDisplayName = selectedProductName || currentProduct.toUpperCase();
            
            // Update modal preview
            document.getElementById('savePreviewImage').src = dataURL;
                            const colorDisplay = currentSelectedColor ? currentSelectedColor.name : 'Black';
                document.getElementById('savePreviewInfo').textContent = `Product: ${productDisplayName} | Color: ${colorDisplay} | Size: ${selectedSize}`;
            
            // Show the save modal
            const modal = new bootstrap.Modal(document.getElementById('saveDesignModal'));
            modal.show();
            // Restore zone visualization after modal is closed (if editing)
            document.getElementById('saveDesignModal').addEventListener('hidden.bs.modal', function restoreZone() {
                if (designZone ) {
                    createZoneVisualization();
                }
                // Remove this event after first use
                document.getElementById('saveDesignModal').removeEventListener('hidden.bs.modal', restoreZone);
            });
        }
        
        // Helper to ensure product image is present in a canvas before generating preview
        function ensureProductImageLoaded(canvas, view, callback) {
            // Remove any existing product image (to avoid duplicates)
            const existing = canvas.getObjects().filter(obj => obj.isProductImage);
            existing.forEach(obj => canvas.remove(obj));
            
            // Use the same folder mapping as loadSelectedProductImage
            const folderMapping = {
                'tshirt': 't-shirts',
                't-shirt': 't-shirts',
                't-shirts': 't-shirts',
                'shirt': 't-shirts',
                'shirts': 't-shirts',
                'hoodie': 'hoodie',
                'hoodies': 'hoodie',
                'cap': 'caps',
                'caps': 'caps',
                'hat': 'caps',
                'hats': 'caps',
                'accessories': 'accessories',
                'accessory': 'accessories'
            };
            
            const folderName = folderMapping[currentProduct.toLowerCase()] || 't-shirts';
            const selectedColor = currentSelectedColor ? currentSelectedColor.name.toLowerCase() : 'black';
            const imagePath = `assets/images/${folderName}/${currentProductSlug}_${selectedColor}_${view}.png`;
            
            console.log('Loading product image for preview:', imagePath);
            
            fabric.Image.fromURL(imagePath, function(img) {
                if (!img) {
                    console.error('Failed to load image:', imagePath);
                    
                    // Try fallback paths
                    const fallbackPaths = [
                        `assets/images/${folderName}/${currentProduct}_${selectedColor}_${view}.png`,
                        `assets/images/${folderName}/${currentProductSlug}_black_${view}.png`,
                        `assets/images/${folderName}/${currentProduct}_black_${view}.png`
                    ];
                    
                    let fallbackIndex = 0;
                    function tryFallback() {
                        if (fallbackIndex >= fallbackPaths.length) {
                            console.error('All fallback paths failed');
                            callback();
                            return;
                        }
                        
                        const fallbackPath = fallbackPaths[fallbackIndex];
                        console.log('Trying fallback path:', fallbackPath);
                        
                        fabric.Image.fromURL(fallbackPath, function(fallbackImg) {
                            if (fallbackImg) {
                                console.log('Fallback image loaded successfully:', fallbackPath);
                                addProductImageToCanvasForPreview(fallbackImg, canvas);
                                callback();
                            } else {
                                fallbackIndex++;
                                tryFallback();
                            }
                        }, { crossOrigin: 'anonymous' });
                    }
                    
                    tryFallback();
                    return;
                }
                
                addProductImageToCanvasForPreview(img, canvas);
                callback();
            }, { crossOrigin: 'anonymous' });
        }
        
        function addProductImageToCanvasForPreview(img, canvas) {
            img.set({
                left: 0, top: 0,
                scaleX: canvas.width / img.width,
                scaleY: canvas.height / img.height,
                selectable: false,
                evented: false,
                isProductImage: true,
                lockMovementX: true,
                lockMovementY: true,
                lockScalingX: true,
                lockScalingY: true,
                lockRotation: true,
                hasControls: false,
                hasBorders: false
            });
            canvas.add(img);
            canvas.sendToBack(img);
            // Prevent selection by intercepting selection events
            img.on('selected', function() {
                canvas.discardActiveObject();
            });
            canvas.renderAll();
        }
        
        // Handle save design form submission
        function handleSaveDesignForm() {
            // Hide zone visualization during save
            removeZoneVisualization(visibleCanvas);
            removeZoneVisualization(frontCanvas);
            removeZoneVisualization(backCanvas);
            
            const designName = document.getElementById('designName').value.trim();
            const designTags = document.getElementById('designTags').value.trim();
            const isPublic = document.getElementById('isPublic').checked;
            const editableByOthers = document.getElementById('editableByOthers').checked;
            
            // Validation
            if (!designName) {
                alert('Design name is required.');
                if (designZone) createZoneVisualization();
                return;
            }
            if (IS_EDITING) {
                const frontObjects = frontCanvas.getObjects().filter(obj => !obj.isProductImage);
                const backObjects = backCanvas.getObjects().filter(obj => !obj.isProductImage);
                if (frontObjects.length === 0 && backObjects.length === 0) {
                    const confirmEmpty = confirm("Your design appears to be empty. Are you sure you want to save it without any content?");
                    if (!confirmEmpty) {
                        return;
                    }
                }
            }
            // Ensure product images are present before generating previews
            ensureProductImageLoaded(frontCanvas, 'front', () => {
                ensureProductImageLoaded(backCanvas, 'back', () => {
                    // Remove zone from both canvases before generating previews
                    removeZoneVisualization(frontCanvas);
                    removeZoneVisualization(backCanvas);
                    // Apply cropping to both canvases before generating previews
                    applyZoneClippingToCanvas(frontCanvas);
                    applyZoneClippingToCanvas(backCanvas);
                    // Generate previews
                    const frontPreview = frontCanvas.toDataURL({ 
                        format: 'png',
                        multiplier: 3   // upscale for sharper preview
                    });

                    const backPreview = backCanvas.toDataURL({ 
                        format: 'png',
                        multiplier: 3
                    });

                    // Restore zone if editing
                    if (IS_EDITING && designZone) {
                        if (currentView === 'front') {
                            createZoneVisualization(true, visibleCanvas);
                        } else {
                            createZoneVisualization(true, visibleCanvas);
                        }
                    }
                    // Use the selected product's name as product_type
                    const mappedProductType = selectedProductName;
                    const mappedCategoryId = currentProductCategoryId;
                    const frontZonePNG = exportZonePNG(frontCanvas, designZone);
                    const backZonePNG = exportZonePNG(backCanvas, designZone);
                    const designData = {
                        name: designName,
                        tags: designTags,
                        product_type: mappedProductType,
                        category_id: mappedCategoryId,
                        color: currentSelectedColor ? currentSelectedColor.name : 'Black',
                        size: selectedSize,
                        front_json: JSON.stringify(frontCanvas.toJSON()),
                        back_json: JSON.stringify(backCanvas.toJSON()),
                        front_preview: frontPreview,
                        back_preview: backPreview,
                        front_zone: frontZonePNG,
                        back_zone: backZonePNG,
                        is_public: isPublic,
                        editable_by_others: editableByOthers
                    };
                    if (!IS_REMIX) {
                        designData.design_id = currentDesignId;
                    }
                    (async () => {
                        // Show blocking save overlay and disable confirm button
                        showSaveOverlay(true);
                        const confirmBtn = document.getElementById('confirmSaveDesign');
                        if (confirmBtn) confirmBtn.disabled = true;
                        try {
                            const response = await fetch('ajax/save-design.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify(designData)
                            });
                            const result = await response.json();
                            if (result.success) {
                                // on success redirect to designs list
                                window.location.href = 'designs.php';
                                return;
                            } else {
                                alert('Error: ' + (result.message || 'Failed to save design'));
                            }
                        } catch (error) {
                            console.error('Error saving design:', error);
                            alert('An error occurred while saving the design.');
                        } finally {
                            // hide overlay and re-enable confirm button
                            showSaveOverlay(false);
                            if (confirmBtn) confirmBtn.disabled = false;
                            try { showLoading(false); } catch(e){}
                        }
                    })();
                });
            });
        }
        
        function previewDesign() {
            // Hide zone visualization during preview
            removeZoneVisualization(visibleCanvas);
            // Ensure product image is present before generating preview
            ensureProductImageLoaded(visibleCanvas, currentView, () => {
                // Apply cropping to all objects before preview
                if (designZone) {
                    applyZoneClippingToCanvas(visibleCanvas);
                }
                // Use same parameters as saved preview for consistency
                const dataURL = visibleCanvas.toDataURL({
                    format: 'png',
                    multiplier: 3   // Match the saved preview multiplier
                });
                const previewContent = document.getElementById('previewContent');
                const productDisplayName = selectedProductName || currentProduct.toUpperCase();
                const colorDisplay = currentSelectedColor ? currentSelectedColor.name : 'Black';
                previewContent.innerHTML = `
                    <h5>${currentView.charAt(0).toUpperCase() + currentView.slice(1)} View Preview</h5>
                    <img src="${dataURL}" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 8px;"/>
                    <p class="text-muted mt-2">Product: ${productDisplayName} | Color: ${colorDisplay} | Size: ${selectedSize}</p>
                `;
                const modal = new bootstrap.Modal(document.getElementById('previewModal'));
                modal.show();
                // Restore zone visualization after preview modal is closed (if editing)
                document.getElementById('previewModal').addEventListener('hidden.bs.modal', function restoreZone() {
                    if (designZone) {
                        createZoneVisualization(true, visibleCanvas);
                    }
                    document.getElementById('previewModal').removeEventListener('hidden.bs.modal', restoreZone);
                });
            });
        }
        
        function loadDesign(design) {
            console.log('Loading design:', design);
            currentDesignId = design.id;
            // Set product settings
            currentProduct = design.product_type;
            currentColor = design.color;
            selectedSize = design.size;
            
            // Find the product information to get category and slug
            let foundProduct = null;
            let foundCategory = null;
            const ALL_PRODUCTS = <?php echo json_encode($allProducts); ?>;
            const CATEGORIES_LIST = <?php echo json_encode($categories); ?>;
            // --- FIX: Try to find by product_id if product_type is empty or not found ---
            if ((!design.product_type || design.product_type === '') && design.product_id) {
                for (const [catId, products] of Object.entries(ALL_PRODUCTS)) {
                    for (const product of products) {
                        if (String(product.id) === String(design.product_id)) {
                            foundProduct = product;
                            foundCategory = CATEGORIES_LIST.find(cat => String(cat.id) === String(catId));
                            break;
                        }
                    }
                    if (foundProduct) break;
                }
            } else {
                // fallback to old logic by name
                for (const [catId, products] of Object.entries(ALL_PRODUCTS)) {
                    for (const product of products) {
                        if (product.name === design.product_type) {
                            foundProduct = product;
                            foundCategory = CATEGORIES_LIST.find(cat => String(cat.id) === String(catId));
                            break;
                        }
                    }
                    if (foundProduct) break;
                }
            }
            // Set the product information for image loading
            if (foundProduct && foundCategory) {
                currentProductSlug = foundProduct.slug;
                currentProductCategorySlug = foundCategory.slug;
                currentProductCategoryId = foundCategory.id;
                selectedProductName = foundProduct.name;
                currentProduct = foundCategory.slug; // Use category slug for image path
                currentProductId = foundProduct.id;
                // Update the selected product info display
                document.getElementById('selectedProductInfo').innerHTML = '<strong>Selected:</strong> ' + selectedProductName;
                // Immediately load the base product image (front view by default)
                loadSelectedProductImage(currentProductSlug, currentProductCategorySlug);
                // Load colors for this product and set the correct color
                if (foundProduct) {
                    loadProductColors(foundProduct.id);
                    setTimeout(() => {
                        const colorOption = document.querySelector(`[data-color="${design.color}"]`);
                        if (colorOption) {
                            selectColor(design.color, colorOption.dataset.colorCode);
                        }
                        // Load design zone for this product after color is set
                        if (foundProduct.id) {
                            loadDesignZone(foundProduct.id);
                        }
                    }, 500); // Wait for colors to load
                }
            } else {
                // Fallback: try to use the product_type as category slug
                currentProduct = design.product_type ? design.product_type.toLowerCase() : '';
                currentProductSlug = design.product_type ? design.product_type.toLowerCase() : '';
                selectedProductName = design.product_type || '';
                console.log('Using fallback product info:', {
                    currentProduct: currentProduct,
                    currentProductSlug: currentProductSlug,
                    selectedProductName: selectedProductName
                });
                // Try to load design zone for fallback product
                setTimeout(() => {
                    // Try to find product by name and load its zone
                    const productName = design.product_type;
                    for (const [catId, products] of Object.entries(ALL_PRODUCTS)) {
                        for (const product of products) {
                            if (product.name === productName) {
                                loadDesignZone(product.id);
                                break;
                            }
                        }
                    }
                }, 1000);
            }
            
            // Update UI immediately
            document.querySelectorAll('[data-product]').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.product === currentProduct);
            });
            document.querySelectorAll('.size-option').forEach(option => {
                option.classList.toggle('active', option.dataset.size === selectedSize);
            });
            
            // Helper function to clean product images from a canvas
            function cleanProductImagesFromCanvas(canvas, view) {
                const selectedColor = currentSelectedColor ? currentSelectedColor.name.toLowerCase() : 'black';
                const productImageUrl = currentProductSlug ? 
                    `assets/images/${currentProduct}/${currentProductSlug}_${selectedColor}_${view}.png` :
                    `assets/images/${currentProduct}/${currentProduct}_${selectedColor}_${view}.png`;
                canvas.getObjects('image').forEach(obj => {
                    if (obj.isProductImage || 
                        (obj.getSrc && obj.getSrc() === productImageUrl) ||
                        (obj.getSrc && obj.getSrc().includes(`/${currentProduct}_${currentColor}_${currentView}.png`))) {
                        canvas.remove(obj);
                    }
                });
            }
            
            // Load front canvas data
            if (design.front_json) {
                try {
                    frontCanvas.loadFromJSON(JSON.parse(design.front_json), () => {
                        console.log('[loadDesign] frontCanvas.loadFromJSON callback');
                        cleanProductImagesFromCanvas(frontCanvas, 'front');
                        // Mark product image as isProductImage before cropping
                        let productImageUrl = null;
                        if (currentProductSlug && currentSelectedColor && currentView) {
                            const folderMapping = {
                                'tshirt': 't-shirts',
                                't-shirt': 't-shirts',
                                't-shirts': 't-shirts',
                                'shirt': 't-shirts',
                                'shirts': 't-shirts',
                                'hoodie': 'hoodie',
                                'hoodies': 'hoodie',
                                'cap': 'caps',
                                'caps': 'caps',
                                'hat': 'caps',
                                'hats': 'caps',
                                'accessories': 'accessories',
                                'accessory': 'accessories'
                            };
                            const folderName = folderMapping[currentProductCategorySlug ? currentProductCategorySlug.toLowerCase() : ''] || 't-shirts';
                            productImageUrl = `assets/images/${folderName}/${currentProductSlug}_${currentSelectedColor.name ? currentSelectedColor.name.toLowerCase() : 'black'}_front.png`;
                        }
                        // Remove any product image loaded from JSON
                        removeProductImagesByUrl(frontCanvas, productImageUrl);
                        // Now load the product image, then mark and crop
                        loadSelectedProductImage(currentProductSlug, currentProductCategorySlug, false, () => {
                            waitForAllImagesLoaded(frontCanvas, () => {
                                markProductImage(frontCanvas, productImageUrl);
                                forceClipAllObjectsToZone(frontCanvas);
                                forceClipAllObjectsToZone(visibleCanvas); // Ensure cropping is applied to visible canvas
                                frontCanvas.renderAll();
                            });
                        });
                        currentView = 'front';
                        syncVisibleCanvas();
                        removeDuplicateProductImages();
                        setTimeout(() => {
                            loadProductImage(false);
                            setTimeout(() => {
                                if (designZone) {
                                    applyZoneClippingToCanvas(frontCanvas);
                                }
                            }, 300);
                        }, 200);
                    });
                } catch (e) {
                    console.error('Error loading front canvas:', e);
                    currentView = 'front';
                    syncVisibleCanvas();
                    removeDuplicateProductImages();
                    
                    // Ensure base product image is loaded after design is loaded
                    setTimeout(() => {
                        loadProductImage(false); // Don't skip zone visualization when loading design
                        
                        // Apply zone clipping to loaded design objects after a short delay
                        setTimeout(() => {
                            if (designZone) {
                                applyZoneClippingToCanvas(frontCanvas);
                            }
                        }, 300);
                    }, 200);
                }
            } else {
                currentView = 'front';
                syncVisibleCanvas();
                removeDuplicateProductImages();
                
                // Ensure base product image is loaded after design is loaded
                setTimeout(() => {
                    loadProductImage(false); // Don't skip zone visualization when loading design
                    
                    // Apply zone clipping to loaded design objects after a short delay
                    setTimeout(() => {
                        if (designZone) {
                            applyZoneClippingToCanvas(frontCanvas);
                        }
                    }, 300);
                }, 200);
            }
            // Load back canvas data
            if (design.back_json) {
                try {
                    backCanvas.loadFromJSON(JSON.parse(design.back_json), () => {
                        console.log('[loadDesign] backCanvas.loadFromJSON callback');
                        cleanProductImagesFromCanvas(backCanvas, 'back');
                        // Mark product image as isProductImage before cropping
                        let productImageUrl = null;
                        if (currentProductSlug && currentSelectedColor && currentView) {
                            const folderMapping = {
                                'tshirt': 't-shirts',
                                't-shirt': 't-shirts',
                                't-shirts': 't-shirts',
                                'shirt': 't-shirts',
                                'shirts': 't-shirts',
                                'hoodie': 'hoodie',
                                'hoodies': 'hoodie',
                                'cap': 'caps',
                                'caps': 'caps',
                                'hat': 'caps',
                                'hats': 'caps',
                                'accessories': 'accessories',
                                'accessory': 'accessories'
                            };
                            const folderName = folderMapping[currentProductCategorySlug ? currentProductCategorySlug.toLowerCase() : ''] || 't-shirts';
                            productImageUrl = `assets/images/${folderName}/${currentProductSlug}_${currentSelectedColor.name ? currentSelectedColor.name.toLowerCase() : 'black'}_back.png`;
                        }
                        removeProductImagesByUrl(backCanvas, productImageUrl);
                        loadSelectedProductImage(currentProductSlug, currentProductCategorySlug, false, () => {
                            waitForAllImagesLoaded(backCanvas, () => {
                                markProductImage(backCanvas, productImageUrl);
                                forceClipAllObjectsToZone(backCanvas);
                                forceClipAllObjectsToZone(visibleCanvas); // Ensure cropping is applied to visible canvas
                                backCanvas.renderAll();
                            });
                        });
                        setTimeout(() => {
                            if (designZone) {
                                const objects = backCanvas.getObjects();
                                objects.forEach(obj => {
                                    if (!obj.isProductImage) {
                                        const clipPath = new fabric.Rect({
                                            left: designZone.x,
                                            top: designZone.y,
                                            width: designZone.width,
                                            height: designZone.height,
                                            absolutePositioned: true
                                        });
                                        obj.clipPath = clipPath;
                                    }
                                });
                                backCanvas.renderAll();
                            }
                        }, 400);
                    });
                } catch (e) {
                    console.error('Error loading back canvas:', e);
                }
            }

            // [LOCK PRODUCT SELECTION UI IF EDITING]
            
        }
        
        function showLoading(show) {
            document.getElementById('loadingIndicator').style.display = show ? 'block' : 'none';
        }

        function showSaveOverlay(show) {
            const el = document.getElementById('saveOverlay');
            if (!el) return;
            el.style.display = show ? 'flex' : 'none';
        }
        
        // Debug function to test preview generation
        function testPreview() {
            console.log('Testing preview generation...');
            const testPreview = frontCanvas.toDataURL({
                format: 'png',
                quality: 0.8,
                multiplier: 3
            });
            console.log('Preview length:', testPreview.length);
            console.log('Preview starts with:', testPreview.substring(0, 50));
            
            // Test if we can create an image from it
            const img = new Image();
            img.onload = function() {
                console.log('Preview image loaded successfully, size:', img.width, 'x', img.height);
            };
            img.onerror = function() {
                console.error('Failed to load preview image');
            };
            img.src = testPreview;
        }
        
        // Add debug button to console (for testing)
        console.log('Debug: Use testPreview() to test preview generation');

        // Gradient UI logic
        function setupGradientUI() {
            // Text fill gradient
            const textGradientToggle = document.getElementById('textGradientToggle');
            const textGradientOptions = document.getElementById('textGradientOptions');
            const textColorInput = document.getElementById('textColor');
            function updateTextColorVisibility() {
                textGradientOptions.style.display = textGradientToggle.checked ? '' : 'none';
                textColorInput.style.display = textGradientToggle.checked ? 'none' : 'inline-block';
            }
            textGradientToggle.addEventListener('change', function() {
                updateTextColorVisibility();
                updateSelectedText();
            });
            // Call once on load to set initial state
            updateTextColorVisibility();
            document.getElementById('textGradientStart').addEventListener('input', updateSelectedText);
            document.getElementById('textGradientEnd').addEventListener('input', updateSelectedText);
            document.getElementById('textGradientDirection').addEventListener('change', updateSelectedText);
            // Outline gradient
            const outlineGradientToggle = document.getElementById('outlineGradientToggle');
            const outlineGradientOptions = document.getElementById('outlineGradientOptions');
            outlineGradientToggle.addEventListener('change', function() {
                outlineGradientOptions.style.display = this.checked ? '' : 'none';
                document.getElementById('outlineColor').style.display = this.checked ? 'none' : 'inline-block';
                updateSelectedText();
            });
            document.getElementById('outlineGradientStart').addEventListener('input', updateSelectedText);
            document.getElementById('outlineGradientEnd').addEventListener('input', updateSelectedText);
            document.getElementById('outlineGradientDirection').addEventListener('change', updateSelectedText);
        }

        function getGradientForText(obj, type) {
            // type: 'fill' or 'stroke'
            let isGradient = false;
            let start = '#000000', end = '#ffffff', direction = 'horizontal';
            if (type === 'fill') {
                isGradient = document.getElementById('textGradientToggle').checked;
                start = document.getElementById('textGradientStart').value;
                end = document.getElementById('textGradientEnd').value;
                direction = document.getElementById('textGradientDirection').value;
            } else if (type === 'stroke') {
                isGradient = document.getElementById('outlineGradientToggle').checked;
                start = document.getElementById('outlineGradientStart').value;
                end = document.getElementById('outlineGradientEnd').value;
                direction = document.getElementById('outlineGradientDirection').value;
            }
            if (!isGradient) return null;
            // Calculate gradient coords based on direction and object size
            let x1=0, y1=0, x2=0, y2=0;
            if (direction === 'horizontal') { x2 = obj.width || 200; y2 = 0; }
            else if (direction === 'vertical') { x2 = 0; y2 = obj.height || 50; }
            else if (direction === 'diagonal') { x2 = obj.width || 200; y2 = obj.height || 50; }
            return new fabric.Gradient({
                type: 'linear',
                gradientUnits: 'pixels',
                coords: { x1, y1, x2, y2 },
                colorStops: [
                    { offset: 0, color: start },
                    { offset: 1, color: end }
                ]
            });
        }

        // Add JS for outline enable/disable
        let lastOutlineWidth = 1;
        document.getElementById('outlineEnableToggle').addEventListener('change', function() {
            const enabled = this.checked;
            const outlineControls = document.getElementById('outlineControls');
            outlineControls.style.display = enabled ? '' : 'none';
            if (!enabled) {
                lastOutlineWidth = document.getElementById('outlineWidth').value;
                document.getElementById('outlineWidth').value = 0;
            } else {
                document.getElementById('outlineWidth').value = lastOutlineWidth || 1;
            }
            updateSelectedText();
        });

        // On page load, hide all property groups
        window.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.property-group').forEach(group => {
                group.classList.remove('active');
            });
        });

        function refreshLayerList() {
            const layerList = document.getElementById('layerList');
            if (!layerList) return;
            layerList.innerHTML = '';
            const objects = visibleCanvas.getObjects().filter(obj => 
                !obj.isProductImage && 
                !obj.excludeFromLayerList &&
                !(obj.name === 'DESIGN_ZONE_RECT') &&
                !(obj.name === 'DESIGN_ZONE_TEXT')
            );
            objects.slice().reverse().forEach((obj, idx) => {
                const li = document.createElement('li');
                li.className = 'list-group-item py-1 px-2 d-flex align-items-center justify-content-between' + (obj === visibleCanvas.getActiveObject() ? ' active' : '');
                
                // Get display name for the layer
                let displayName = '';
                if (obj.type === 'i-text' || obj.type === 'text') {
                    displayName = obj.text || 'Text';
                } else if (obj.type === 'image') {
                    displayName = 'Image';
                } else {
                    displayName = obj.type.charAt(0).toUpperCase() + obj.type.slice(1);
                }
                
                li.textContent = displayName;
                li.style.cursor = 'pointer';
                li.addEventListener('click', () => {
                    visibleCanvas.setActiveObject(obj);
                    visibleCanvas.renderAll();
                    updateProperties();
                    refreshLayerList();
                });
                layerList.appendChild(li);
            });
        }
        visibleCanvas.on('object:added', refreshLayerList);
        visibleCanvas.on('object:removed', refreshLayerList);
        visibleCanvas.on('object:modified', refreshLayerList);
        visibleCanvas.on('selection:created', refreshLayerList);
        visibleCanvas.on('selection:updated', refreshLayerList);
        visibleCanvas.on('selection:cleared', refreshLayerList);

        // Layer management buttons
        function getSelectedLayerIndex() {
            const objects = visibleCanvas.getObjects().filter(obj => !obj.isProductImage);
            const active = visibleCanvas.getActiveObject();
            return objects.indexOf(active);
        }
        document.getElementById('moveLayerUpBtn').addEventListener('click', function() {
            const idx = getSelectedLayerIndex();
            if (idx < 0) return;
            const objects = visibleCanvas.getObjects().filter(obj => !obj.isProductImage);
            if (idx < objects.length - 1) {
                visibleCanvas.bringForward(objects[idx]);
                visibleCanvas.renderAll();
                refreshLayerList();
            }
        });
        document.getElementById('moveLayerDownBtn').addEventListener('click', function() {
            const idx = getSelectedLayerIndex();
            if (idx < 0) return;
            const objects = visibleCanvas.getObjects().filter(obj => !obj.isProductImage);
            if (idx > 0) {
                visibleCanvas.sendBackwards(objects[idx]);
                visibleCanvas.renderAll();
                refreshLayerList();
            }
        });
        document.getElementById('deleteLayerBtn').addEventListener('click', function() {
            const active = visibleCanvas.getActiveObject();
            if (active && !active.isProductImage) {
                visibleCanvas.remove(active);
                visibleCanvas.discardActiveObject();
                visibleCanvas.renderAll();
                updateProperties();
                refreshLayerList();
            }
        });
        // Initial layer list
        refreshLayerList();

        // Zoom logic
        const zoomSlider = document.getElementById('zoomSlider');
        const zoomValue = document.getElementById('zoomValue');
        if (zoomSlider && zoomValue) {
            zoomSlider.addEventListener('input', function() {
                const zoom = parseInt(this.value, 10) / 100;
                visibleCanvas.setZoom(zoom);
                // Center the canvas after zoom
                visibleCanvas.setViewportTransform([zoom, 0, 0, zoom, 0, 0]);
                zoomValue.textContent = this.value + '%';
            });
        }

        // --- Pan/Move Canvas View Logic ---
        let isPanning = false;
        let panStart = { x: 0, y: 0 };
        let lastTransform = [1, 0, 0, 1, 0, 0];
        let isSpaceDown = false;
        let currentZoom = 1;
        const canvasContainer = document.querySelector('.canvas-container');
        function updatePanCursor() {
            if (currentZoom > 1 && isSpaceDown && !isPanning) {
                canvasContainer.classList.add('pan-ready');
            } else {
                canvasContainer.classList.remove('pan-ready');
            }
        }
        // Listen for zoom changes
        if (zoomSlider) {
            zoomSlider.addEventListener('input', function() {
                currentZoom = parseInt(this.value, 10) / 100;
                updatePanCursor();
            });
        }
        // Spacebar logic
        document.addEventListener('keydown', function(e) {
            if (e.code === 'Space' && !isSpaceDown) {
                isSpaceDown = true;
                updatePanCursor();
            }
        });
        document.addEventListener('keyup', function(e) {
            if (e.code === 'Space') {
                isSpaceDown = false;
                updatePanCursor();
            }
        });
        // Mouse drag logic
        let panOrigin = null;
        let panLast = null;
        canvasContainer.addEventListener('mousedown', function(e) {
            if (isSpaceDown && currentZoom > 1) {
                isPanning = true;
                panOrigin = { x: e.clientX, y: e.clientY };
                panLast = visibleCanvas.viewportTransform.slice();
                canvasContainer.classList.add('panning');
                e.preventDefault();
            }
        });
        window.addEventListener('mousemove', function(e) {
            if (isPanning && panOrigin && panLast) {
                const dx = e.clientX - panOrigin.x;
                const dy = e.clientY - panOrigin.y;
                // panLast: [zoom, 0, 0, zoom, x, y]
                const newTransform = panLast.slice();
                newTransform[4] = panLast[4] + dx;
                newTransform[5] = panLast[5] + dy;
                visibleCanvas.setViewportTransform(newTransform);
            }
        });
        window.addEventListener('mouseup', function(e) {
            if (isPanning) {
                isPanning = false;
                panOrigin = null;
                panLast = null;
                canvasContainer.classList.remove('panning');
                updatePanCursor();
            }
        });
        // Prevent object selection while panning
        visibleCanvas.on('mouse:down', function(opt) {
            if (isSpaceDown && currentZoom > 1) {
                opt.e.preventDefault();
                visibleCanvas.discardActiveObject();
                visibleCanvas.renderAll();
            }
        });

        // Load images for the modal
        function loadImageModal() {
            // Only load imported images initially (first tab is active)
            loadImportedImages();
        }
        
        // Pagination and sorting variables
        let importedImages = [];
               let suggestedImages = [];
        let importedCurrentPage = 1;
        let suggestedCurrentPage = 1;
        const itemsPerPage = 24;
        
        function loadImportedImages() {
            const container = document.getElementById('importedImagesContainer');
            container.innerHTML = '<div class="col-12 text-center"><div class="spinner-border" role="status"></div></div>';
            
            fetch('ajax/get-imported-images.php')
                .then(response => response.json())
                .then(data => {
                    container.innerHTML = '';
                    if (data.success && data.images.length > 0) {
                        importedImages = data.images;
                        importedCurrentPage = 1;
                        displayImportedImages();
                    } else {
                        container.innerHTML = '<div class="col-12 text-center text-muted">No imported images found</div>';
                        importedImages = [];
                        updateImportedPagination();
                    }
                })
                .catch(error => {
                    console.error('Error loading imported images:', error);
                    container.innerHTML = '<div class="col-12 text-center text-danger">Error loading images</div>';
                });
        }
        
        function loadSuggestedImages() {
            const container = document.getElementById('suggestedImagesContainer');
            container.innerHTML = '<div class="col-12 text-center"><div class="spinner-border" role="status"></div></div>';

            // Ensure a categories container exists above the images container
            let categoriesContainer = document.getElementById('suggestedCategories');
            if (!categoriesContainer) {
                categoriesContainer = document.createElement('div');
                categoriesContainer.id = 'suggestedCategories';
                categoriesContainer.className = 'mb-2';
                const parent = container.parentNode;
                parent.insertBefore(categoriesContainer, container);
            }

            // Load category list first
            fetch('ajax/get-suggested-images.php?list_categories=1')
                .then(r => r.json())
                .then(catData => {
                    categoriesContainer.innerHTML = '';
                    const cats = (catData && catData.categories) ? catData.categories : [];

                    // Create "All" button
                    const allBtn = document.createElement('button');
                    allBtn.className = 'btn btn-sm btn-outline-primary me-1 mb-1 active';
                    allBtn.textContent = 'All';
                    allBtn.addEventListener('click', function() {
                        // remove active on siblings
                        categoriesContainer.querySelectorAll('button').forEach(b => b.classList.remove('active'));
                        this.classList.add('active');
                        fetchImagesForCategory('');
                    });
                    categoriesContainer.appendChild(allBtn);

                    cats.forEach(cat => {
                        const btn = document.createElement('button');
                        btn.className = 'btn btn-sm btn-outline-secondary me-1 mb-1';
                        btn.textContent = cat;
                        btn.addEventListener('click', function() {
                            categoriesContainer.querySelectorAll('button').forEach(b => b.classList.remove('active'));
                            this.classList.add('active');
                            fetchImagesForCategory(cat);
                        });
                        categoriesContainer.appendChild(btn);
                    });

                    // After categories are rendered, load images for "All"
                    fetchImagesForCategory('');
                })
                .catch(err => {
                    console.error('Error loading suggestion categories:', err);
                    // Fallback to original behavior
                    fetchImagesForCategory('');
                });

            function fetchImagesForCategory(category) {
                container.innerHTML = '<div class="col-12 text-center"><div class="spinner-border" role="status"></div></div>';
                const url = category ? ('ajax/get-suggested-images.php?category=' + encodeURIComponent(category)) : 'ajax/get-suggested-images.php';
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        container.innerHTML = '';
                        if (data.success && data.images.length > 0) {
                            suggestedImages = data.images;
                            suggestedCurrentPage = 1;
                            displaySuggestedImages();
                        } else {
                            container.innerHTML = '<div class="col-12 text-center text-muted">No suggested images found</div>';
                            suggestedImages = [];
                            updateSuggestedPagination();
                        }
                    })
                    .catch(error => {
                        console.error('Error loading suggested images:', error);
                        container.innerHTML = '<div class="col-12 text-center text-danger">Error loading images</div>';
                    });
            }
        }
        
        function sortImages(images, sortOrder) {
            const sorted = [...images];
            switch (sortOrder) {
                case 'newest':
                    return sorted.sort((a, b) => new Date(b.uploaded_at) - new Date(a.uploaded_at));
                case 'oldest':
                    return sorted.sort((a, b) => new Date(a.uploaded_at) - new Date(b.uploaded_at));
                case 'name':
                    return sorted.sort((a, b) => a.name.localeCompare(b.name));
                case 'name_desc':
                    return sorted.sort((a, b) => b.name.localeCompare(a.name));
                case 'size':
                    return sorted.sort((a, b) => b.size - a.size);
                case 'size_asc':
                    return sorted.sort((a, b) => a.size - b.size);
                default:
                    return sorted;
            }
        }
        
        function displayImportedImages() {
            const container = document.getElementById('importedImagesContainer');
            const sortOrder = document.getElementById('importedSortOrder').value;
            const sortedImages = sortImages(importedImages, sortOrder);
            
            const startIndex = (importedCurrentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const pageImages = sortedImages.slice(startIndex, endIndex);
            
            container.innerHTML = '';
            pageImages.forEach(image => {
                const col = document.createElement('div');
                col.className = 'col-3 col-md-2 col-lg-2';
                col.innerHTML = `
                    <div class="image-item" data-image-url="${image.url}">
                        <img src="${image.url}" alt="Imported Image" class="img-fluid rounded" style="width: 100%; height: 150px; object-fit: contain; background-color: #707070ff; cursor: pointer;">
                    </div>
                `;
                col.querySelector('.image-item').addEventListener('click', () => addImageToCanvas(image.url));
                container.appendChild(col);
            });
            
            updateImportedPagination(sortedImages.length);
        }
        
        function displaySuggestedImages() {
            const container = document.getElementById('suggestedImagesContainer');
            const sortOrder = document.getElementById('suggestedSortOrder').value;
            const searchTerm = document.getElementById('suggestedSearchInput').value.toLowerCase().trim();
            
            // Filter images by search term first, then sort
            let filteredImages = suggestedImages;
            if (searchTerm) {
                filteredImages = suggestedImages.filter(image => {
                    // Extract the base name (before the underscore and unique ID)
                    const fileName = image.name || '';
                    const baseName = fileName.split('_').slice(0, -1).join('_'); // Remove the last part (unique ID)
                    return baseName.toLowerCase().includes(searchTerm);
                });
            }
            
            const sortedImages = sortImages(filteredImages, sortOrder);
            
            const startIndex = (suggestedCurrentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const pageImages = sortedImages.slice(startIndex, endIndex);
            
            container.innerHTML = '';
            
            if (pageImages.length === 0) {
                if (searchTerm) {
                    container.innerHTML = `<div class="col-12 text-center text-muted">No images found matching "${searchTerm}"</div>`;
                } else {
                    container.innerHTML = '<div class="col-12 text-center text-muted">No suggested images found</div>';
                }
                updateSuggestedPagination(filteredImages.length);
                return;
            }
            
            pageImages.forEach(image => {
                const col = document.createElement('div');
                col.className = 'col-3 col-md-2 col-lg-2';
                
                // Extract base name for display
                const fileName = image.name || '';
                const baseName = fileName.split('_').slice(0, -1).join('_');
                const displayName = baseName || fileName;
                
                col.innerHTML = `
                    <div class="image-item" data-image-url="${image.url}">
                        <img src="${image.url}" alt="Suggested Image" class="img-fluid rounded" style="width: 100%; height: 150px; object-fit: contain; background-color: #707070ff; cursor: pointer;">
                        <!--<div class="mt-1 small text-muted text-center" style="font-size: 11px; line-height: 1.2;">${displayName}</div>-->
                    </div>
                `;
                col.querySelector('.image-item').addEventListener('click', () => addImageToCanvas(image.url));
                container.appendChild(col);
            });
            
            updateSuggestedPagination(filteredImages.length);
        }
        
        function updateImportedPagination(totalItems = importedImages.length) {
            const pagination = document.getElementById('importedPagination');
            const start = (importedCurrentPage - 1) * itemsPerPage + 1;
            const end = Math.min(importedCurrentPage * itemsPerPage, totalItems);
            const totalPages = Math.ceil(totalItems / itemsPerPage);
            
            document.getElementById('importedStart').textContent = totalItems > 0 ? start : 0;
            document.getElementById('importedEnd').textContent = end;
            document.getElementById('importedTotal').textContent = totalItems;
            document.getElementById('importedPageInfo').textContent = `Page ${importedCurrentPage} of ${totalPages}`;
            
            document.getElementById('importedPrev').disabled = importedCurrentPage <= 1;
            document.getElementById('importedNext').disabled = importedCurrentPage >= totalPages;
            
            pagination.style.display = totalItems > itemsPerPage ? 'flex' : 'none';
        }
        
        function updateSuggestedPagination(totalItems = suggestedImages.length) {
            const pagination = document.getElementById('suggestedPagination');
            const start = (suggestedCurrentPage - 1) * itemsPerPage + 1;
            const end = Math.min(suggestedCurrentPage * itemsPerPage, totalItems);
            const totalPages = Math.ceil(totalItems / itemsPerPage);
            
            document.getElementById('suggestedStart').textContent = totalItems > 0 ? start : 0;
            document.getElementById('suggestedEnd').textContent = end;
            document.getElementById('suggestedTotal').textContent = totalItems;
            document.getElementById('suggestedPageInfo').textContent = `Page ${suggestedCurrentPage} of ${totalPages}`;
            
            document.getElementById('suggestedPrev').disabled = suggestedCurrentPage <= 1;
            document.getElementById('suggestedNext').disabled = suggestedCurrentPage >= totalPages;
            
            pagination.style.display = totalItems > itemsPerPage ? 'flex' : 'none';
        }
        
        // Add tab switching event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Listen for tab changes
            const suggestedTab = document.getElementById('suggested-tab');
            if (suggestedTab) {
                suggestedTab.addEventListener('shown.bs.tab', function() {
                    loadSuggestedImages();
                });
            }
            
            // Sort order change listeners
            document.getElementById('importedSortOrder').addEventListener('change', function() {
                if (importedImages.length > 0) {
                    importedCurrentPage = 1;
                    displayImportedImages();
                }
            });
            
            document.getElementById('suggestedSortOrder').addEventListener('change', function() {
                if (suggestedImages.length > 0) {
                    suggestedCurrentPage = 1;
                    displaySuggestedImages();
                }
            });
            
            // Add search input listener for suggested images
            const suggestedSearchInput = document.getElementById('suggestedSearchInput');
            if (suggestedSearchInput) {
                suggestedSearchInput.addEventListener('input', function() {
                    suggestedCurrentPage = 1; // Reset to first page when searching
                    displaySuggestedImages();
                });
                
                suggestedSearchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        suggestedCurrentPage = 1; // Reset to first page when searching
                        displaySuggestedImages();
                    }
                });
            }
            
            // Add search button listener for suggested images
            const suggestedSearchBtn = document.getElementById('suggestedSearchBtn');
            if (suggestedSearchBtn) {
                suggestedSearchBtn.addEventListener('click', function() {
                    suggestedCurrentPage = 1; // Reset to first page when searching
                    displaySuggestedImages();
                });
            }
            
            // Pagination listeners
            document.getElementById('importedPrev').addEventListener('click', function() {
                if (importedCurrentPage > 1) {
                    importedCurrentPage--;
                    displayImportedImages();
                }
            });
            
            document.getElementById('importedNext').addEventListener('click', function() {
                const totalPages = Math.ceil(importedImages.length / itemsPerPage);
                if (importedCurrentPage < totalPages) {
                    importedCurrentPage++;
                    displayImportedImages();
                }
            });
            
            document.getElementById('suggestedPrev').addEventListener('click', function() {
                if (suggestedCurrentPage > 1) {
                    suggestedCurrentPage--;
                    displaySuggestedImages();
                }
            });
            
            document.getElementById('suggestedNext').addEventListener('click', function() {
                const totalPages = Math.ceil(suggestedImages.length / itemsPerPage);
                if (suggestedCurrentPage < totalPages) {
                    suggestedCurrentPage++;
                    displaySuggestedImages();
                }
            });
        });
        
        function addImageToCanvas(imageUrl) {
            fabric.Image.fromURL(imageUrl, function(img) {
                // Position and scale image in the middle of the canvas
                const canvasW = visibleCanvas.width;
                const canvasH = visibleCanvas.height;
                const maxW = canvasW * 0.8;
                const maxH = canvasH * 0.8;
                const scale = Math.min(maxW / img.width, maxH / img.height, 1);
                img.scaleX = img.scaleY = scale;
                img.left = (canvasW - img.width * scale) / 2;
                img.top = (canvasH - img.height * scale) / 2;
                visibleCanvas.add(img);
                visibleCanvas.setActiveObject(img);

                // Wait for the image to be fully loaded, then apply cropping
                if (designZone) {
                    if (img._element && img._element.complete) {
                        constrainToZoneWithCropping({ target: img });
                    } else if (img._element) {
                        img._element.onload = function() {
                            constrainToZoneWithCropping({ target: img });
                        };
                    }
                }

                updateProperties();
                $('#addImageModal').modal('hide');
            }, { crossOrigin: 'anonymous' });
        }

        // Download preview functionality
        document.getElementById('downloadPreview').addEventListener('click', function() {
            const previewContent = document.getElementById('previewContent');
            const img = previewContent.querySelector('img');
            if (img) {
                // Create a temporary link element
                const link = document.createElement('a');
                link.download = `design_${currentView}_${Date.now()}.png`;
                link.href = img.src;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert('No preview image available to download.');
            }
        });

        // Save design form confirmation
        document.getElementById('confirmSaveDesign').addEventListener('click', function() {
            handleSaveDesignForm();
        });
        
        // Global variables for dynamic color management
        let currentProductId = null;
        let currentProductColors = [];
        let currentSelectedColor = null;
        
        // Function to ensure product image is loaded when view changes
        function ensureProductImageOnViewChange() {
            if (currentProductSlug && currentProductCategorySlug && currentSelectedColor) {
                const existingImages = visibleCanvas.getObjects().filter(obj => obj.isProductImage);
                if (existingImages.length === 0) {
                    console.log('No product image found, loading now...');
                    loadSelectedProductImage(currentProductSlug, currentProductCategorySlug);
                }
            }
        }
        
        // Function to preserve objects during mobile view switching
        function preserveObjectsForMobileViewSwitch() {
            const isMobile = window.innerWidth <= 768;
            if (!isMobile) return;
            
            // Store current objects positions and properties
            const objects = visibleCanvas.getObjects().filter(obj => !obj.isProductImage);
            const objectStates = objects.map(obj => ({
                id: obj.id || Math.random().toString(36),
                left: obj.left,
                top: obj.top,
                scaleX: obj.scaleX,
                scaleY: obj.scaleY,
                angle: obj.angle,
                type: obj.type,
                text: obj.text,
                src: obj.getSrc ? obj.getSrc() : null
            }));
            
            // Store in session storage for retrieval after view switch
            sessionStorage.setItem('mobileObjectStates', JSON.stringify(objectStates));
            console.log('Preserved object states for mobile view switch:', objectStates);
        }
        
        // Function to restore objects after mobile view switch
        function restoreObjectsAfterMobileViewSwitch() {
            const isMobile = window.innerWidth <= 768;
            if (!isMobile) return;
            
            const storedStates = sessionStorage.getItem('mobileObjectStates');
            if (!storedStates) return;
            
            try {
                const objectStates = JSON.parse(storedStates);
                console.log('Restoring object states after mobile view switch:', objectStates);
                
                // Clear stored states
                sessionStorage.removeItem('mobileObjectStates');
            } catch (error) {
                console.error('Error restoring object states:', error);
            }
        }
        
        // Function to load colors for a selected product
        function loadProductColors(productId) {
            if (!productId) {
                console.log('No product ID provided, clearing color picker');
                updateColorPicker([]);
                return;
            }
            
            console.log('=== Loading Colors for Product ===');
            console.log('Product ID:', productId);
            console.log('AJAX URL:', `ajax/get-product-colors.php?product_id=${productId}`);
            
            fetch(`ajax/get-product-colors.php?product_id=${productId}`)
                .then(response => {
                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('=== Color Data Received ===');
                    console.log('Full response:', data);
                    console.log('Success:', data.success);
                    console.log('Colors count:', data.colors ? data.colors.length : 0);
                    console.log('Colors array:', data.colors);
                    
                    if (data.success) {
                        currentProductColors = data.colors;
                        console.log('Calling updateColorPicker with colors:', data.colors);
                        updateColorPicker(data.colors);
                        if (data.colors.length > 0) {
                            console.log('Auto-selecting first color:', data.colors[0]);
                            // Auto-select first color
                            selectColor(data.colors[0].color_name, data.colors[0].color_code);
                        } else {
                            console.log('No colors to auto-select');
                        }
                    } else {
                        console.error('Failed to load colors:', data.message);
                        console.error('Debug info:', data.debug);
                        updateColorPicker([]);
                    }
                })
                .catch(error => {
                    console.error('=== Error Loading Colors ===');
                    console.error('Error details:', error);
                    console.error('Error message:', error.message);
                    updateColorPicker([]);
                });
        }
        
        // Function to update the color picker with dynamic colors
        function updateColorPicker(colors) {
            console.log('=== Updating Color Picker ===');
            console.log('Colors parameter:', colors);
            console.log('Colors type:', typeof colors);
            console.log('Colors length:', colors ? colors.length : 'undefined');
            
            const colorPicker = document.getElementById('dynamicColorPicker');
            console.log('Color picker element:', colorPicker);
            
            if (!colorPicker) {
                console.error('Color picker element not found!');
                return;
            }
            
            if (!colors || colors.length === 0) {
                console.log('No colors provided, showing "no colors" message');
                colorPicker.innerHTML = '<div class="text-muted small">No colors available for this product</div>';
                return;
            }
            
            console.log('Generating color HTML for', colors.length, 'colors');
            
            const colorHTML = colors.map((color, index) => {
                console.log('Processing color:', color);
                const colorCode = color.color_code || '#000000';
                const isActive = index === 0 ? 'active' : '';
                const html = `
                    <div class="color-option ${isActive}" 
                         data-color="${color.color_name}" 
                         data-color-code="${colorCode}"
                         data-color-id="${color.id}"
                         style="background: ${colorCode};">
                        <div class="color-name">${color.color_name}</div>
                    </div>
                `;
                console.log('Generated HTML for color', color.color_name, ':', html);
                return html;
            }).join('');
            
            console.log('Final color HTML:', colorHTML);
            colorPicker.innerHTML = colorHTML;
            
            // Add event listeners to new color options
            const colorOptions = colorPicker.querySelectorAll('.color-option');
            console.log('Found', colorOptions.length, 'color option elements');
            
            colorOptions.forEach((option, index) => {
                console.log('Adding click listener to color option', index, ':', option.dataset.color);
                option.addEventListener('click', function() {
                    const colorName = this.dataset.color;
                    const colorCode = this.dataset.colorCode;
                    console.log('Color clicked:', colorName, colorCode);
                    selectColor(colorName, colorCode);
                });
            });
            
            console.log('Color picker updated successfully with', colors.length, 'colors');
        }
        
        // Function to select a color
        function selectColor(colorName, colorCode) {
            console.log('Selecting color:', colorName, colorCode);
            
            // Update active state
            document.querySelectorAll('.color-option').forEach(o => o.classList.remove('active'));
            const selectedOption = document.querySelector(`[data-color="${colorName}"]`);
            if (selectedOption) {
                selectedOption.classList.add('active');
                console.log('Updated active state for color:', colorName);
            } else {
                console.warn('Could not find color option for:', colorName);
            }
            
            // Update global variables
            currentColor = colorName.toLowerCase();
            currentSelectedColor = { name: colorName, code: colorCode };
            console.log('Updated global variables - currentColor:', currentColor, 'currentSelectedColor:', currentSelectedColor);
            
            // Duplicate images for this color if we have product info
            if (currentProductId && currentProductSlug && currentProductCategorySlug) {
                duplicateColorImages(colorName);
            }
            
            // Load product image with new color
            if (currentProductSlug && currentProductCategorySlug) {
                console.log('Loading product image with new color');
                loadSelectedProductImage(currentProductSlug, currentProductCategorySlug, false, () => {
                    // After product image is loaded, mark and crop
                    let productImageUrl = null;
                    const folderMapping = {
                        'tshirt': 't-shirts',
                        't-shirt': 't-shirts',
                        't-shirts': 't-shirts',
                        'shirt': 't-shirts',
                        'shirts': 't-shirts',
                        'hoodie': 'hoodie',
                        'hoodies': 'hoodie',
                        'cap': 'caps',
                        'caps': 'caps',
                        'hat': 'caps',
                        'hats': 'caps',
                        'accessories': 'accessories',
                        'accessory': 'accessories'
                    };
                    const folderName = folderMapping[currentProductCategorySlug ? currentProductCategorySlug.toLowerCase() : ''] || 't-shirts';
                    productImageUrl = `assets/images/${folderName}/${currentProductSlug}_${colorName.toLowerCase()}_${currentView}.png`;
                    waitForAllImagesLoaded(visibleCanvas, () => {
                        markProductImage(visibleCanvas, productImageUrl);
                        forceClipAllObjectsToZone(visibleCanvas);
                        visibleCanvas.renderAll();
                    });
                });
            } else {
                console.warn('Missing product info for image loading');
            }
        }
        
        // Function to duplicate color images
        function duplicateColorImages(colorName) {
            // Find the color ID from the DOM element
            const colorOption = document.querySelector(`[data-color="${colorName}"]`);
            if (!colorOption) {
                console.warn('Color option not found in DOM:', colorName);
                return;
            }
            
            const colorId = colorOption.dataset.colorId;
            if (!colorId) {
                console.warn('Color ID not found for color:', colorName);
                return;
            }
            
            console.log('Duplicating images for color:', colorName, 'Color ID:', colorId);
            
            const formData = new FormData();
            formData.append('product_id', currentProductId);
            formData.append('color_id', colorId);
            formData.append('product_slug', currentProductSlug);
            formData.append('category_slug', currentProductCategorySlug);
            
            fetch('ajax/duplicate-color-images.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Images duplicated successfully:', data.duplicated_files);
                    if (data.duplicated_files.length > 0) {
                        console.log('Created files:', data.duplicated_files.map(f => f.new).join(', '));
                    }
                } else {
                    console.error('Failed to duplicate images:', data.message);
                }
            })
            .catch(error => {
                console.error('Error duplicating images:', error);
            });
        }
        

        
        // Function to duplicate images for all colors of a product
        function duplicateAllProductColors(productId, productSlug, categorySlug) {
            console.log('Duplicating images for all colors of product:', productSlug);
            
            // Get all colors for this product
            fetch(`ajax/get-product-colors.php?product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.colors.length > 0) {
                        console.log('Found', data.colors.length, 'colors to duplicate');
                        
                        // Duplicate images for each color
                        data.colors.forEach((color, index) => {
                            setTimeout(() => {
                                const formData = new FormData();
                                formData.append('product_id', productId);
                                formData.append('color_id', color.id);
                                formData.append('product_slug', productSlug);
                                formData.append('category_slug', categorySlug);
                                
                                fetch('ajax/duplicate-color-images.php', {
                                    method: 'POST',
                                    body: formData
                                })
                                .then(response => response.json())
                                .then(result => {
                                    if (result.success) {
                                        console.log(`Duplicated images for ${color.color_name}:`, result.duplicated_files);
                                    } else {
                                        console.error(`Failed to duplicate images for ${color.color_name}:`, result.message);
                                    }
                                })
                                .catch(error => {
                                    console.error(`Error duplicating images for ${color.color_name}:`, error);
                                });
                            }, index * 200); // Stagger requests to avoid overwhelming the server
                        });
                    } else {
                        console.log('No colors found for product:', productSlug);
                    }
                })
                .catch(error => {
                    console.error('Error getting product colors for duplication:', error);
                });
        }

        // Helper to apply zone clipping to a given canvas
        function applyZoneClippingToCanvas(canvas) {
            if (!designZone || !canvas) return;
            const zone = designZone;
            const objects = canvas.getObjects();
            
            // Calculate scaling factor for mobile
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile && canvas === visibleCanvas) {
                const containerWidth = canvas.getWidth();
                const containerHeight = canvas.getHeight();
                const scaleX = containerWidth / 550; // Original canvas width
                const scaleY = containerHeight / 733; // Original canvas height
                scale = Math.min(scaleX, scaleY);
            }
            
            objects.forEach(obj => {
                if (obj.isProductImage || (obj.type === 'text' && obj.text === 'DESIGN ZONE')) return;
                // Apply clipping path to constrain objects to zone with proper scaling
                const clipPath = new fabric.Rect({
                    left: zone.x * scale,
                    top: zone.y * scale,
                    width: zone.width * scale,
                    height: zone.height * scale,
                    absolutePositioned: true
                });
                obj.clipPath = clipPath;
            });
            canvas.renderAll();
        }

        // Add this helper function
        function forceClipAllObjectsToZone(canvas) {
            if (!designZone || !canvas) {
                console.log('[forceClipAllObjectsToZone] Skipped: designZone or canvas missing');
                return;
            }
            const zone = designZone;
            const objects = canvas.getObjects();
            
            // Calculate scaling factor for mobile
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile && canvas === visibleCanvas) {
                const containerWidth = canvas.getWidth();
                const containerHeight = canvas.getHeight();
                const scaleX = containerWidth / 550; // Original canvas width
                const scaleY = containerHeight / 733; // Original canvas height
                scale = Math.min(scaleX, scaleY);
            }
            
                    console.log(`[forceClipAllObjectsToZone] Called for canvas with ${objects.length} objects. Zone:`, zone, 'Scale:', scale);
        objects.forEach((obj, idx) => {
            if (
                !obj.isProductImage &&
                !(obj.type === 'text' && obj.text === 'DESIGN ZONE' && obj.name === 'DESIGN_ZONE_TEXT') &&
                !(obj.type === 'rect' && obj.stroke === '#007bff' && obj.strokeDashArray && obj.strokeDashArray[0] === 5 && obj.name === 'DESIGN_ZONE_RECT')
            ) {
                    // Create clipping path with proper scaling
                    const clipPath = new fabric.Rect({
                        left: zone.x * scale,
                        top: zone.y * scale,
                        width: zone.width * scale,
                        height: zone.height * scale,
                        absolutePositioned: true
                    });
                    
                    obj.clipPath = clipPath;
                    console.log(`[forceClipAllObjectsToZone] [${idx}] Set clipPath for object:`, {
                        type: obj.type,
                        left: obj.left,
                        top: obj.top,
                        width: obj.width,
                        height: obj.height,
                        text: obj.text || undefined,
                        src: obj.getSrc ? obj.getSrc() : undefined,
                        scale: scale,
                        clipPath: {
                            left: clipPath.left,
                            top: clipPath.top,
                            width: clipPath.width,
                            height: clipPath.height
                        }
                    });
                } else {
                    console.log(`[forceClipAllObjectsToZone] [${idx}] Skipped object:`, {
                        type: obj.type,
                        left: obj.left,
                        top: obj.top,
                        width: obj.width,
                        height: obj.height,
                        text: obj.text || undefined,
                        src: obj.getSrc ? obj.getSrc() : undefined
                    });
                }
            });
            canvas.requestRenderAll();
            console.log('[forceClipAllObjectsToZone] Finished processing all objects.');
        }

        // Add this helper function
        function markProductImage(canvas, productImageUrl) {
            if (!canvas || !productImageUrl) return;
            canvas.getObjects('image').forEach(obj => {
                if (obj.getSrc && obj.getSrc() === productImageUrl) {
                    obj.isProductImage = true;
                    obj.selectable = false;
                    obj.evented = false;
                    obj.lockMovementX = true;
                    obj.lockMovementY = true;
                    obj.lockScalingX = true;
                    obj.lockScalingY = true;
                    obj.lockRotation = true;
                    obj.hasControls = false;
                    obj.hasBorders = false;
                }
            });
        }

        // Add this helper function
        function waitForAllImagesLoaded(canvas, callback) {
            const images = canvas.getObjects('image');
            if (images.length === 0) return callback();
            let loaded = 0;
            images.forEach(imgObj => {
                if (imgObj._element && imgObj._element.complete) {
                    loaded++;
                } else if (imgObj._element) {
                    imgObj._element.onload = () => {
                        loaded++;
                        if (loaded === images.length) callback();
                    };
                    imgObj._element.onerror = () => {
                        loaded++;
                        if (loaded === images.length) callback();
                    };
                } else {
                    loaded++;
                }
            });
            if (loaded === images.length) callback();
        }

        // Helper to remove all product images from a canvas by URL
        function removeProductImagesByUrl(canvas, productImageUrl) {
            if (!canvas || !productImageUrl) return;
            canvas.getObjects('image').forEach(obj => {
                if (obj.getSrc && obj.getSrc() === productImageUrl) {
                    canvas.remove(obj);
                }
            });
        }

        // Add this helper function near other helpers
        function exportZonePNG(canvas, zone) {
            // Hide product image(s)
            const productImages = canvas.getObjects().filter(obj => obj.isProductImage);
            productImages.forEach(img => img.visible = false);
            
            // Calculate scaling factor for mobile
            const isMobile = window.innerWidth <= 768;
            let scale = 1;
            if (isMobile && canvas === visibleCanvas) {
                const containerWidth = canvas.getWidth();
                const containerHeight = canvas.getHeight();
                const scaleX = containerWidth / 550; // Original canvas width
                const scaleY = containerHeight / 733; // Original canvas height
                scale = Math.min(scaleX, scaleY);
            }
            
            // Export the zone as PNG with proper scaling
            const dataURL = canvas.toDataURL({
                left: zone.x * scale,
                top: zone.y * scale,
                width: zone.width * scale,
                height: zone.height * scale,
                format: 'png',
                multiplier: 3
            });
            
            // Restore product image(s)
            productImages.forEach(img => img.visible = true);
            return dataURL;
        }
    </script>
    
    <div class="modal fade" id="debugModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-bug me-2"></i>Debug Console</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="background:#222;color:#eee;max-height:60vh;overflow:auto;">
                    <pre id="debugLog" style="font-size:13px;line-height:1.4;white-space:pre-wrap;"></pre>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" id="clearDebugLog">Clear Log</button>
                </div>
            </div>
        </div>
    </div>
    <script>
    // --- Debug Log Capture ---
    (function() {
        const logBuffer = [];
        const MAX_LOGS = 500;
        function addLog(type, args) {
            const msg = Array.from(args).map(a => {
                if (typeof a === 'object') {
                    try { return JSON.stringify(a, null, 2); } catch { return '[object]'; }
                }
                return String(a);
            }).join(' ');
            const time = new Date().toLocaleTimeString();
            logBuffer.push(`[${time}] [${type}] ${msg}`);
            if (logBuffer.length > MAX_LOGS) logBuffer.shift();
        }
        ['log','warn','error','info'].forEach(type => {
            const orig = console[type];
            console[type] = function() {
                addLog(type, arguments);
                orig.apply(console, arguments);
            };
        });
        window.addEventListener('error', function(e) {
            addLog('error', [e.message + ' at ' + e.filename + ':' + e.lineno]);
        });
        window.addEventListener('unhandledrejection', function(e) {
            addLog('error', ['Unhandled Promise rejection: ' + (e.reason && e.reason.stack ? e.reason.stack : e.reason)]);
        });
        window.getDebugLog = function() { return logBuffer.join('\n'); };
    })();
    // --- Debug Button Logic ---
    document.getElementById('debugBtn').addEventListener('click', function() {
        document.getElementById('debugLog').textContent = window.getDebugLog();
        var modal = new bootstrap.Modal(document.getElementById('debugModal'));
        modal.show();
    });
    document.getElementById('clearDebugLog').addEventListener('click', function() {
        if (window.getDebugLog) {
            // Clear the buffer
            window.getDebugLog = function() { return ''; };
            document.getElementById('debugLog').textContent = '';
        }
    });
    // Optional: update log live when modal is open
    document.getElementById('debugModal').addEventListener('show.bs.modal', function() {
        document.getElementById('debugLog').textContent = window.getDebugLog();
    });

