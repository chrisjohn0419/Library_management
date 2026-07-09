<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'author_id',
        'title',
        'isbn',
        'publisher',
        'publication_year',
        'description',
        'cover_image',
        'barcode',
        'total_copies',
        'available_copies',
        'status',
        'location',
    ];

    protected $casts = [
        'publication_year' => 'integer',
        'total_copies' => 'integer',
        'available_copies' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function borrowTransactions()
    {
        return $this->hasMany(BorrowTransaction::class);
    }

    public function activeBorrows()
    {
        return $this->hasMany(BorrowTransaction::class)->whereIn('status', ['borrowed', 'overdue']);
    }

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

    public function getCoverUrlAttribute(): string
    {
        if ($this->cover_image) {
            return asset('storage/' . $this->cover_image);
        }
        return asset('images/default-book.png');
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('isbn', 'like', "%{$term}%")
              ->orWhere('barcode', 'like', "%{$term}%")
              ->orWhereHas('author', fn($a) => $a->where('name', 'like', "%{$term}%"))
              ->orWhereHas('category', fn($c) => $c->where('name', 'like', "%{$term}%"));
        });
    }

    public function scopeAvailable($query)
    {
        return $query->where('available_copies', '>', 0);
    }
}
