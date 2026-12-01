# ParcelTrack Lite

Secure parcel tracking system for RapidExpress Sdn. Bhd. — STTCK3033 Secure Software Development group project.

> **Starter kit declaration:** this project starts from the lecturer's ParcelTrack Lite starter kit.
> The first commit (`Initial commit: original lecturer starter kit (unmodified)`) is the untouched kit.
> All later commits are our own changes.

## Stack
PHP 8 · MySQL / MariaDB · PDO (prepared statements) · AdminLTE 3 · Git/GitHub · Ubuntu cloud VM (see `docs/DEPLOYMENT.md`)

## Run locally (XAMPP)
1. Copy the folder to `C:\xampp\htdocs\parceltrack-lite`.
2. phpMyAdmin → **Import** → `database/parceltrack.sql` (creates `parceltrack_db`; re-import to reset the demo data).
3. Copy `config.sample.php` to `config.local.php` and set the database login
   (XAMPP: `db_user` = `root`, `db_pass` = `''` — local only, never on the server).
4. Open `http://localhost/parceltrack-lite/login.php`.

Proof-of-delivery photos are saved **outside the web root**: by default `C:\xampp\parceltrack_uploads`
(created automatically). Change it with `upload_dir` in `config.local.php`.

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
index.php            front controller: page whitelist + server-side role check + forced password change
login.php            M1 login              register.php   M1 seller self-registration
logout.php           M1 logout             track.php      M2 public tracking (no login)
photo.php            M3 serves proof-of-delivery photos (ownership checked)
pages/               pages loaded through index.php (direct access denied)
  manage_users.php, change_password.php                       (M1)
  register_parcel.php, my_parcels.php, view_parcel.php        (M2)
  home.php (dashboard), assign_parcels.php, rider_parcels.php,
  update_status.php (status + photo upload)                   (M3)
  audit_log.php        security log viewer (Admin, P5)
lib/bootstrap.php    config, PDO, sessions, CSRF, escaping, access control, audit log, password rule
maintenance/         anonymise_old_parcels.php (P3, command line / cron only)
database/parceltrack.sql
docs/                ERD, deployment guide, security test cases
```

## Modules and security controls
| Module | Functions | Key controls |
|---|---|---|
| M1 Login & User Management | login/logout (3 roles), seller self-registration, Admin creates riders, enable/disable/unlock accounts, change password | prepared statements; bcrypt; lockout after 5 failures; session regenerated on login and destroyed on logout; role checked on server; disabled users logged out at once; logins logged without passwords |
| M2 Parcel Registration & Public Tracking | register parcel, random tracking no., own-parcel list/search, parcel details, public tracking | prepared statements; output encoding; ownership check on every parcel ID; `random_bytes` tracking numbers; server-side validation; tracking page shows status only; 10 lookups/min rate limit |
| M3 Delivery Update & Admin Dashboard | assign parcels to riders, rider's assigned parcels, status update with JPG/PNG photo, admin dashboard by status | rider can only update assigned parcels; valid status transitions only; upload: 2 MB, extension, real content (finfo + getimagesize), re-encoded, random name, stored outside web root, served by `photo.php`; status changes logged with user and time |

## Policies
- **P1** least privilege: server-side role and ownership checks; Admin disables leavers (effective immediately)
- **P2** passwords ≥ 10 characters, bcrypt, temporary rider passwords must be changed at first login
- **P3** tracking page hides personal data; no export feature; `maintenance/anonymise_old_parcels.php` removes recipient data and photos 12 months after delivery
- **P4** no credentials in code (`config.local.php` / environment variables, git-ignored); fake data only; generic error messages, details in `logs/app.log`
- **P5** `audit_log` table: logins, failed logins, lockouts, password changes, account changes, assignments, status changes, rejected uploads, denied access — never passwords or addresses

## Security testing
`docs/` contains the security test case document (51 test cases, input / expected / actual / owner).
