@extends('layouts.app')

@section('title', 'Books')
@section('page-title', 'Books')

@section('content')
<!-- Search & Filters -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('books.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label mb-1">Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-search text-secondary"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Title, ISBN, author..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="available" {{ request('status') === 'available' ? 'selected' : '' }}>Available</option>
                    <option value="unavailable" {{ request('status') === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('books.index') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="section-header">
    <div>
        <h2 class="section-title">All Books</h2>
        <p style="margin:2px 0 0;font-size:12px;color:var(--text-secondary)">{{ $books->total() }} books found</p>
    </div>
    <a href="{{ route('books.create') }}" class="btn btn-primary">
        <i class="bi bi-plus me-1"></i> Add Book
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th>Copies</th>
                    <th>Available</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="{{ $book->cover_url }}"
                                 alt="{{ $book->title }}"
                                 class="book-cover"
                                 onerror="this.src='https://images.pexels.com/photos/1029141/pexels-photo-1029141.jpeg?w=48'">
                            <div>
                                <div style="font-weight:500;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                    {{ $book->title }}
                                </div>
                                @if($book->publisher)
                                    <div style="font-size:11px;color:var(--text-secondary)">{{ $book->publisher }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $book->author->name }}</td>
                    <td>
                        <span style="background:{{ $book->category->color }}22;color:{{ $book->category->color }};padding:2px 8px;border-radius:20px;font-size:12px;font-weight:500">
                            {{ $book->category->name }}
                        </span>
                    </td>
                    <td><code style="font-size:12px">{{ $book->isbn ?? '—' }}</code></td>
                    <td class="text-center">{{ $book->total_copies }}</td>
                    <td class="text-center">
                        <span style="font-weight:600;color:{{ $book->available_copies > 0 ? '#16a34a' : '#dc2626' }}">
                            {{ $book->available_copies }}
                        </span>
                    </td>
                    <td>
                        <span class="badge-status badge-{{ $book->available_copies > 0 ? 'available' : 'unavailable' }}">
                            {{ $book->available_copies > 0 ? 'Available' : 'Unavailable' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('books.show', $book) }}" class="btn btn-sm btn-outline-primary" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('books.edit', $book) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @if($book->activeBorrows()->count() === 0)
                            <form method="POST" action="{{ route('books.destroy', $book) }}" onsubmit="return confirm('Delete this book?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <i class="bi bi-book"></i>
                            <p class="mb-2">No books found.</p>
                            <a href="{{ route('books.create') }}" class="btn btn-primary btn-sm">Add First Book</a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($books->hasPages())
    <div class="card-body pt-0 d-flex justify-content-between align-items-center">
        <span style="font-size:13px;color:var(--text-secondary)">
            Showing {{ $books->firstItem() }}–{{ $books->lastItem() }} of {{ $books->total() }}
        </span>
        {{ $books->links() }}
    </div>
    @endif
</div>
@endsection
