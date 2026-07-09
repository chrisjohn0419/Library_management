@extends('layouts.app')

@section('title', 'Authors')
@section('page-title', 'Authors')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-lines-fill me-2 text-primary"></i>All Authors</div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Nationality</th>
                            <th>Books</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($authors as $author)
                        <tr>
                            <td style="font-weight:500">{{ $author->name }}</td>
                            <td style="font-size:13px;color:var(--text-secondary)">{{ $author->email ?? '—' }}</td>
                            <td style="font-size:13px">{{ $author->nationality ?? '—' }}</td>
                            <td>{{ $author->books_count }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                            onclick="openEditModal({{ $author->id }}, '{{ addslashes($author->name) }}', '{{ addslashes($author->email) }}', '{{ addslashes($author->nationality) }}', '{{ addslashes($author->bio) }}')">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @if($author->books_count === 0)
                                    <form method="POST" action="{{ route('authors.destroy', $author) }}" onsubmit="return confirm('Delete author?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No authors yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($authors->hasPages())
            <div class="card-body pt-0">{{ $authors->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus me-2 text-success"></i>Add Author</div>
            <div class="card-body">
                <form method="POST" action="{{ route('authors.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" placeholder="Author's full name" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nationality</label>
                        <input type="text" name="nationality" class="form-control" value="{{ old('nationality') }}"
                               placeholder="e.g. Filipino">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" class="form-control" rows="2"
                                  placeholder="Short biography">{{ old('bio') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus me-1"></i> Add Author
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:12px;border:none">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold">Edit Author</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editEmail" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nationality</label>
                        <input type="text" name="nationality" id="editNationality" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Bio</label>
                        <textarea name="bio" id="editBio" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditModal(id, name, email, nationality, bio) {
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editNationality').value = nationality;
    document.getElementById('editBio').value = bio;
    document.getElementById('editForm').action = `/authors/${id}`;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
@endpush
