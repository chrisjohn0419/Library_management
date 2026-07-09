<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a student from the existing student enrollment system.
 * This model connects to the student_db connection by default,
 * falling back to the local students table if student_db is not configured.
 */
class Student extends Model
{
    protected $connection = 'mysql'; // Will be overridden if student_db is configured
    protected $table = 'students';

    protected $fillable = [
        'student_id',
        'first_name',
        'last_name',
        'middle_name',
        'email',
        'phone',
        'course',
        'program',
        'year_level',
        'enrollment_status',
        'section',
        'photo',
    ];

    protected $casts = [
        'year_level' => 'integer',
    ];

    public function borrowTransactions()
    {
        return $this->hasMany(BorrowTransaction::class, 'student_id', 'id');
    }

    public function activeBorrows()
    {
        return $this->hasMany(BorrowTransaction::class, 'student_id', 'id')
                    ->whereIn('status', ['borrowed', 'overdue']);
    }

    public function fines()
    {
        return $this->hasMany(Fine::class, 'student_id', 'id');
    }

    public function pendingFines()
    {
        return $this->hasMany(Fine::class, 'student_id', 'id')->where('status', 'pending');
    }

    public function isActive(): bool
    {
        return $this->enrollment_status === 'active';
    }

    public function getFullNameAttribute(): string
    {
        $parts = array_filter([$this->first_name, $this->middle_name ? $this->middle_name[0] . '.' : null, $this->last_name]);
        return implode(' ', $parts);
    }

    public function getYearLevelLabelAttribute(): string
    {
        return match ($this->year_level) {
            1 => '1st Year',
            2 => '2nd Year',
            3 => '3rd Year',
            4 => '4th Year',
            5 => '5th Year',
            default => 'N/A',
        };
    }

    public function scopeActive($query)
    {
        return $query->where('enrollment_status', 'active');
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('student_id', 'like', "%{$term}%")
              ->orWhere('first_name', 'like', "%{$term}%")
              ->orWhere('last_name', 'like', "%{$term}%")
              ->orWhere('middle_name', 'like', "%{$term}%");
        });
    }
}
