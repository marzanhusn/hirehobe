# HireHobe – Community Help Platform

**HireHobe** is a local service marketplace where:

- **Helpers** list skills (plumbing, tutoring, electrical, etc.)
- **Seekers** search, filter, and book time slots
- Anyone can post an **Urgent Hire** request when they need immediate assistance

It solves a common neighborhood challenge: finding trusted, nearby help quickly without calling random numbers or waiting days for a platform response.

Built as a final-year / course web application project using **plain PHP (OOP) + MySQL + Bootstrap 5 + Fetch API + Google Identity Services**.

---

## Course Checklist & Implementation Status

| Requirement | Status |
|-------------|--------|
| Signup / Login / Logout (hashed passwords + Google Sign-In) | Implemented |
| Profile management (edit info + change password) | Implemented |
| Protected pages (`require_login`) | Implemented |
| Role-based access control (`seeker` / `helper` / `admin`) | Implemented |
| Full CRUD on core entities (services, bookings, urgent requests) | Implemented |
| Search and category/location filtering | Implemented |
| Pagination | Implemented |
| Fetch (AJAX) actions with loading states (status toggles, booked slots, Google auth) | Implemented |
| File uploads with MIME type and size validation (avatars, certifications) | Implemented |
| CSRF protection tokens and login attempt rate limiting | Implemented |
| Graceful error handling (custom error handlers, no raw stack traces) | Implemented |
| Custom 404 error page | Implemented |
| Responsive layout (Bootstrap 5) | Implemented |
| Client-side form validation | Implemented |
| Business logic enforcement (concurrent double-booking prevention) | Implemented |
| Admin dashboard with summary metrics and visual charts | Implemented |
| Dark-mode ready CSS hooks | Partial (extensible theme variables) |

---

## Tech Stack

- **Backend:** PHP 8+ (strict types, OOP classes, PDO prepared statements)
- **Database:** MySQL (7 normalized tables)
- **Authentication:** Session-based email/password (`password_hash`) + Google Identity Services (`google_auth.php`)
- **Frontend:** HTML5, Bootstrap 5, Chart.js (admin analytics), vanilla JavaScript (Fetch API)
- **Architecture:** Framework-free modular structure for clarity and maintainability

---

## Folder Structure

```text
hirehobe/
├── config/config.php              # DB credentials, Google Client ID, and constants
├── classes/                       # OOP models (Auth, Service, Booking, Review, etc.)
├── includes/                      # Shared header, footer, security, and helpers
├── api/                           # JSON endpoints consumed by Fetch API
├── assets/                        # Custom CSS and client-side JavaScript
├── uploads/                       # Avatars and certifications (.htaccess protected)
├── sql/schema.sql                 # Full database schema and seed data
├── index.php, login.php,          # Root pages and Google OAuth handler
│   register.php, google_auth.php
└── README.md, AI_LOG.md
```

---

## Quick Setup (XAMPP)

1. Copy the `hirehobe` folder into `C:\xampp\htdocs\`.
2. Create a MySQL database named `hirehobe` and import `sql/schema.sql` (phpMyAdmin → Import).
3. Open `config/config.php` and verify `DB_NAME`, `BASE_URL` (default `/hirehobe`), and `GOOGLE_CLIENT_ID` if needed.
4. Ensure `uploads/avatars` and `uploads/certifications` have write permissions.
5. Open `http://localhost/hirehobe/` in your browser.

### Demo Accounts (Password for all: `password`)

| Email | Role |
|-------|------|
| admin@hirehobe.test | Admin |
| rafiq@hirehobe.test | Helper (Plumber) |
| nadia@hirehobe.test | Helper (Tutor) |
| sara@hirehobe.test  | Seeker |

### Google Sign-In / Sign-Up (Optional)

- Available on both `login.php` and `register.php` via Google Identity Services (`google_auth.php`).
- Uses `GOOGLE_CLIENT_ID` configured in `config/config.php` (no client secret is stored in the repository).
- New Google users automatically inherit the role selected on `register.php` (`seeker` or `helper`), while standard email/password authentication works completely offline.

---

## Key Design Decisions

1. **Double-Booking Prevention** – Uses database transactions with `SELECT ... FOR UPDATE` row locking alongside three validation checks (service slot, helper availability, and seeker schedule).
2. **Verified Reviews** – Reviews are restricted to completed bookings to prevent unverified ratings.
3. **Brute-Force Protection** – Five failed login attempts within 15 minutes temporarily lock authentication for that email/IP.
4. **Strict Upload Validation** – Verifies actual file MIME types via `finfo` rather than relying solely on browser headers, paired with `.htaccess` script execution restrictions in `uploads/`.
5. **Server-Side Google Token Verification** – `google_auth.php` validates CSRF tokens, token audience (`aud`), and verified email status before creating or linking a user account.

---

## Security & Advanced Features

- Google Sign-In and Sign-Up integration (Google Identity Services)
- File upload sanitization (real MIME inspection, file size caps, randomized filenames, `.htaccess` execution block)
- Admin analytics dashboard with summary metrics and Chart.js visualizations
- CSRF protection across all HTML forms and JSON API endpoints
- Login attempt rate limiting
- Multi-role authorization (`seeker`, `helper`, `admin`)

---

## License

MIT – Free for educational and portfolio use.
