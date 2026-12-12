# DentaCare — Dental Clinic Management System

Software Development Practices course project (Laravel 13 + MySQL + Blade).

Roles: **Admin**, **Dentist**, **Receptionist** (patients do not log in).

See **PROGRESS.md** (Arabic) for what is done, what is next, and how to run it.

```bash
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed  # creates the 11 tables + sample data
php artisan serve           # http://localhost:8000  (login: admin / password)
php artisan test
```
