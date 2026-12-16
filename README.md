# Virtual Study Groups and Social Learning Platform

A PHP + MySQL web application for virtual study groups: real authentication,
direct messaging, class registration, and collaborative tools.

## Features

- **Accounts** — signup, login, logout (real session destruction), idle timeout,
  "remember me" persistent login, forgot/reset password via emailed token.
- **Direct messaging** — DB-backed conversations between registered users
  (`direct_messaging.php`), with client-side contact search and live polling.
- **Interactive classes** — register for Engineering Mathematics 3,
  Introduction To Python, or Electronics 2; registrations are stored in the
  database and shown back as state (`interactive_classes.php`).
- **Collaborative tools / Social integration** — static pages behind the login
  guard (`collaborative_tools.php`, `social_integration.php`).

## Requirements

- PHP 8.0+ with the `mysqli` extension
- MySQL 5.7+ / MariaDB 10.3+
- A web server (Apache, nginx + php-fpm, or `php -S` for local dev)

## Setup

1. **Import the schema** (creates the `studySystem` database and all tables):

   ```bash
   mysql -u root -p < schema.sql
   ```

2. **Create your local config** from the template, then edit credentials:

   ```bash
   cp config.example.php config.php
   ```

   `config.php` is gitignored. Alternatively set environment variables —
   `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` — which take precedence.

3. **Serve the app** from the repository root:

   ```bash
   php -S 0.0.0.0:8000
   ```

   Then open `http://localhost:8000/login.php`.

## Tests

A dependency-free test runner covers input validation and the security
helpers (escaping, CSRF, flash messages):

```bash
php tests/run.php
```

Exit code is `0` only when every test passes.

## Security notes

- Prepared statements everywhere; passwords hashed with `password_hash()`
  (bcrypt/argon2 via `PASSWORD_DEFAULT`).
- `session_regenerate_id(true)` on login; hardened session cookies
  (HttpOnly, SameSite=Lax, Strict Mode); 30-minute idle timeout.
- CSRF tokens on every state-changing form (`csrf_field()` / `verify_csrf()`).
- All user output escaped through `e()` (HTML-entitled).
- Generic login/signup error messages (no user enumeration), per-IP login
  rate limiting (5 attempts / 15 minutes via `login_attempts`).
- Password reset tokens stored only as SHA-256 hashes, single-use, 1-hour TTL.
- Password reset emails use PHP `mail()`; if mail is not configured the reset
  link is written to the server error log instead (see `error_log`).

## Project layout

```
auth.php               session, CSRF, flash, auth guards (include first)
validation.php         pure input validators + class allow-list
db.php                 mysqli connection (env vars or config.php)
config.example.php     config template → copy to config.php
schema.sql             full database schema
logout.php             real logout (clears remember-me, destroys session)
login.php / signup.php authentication pages (CSRF, flash, sticky input)
forgot_password.php / reset_password.php   password reset flow
dashboard.php          feature hub (requires login)
direct_messaging.php   DB-backed messaging
interactive_classes.php class registration (AJAX + server endpoint)
register_class.php     registration endpoint (CSRF + allow-list)
collaborative_tools.php / social_integration.php   guarded static pages
login.html / signup.html                       redirects to the .php pages
direct_messanging.php / social_intergration.php   redirects (typo'd old names)
assets/style.css       shared styles
tests/                 php tests/run.php
```

## Legacy file names

`direct_messanging.php` and `social_intergration.php` (original typos) remain
as redirect stubs so old bookmarks keep working; the canonical names are
`direct_messaging.php` and `social_integration.php`.
