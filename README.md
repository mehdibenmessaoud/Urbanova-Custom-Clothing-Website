# E-Commerce Website

A modern e-commerce platform built with PHP, MySQL, and Bootstrap. This project provides a complete solution for online shopping with features like user authentication, product management, shopping cart, and order processing.

## Features

- User Authentication (Login/Register)
- Product Catalog with Categories
- Shopping Cart System
- Order Management
- User Profile Management
- Admin Dashboard
- Responsive Design
- Custom Design Uploads
- Product Reviews
- Search and Filter Functionality

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (for dependency management)

## Installation

1. Clone the repository:
```bash
git clone [repository-url]
cd [project-directory]
```

2. Set up the database:
   - Create a new MySQL database
   - Import the database schema from `config/database.sql`
   - Configure database connection in `config/config.php`

3. Configure the web server:
   - Point your web server to the project directory
   - Ensure the `uploads` directory is writable
   - Set appropriate permissions for the project files

4. Run the setup script:
   - Visit `http://localhost/[project-directory]/config/setup.php`
   - Follow the on-screen instructions

## Directory Structure

```
├── admin/              # Admin dashboard files
├── api/               # API endpoints
├── assets/            # Static assets (CSS, JS, images)
├── config/            # Configuration files
├── includes/          # PHP includes and classes
├── uploads/           # User uploaded files
└── vendor/            # Composer dependencies
```

## Configuration

1. Database Configuration (`config/config.php`):
   - Set database credentials
   - Configure site settings
   - Set upload limits

2. Email Configuration:
   - Configure SMTP settings for order notifications
   - Set up email templates

## Usage

1. User Features:
   - Browse products
   - Add items to cart
   - Place orders
   - Manage profile
   - Upload custom designs

2. Admin Features:
   - Manage products
   - Process orders
   - Handle user accounts
   - View statistics

## Security

- Password hashing using PHP's password_hash()
- SQL injection prevention using prepared statements
- XSS protection
- CSRF protection
- Secure file upload handling

## Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support, please email [support@example.com](mailto:support@example.com) or create an issue in the repository.

# Admin Clothes Design System

A modern, secure, and extensible admin panel for the Clothes Design project. All admin-related code is located in the `admin_clothes_design` folder. This system provides:

- Secure admin authentication (login/logout, password hashing, session management)
- Dashboard with key stats and charts (users, designs, categories, carts, products, orders, recent activity)
- Full CRUD for categories, products, designs, custom designs, users (with role management)
- Order and cart management (view, update status, search/filter, bulk actions)
- Activity logs (track admin actions: create, update, delete)
- Search, filter, and pagination for all major data tables
- Bulk actions (delete, update status, etc.)
- Responsive, modern UI (Bootstrap 5)
- Flash messages, form validation, confirmation dialogs
- Security best practices (CSRF, XSS/SQLi protection, session security, rate limiting)
- Admin profile management, data export (CSV/Excel), dashboard charts, notification system

See the `admin_clothes_design/README.md` for detailed usage and extension instructions. 
