# HireHobe – Community Help Platform

**HireHobe** is a local service marketplace where:

- **Helpers** list skills (plumbing, tutoring, electrical, …)
- **Seekers** search, filter, and book time slots
- Anyone can post an **Urgent Hire** request when they need help right now

It solves a real neighbourhood problem: finding trusted, nearby help quickly without calling random numbers or waiting days for a platform response.

Built as a final-year / course web-app project with **plain PHP (OOP) + MySQL + Bootstrap 5 + Fetch API**.

---

## Features that match the course checklist

| Requirement | Status |
|-------------|--------|
| Signup / Login / Logout (hashed passwords) | ✅ |
| Profile (edit info + change password) | ✅ |
| Protected pages (require_login) | ✅ |
| Roles (seeker / helper / admin) | ✅ |
| CRUD on main data (services, bookings, urgent requests) | ✅ |
| Search + filter | ✅ |
| Pagination | ✅ |
| Fetch (Ajax) action with loading state | ✅ (toggle status, load booked slots) |
| File upload with type + size checks | ✅ (avatar, certification) |
| CSRF tokens + login attempt limit | ✅ |
| Friendly errors (no raw crashes) | ✅ |
| 404 page | ✅ |
| Responsive (Bootstrap 5) | ✅ |
| Client-side form checks | ✅ |
| Real business rule (no double-booking) | ✅ |
| Admin dashboard with simple stats | ✅ |
| Dark-mode ready CSS hooks | partial (theme can be extended) |

---

## Tech stack

- **Backend:** PHP 8+ (strict types, OOP classes, PDO prepared statements)
- **Database:** MySQL (7 tables)
- **Frontend:** HTML, Bootstrap 5, vanilla JavaScript (Fetch)
- **No heavy framework** – easy for beginners to read every line

---

## Folder structure

```
hirehobe/
├── config/config.php          # DB credentials + constants
├── classes/                   # OOP models (Auth, Service, Booking, …)
├── includes/                  # header, footer, helpers
├── api/                       # JSON endpoints used by Fetch
├── assets/css + js
├── uploads/                   # avatars & certifications (gitignored files)
├── sql/schema.sql             # full schema + seed data
├── index.php, login.php, …    # pages
├── README.md, SETUP.md, AI_LOG.md
```

---

## Quick setup (XAMPP)

1. Copy the `hirehobe` folder into `htdocs`.
2. Create a database and import `sql/schema.sql` (phpMyAdmin → Import).
3. Open `config/config.php` and set `BASE_URL` if needed (default `/hirehobe`).
4. Make sure `uploads/avatars` and `uploads/certifications` are writable.
5. Visit `http://localhost/hirehobe/`.

**Demo accounts** (password for all = `password`):

| Email | Role |
|-------|------|
| admin@hirehobe.test | Admin |
| rafiq@hirehobe.test | Helper (plumber) |
| nadia@hirehobe.test | Helper (tutor) |
| sara@hirehobe.test  | Seeker |

See **SETUP.md** for more detail and a Docker alternative.

---

## Key design decisions

1. **No double-booking** – transaction + `FOR UPDATE` + three checks (service slot, helper slot, seeker slot).
2. **Reviews only after completed bookings** – prevents fake ratings.
3. **Rate-limited login** – 5 failures in 15 minutes lock the email/IP.
4. **Real MIME check on uploads** – not just the browser-supplied type.

---

## Advanced features implemented

- File upload validation (MIME + size + random filename)
- Admin statistics cards
- CSRF on every form + JSON APIs
- Login attempt limiting
- Multiple roles beyond user/admin

---

## Licence

MIT – free for learning and portfolio use.
