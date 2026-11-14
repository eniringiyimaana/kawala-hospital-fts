# Kawala Hospital FTS (PHP/MySQL)

A complete File Tracking System running on PHP 8+ and MySQL.

## Installation

1.  **Extract**: Place the `kawala-hospital-fts` folder into `C:\xampp\htdocs`.
2.  **Database**:
    *   Open phpMyAdmin (`http://localhost/phpmyadmin`).
    *   Create a database named `kawala_db`.
    *   Import `db/schema.sql` first.
    *   Import `db/seeds.sql` second.
3.  **Config**:
    *   Check `src/config.php` to ensure the password matches your XAMPP setup (default is empty).

## Running

1.  Start Apache and MySQL in XAMPP.
2.  Open browser to `http://localhost/kawala-hospital-fts/public/login.php`.

## Login Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@kawala.org | password |
| Records | records@kawala.org | password |
| Clerk | clerk@kawala.org | password |