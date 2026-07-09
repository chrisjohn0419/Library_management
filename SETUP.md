# Library Management System — Setup Guide

## System Requirements

- PHP 8.1+
- Composer 2.x
- MySQL 8.0+ (or MariaDB 10.6+)
- Node.js 16+ (optional, for asset compilation)

---

## 1. Install Dependencies

```bash
composer install
```

---

## 2. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your database credentials:

```env
# Main library database
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=library_db
DB_USERNAME=root
DB_PASSWORD=your_password

# Existing student database (from another system)
STUDENT_DB_HOST=127.0.0.1
STUDENT_DB_PORT=3306
STUDENT_DB_DATABASE=student_db
STUDENT_DB_USERNAME=root
STUDENT_DB_PASSWORD=your_password

# Library rules
FINE_PER_DAY=5.00
MAX_BORROW_DAYS=14
MAX_BOOKS_PER_STUDENT=3
```

---

## 3. Run Migrations

```bash
php artisan migrate
```

> **Note:** The `students` table migration only runs if you want a **local student table**.
> If your student data is in a separate database (`student_db`), update the `Student` model's
> `$connection` property to `'student_db'` and ensure the column names match what's expected.

---

## 4. Seed Sample Data

```bash
php artisan db:seed
```

This creates:
- Admin: `admin@library.edu` / `password`
- Librarian: `librarian@library.edu` / `password`
- 8 categories, 8 authors, 10 books
- 8 sample students (7 active, 1 inactive)

---

## 5. Storage Link

```bash
php artisan storage:link
```

---

## 6. Start the Application

```bash
php artisan serve
```

Visit: `http://localhost:8000`

---

## Integrating with Existing Student Database

The system is designed to connect to your existing student database. Configure:

1. Set `STUDENT_DB_*` values in `.env`
2. In `app/Models/Student.php`, change `$connection` to `'student_db'`
3. Update `$table` if your students table has a different name
4. Map column names in the model if they differ (e.g., `student_number` vs `student_id`)

Example model adjustment for a different schema:

```php
class Student extends Model
{
    protected $connection = 'student_db';
    protected $table = 'enrolled_students'; // your actual table name

    // Map getters if column names differ
    public function getFullNameAttribute(): string
    {
        return $this->firstname . ' ' . $this->surname; // adjust to your columns
    }

    public function isActive(): bool
    {
        return $this->status === 'enrolled'; // adjust to your status value
    }
}
```

---

## Folder Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── BookController.php
│   │   ├── BorrowController.php
│   │   ├── StudentController.php
│   │   ├── CategoryController.php
│   │   ├── AuthorController.php
│   │   └── ReportController.php
│   └── Middleware/
│       ├── EnsureLibrarian.php
│       └── EnsureAdmin.php
├── Models/
│   ├── User.php
│   ├── Book.php
│   ├── Category.php
│   ├── Author.php
│   ├── Student.php
│   ├── BorrowTransaction.php
│   ├── Fine.php
│   └── ActivityLog.php
database/
├── migrations/         # All table migrations
└── seeders/
    └── DatabaseSeeder.php
resources/views/
├── layouts/app.blade.php
├── auth/
│   ├── login.blade.php
│   └── profile.blade.php
├── dashboard/index.blade.php
├── books/
│   ├── index.blade.php
│   ├── create.blade.php
│   ├── edit.blade.php
│   └── show.blade.php
├── borrowing/
│   ├── index.blade.php
│   ├── create.blade.php (student AJAX search)
│   └── show.blade.php
├── students/show.blade.php
├── categories/index.blade.php
├── authors/index.blade.php
└── reports/
    ├── borrowed.blade.php
    ├── returned.blade.php
    ├── overdue.blade.php
    └── fines.blade.php
```

---

## Key Features

| Feature | Location |
|---------|----------|
| Librarian login | `/login` |
| Dashboard with charts | `/` |
| Book catalog | `/books` |
| Borrow a book (with live student search) | `/borrowing/create` |
| Return a book | `/borrowing/{id}` → Process Return |
| Overdue tracking | `/reports/overdue` |
| Fine management | `/reports/fines` |
| CSV export | Reports pages → Export CSV button |
| Dark mode | Top-right moon icon |
| Activity audit log | Dashboard → Recent Activity |
