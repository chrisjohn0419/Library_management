<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BorrowTransaction;
use App\Models\Fine;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BorrowController extends Controller
{
    public function index(Request $request)
    {
        $query = BorrowTransaction::with(['book', 'librarian']);

        if ($search = $request->input('search')) {
            $query->whereHas('book', fn($q) => $q->where('title', 'like', "%{$search}%"))
                  ->orWhere('transaction_code', 'like', "%{$search}%");
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        $transactions->getCollection()->transform(function ($t) {
            $t->student_info = Student::find($t->student_id);
            return $t;
        });

        return view('borrowing.index', compact('transactions'));
    }

    public function create()
    {
        $books = Book::available()->with(['author', 'category'])->orderBy('title')->get();
        return view('borrowing.create', compact('books'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|integer',
            'book_id' => 'required|exists:books,id',
            'due_date' => 'required|date|after:today',
            'remarks' => 'nullable|string|max:500',
        ]);

        $student = Student::findOrFail($data['student_id']);

        // Validate student is active
        if (!$student->isActive()) {
            return back()->with('error', 'Only active enrolled students can borrow books.');
        }

        $book = Book::findOrFail($data['book_id']);

        // Check book availability
        if (!$book->isAvailable()) {
            return back()->with('error', 'This book is currently not available.');
        }

        // Check max borrow limit
        $currentBorrows = $student->activeBorrows()->count();
        if ($currentBorrows >= config('library.max_books_per_student', 3)) {
            return back()->with('error', "Student has reached the maximum borrowing limit ({$currentBorrows} books).");
        }

        // Check for duplicate unreturned borrowing
        $existingBorrow = BorrowTransaction::where('student_id', $student->id)
            ->where('book_id', $book->id)
            ->whereIn('status', ['borrowed', 'overdue'])
            ->first();

        if ($existingBorrow) {
            return back()->with('error', 'Student already has an unreturned copy of this book.');
        }

        // Check for pending fines
        $pendingFines = $student->pendingFines()->sum('amount');
        if ($pendingFines > 0) {
            return back()->with('error', "Student has unpaid fines of ₱{$pendingFines}. Please settle fines before borrowing.");
        }

        $transaction = BorrowTransaction::create([
            'student_id' => $student->id,
            'book_id' => $book->id,
            'librarian_id' => auth()->id(),
            'borrowed_date' => Carbon::today(),
            'due_date' => $data['due_date'],
            'status' => 'borrowed',
            'remarks' => $data['remarks'] ?? null,
        ]);

        // Decrement available copies
        $book->decrement('available_copies');
        if ($book->available_copies <= 0) {
            $book->update(['status' => 'unavailable']);
        }

        ActivityLog::record(
            'book_borrowed',
            "Student {$student->student_id} ({$student->full_name}) borrowed '{$book->title}'",
            $transaction
        );

        return redirect()->route('borrowing.show', $transaction)
            ->with('success', 'Book borrowed successfully. Transaction: ' . $transaction->transaction_code);
    }

    public function show(BorrowTransaction $borrow)
    {
        $borrow->load(['book', 'librarian', 'fine']);
        $borrow->student_info = Student::find($borrow->student_id);
        return view('borrowing.show', compact('borrow'));
    }

    public function returnBook(Request $request, BorrowTransaction $borrow)
    {
        if (!in_array($borrow->status, ['borrowed', 'overdue'])) {
            return back()->with('error', 'This transaction cannot be processed for return.');
        }

        $data = $request->validate([
            'remarks' => 'nullable|string|max:500',
            'status' => 'required|in:returned,lost',
        ]);

        $returnedDate = Carbon::today();
        $borrow->update([
            'returned_date' => $returnedDate,
            'status' => $data['status'],
            'remarks' => $data['remarks'] ?? $borrow->remarks,
        ]);

        // Update overdue status before return processing
        $overdueDays = 0;
        if ($borrow->due_date->lt($returnedDate)) {
            $overdueDays = $borrow->due_date->diffInDays($returnedDate);
        }

        // Create fine if overdue
        if ($overdueDays > 0) {
            $fineAmount = $overdueDays * config('library.fine_per_day', 5.00);
            Fine::create([
                'transaction_id' => $borrow->id,
                'student_id' => $borrow->student_id,
                'amount' => $fineAmount,
                'overdue_days' => $overdueDays,
                'status' => 'pending',
            ]);
        }

        // Restore available copies for returned books
        if ($data['status'] === 'returned') {
            $borrow->book->increment('available_copies');
            if ($borrow->book->available_copies > 0) {
                $borrow->book->update(['status' => 'available']);
            }
        }

        $student = Student::find($borrow->student_id);
        ActivityLog::record(
            'book_returned',
            "Student {$student->student_id} returned '{$borrow->book->title}'" . ($overdueDays > 0 ? " ({$overdueDays} days overdue)" : ''),
            $borrow
        );

        $message = 'Book returned successfully.';
        if ($overdueDays > 0) {
            $fine = $overdueDays * config('library.fine_per_day', 5.00);
            $message .= " Fine of ₱{$fine} has been charged for {$overdueDays} day(s) overdue.";
        }

        return redirect()->route('borrowing.show', $borrow)->with('success', $message);
    }

    public function updateOverdue()
    {
        $updated = BorrowTransaction::where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->update(['status' => 'overdue']);

        return redirect()->back()->with('success', "{$updated} transactions marked as overdue.");
    }
}
