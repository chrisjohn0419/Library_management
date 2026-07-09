<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BorrowTransaction;
use App\Models\Fine;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_books' => Book::count(),
            'available_books' => Book::where('available_copies', '>', 0)->count(),
            'borrowed_books' => BorrowTransaction::where('status', 'borrowed')->count(),
            'returned_books' => BorrowTransaction::where('status', 'returned')->count(),
            'overdue_books' => BorrowTransaction::overdue()->count(),
            'pending_fines' => Fine::pending()->sum('amount'),
        ];

        $recentTransactions = BorrowTransaction::with(['book', 'librarian'])
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($t) {
                $t->student_info = \App\Models\Student::find($t->student_id);
                return $t;
            });

        $overdueTransactions = BorrowTransaction::overdue()
            ->with(['book'])
            ->orderBy('due_date')
            ->take(5)
            ->get()
            ->map(function ($t) {
                $t->student_info = \App\Models\Student::find($t->student_id);
                return $t;
            });

        $borrowsByMonth = BorrowTransaction::selectRaw('MONTH(borrowed_date) as month, COUNT(*) as count')
            ->whereYear('borrowed_date', Carbon::now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        $chartData = [];
        for ($i = 1; $i <= 12; $i++) {
            $chartData[] = $borrowsByMonth[$i] ?? 0;
        }

        $recentLogs = ActivityLog::with('user')->latest()->take(10)->get();

        return view('dashboard.index', compact(
            'stats',
            'recentTransactions',
            'overdueTransactions',
            'chartData',
            'recentLogs'
        ));
    }
}
