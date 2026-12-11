
[README.md](https://github.com/user-attachments/files/36214682/README.md)<div align="center">
# HireHobe – Community Help Platform

### Neighbours helping neighbours

A local help platform where **Helpers** list services, **Seekers** book time slots,
and anyone can post an **Urgent Hire** request whenever help is needed.

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-7%20tables-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Fetch%20API-F7DF1E?logo=javascript&logoColor=black)
![Chart.js](https://img.shields.io/badge/Chart.js-analytics-FF6384?logo=chartdotjs&logoColor=white)
![Google](https://img.shields.io/badge/Google-Sign--In-4285F4?logo=google&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

**[Live demo](https://marzanhusn.freedev.app/hirehobe/login.php)** &nbsp;·&nbsp; **[Quick start](#-quick-start)** &nbsp;·&nbsp; **[Features](#-features)** &nbsp;·&nbsp; **[How it works](#-how-it-works)**

</div>

---

## The problem

Finding a trusted plumber, electrician or tutor usually means asking around. Local workers cannot reach nearby customers without paying for ads. When something breaks urgently, people lose time calling unknown numbers.

HireHobe puts both sides in one safe, organised place: a **services marketplace** for everyday help and an **Urgent Hire board** for emergencies.

## Features

| For Seekers | For Helpers | For Admins |
|---|---|---|
| Live search by keyword, category, availability | Post, edit, delete services in 8 categories | Dashboard with Chart.js charts |
| Book fixed daily time slots | Upload a skill certificate (JPG, PNG, PDF) | Totals for users, services, bookings |
| See taken slots before booking | Switch **Available / Busy** instantly | Remove inappropriate services and requests |
| Cancel pending bookings | Confirm, decline or complete bookings | Manage any booking |
| Rate helpers after a completed job | See earnings on the dashboard | Moderate urgent requests |
| Post **Urgent Hire** requests | Send quotes on urgent requests | |

**Also included:** Google Sign-In and Sign-Up, profile photo upload, password change, pagination, light and dark theme, responsive layout, custom 404 page.

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8+ with `strict_types`, object-oriented classes, PDO prepared statements |
| Database | MySQL / MariaDB, 7 tables with foreign keys |
| Frontend | HTML5, custom responsive CSS (design tokens, light/dark), vanilla JavaScript |
| Async | Fetch API (live search, slot check, status toggle, urgent offers) |
| Charts | Chart.js |
| Auth | Sessions, `password_hash()`, Google Identity Services |
| Hosting | InfinityFree (live), XAMPP (local) |

## How it works

```mermaid
flowchart LR
    U[Browser] -->|page request| P[PHP pages]
    U -->|Fetch / Ajax| A[api/ JSON endpoints]
    P --> C[classes: Auth, Service, Booking, Review, UrgentHire]
    A --> C
    C --> D[(MySQL)]
    P --> S[includes/security.php<br/>CSRF, sessions, uploads]
```

### Booking without double-booking

```mermaid
sequenceDiagram
    participant S as Seeker
    participant B as Booking::create()
    participant DB as MySQL
    S->>B: Book service, date, slot
    B->>DB: BEGIN transaction
    B->>DB: Lock helper and seeker rows (FOR UPDATE)
    B->>DB: Slot free? Helper free? Seeker free?
    alt any clash
        B-->>S: Friendly error, nothing saved
    else all clear
        B->>DB: INSERT booking (pending)
        B->>DB: COMMIT
        B-->>S: Booking created
    end
```

Two people pressing **Book** at the same second are handled one after the other, so a slot can never be sold twice. Cancelled bookings stay in the history.

## Database

```mermaid
erDiagram
    users ||--o{ services : offers
    users ||--o{ bookings : makes
    services ||--o{ bookings : receives
    bookings ||--o| reviews : "rated by"
    users ||--o{ urgent_requests : posts
    urgent_requests ||--o{ urgent_replies : receives
    users ||--o{ urgent_replies : writes
```

`login_attempts` stores failed logins for rate limiting.

## Security

| Protection | How |
|---|---|
| Passwords | `password_hash()` / `password_verify()` |
| SQL injection | PDO prepared statements everywhere |
| XSS | All output escaped with `e()` (`htmlspecialchars`) |
| CSRF | Hidden token in every form and `X-CSRF-Token` header for Ajax |
| Brute force | 5 failed logins within 15 minutes lock that email/IP |
| Uploads | 2 MB limit, real MIME check with `finfo`, random file names, PHP blocked in `uploads/` |
| Sessions | HttpOnly, SameSite=Lax, Secure on HTTPS, id regenerated at login |
| Google Sign-In | Server checks audience, issuer, expiry and verified email |
| Roles | Seeker, Helper, Admin checked on every protected page and action |

## Quick start

**XAMPP (Windows)**

1. Copy the folder to `C:\xampp\htdocs\hirehobe`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin → **Import** → choose `sql/schema.sql` → **Go**.
4. Open `config/config.php` and check `DB_*` values and `GOOGLE_CLIENT_ID` (optional).
5. Make `uploads/avatars` and `uploads/certifications` writable.
6. Visit **http://localhost/hirehobe/**.

No Apache? Run `php -S localhost:8000` inside the project folder.

**Free hosting (InfinityFree)**: upload the files to `htdocs`, import `sql/schema.sql` into the database from your control panel (delete the `CREATE DATABASE` and `USE` lines first), then put the host's database values in `config/config.php`.

> GitHub only stores the code. It cannot run PHP, so the app runs on localhost or on a PHP host.

### Demo accounts

Password for all: `password` (change them on any public site).

| Email | Role |
|---|---|
| `admin@hirehobe.test` | Admin |
| `rafiq@hirehobe.test` | Helper (plumber) |
| `nadia@hirehobe.test` | Helper (tutor) |
| `sara@hirehobe.test` | Seeker |

## Project structure

```text
hirehobe/
├── index.php  login.php  register.php  logout.php  google_auth.php
├── dashboard.php  profile.php  404.php
├── service_detail.php  service_form.php  urgent_hire.php
├── config/config.php          settings, constants, autoloader
├── classes/                   Database, Auth, User, Service, Booking, Review, UrgentHire
├── includes/                  header, footer, security helpers, service grid
├── api/                       JSON endpoints (search, booked slots, status toggle, urgent reply)
├── assets/                    css/style.css, js/app.js
├── sql/schema.sql             tables + demo data
├── uploads/                   avatars and certifications (script execution blocked)
└── README.md  AI_LOG.md  setup.md
```


## AI usage

AI assistance is documented honestly in [`AI_LOG.md`](AI_LOG.md).

## Author

**Marzan Husain** · SWE 7th batch · Metropolitan University, Sylhet  
Course project for **SWE-322 Web Programming Practice Lab**.

## License

MIT, free for educational and portfolio use.
