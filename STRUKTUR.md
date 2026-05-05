# Struktur Project SI-UDHERO (Simplified)

## Overview
Struktur project telah disederhanakan untuk meningkatkan readability, maintainability, dan ease of deployment. Berikut adalah layout direktori dan penjelasan setiap komponen.

## Directory Structure

```
si-udhero/
├── auth/                          # Autentikasi & Session
│   ├── login.php                  # Halaman login (tanpa auth check)
│   └── logout.php                 # Logout handler
│
├── pages/                         # Semua halaman aplikasi
│   ├── dashboard.php              # Dashboard utama
│   ├── items.php                  # Data barang/inventory
│   ├── sales.php                  # Penjualan
│   └── reports.php                # Laporan
│
├── includes/                      # Shared libraries & layouts
│   ├── bootstrap.php              # Session & config loader
│   ├── layout/
│   │   ├── header.php             # HTML head + navigation sidebar
│   │   └── footer.php             # HTML close + JavaScript
│   └── partials/
│       ├── sidebar.php            # Sidebar navigation menu
│       └── topbar.php             # Top navigation bar
│
├── style/                         # CSS & JavaScript assets
│   ├── css/
│   │   └── style.css              # Custom stylesheet
│   └── js/
│       └── app.js                 # Custom JavaScript
│
├── config.php                     # Database & APP_URL config (root level)
├── index.php                      # Entry point → redirect ke auth/login.php
├── database.sql                   # Database schema
├── README.md                      # Project documentation
└── prd.md                         # Product requirements

```

## File Descriptions

### Entry Points
- **index.php** — Redirect ke `/auth/login.php` menggunakan `APP_URL` constant
- **auth/login.php** — Login form dengan session management (no layout wrapper)
- **auth/logout.php** — Session cleanup + redirect ke login

### Pages
Setiap halaman di `pages/` menggunakan layout wrapper:
```php
require_once __DIR__ . '/../includes/header.php';
// ... page content ...
require_once __DIR__ . '/../includes/footer.php';
```

### Configuration
- **config.php** (root level) — Database constants, APP_URL, helper functions
- **includes/bootstrap.php** — Loads config.php + starts secure session

### Layout System
- **includes/layout/header.php** — Loads Bootstrap CSS, FontAwesome, custom CSS; checks auth
- **includes/layout/footer.php** — Loads Bootstrap JS, FontAwesome JS, custom JS; closes HTML
- **includes/partials/sidebar.php** — Navigation menu (links to pages/)
- **includes/partials/topbar.php** — User greeting + logout button

### Assets
- **style/css/style.css** — Custom CSS (Bootstrap + Font Awesome CDN included in header)
- **style/js/app.js** — Custom JavaScript

## Key Changes from Old Structure

| Old Path | New Path | Notes |
|----------|----------|-------|
| `login.php` | `auth/login.php` | Login page (custom HTML, no layout wrapper) |
| `logout.php` | `auth/logout.php` | Logout handler |
| `dashboard.php` | `pages/dashboard.php` | Dashboard page |
| `items.php` | `pages/items.php` | Items page |
| `sales.php` | `pages/sales.php` | Sales page |
| `reports.php` | `pages/reports.php` | Reports page |
| `includes/config.php` | `config.php` (root) | Moved to root for easier access |
| `assets/` | `style/` | Renamed for clarity |
| `modules/*` | Removed | Flattened into auth/ and pages/ |

## Relative Path Updates

All `require_once` statements now use relative paths from new file locations:

### In pages/
```php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';
```

### In auth/login.php
```php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/bootstrap.php';
```

### In includes/bootstrap.php
```php
require_once __DIR__ . '/../config.php';
```

## Asset Loading

CSS & JS are loaded via `APP_URL` constant:
- CSS: `<?php echo APP_URL; ?>/style/css/style.css`
- JS: `<?php echo APP_URL; ?>/style/js/app.js`

`APP_URL` defined in `config.php`:
```php
define('APP_URL', '/si-udhero');
```

## Session Management

- Login sets `$_SESSION['user_id']`, `$_SESSION['role']`, `$_SESSION['username']`
- Auth check in `includes/layout/header.php` redirects unlogged users to `/auth/login.php`
- Logout in `auth/logout.php` clears session + redirects to login

## Navigation Links

All navigation links in sidebar and topbar use `APP_URL`:
- `<?php echo APP_URL; ?>/pages/dashboard.php`
- `<?php echo APP_URL; ?>/auth/logout.php`

## Testing

1. **Access root**: `http://localhost/si-udhero/` → redirects to `/auth/login.php`
2. **Login**: Enter any username/password → sets session → redirects to `/pages/dashboard.php`
3. **Navigate**: Click menu items to access different pages
4. **Logout**: Click logout button → clears session → redirects to `/auth/login.php`
5. **Protected pages**: Direct access to `pages/*.php` without login redirects to login

## Helper Functions (config.php)

- `get_db_connection()` — MySQL connection
- `start_secure_session()` — Session initialization
- `is_logged_in()` — Check if user is authenticated
- `is_admin()` — Check if user is admin role
- `redirect($url, $msg, $type)` — Redirect with optional flash message
- `show_flash_message()` — Display flash messages on pages
