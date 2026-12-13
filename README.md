# DentaCare — Dental Clinic Management System

Software Development Practices course project, built with Laravel 13, MySQL and Blade.

Three roles log in: **Admin**, **Dentist** and **Receptionist**. Patients do not log in.

| Role | What they can do |
|---|---|
| Admin | Staff accounts, services and prices, dentists' working hours, reports, plus everything the receptionist does |
| Receptionist | Patients, appointments, reminders to call patients the day before, invoices and payments |
| Dentist | Own appointments, patient files, dental chart and treatments, treatment plans and sessions |

Main rules:

- A dentist cannot be booked twice for overlapping times (checked by the app and by a unique index in the database).
- Appointments must be inside the dentist's working hours and not in the past.
- A treatment keeps the price of the service on the day it was done.
- Paid and remaining amounts are calculated from the payments, never typed in.

Progress notes in Arabic are in **PROGRESS.md**.

## Run it on Windows

You need:

- **XAMPP** (gives PHP 8.3 or newer and MySQL): <https://www.apachefriends.org>
- **Composer**: <https://getcomposer.org/download> (during setup, point it to `C:\xampp\php\php.exe`)
- **Git**: <https://git-scm.com/download/win>

Steps:

1. Open the XAMPP Control Panel and press **Start** next to **MySQL**.
2. Open <http://localhost/phpmyadmin>, press **New**, type `dentacare` and press **Create**.
3. Open a terminal (Command Prompt or the VS Code terminal) and run:

   ```bat
   git clone https://github.com/sanad4427-eng/dentacare.git
   cd dentacare
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```

4. Open <http://localhost:8000> and log in.

Sample accounts (password for all: `password`):

| Role | Username |
|---|---|
| Admin | `admin` |
| Dentist | `omar` |
| Dentist | `huda` |
| Receptionist | `salma` |

To get the latest code later:

```bat
git pull
composer install
php artisan migrate:fresh --seed
```

`migrate:fresh` deletes all data and builds the tables again with the sample data.

### If something goes wrong

- **`could not find driver`**: open `C:\xampp\php\php.ini`, remove the `;` at the start of `extension=pdo_mysql`, save, and run the command again.
- **`composer install` complains about `zip`**: in the same `php.ini`, remove the `;` before `extension=zip`.
- **`Access denied for user 'root'`**: your MySQL has a password. Put it after `DB_PASSWORD=` in the `.env` file.
- **`Unknown database 'dentacare'`**: create the database (step 2).
- **`php artisan test` says `could not find driver`**: in `php.ini`, remove the `;` before `extension=pdo_sqlite` and `extension=sqlite3`.
- **Port 8000 is busy**: run `php artisan serve --port=8080` and open <http://localhost:8080>.

## Tests

```bat
php artisan test
```

The tests use an in-memory SQLite database, so they do not touch your MySQL data. GitHub runs them on every push (see the **Actions** tab).

## Where things are

| Folder or file | What is inside |
|---|---|
| `database/migrations` | The 11 tables of the design |
| `database/seeders/DatabaseSeeder.php` | Sample data |
| `app/Models` | Tables and their relations |
| `app/Http/Controllers` | What each page does |
| `app/Http/Middleware/EnsureUserHasRole.php` | Role check |
| `routes/web.php` | Pages and who may open them |
| `resources/views` | Page templates (Blade) |
| `public/css/app.css` | All styling (no build step, no Node) |
| `tests/Feature` | Automated tests |
