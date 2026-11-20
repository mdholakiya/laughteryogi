# Laughter Yogi website

PHP 8.3 + MySQL, hosted on Hostinger.

```
backend/      Server code: core (DB, sessions, login), services (payments, email, OTP, uploads), repositories (database queries)
frontend/     Page templates (HTML), rendered by PHP: layouts, public, student, admin, marketing
db/           Database structure (schema.sql) and old dumps
public_html/  The only folder visitors can open: page files, CSS/JS, images, uploads
tests/        Automatic tests (php tests/run.php)
dev/          Local dev server router
.env          Passwords and keys (never commit)
```

## Run locally

```
php -S localhost:8000 -t public_html dev/router.php
```

## Deploy

Upload `backend/`, `frontend/` and `public_html/` (keep the server's `public_html/uploads/` and `.env`).
