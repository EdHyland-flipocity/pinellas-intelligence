# Pinellas Intelligence Platform

A cross-platform desktop application delivering institutional-grade real estate intelligence for Pinellas County, Florida — built with Electron.

## What's Inside

| Tab | App | Description |
|-----|-----|-------------|
| Market Report | pinellas_report | Post-pandemic price correction — 152K transactions, 7 charts, city intelligence |
| Sales Registry | realestate_tracker | LLC & entity sales registry — 673K owners, 414K parcels |
| Matchmaker | pinellis_matchmaker | 39,250 motivated sellers matched to 8,622 active buyers |
| Flip Tracker | pinellas_fliptracker | 24,534 flip pairs — hold periods, gains, serial flippers |
| Entity Intel | entity_intel | 26,391 entities tracked across 5 counties with timeline history |

## Requirements

- **Node.js** v18+ — https://nodejs.org
- **PHP** v7.4+ with `pdo_mysql` extension
  - Linux: `sudo apt install php php-mysql`
  - macOS: `brew install php`
  - Windows: https://windows.php.net/download/
- **MySQL** database with the `rt_realestate` schema imported

## Quick Start

```bash
chmod +x setup.sh && ./setup.sh
# Configure www/*/includes/db.php with your MySQL credentials
npm start
```

## Database Configuration

Edit all `www/*/includes/db.php` files:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'rt_realestate');
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_mysql_password');
```

## Keyboard Shortcuts

| Shortcut | Action |
|----------|--------|
| Ctrl+1 | Market Report |
| Ctrl+2 | Sales Registry |
| Ctrl+3 | Matchmaker |
| Ctrl+4 | Flip Tracker |
| Ctrl+5 | Entity Intel |
| Ctrl+R | Refresh |

## Part of the Florida Real Estate Intelligence Suite

- [Brevard Intelligence](https://github.com/EdHyland-flipocity/florida-realestate-intelligence)
- [Sarasota Intelligence](https://github.com/EdHyland-flipocity/sarasota-intelligence)
