<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BorrowTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'book_id',
        'librarian_id',
        'transaction_code',
        'borrowed_date',
        'due_date',
        'returned_date',
        'status',
        'remarks',
    ];

    protected $casts = [
        'borrowed_date' => 'date',
        'due_date' => 'date',
        'returned_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($transaction) {
            $transaction->transaction_code = 'TXN-' . strtoupper(uniqid());
        });
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function librarian()
    {
        return $this->belongsTo(User::class, 'librarian_id');
    }

    public function fine()
    {
        return $this->hasOne(Fine::class, 'transaction_id');
    }

    public function getStudentAttribute(): ?Student
    {
        return Student::find($this->student_id);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['borrowed', 'overdue'])
            && $this->due_date->isPast();
    }

    public function getOverdueDaysAttribute(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }
        $endDate = $this->returned_date ?? Carbon::today();
        return max(0, $this->due_date->diffInDays($endDate));
    }

    public function calculateFine(): float
    {
        return $this->overdue_days * config('library.fine_per_day', 5.00);
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', ['borrowed', 'overdue'])
                     ->where('due_date', '<', now());
    }

    public function scopeBorrowed($query)
    {
        return $query->where('status', 'borrowed');
    }

    public function scopeReturned($query)
    {
        return $query->where('status', 'returned');
    }

    public function scopeForStudent($query, int $studentId)
    {
        return $query->where('student_id', $studentId);
    }
}
