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

## Limitation to mention in your viva
The login attempt limit is stored in the session, so a bot that discards cookies can bypass it. A real system would store attempts in the database keyed by IP/email.
