<?php

namespace App\Http\Controllers;

use App\Models\BorrowTransaction;
use App\Models\Fine;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function borrowed(Request $request)
    {
        $query = BorrowTransaction::with(['book.author', 'book.category', 'librarian'])
            ->where('status', 'borrowed');

        $this->applyDateFilters($query, $request);

        $transactions = $query->orderBy('borrowed_date', 'desc')->paginate(20)->withQueryString();
        $transactions->getCollection()->transform(fn($t) => $this->attachStudent($t));

        return view('reports.borrowed', compact('transactions'));
    }

    public function returned(Request $request)
    {
        $query = BorrowTransaction::with(['book.author', 'book.category', 'librarian'])
            ->where('status', 'returned');

        $this->applyDateFilters($query, $request, 'returned_date');

        $transactions = $query->orderBy('returned_date', 'desc')->paginate(20)->withQueryString();
        $transactions->getCollection()->transform(fn($t) => $this->attachStudent($t));

        return view('reports.returned', compact('transactions'));
    }

    public function overdue(Request $request)
    {
        $query = BorrowTransaction::with(['book.author', 'book.category', 'librarian'])
            ->overdue();

        $transactions = $query->orderBy('due_date')->paginate(20)->withQueryString();
        $transactions->getCollection()->transform(fn($t) => $this->attachStudent($t));

        return view('reports.overdue', compact('transactions'));
    }

    public function fines(Request $request)
    {
        $query = Fine::with(['transaction.book', 'processedBy']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $fines = $query->latest()->paginate(20)->withQueryString();
        $fines->getCollection()->transform(function ($fine) {
            $fine->student_info = Student::find($fine->student_id);
            return $fine;
        });

        $totals = [
            'pending' => Fine::where('status', 'pending')->sum('amount'),
            'paid' => Fine::where('status', 'paid')->sum('amount'),
            'waived' => Fine::where('status', 'waived')->sum('amount'),
        ];

        return view('reports.fines', compact('fines', 'totals'));
    }

    public function payFine(Request $request, Fine $fine)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
            'action' => 'required|in:paid,waived',
        ]);

        $fine->update([
            'status' => $request->input('action'),
            'processed_by' => auth()->id(),
            'paid_at' => now(),
            'notes' => $request->input('notes'),
        ]);

        return back()->with('success', 'Fine ' . $request->input('action') . ' successfully.');
    }

    public function exportBorrowed(Request $request)
    {
        $transactions = BorrowTransaction::with(['book.author', 'book.category', 'librarian'])
            ->where('status', 'borrowed')
            ->orderBy('borrowed_date', 'desc')
            ->get()
            ->map(fn($t) => $this->attachStudent($t));

        return $this->exportCsv($transactions, 'borrowed_books_' . date('Y-m-d') . '.csv', [
            'Transaction Code', 'Student ID', 'Student Name', 'Book Title', 'Author', 'Borrowed Date', 'Due Date', 'Days Left',
        ], function ($t) {
            return [
                $t->transaction_code,
                $t->student_info?->student_id ?? 'N/A',
                $t->student_info?->full_name ?? 'N/A',
                $t->book->title,
                $t->book->author->name,
                $t->borrowed_date->format('Y-m-d'),
                $t->due_date->format('Y-m-d'),
                max(0, Carbon::today()->diffInDays($t->due_date, false)),
            ];
        });
    }

    public function exportOverdue(Request $request)
    {
        $transactions = BorrowTransaction::with(['book.author', 'book.category', 'librarian'])
            ->overdue()
            ->orderBy('due_date')
            ->get()
            ->map(fn($t) => $this->attachStudent($t));

        return $this->exportCsv($transactions, 'overdue_books_' . date('Y-m-d') . '.csv', [
            'Transaction Code', 'Student ID', 'Student Name', 'Book Title', 'Due Date', 'Overdue Days', 'Fine Amount',
        ], function ($t) {
            $overdueDays = $t->due_date->diffInDays(Carbon::today());
            return [
                $t->transaction_code,
                $t->student_info?->student_id ?? 'N/A',
                $t->student_info?->full_name ?? 'N/A',
                $t->book->title,
                $t->due_date->format('Y-m-d'),
                $overdueDays,
                '₱' . number_format($overdueDays * config('library.fine_per_day', 5), 2),
            ];
        });
    }

    private function applyDateFilters($query, Request $request, string $field = 'borrowed_date'): void
    {
        if ($from = $request->input('from')) {
            $query->where($field, '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->where($field, '<=', $to);
        }
    }

    private function attachStudent(BorrowTransaction $t): BorrowTransaction
    {
        $t->student_info = Student::find($t->student_id);
        return $t;
    }

    private function exportCsv($data, string $filename, array $headers, callable $row): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () use ($data, $headers, $row) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($data as $item) {
                fputcsv($handle, $row($item));
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
