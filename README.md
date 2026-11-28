# HireHobe - Community Help & Care Platform
PHP 8+ (OOP, PDO), MySQL, Bootstrap 5, Fetch API, Chart.js.

## Setup (XAMPP)
1. Copy the `hirehobe` folder into `htdocs` (URL: `http://localhost/hirehobe/`).
2. Import `database.sql` in phpMyAdmin.
3. Edit `config/database.php` (and `BASE_URL` in `config/config.php`) if needed.
4. Make sure the `uploads/` folder is writable.

## Demo accounts (password: `password`)
admin@hirehobe.test | rafiq@, nadia@, karim@hirehobe.test (helpers) | sara@, tanvir@hirehobe.test (seekers)

## Folders
config/ classes/ includes/ api/ uploads/ assets/ + pages: index, register, login, logout, profile, dashboard, emergencies, 404

## Advanced features
1. File upload validation (JPEG/PNG real MIME check, 2 MB, random file name)
2. Admin statistics dashboard (Chart.js)
3. Security extras (CSRF tokens, XSS escaping, login attempt limit, RBAC through Auth::guard())

# HireHobe — Community Help & Care Platform

HireHobe is an OOP PHP, MySQL, Bootstrap 5, and JavaScript (AJAX) web platform designed for local service marketplace and emergency aid routing.
