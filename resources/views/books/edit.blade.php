@extends('layouts.app')

@section('title', 'Edit Book')
@section('page-title', 'Edit Book')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-pencil me-2 text-warning"></i>Edit: {{ $book->title }}</span>
                <a href="{{ route('books.show', $book) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                   value="{{ old('title', $book->title) }}" required>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Author <span class="text-danger">*</span></label>
                            <select name="author_id" class="form-select @error('author_id') is-invalid @enderror" required>
                                <option value="">Select Author</option>
                                @foreach($authors as $author)
                                    <option value="{{ $author->id }}" {{ old('author_id', $book->author_id) == $author->id ? 'selected' : '' }}>
                                        {{ $author->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('author_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                <option value="">Select Category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id', $book->category_id) == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control" value="{{ old('isbn', $book->isbn) }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Barcode</label>
                            <input type="text" name="barcode" class="form-control" value="{{ old('barcode', $book->barcode) }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Publisher</label>
                            <input type="text" name="publisher" class="form-control" value="{{ old('publisher', $book->publisher) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Publication Year</label>
                            <input type="number" name="publication_year" class="form-control"
                                   value="{{ old('publication_year', $book->publication_year) }}" min="1800" max="{{ date('Y') + 1 }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Total Copies <span class="text-danger">*</span></label>
                            <input type="number" name="total_copies" class="form-control @error('total_copies') is-invalid @enderror"
                                   value="{{ old('total_copies', $book->total_copies) }}" min="{{ $book->total_copies - $book->available_copies }}" required>
                            <div class="form-text">Currently borrowed: {{ $book->total_copies - $book->available_copies }}</div>
                            @error('total_copies')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Shelf Location</label>
                            <input type="text" name="location" class="form-control" value="{{ old('location', $book->location) }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Replace Cover Image</label>
                            @if($book->cover_image)
                                <div class="mb-2">
                                    <img src="{{ $book->cover_url }}" alt="Current cover" style="height:80px;border-radius:6px;border:1px solid var(--border)">
                                    <div style="font-size:11px;color:var(--text-secondary);margin-top:4px">Current cover</div>
                                </div>
                            @endif
                            <input type="file" name="cover_image" class="form-control" accept="image/*">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3">{{ old('description', $book->description) }}</textarea>
                        </div>

                        <div class="col-12 d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Update Book
                            </button>
                            <a href="{{ route('books.show', $book) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
