# ElimuLink

A simple **school–parent web app** for Tanzania, built with **PHP + MySQL** to run on **XAMPP**.
Parents track their child's exam results, attendance, behavior, news & events; schools manage
students/grades/attendance/behavior/news; admins manage the whole system.

> *Connect. Track. Succeed.*

---

## 1. Requirements
- XAMPP (Apache + MySQL + PHP 7.4+ / 8.x)
- A browser

## 2. Setup (XAMPP)
1. Copy the whole `Gradezone` folder into `C:\xampp\htdocs\` (it already lives there).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Import the database:
   - Open <http://localhost/phpmyadmin>
   - Click **Import** → choose `database/elimulink.sql` → **Go**
   - (or CLI: `mysql -u root < database/elimulink.sql`)
4. Visit <http://localhost/Gradezone/index.php>

If you see a database error, confirm MySQL is running and the import succeeded.
DB settings live in `php/config.php` (default XAMPP: user `root`, empty password).

## 3. Demo Accounts (password: `demo123`)
| Role   | Login                       |
|--------|-----------------------------|
| Parent | `grace@elimulink.co.tz`     |
| School | `kibaha@elimulink.co.tz`    |
| Admin  | `admin@elimulink.co.tz`     |

## 4. Folder Structure
```
Gradezone/
├── index.php  about.php  contact.php  schools.php
├── login.php  logout.php
├── parent_dashboard.php  school_dashboard.php  admin_dashboard.php
├── php/        config.php  functions.php  header.php  footer.php
├── css/        style.css (light)  darkmode.css (dark)
├── js/         main.js (theme toggle, mobile nav, simulations)
├── database/   elimulink.sql (schema + sample data)
├── assets/
│   ├── images/ logo, backgrounds, avatar placeholder
│   ├── icons/
│   └── uploads/profile_pictures/   (profile images)
└── uploads/
```

## 5. Features
- **Public:** Homepage with role-based greeting, About, Contact (simulated form), public Schools list, Organizations.
- **Light/Dark mode** toggle in the header (persists via cookie + localStorage).
- **Parent dashboard:** select child, exam results table + bar chart, attendance % + log, behavior stats, school news/events, profile picture upload.
- **School dashboard:** register student with up to 2 guardians (credentials *simulated*), post grades, record attendance & behavior, student-comparison chart, post news/events, profile upload.
- **Admin dashboard:** add/edit/remove schools, view all parents & students, activity logs, system-wide news, profile upload.

## 6. Notes (intentionally simulated / out of scope)
- No real SMS/email — guardian credentials are stored and shown, not sent.
- No real payments, no real-time chat.
- **USSD** is concept-only: *"USSD service coming soon. For now, use web."*

## 7. Security note
Sample accounts are seeded with **plaintext** passwords for demo convenience; any account
created **inside the app** is stored with `password_hash()` (bcrypt). Login accepts both.
