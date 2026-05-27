# Internship Project — Register / Login / Profile

## Tech Stack
| Layer     | Technology                        |
|-----------|-----------------------------------|
| Frontend  | HTML5, Bootstrap 5, jQuery AJAX   |
| Backend   | PHP 8+                            |
| Auth DB   | MySQL (prepared statements only)  |
| Profile   | MongoDB                           |
| Sessions  | Redis (backend) + localStorage (browser) |

---

## Folder Structure
```
project/
├── assets/              # Images / icons
├── css/
│   └── style.css        # Global custom styles
├── js/
│   ├── register.js
│   ├── login.js
│   └── profile.js
├── php/
│   ├── config.php       # DB connection helpers
│   ├── register.php
│   ├── login.php
│   └── profile.php
├── index.html
├── register.html
├── login.html
├── profile.html
└── mysql_setup.sql
```

---

## Prerequisites
- PHP 8.0+ with extensions: `mysqli`, `mongodb`, `redis`
- MySQL 8+
- MongoDB 6+ with PHP driver (`mongodb/mongodb` via Composer)
- Redis 7+
- A local web server (Apache / Nginx) or `php -S localhost:8000`

---

## Setup Steps

### 1. MySQL
```bash
mysql -u root -p < mysql_setup.sql
```

### 2. MongoDB
No schema setup needed — collections are created automatically on first write.

### 3. Redis
Ensure Redis is running:
```bash
redis-server
```

### 4. PHP MongoDB Driver
Install via Composer in the `php/` directory (or project root):
```bash
composer require mongodb/mongodb
```
Then add to `config.php` (already included if you use the bundled autoloader):
```php
require_once __DIR__ . '/../vendor/autoload.php';
```

### 5. Run
```bash
# From the project root
php -S localhost:8000
```
Open `http://localhost:8000` in your browser.

---

## Flow
```
Register (register.html)
  └─► POST php/register.php  → MySQL INSERT (prepared stmt)
          ↓ success
Login (login.html)
  └─► POST php/login.php     → MySQL SELECT + password_verify
                              → Redis SETEX session:<token> (1h TTL)
                              → localStorage.setItem(session_token, …)
          ↓ success
Profile (profile.html)
  └─► GET  php/profile.php   → Redis validates token
                              → MySQL  → name, email
                              → MongoDB → age, dob, contact, address, gender
  └─► POST php/profile.php   → Redis validates token
                              → MySQL UPDATE name
                              → MongoDB UPSERT profile doc
Logout
  └─► DELETE php/login.php   → Redis DEL session:<token>
                              → localStorage.clear()
```

---

## Key Requirements Met
- ✅ HTML / CSS / JS / PHP in separate files — no co-existing code
- ✅ jQuery AJAX only — zero HTML form submissions
- ✅ Bootstrap 5 for responsive layout
- ✅ MySQL for registration data (prepared statements only)
- ✅ MongoDB for profile details
- ✅ Redis for backend session storage
- ✅ Browser `localStorage` for client-side session (no PHP session)
