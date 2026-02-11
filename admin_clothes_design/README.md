# Admin Clothes Design System

This folder contains the complete, modern admin panel for the Clothes Design project.

## Structure

- `assets/` — CSS, JS, and image assets for the admin UI
- `includes/` — Modular PHP includes (header, footer, sidebar, config, auth, etc.)
- `pages/` — All main admin pages (dashboard, CRUD, management, etc.)
- `exports/` — Temporary files for CSV/Excel exports
- `templates/` — Email and notification templates
- `notifications/` — Notification logic and handlers
- `logs/` — Admin activity logs
- `vendor/` — Third-party libraries (if needed)

## Features
- Secure admin authentication (login/logout, password hashing, session management)
- Dashboard with stats and charts
- Full CRUD for categories, products, designs, custom designs, users
- Order and cart management
- Activity logs
- Search, filter, pagination, bulk actions
- Responsive Bootstrap 5 UI
- Flash messages, form validation, confirmation dialogs
- Security best practices (CSRF, XSS/SQLi protection, session security, rate limiting)
- Admin profile management, data export (CSV/Excel), dashboard charts, notification system

## Setup
- All code is self-contained in this folder.
- Update `includes/config.php` with your database credentials.
- Access the admin panel via `/admin_clothes_design/pages/login.php` (or set up a route as needed).

## Extending
- Add new modules/pages in `pages/` and link them in the sidebar.
- Use `includes/` for shared logic and UI components.
- Follow the OOP and security best practices in all new code.

---

For questions or contributions, see the main project README. 
