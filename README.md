# HireHobe – Community Help Platform

**HireHobe** is a local service marketplace where:

- **Helpers** list skills (plumbing, tutoring, electrical, …)
- **Seekers** search, filter, and book time slots
- Anyone can post an **Urgent Hire** request when they need help right now

It solves a real neighbourhood problem: finding trusted, nearby help quickly without calling random numbers or waiting days for a platform response.

Built as a final-year / course web-app project with **plain PHP (OOP) + MySQL + Bootstrap 5 + Fetch API + Google Identity Services**.

---

## Features that match the course checklist

| Requirement | Status |
|-------------|--------|
| Signup / Login / Logout (hashed passwords + Google Sign-In) | ✅ |
| Profile (edit info + change password) | ✅ |
| Protected pages (require_login) | ✅ |
| Roles (seeker / helper / admin) | ✅ |
| CRUD on main data (services, bookings, urgent requests) | ✅ |
| Search + filter | ✅ |
| Pagination | ✅ |
| Fetch (Ajax) action with loading state | ✅ (toggle status, load booked slots, Google auth) |
| File upload with type + size checks | ✅ (avatar, certification) |
| CSRF tokens + login attempt limit | ✅ |
| Friendly errors (no raw crashes) | ✅ |
| 404 page | ✅ |
| Responsive (Bootstrap 5) | ✅ |
| Client-side form checks | ✅ |
| Real business rule (no double-booking) | ✅ |
| Admin dashboard with simple stats & charts | ✅ |
| Dark-mode ready CSS hooks | partial (theme can be extended) |

---

## Tech stack

- **Backend:** PHP 8+ (strict types, OOP classes, PDO prepared statements)
- **Database:** MySQL (7 tables)
- **Authentication:** Session-based email/password (`password_hash`) + Google Identity Services (`google_auth.php`)
- **Frontend:** HTML, Bootstrap 5, Chart.js (admin analytics), vanilla JavaScript (Fetch)
- **No heavy framework** – easy for beginners to read every line

---

## Folder structure

```text
hirehobe/
├── config/config.php              # DB credentials, Google Client ID + constants
├── classes/                       # OOP models (Auth, Service, Booking, Review, …)
├── includes/                      # header, footer, security & helpers
├── api/                           # JSON endpoints used by Fetch
├── assets/css + js                # styles & client-side interactions
├── uploads/                       # avatars & certifications (.htaccess protected)
├── sql/schema.sql                 # full schema + seed data
├── index.php, login.php,          # root pages & Google OAuth handler
│   register.php, google_auth.php
└── README.md, AI_LOG.md

## Quick setup (XAMPP)

1. Copy the `hirehobe` folder into `C:\xampp\htdocs\`.
2. Create a database named `hirehobe` and import `sql/schema.sql` (phpMyAdmin → Import).
3. Open `config/config.php` and verify `DB_NAME`, `BASE_URL` (default `/hirehobe`), and `GOOGLE_CLIENT_ID` if needed.
4. Make sure `uploads/avatars` and `uploads/certifications` are writable.
5. Visit `http://localhost/hirehobe/`.

### Demo accounts (password for all = `password`)

| Email | Role |
|-------|------|
| admin@hirehobe.test | Admin |
| rafiq@hirehobe.test | Helper (plumber) |
| nadia@hirehobe.test | Helper (tutor) |
| sara@hirehobe.test  | Seeker |

### Google Sign-In / Sign-Up (optional)

- Available on both `login.php` and `register.php` via Google Identity Services (`google_auth.php`).
- Uses `GOOGLE_CLIENT_ID` configured in `config/config.php` (no client secret stored in the repository).
- New Google users automatically inherit the role selected on `register.php` (`seeker` or `helper`), while standard email/password login works completely offline.

---

## Key design decisions

1. **No double-booking** – transaction + `FOR UPDATE` + three checks (service slot, helper slot, seeker slot).
2. **Reviews only after completed bookings** – prevents fake ratings.
3. **Rate-limited login** – 5 failures in 15 minutes lock the email/IP.
4. **Real MIME check on uploads** – not just the browser-supplied type, plus `.htaccess` script execution blocking in `uploads/`.
5. **Server-verified Google ID tokens** – `google_auth.php` validates CSRF, audience (`aud`), and verified email status before creating or linking an account.

---

## Advanced features implemented

- Google Sign-In & Sign-Up integration (Google Identity Services)
- File upload validation (MIME + size + random filename + `.htaccess` protection)
- Admin statistics cards & Chart.js visual breakdowns
- CSRF protection on every form & JSON API
- Login attempt rate limiting
- Multiple user roles (`seeker`, `helper`, `admin`)

---

## Licence

MIT – free for learning and portfolio use.
