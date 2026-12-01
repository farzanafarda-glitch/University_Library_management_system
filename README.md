# University Library Management Database System

A complete PHP + MySQL web application built from the **CSE 303 Mini Project Report (Tasks 1–5)**.
It covers database design, creation and access control, RAID recovery, normalisation, and indexing,
with a working catalog/circulation front end.

---

## 1. How to run

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. The project is already placed in `D:\xampp\htdocs\library-management`.
3. Open your browser and go to:

   ```
   http://localhost/library-management/
   ```

4. If the database has never been created, the login page will show a warning — click the
   installer link, or open `http://localhost/library-management/setup.php` directly and press
   **Install / Reinstall Database**.
5. Log in with one of these accounts:

| Username   | Password       | Role      | Access |
|------------|----------------|-----------|--------|
| `admin`    | `Admin@123`    | Admin     | Everything |
| `librarian`| `Librarian@123`| Librarian | Catalog, circulation, fines, reports |
| `student`  | `Member@123`   | Member    | Catalog view + own reservations |

New users can self-register from the **Create an account →** link on the login page. Registration
asks for a full name, username, email, password and confirmation. It creates a `Member` record and
an `app_users` account with the `Member` role, so the user can immediately sign in, browse the
catalog and manage their own reservations. Passwords are stored with `password_hash()` (bcrypt).

> **Note:** Reinstalling deletes the current data in `library_management_system` and restores the
> original sample data from the SQL file.

---

## 2. Directory structure

```
D:\xampp\htdocs\library-management\
├── index.php                     Login page (link to registration)
├── register.php                  Public registration: username, email, password
├── setup.php                     One-click database installer
├── logout.php                    Session logout
├── config\
│   ├── config.php                DB credentials and app constants
│   └── database.php              mysqli helper (prepared statements)
├── includes\
│   ├── auth.php                  Login, roles and permissions
│   ├── functions.php             Shared helpers (escape, badges, stats, pagination)
│   ├── header.php                Layout: sidebar + topbar
│   └── footer.php                Layout: footer + scripts
├── assets\
│   ├── css\style.css             Full application stylesheet
│   ├── css\icons.css             Local icon glyphs (no CDN needed)
│   └── js\app.js                 Tabs, accordions, mobile menu, confirmations
├── database\
│   └── library_management.sql    Schema, data, indexes, triggers, MySQL users
├── modules\
│   ├── dashboard.php             Statistics and reports
│   ├── books.php                 Book CRUD + Book_Author relationships
│   ├── authors.php               Author CRUD
│   ├── publishers.php            Publisher CRUD
│   ├── members.php               Member CRUD
│   ├── borrowing.php             Issue / return books
│   ├── reservations.php          Reservations + Reservation_Log viewer
│   ├── fines.php                 Fine records and recalculation
│   ├── er-diagram.php            TASK 1 — entity spec + ER diagram
│   ├── queries.php               TASK 2 — queries (a)–(j), live results
│   ├── triggers.php              TASK 2 — four triggers with live demos
│   ├── access-control.php        TASK 2 — MySQL users and grants
│   ├── recovery.php              TASK 3 — RAID 4 parity + recovery calculator
│   ├── normalization.php         TASK 4 — UNF → 1NF → 2NF → 3NF
│   ├── indexing.php              TASK 5 — B-Tree, B+ Tree, EXPLAIN
│   └── profile.php               User profile and permission matrix
└── README.md                     This file
```

---

## 3. What is implemented

### Task 1 — Database design
- All 8 entities with attributes, domains, candidate keys and primary keys.
- Detailed ER diagram showing entity sets, key/foreign-key annotations, relationship sets,
  cardinality (1:N, M:N, 1:1), the associative entity `Book_Author`, and the weak entity `Fine`.

### Task 2 — Create, manage and access control
- All tables with `NOT NULL`, `UNIQUE`, `CHECK` and `FOREIGN KEY` constraints.
- Queries (a)–(j) from the report, executed live with their result sets.
- Triggers:
  - `trg_check_book_availability` — blocks borrowing unavailable books.
  - `trg_calculate_fine_before_update` / `trg_calculate_fine_before_insert` — `Fine_Amount = Overdue_Days × Daily_Fine_Rate`.
  - `trg_save_deleted_reservation` — archives deleted reservations into `Reservation_Log`.
  - Two bonus triggers keeping `Book.Availability_Status` in sync.
- MySQL accounts `lib_admin`, `lib_librarian`, `lib_member` with least-privilege grants.
- Public self-registration with unique username/email and bcrypt-hashed passwords.
- Application login with bcrypt-hashed passwords and role-based page access.

### Task 3 — RAID 4 recovery
- Interactive calculator: enter any six 4-bit blocks, choose a failed disk, compute XOR parity,
  reconstruct the lost block, and verify it against the original. Uses the report's default values.

### Task 4 — Normalisation
- Tabbed walkthrough of the unnormalised table, 1NF, 2NF and 3NF with all result tables and
  the functional dependencies that motivate each step.

### Task 5 — Hashing and indexing
- B-Tree and B+ Tree diagrams for keys 101–113 (max 3 keys/node).
- Step-by-step searches for `Book_ID = 112` (B-Tree) and `Book_ID = 105` (B+ Tree).
- Real secondary indexes created in MySQL plus `EXPLAIN` output proving their use.

---

## 4. Changing the database credentials

Edit `config/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');       // XAMPP default is an empty password
define('DB_NAME', 'library_management_system');
```

If you set a MySQL root password in XAMPP, update `DB_PASS` and re-run the installer once so the
`GRANT` statements succeed.

---

## 5. Manual import (alternative to setup.php)

1. Open `http://localhost/phpmyadmin`.
2. Create a database named `library_management_system` with `utf8mb4_unicode_ci`.
3. Select it and import `database\library_management.sql`.
4. phpMyAdmin understands the `DELIMITER //` sections used for the triggers.
