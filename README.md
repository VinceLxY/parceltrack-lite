# ParcelTrack Lite

Secure parcel tracking system for RapidExpress Sdn. Bhd. — STTCK3033 Secure Software Development group project.

> **Starter kit declaration:** this project starts from the lecturer's ParcelTrack Lite starter kit.
> The first commit (`Initial commit: original lecturer starter kit (unmodified)`) is the untouched kit.
> All later commits are our own changes.

## Stack
PHP 8 · MySQL / MariaDB · PDO (prepared statements) · AdminLTE 3 · Git/GitHub · cloud VM (planned)

## Run locally (XAMPP / Laragon)
1. Copy the folder to `htdocs/parceltrack` (XAMPP) or `www/parceltrack` (Laragon).
2. phpMyAdmin → **Import** → `database/parceltrack.sql` (creates `parceltrack_db`).
3. Copy `config.sample.php` to `config.local.php` and set the database login
   (on XAMPP: `db_user` = `root`, `db_pass` = `''` — local only, never on the server).
4. Open `http://localhost/parceltrack/login.php`.

| Email | Password | Role |
|---|---|---|
| admin@example.com | Admin@2026 | Admin |
| seller@example.com | Seller@2026 | Seller |
| seller2@example.com | Seller2@2026 | Seller |
| rider@example.com | Rider@2026 | Rider |
| rider2@example.com | Rider2@2026 | Rider |

All data is fake (policy P4).

## Structure
```
index.php           front controller: page whitelist + server-side role check
login.php           M1 login        register.php  M1 seller self-registration
logout.php          M1 logout       track.php     M2 public tracking (no login)
pages/              pages loaded through index.php (direct access denied)
  register_parcel.php, my_parcels.php, view_parcel.php      (M2)
  home.php (dashboard), assign_parcels.php, rider_parcels.php (M3)
lib/bootstrap.php   config, PDO, sessions, CSRF, escaping, access control, audit log
database/parceltrack.sql
```

## Module allocation
| Module | Scope |
|---|---|
| M1 Login & User Management | login/logout, seller self-registration, admin creates riders, change password |
| M2 Parcel Registration & Public Tracking | register parcel, random tracking no., own-parcel list/search, public tracking |
| M3 Delivery Update & Admin Dashboard | assign riders, rider's parcels, status update + photo, dashboard |

## Progress (two-week progress check)
**Done**
- Starter kit committed unmodified; survey features removed
- New database: `users`, `parcels`, `status_history`, `audit_log`
- Fixed critical kit flaws: `include $_GET['page']` (now whitelist), open `ajax.php` (removed),
  unrestricted upload code (removed), MD5 passwords (now bcrypt), root DB login in code
  (now `config.local.php` / environment variables), `display_errors` (now logs only)
- M1: secure login/logout, lockout, session regeneration, seller registration (role forced)
- M2: register parcel, random tracking number, my parcels + search, IDOR check, public tracking + rate limit
- M3: admin dashboard by status, assign parcel to rider, rider's assigned list, security log

**Next**
- M1: admin creates/disables rider accounts, change password
- M3: rider status update + proof-of-delivery photo upload (stored outside web root)
- Security test case document; OWASP ZAP scan
- Cloud deployment (HTTPS, dedicated DB user)
