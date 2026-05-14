# MeToAI — Developer Internship Submission
### GUVI Internship Problem Statement: Register → Login → Profile

---

## 📁 Folder Structure

```
project/
├── assets/                  # Static assets (images, icons, etc.)
├── css/
│   └── style.css            # Global stylesheet (dark AI theme)
├── js/
│   ├── register.js          # Registration logic (jQuery AJAX)
│   ├── login.js             # Login logic + localStorage session
│   └── profile.js           # Profile load/edit/update/logout
├── php/
│   ├── db_config.php        # DB credentials (MySQL, Redis, MongoDB)
│   ├── register.php         # Registration endpoint (MySQL)
│   ├── login.php            # Login + Redis session endpoint
│   └── profile.php          # Profile CRUD (MongoDB + MySQL)
├── index.html               # Landing page
├── register.html            # Registration page
├── login.html               # Login page
├── profile.html             # Profile page (protected)
├── setup.sql                # MySQL DB setup script
└── README.md                # This file
```

---

## ✅ Requirements Checklist

| Requirement | Implementation |
|---|---|
| HTML, CSS, JS, PHP in separate files | ✅ Each in own file, no co-existing code |
| jQuery AJAX only (no form submission) | ✅ All `$.ajax()` calls, no `<form>` submit |
| Bootstrap responsive design | ✅ Bootstrap 5 grid + components |
| MySQL for registration data | ✅ `register.php` stores in MySQL |
| MongoDB for profile details | ✅ `profile.php` stores extended profile in MongoDB |
| MySQL prepared statements only | ✅ All queries use `$mysqli->prepare()` |
| localStorage for session (no PHP session) | ✅ Token stored via `localStorage.setItem()` |
| Redis for backend session storage | ✅ `login.php` stores token in Redis with `setex()` |

---

## 🚀 Setup Instructions

### Prerequisites
- PHP 8.1+ with extensions: `mysqli`, `redis`, `mongodb`
- MySQL 8.0+
- Redis Server
- MongoDB 6.0+ with PHP MongoDB driver
- A local web server (XAMPP / Laragon / Apache / Nginx)

---

### Step 1 — MySQL Setup

```bash
mysql -u root -p < setup.sql
```

Or manually in MySQL Workbench:
```sql
CREATE DATABASE metoai_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE metoai_db;
-- The users table is auto-created by register.php on first registration
```

---

### Step 2 — Redis Setup

**Linux/Mac:**
```bash
sudo apt install redis-server  # Ubuntu
brew install redis             # macOS
redis-server                   # Start Redis
```

**Windows:**
Download from https://github.com/microsoftarchive/redis/releases  
Run `redis-server.exe`

---

### Step 3 — MongoDB Setup

**Linux/Mac:**
```bash
# Ubuntu
sudo apt install mongodb
sudo systemctl start mongodb

# macOS
brew tap mongodb/brew
brew install mongodb-community
brew services start mongodb-community
```

**Install PHP MongoDB Driver:**
```bash
pecl install mongodb
# Add to php.ini: extension=mongodb.so
```

---

### Step 4 — Configure Credentials

Edit `php/db_config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_mysql_password');
define('DB_NAME', 'metoai_db');

define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', 6379);
define('REDIS_PASS', '');     // empty if no auth

define('MONGO_HOST', '127.0.0.1');
define('MONGO_PORT', '27017');
define('MONGO_DB',   'metoai');
```

---

### Step 5 — Run the Project

**XAMPP:** Copy the `project/` folder to `htdocs/metoai/`
Visit: `http://localhost/metoai/`

**PHP Built-in server (dev only):**
```bash
cd project/
php -S localhost:8000
```
Visit: `http://localhost:8000/`

---

## 🔄 Application Flow

```
index.html
    ↓
register.html → [jQuery AJAX POST] → php/register.php
                                           ↓
                                    MySQL: INSERT users
                                           ↓
                                    JSON response → redirect to login.html
    ↓
login.html → [jQuery AJAX POST] → php/login.php
                                       ↓
                               MySQL: SELECT + verify password
                                       ↓
                               Redis: SETEX token (24h)
                                       ↓
                               JSON {token, user_id, ...}
                                       ↓
                           localStorage.setItem('metoai_token', token)
    ↓
profile.html → [jQuery AJAX GET]  → php/profile.php
                                         ↓
                                  Redis: validate token
                                         ↓
                                  MySQL: SELECT name, email
                                         ↓
                                  MongoDB: SELECT age, dob, contact, ...
                                         ↓
                                  JSON profile → render

             → [jQuery AJAX POST] → php/profile.php
                                         ↓
                                  Redis: validate token
                                         ↓
                                  MySQL: UPDATE name
                                         ↓
                                  MongoDB: UPSERT extended profile
```

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Frontend Structure | HTML5 |
| Styling | CSS3 + Bootstrap 5 |
| Frontend Logic | Vanilla JS + jQuery 3.7 |
| Backend | PHP 8.1 |
| Auth Session (Backend) | Redis |
| Auth Session (Frontend) | Browser localStorage |
| User Credentials | MySQL 8 (prepared statements) |
| User Profile Details | MongoDB 6 |

---

## 🎨 Design Notes

- **Theme**: Dark futuristic / Neural Network AI aesthetic
- **Fonts**: Orbitron (display) + Rajdhani (body) — Google Fonts
- **Color palette**: Deep navy backgrounds, cyan/blue/purple accents
- **Animations**: Card reveal on load, spinning avatar border, pulsing status dot
- **Responsive**: Bootstrap grid, tested on mobile/tablet/desktop

---

*Built for GUVI Developer Internship 2024*
