<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected routes for librarians
Route::middleware(['auth', 'librarian'])->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Books
    Route::resource('books', BookController::class);

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Authors
    Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');
    Route::post('/authors', [AuthorController::class, 'store'])->name('authors.store');
    Route::put('/authors/{author}', [AuthorController::class, 'update'])->name('authors.update');
    Route::delete('/authors/{author}', [AuthorController::class, 'destroy'])->name('authors.destroy');

    // Students
    Route::get('/students/search', [StudentController::class, 'search'])->name('students.search');
    Route::get('/students/{id}', [StudentController::class, 'show'])->name('students.show');

    // Borrowing
    Route::get('/borrowing', [BorrowController::class, 'index'])->name('borrowing.index');
    Route::get('/borrowing/create', [BorrowController::class, 'create'])->name('borrowing.create');
    Route::post('/borrowing', [BorrowController::class, 'store'])->name('borrowing.store');
    Route::get('/borrowing/{borrow}', [BorrowController::class, 'show'])->name('borrowing.show');
    Route::post('/borrowing/{borrow}/return', [BorrowController::class, 'returnBook'])->name('borrowing.return');
    Route::post('/borrowing/update-overdue', [BorrowController::class, 'updateOverdue'])->name('borrowing.update-overdue');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/borrowed', [ReportController::class, 'borrowed'])->name('reports.borrowed');
    Route::get('/reports/returned', [ReportController::class, 'returned'])->name('reports.returned');
    Route::get('/reports/overdue', [ReportController::class, 'overdue'])->name('reports.overdue');
    Route::get('/reports/fines', [ReportController::class, 'fines'])->name('reports.fines');
    Route::post('/reports/fines/{fine}/pay', [ReportController::class, 'payFine'])->name('reports.fines.pay');
    Route::get('/reports/export/borrowed', [ReportController::class, 'exportBorrowed'])->name('reports.export.borrowed');
    Route::get('/reports/export/overdue', [ReportController::class, 'exportOverdue'])->name('reports.export.overdue');
});
