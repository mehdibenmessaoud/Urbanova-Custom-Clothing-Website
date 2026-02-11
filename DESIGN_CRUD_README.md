# Design Studio CRUD System

This document describes the comprehensive CRUD (Create, Read, Update, Delete) system for the clothing design studio.

## Overview

The design studio now includes a complete CRUD system that allows users to:
- Create new designs using Fabric.js canvas
- View and manage their designs
- Edit existing designs
- Delete designs
- Duplicate designs
- Preview designs
- Add designs to cart

## Files Created/Updated

### New Files

1. **`designs.php`** - Main design management page
   - Displays all user designs in a card layout
   - Provides actions: Edit, Duplicate, Preview, Delete
   - Responsive design with Bootstrap

2. **`design-preview.php`** - Design preview page
   - Shows design details and previews
   - Displays front/back views
   - Includes action buttons

3. **`design-studio-improved.php`** - Enhanced design studio
   - Modern UI with better UX
   - Improved canvas management
   - Better error handling

4. **`ajax/save-design.php`** - AJAX save handler
   - Handles both create and update operations
   - Proper validation and error handling
   - JSON-only responses

5. **`ajax/load-design.php`** - AJAX load handler
   - Loads design data for editing
   - Security checks for user permissions

6. **`ajax/delete-design.php`** - AJAX delete handler
   - Secure deletion with user verification
   - JSON responses

7. **`ajax/add-to-cart.php`** - Cart integration
   - Adds designs to shopping cart
   - Handles quantity updates

### Updated Files

1. **`includes/header.php`** - Added navigation links
   - Design Studio link in main nav
   - My Designs link in main nav
   - Updated dropdown menu

## Features

### Design Management (`designs.php`)

- **Card Layout**: Each design displayed in a responsive card
- **Design Info**: Shows name, product type, color, size, price, creation date
- **Actions**: Edit, Duplicate, Preview, Delete buttons
- **Empty State**: Helpful message when no designs exist
- **Success Messages**: Feedback for user actions

### Design Studio (`design-studio-improved.php`)

- **Product Selection**: T-shirt, Hoodie, Cap options
- **Color Picker**: Multiple color options with visual feedback
- **Size Selection**: S, M, L, XL options
- **Canvas Tools**: Text, Image, Shape tools
- **Properties Panel**: Dynamic properties for selected objects
- **Front/Back Views**: Toggle between front and back design views
- **Save/Update**: Handles both new designs and editing existing ones

### AJAX Handlers

All AJAX handlers include:
- **Authentication**: User login verification
- **Validation**: Input validation and sanitization
- **Error Handling**: Comprehensive error handling
- **JSON Responses**: Consistent JSON response format
- **Security**: User permission checks

## Database Schema

The system uses the existing `designs` table with the following structure:

```sql
CREATE TABLE designs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100),
    product_type ENUM('tshirt', 'hoodie', 'cap') NOT NULL,
    color VARCHAR(50) NOT NULL,
    size VARCHAR(10) NOT NULL,
    front_json TEXT,
    back_json TEXT,
    front_preview TEXT,
    back_preview TEXT,
    is_public BOOLEAN DEFAULT 0,
    editable_by_others BOOLEAN DEFAULT 0,
    price DECIMAL(10,2) DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Usage

### Creating a New Design

1. Navigate to "Design Studio" from the main menu
2. Select product type (T-shirt, Hoodie, Cap)
3. Choose color and size
4. Use design tools to add text, images, or shapes
5. Switch between front and back views as needed
6. Click "Save Design" and enter a name
7. Design is saved and user is redirected to designs page

### Editing a Design

1. Go to "My Designs" page
2. Click the "Edit" button on any design
3. Design loads in the studio with all settings and canvas data
4. Make changes as needed
5. Click "Save Design" to update

### Managing Designs

1. **View All**: Go to "My Designs" page
2. **Preview**: Click "Preview" button to see design details
3. **Duplicate**: Click "Duplicate" to create a copy
4. **Delete**: Click "Delete" and confirm
5. **Add to Cart**: Click "Add to Cart" from preview page

## Security Features

- **User Authentication**: All operations require login
- **Ownership Verification**: Users can only access their own designs
- **Input Validation**: All inputs are validated and sanitized
- **SQL Injection Protection**: Prepared statements used throughout
- **XSS Protection**: Output is properly escaped

## Error Handling

- **Graceful Degradation**: System continues to work even if some features fail
- **User Feedback**: Clear error messages for users
- **Debug Information**: Detailed error logging for developers
- **Validation Errors**: Specific validation error messages

## Performance Considerations

- **Canvas Optimization**: Efficient canvas operations
- **Image Compression**: Preview images are optimized
- **Lazy Loading**: Design cards load efficiently
- **Caching**: Database queries are optimized

## Future Enhancements

Potential improvements for the system:

1. **Design Templates**: Pre-made design templates
2. **Collaboration**: Share designs with other users
3. **Version History**: Track design changes over time
4. **Export Options**: Export designs in various formats
5. **Design Categories**: Organize designs by category
6. **Search and Filter**: Advanced search functionality
7. **Bulk Operations**: Select multiple designs for operations

## Troubleshooting

### Common Issues

1. **Canvas Not Loading**: Check if Fabric.js is loaded properly
2. **Save Fails**: Verify user is logged in and has proper permissions
3. **Images Not Loading**: Check file paths and permissions
4. **JSON Errors**: Ensure proper JSON formatting in canvas data

### Debug Mode

Enable debug mode in `config/config.php`:
```php
define('DEBUG_MODE', true);
```

This will provide detailed error information for troubleshooting.

## API Endpoints

### Save Design
- **URL**: `ajax/save-design.php`
- **Method**: POST
- **Content-Type**: application/json
- **Parameters**: name, product_type, color, size, front_json, back_json, etc.

### Load Design
- **URL**: `ajax/load-design.php?id={design_id}`
- **Method**: GET
- **Returns**: Design data in JSON format

### Delete Design
- **URL**: `ajax/delete-design.php`
- **Method**: POST
- **Content-Type**: application/json
- **Parameters**: design_id

### Add to Cart
- **URL**: `ajax/add-to-cart.php`
- **Method**: POST
- **Content-Type**: application/json
- **Parameters**: design_id, quantity

All endpoints return JSON responses with `success` boolean and `message` string. 
