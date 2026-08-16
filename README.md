# PassVault — Password Manager
### University Semester Project · PHP + MySQL + HTML/CSS/JS

---

## Table of Contents
1. [Project Overview](#project-overview)
2. [Features](#features)
3. [Project Structure](#project-structure)
4. [Database Design (ERD)](#database-design-erd)
5. [UML Use Case Diagram](#uml-use-case-diagram)
6. [Security Architecture](#security-architecture)
7. [How to Run Locally](#how-to-run-locally)
8. [API Reference](#api-reference)
9. [Technology Stack](#technology-stack)

---

## Project Overview

PassVault is a full-stack web application that allows users to securely store and manage their passwords. Each user's master account password is hashed with bcrypt, and every saved password is encrypted with AES-256-CBC before being stored in a MySQL database. The frontend is built with vanilla HTML, CSS, and JavaScript (no frameworks) and communicates with a PHP backend through a JSON REST API.

---

## Features

| Feature | Details |
|---|---|
| User Registration & Login | Email + username, bcrypt-hashed master password |
| AES-256-CBC Encryption | Every saved password encrypted with a unique random IV |
| Dashboard | Stats cards, searchable list, category filter |
| Add / Edit / Delete Passwords | Full CRUD via modal forms |
| Reveal & Copy | Decrypt and display/copy password on demand |
| Password Generator | Configurable length, character sets, crypto-random |
| Password Strength Meter | Live 5-bar heuristic meter (length + complexity) |
| Profile Page | View account info, change master password |
| Responsive UI | Works on desktop and mobile |
| Security Headers | X-Frame-Options, CSP, XSS-Protection via .htaccess |

---

## Project Structure

password_manager/
│
├── index.php                  # Front controller (redirect to login/dashboard)
├── .htaccess                  # Apache config, security headers, directory protection
├── config.php                 # MySQL connection (mysqli) + database credentials
├── database.sql               # SQL schema for the database
├── README.md                  # This file
│
├── includes/                  # Server-side shared code (NOT web-accessible)
│   ├── auth.php               # Session, register, login, logout helpers
│   └── crypto.php             # AES-256-CBC encrypt/decrypt helpers
│
├── api/                       # JSON REST endpoints
│   ├── auth.php               # POST: register | login | logout | change_password
│   ├── passwords.php          # GET: list entries | POST: add | edit | delete | reveal
│   └── stats.php              # GET: aggregate stats (total, weak, strong, categories)
│
├── pages/                     # HTML pages (PHP-rendered)
│   ├── login.php              # Login form
│   ├── register.php           # Registration form + strength meter
│   ├── dashboard.php          # Main vault UI (protected)
│   └── profile.php            # Account info + change password (protected)
│
└── assets/
    ├── css/
    │   └── style.css          # Full dark-theme stylesheet
    └── js/
        ├── app.js             # Dashboard: CRUD, generator, strength, toasts
        └── auth.js            # Login/register form logic + visibility toggle

---

## Database Design (ERD)

### Entities and Attributes

**users**
| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK, AUTO_INCREMENT) | Unique user ID |
| username | VARCHAR(50) UNIQUE NOT NULL | Display name |
| email | VARCHAR(100) UNIQUE NOT NULL | Login email |
| password_hash | VARCHAR(255) NOT NULL | bcrypt hash of master password |
| created_at | TIMESTAMP | Account creation date |

**password_entries**
| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK, AUTO_INCREMENT) | Unique entry ID |
| user_id | INT (FK → users.id) | Owning user |
| site_name | VARCHAR(255) NOT NULL | Website/app name |
| site_url | VARCHAR(255) | URL (optional) |
| username_field | VARCHAR(255) | Login name for that site |
| encrypted_password | TEXT NOT NULL | AES-256-CBC encrypted (base64) |
| iv | VARCHAR(64) NOT NULL | Random IV (base64) |
| notes | TEXT | Optional notes |
| category | VARCHAR(50) DEFAULT 'General' | Category grouping |
| strength_score | INT DEFAULT 0 | 0 (very weak) to 4 (very strong) |
| created_at | TIMESTAMP | Entry creation date |
| updated_at | TIMESTAMP | Last modification date |

### Relationship
- One user can have zero or many password entries.
- Deleting a user cascades to delete all their entries.

---

## UML Use Case Diagram

```

┌──────────┐      │  ┌─────────────────────────────┐    │
│  Guest   │──────┼─▶│ UC-01  Register Account     │    │
└──────────┘      │  └─────────────────────────────┘    │
│  ┌─────────────────────────────┐    │
│  │ UC-02  Log In               │    │
│  └───────────────┬─────────────┘    │
│                  │ <<extends>>       │
│  ┌───────────────▼──────────────┐   │
┌──────────────┐  │  │  Authenticated User          │   │
│ Auth. User   │──┼─▶│ UC-03  View Dashboard        │   │
└──────────────┘  │  │ UC-04  Add Password Entry    │   │
│  │ UC-05  Edit Password Entry   │   │
│  │ UC-06  Delete Password Entry  │   │
│  │ UC-07  Search / Filter        │   │
│  │ UC-08  Reveal / Copy Password │   │
│  │ UC-09  Generate Password      │   │
│  │ UC-10  View Strength Meter    │   │
│  │ UC-11  Change Master Password │   │
│  │ UC-12  Log Out               │   │
│  └──────────────────────────────┘   │
└──────────────────────────────────────┘

```

### Use Case Descriptions

| ID | Use Case | Actor | Description |
|---|---|---|---|
| UC-01 | Register Account | Guest | User provides username, email, master password. Backend validates, hashes password with bcrypt, stores in users table. |
| UC-02 | Log In | Guest | User submits email + master password. Backend verifies with password_verify(). Session is created. |
| UC-03 | View Dashboard | Auth. User | Displays stats (total, weak, strong) and all saved password entries from the API. |
| UC-04 | Add Password | Auth. User | Modal form collects site name, URL, username, password, category, notes. Backend encrypts password with AES-256-CBC and stores it. |
| UC-05 | Edit Password | Auth. User | Same modal pre-filled with existing data. New password is re-encrypted only if a new value is entered. |
| UC-06 | Delete Password | Auth. User | Confirmation modal. Backend deletes only entries belonging to the logged-in user. |
| UC-07 | Search / Filter | Auth. User | Live search by site name / username / notes. Category dropdown filter. |
| UC-08 | Reveal / Copy | Auth. User | Backend decrypts the selected entry's password and returns it. User can copy to clipboard. |
| UC-09 | Generate Password | Auth. User | In-browser generator using crypto.getRandomValues(). Configurable length and character sets. |
| UC-10 | View Strength Meter | Auth. User | Live 5-bar meter updates as user types a password. Scores: length, case mix, digits, symbols. |
| UC-11 | Change Master Password | Auth. User | Verifies current password, then updates hash in users table. |
| UC-12 | Log Out | Auth. User | Session is destroyed; user is redirected to login. |

---

## Security Architecture

| Layer | Implementation |
|-------|---------------|
| Transport | HTTPS (configure SSL in Apache) |
| Authentication | bcrypt (cost 12) for master password, session regeneration on login, HttpOnly + SameSite cookies |
| Encryption | AES-256-CBC for saved passwords, random IV per entry |
| Database | mysqli prepared statements (no SQL injection), ownership check on every mutation |
| Output | htmlspecialchars() on all PHP output, escHtml() in JS before DOM insertion |
| Headers | X-Frame-Options: DENY, X-Content-Type-Options: nosniff, Content-Security-Policy, X-XSS-Protection |
| File Access | /includes/ blocked by .htaccess, directory listing disabled |

---

## How to Run Locally

### Prerequisites
- XAMPP (Apache + MySQL + PHP 8.x)
- Modern web browser

### Step-by-Step Setup

1. **Copy project files**  
   Copy the `password_manager` folder to `C:\xampp\htdocs\`

2. **Start XAMPP**  
   Open XAMPP Control Panel and start Apache and MySQL.

3. **Create the database**  
   Open `http://localhost/phpmyadmin`, create a new database named `password_manager` (utf8mb4_general_ci).

4. **Import the schema**  
   Open the SQL tab in phpMyAdmin and run the content of `database.sql`.

5. **Configure credentials**  
   Open `config.php` and update MySQL username/password if needed (default: root / blank).

6. **Open the app**  
   Navigate to `http://localhost/password_manager/` and register your first account.

### Common Issues

| Problem | Fix |
|---|---|
| 500 Internal Server Error | Ensure MySQL is running and database exists |
| Database connection failed | Check credentials in config.php |
| Blank page after login | Check PHP error log; ensure session cookies are supported |
| Passwords not decrypting | Do NOT change the AES key in includes/crypto.php after saving entries |
| 403 Forbidden on /includes/ | Normal — directory is protected by .htaccess |

---

## API Reference

All endpoints return JSON. POST bodies must be `Content-Type: application/json`.

### POST /api/auth.php
| Action | Required Fields | Description |
|--------|----------------|-------------|
| register | username, email, password | Create new account |
| login | email, password | Authenticate and start session |
| logout | — | Destroy session |
| change_password | current_password, new_password | Update master password |

### GET /api/passwords.php
Query params: search (string), category (string)  
Returns `{ success, entries: [...], categories: [...] }`

### POST /api/passwords.php
| Action | Required Fields | Description |
|--------|----------------|-------------|
| add | site_name, password | Create entry |
| edit | id, site_name | Update entry (password optional) |
| delete | id | Remove entry |
| reveal | id | Decrypt and return password |

### GET /api/stats.php
Returns `{ success, total, weak, strong, categories: {name: count} }`

---

## Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3 (custom properties), Vanilla JavaScript (ES2020) |
| Backend | PHP 8.x |
| Database | MySQL 8.x via mysqli |
| Encryption | AES-256-CBC (PHP OpenSSL), bcrypt (PHP password_hash) |
| Web Server | Apache with mod_rewrite |
| Fonts | Google Fonts — Inter |
| RNG | Web Crypto API (crypto.getRandomValues) |