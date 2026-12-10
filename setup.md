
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
