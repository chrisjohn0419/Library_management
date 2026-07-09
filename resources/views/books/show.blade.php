@extends('layouts.app')

@section('title', $book->title)
@section('page-title', 'Book Details')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card text-center p-4">
            <img src="{{ $book->cover_url }}"
                 alt="{{ $book->title }}"
                 class="book-cover-lg mx-auto mb-3"
                 onerror="this.src='https://images.pexels.com/photos/1029141/pexels-photo-1029141.jpeg?w=140'">
            <h5 class="fw-bold mb-1">{{ $book->title }}</h5>
            <p class="text-secondary mb-3" style="font-size:13px">by {{ $book->author->name }}</p>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div style="background:var(--bg);border-radius:8px;padding:10px">
                        <div style="font-size:22px;font-weight:700;color:var(--primary)">{{ $book->total_copies }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">Total</div>
                    </div>
                </div>
                <div class="col-6">
                    <div style="background:var(--bg);border-radius:8px;padding:10px">
                        <div style="font-size:22px;font-weight:700;color:{{ $book->available_copies > 0 ? '#16a34a' : '#dc2626' }}">{{ $book->available_copies }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">Available</div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                @if($book->isAvailable())
                    <a href="{{ route('borrowing.create') }}?book_id={{ $book->id }}" class="btn btn-primary flex-fill btn-sm">
                        <i class="bi bi-arrow-up-circle me-1"></i> Borrow
                    </a>
                @endif
                <a href="{{ route('books.edit', $book) }}" class="btn btn-outline-secondary flex-fill btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Book Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">ISBN</div>
                        <div style="margin-top:2px"><code>{{ $book->isbn ?? '—' }}</code></div>
                    </div>
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Barcode</div>
                        <div style="margin-top:2px"><code>{{ $book->barcode ?? '—' }}</code></div>
                    </div>
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Category</div>
                        <div style="margin-top:2px">
                            <span style="background:{{ $book->category->color }}22;color:{{ $book->category->color }};padding:2px 8px;border-radius:20px;font-size:12px;font-weight:500">
                                {{ $book->category->name }}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Publisher</div>
                        <div style="margin-top:2px">{{ $book->publisher ?? '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Publication Year</div>
                        <div style="margin-top:2px">{{ $book->publication_year ?? '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Location</div>
                        <div style="margin-top:2px">{{ $book->location ?? '—' }}</div>
                    </div>
                    @if($book->description)
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--text-secondary);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Description</div>
                        <div style="margin-top:4px;font-size:13.5px;color:var(--text-secondary)">{{ $book->description }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Active Borrows ({{ count($activeBorrows) }})</div>
            @if($activeBorrows->count() > 0)
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Borrowed</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeBorrows as $t)
                        <tr>
                            <td>
                                <div style="font-weight:500">{{ $t->student_info?->full_name ?? 'N/A' }}</div>
                                <div style="font-size:11px;color:var(--text-secondary)">{{ $t->student_info?->student_id ?? '' }}</div>
                            </td>
                            <td>{{ $t->borrowed_date->format('M d, Y') }}</td>
                            <td class="{{ $t->isOverdue() ? 'text-danger fw-500' : '' }}">{{ $t->due_date->format('M d, Y') }}</td>
                            <td><span class="badge-status badge-{{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
                            <td>
                                <a href="{{ route('borrowing.show', $t) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="card-body text-center text-muted py-4">
                <i class="bi bi-check-circle" style="font-size:24px;opacity:.3;display:block;margin-bottom:8px"></i>
                No active borrows for this book.
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
