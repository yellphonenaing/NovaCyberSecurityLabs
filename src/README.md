# NovaShop - Web Application Security Testing & Vulnerability Lab

NovaShop is a lightweight, multi-user E-Commerce Web Application built for **Web Application Security Testing, Penetration Testing Labs, and Vulnerability Demonstrations**.

## Tech Stack Overview
- **Frontend**: Pure HTML5, Vanilla JavaScript, and Tailwind CSS (via CDN).
- **Backend**: Native Vanilla PHP (Clean OOP / PDO Architecture).
- **Database**: MySQL (`schema.sql` included with full relational tables and rich seed dataset).
- **Architecture**: Clean separation between customer storefront (`/public/`) and administrative control panel (`/public/admin/`).

---

## Database Reset & Random Credentials Generator

To reset the database and generate fresh random credentials for admin and user accounts:

```bash
# Option 1: PHP CLI Script
php reset_db.php

# Option 2: NPM Script
npm run db:reset
```

The reset script re-imports `schema.sql` and outputs newly generated random passwords for `admin`, `john_doe`, and `alice_smith`.

---

## Local Setup Instructions

### 1. Database Setup (MySQL)
Run the automated reset script or import `schema.sql`:

```bash
php reset_db.php
```

### 2. Configure Database Credentials
Edit `config/database.php` if your local MySQL settings differ:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'novashop');
define('DB_USER', 'root');
define('DB_PASS', 'root'); // Your MySQL password
```

### 3. Launching Local Web Server

```bash
php -S localhost:8001 -t public
# OR
npm run dev
```

- **Customer Storefront**: `http://localhost:8001`
- **Admin Control Panel**: `http://localhost:8001/admin/` (or `http://localhost:8001/admin/login.php`)
