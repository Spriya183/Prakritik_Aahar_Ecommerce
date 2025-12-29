# Organic Food Shop (Nepal)

A complete organic food e-commerce website for Nepal built with PHP, MySQL, HTML, CSS, and JS.

## Features
- Admin & User portals
- Modular MVC structure
- Product/category/place management
- Cart, checkout, order tracking
- Responsive design
- Nepali touch in UI

## Setup (XAMPP)
1. Clone or copy this project to your XAMPP `htdocs` folder.
2. Start Apache and MySQL from XAMPP control panel.
3. Access the site at `http://localhost/ecommerce/` (or your folder name).
4. The database and tables are auto-created on first run (see `common/db.php`).
5. Default admin user: (create via DB or registration, then set role to 'admin').

## Structure
- `/admin` - Admin portal (MVC)
- `/user` - User portal (MVC)
- `/common` - Shared PHP (DB, session, auth, helpers)
- `/assets` - CSS, JS, images
- `/uploads` - Product images

## Extending
- Add new controllers/models/views in respective folders.
- Use prepared statements for DB queries.
- For payment integration, extend checkout logic in user controllers.

## Notes
- No real payment gateway yet (UI only for eSewa).
- Use `.htaccess` for clean URLs.
- For production, secure `/admin` and sensitive files. 