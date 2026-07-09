@extends('layouts.app')

@section('title', 'Transactions')
@section('page-title', 'Borrow Transactions')

@section('content')
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search by book title or transaction code..."
                       value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="borrowed" {{ request('status') === 'borrowed' ? 'selected' : '' }}>Borrowed</option>
                    <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Returned</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    <option value="lost" {{ request('status') === 'lost' ? 'selected' : '' }}>Lost</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('borrowing.index') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="section-header">
    <div>
        <h2 class="section-title">All Transactions</h2>
        <p style="margin:2px 0 0;font-size:12px;color:var(--text-secondary)">{{ $transactions->total() }} transactions</p>
    </div>
    <a href="{{ route('borrowing.create') }}" class="btn btn-primary">
        <i class="bi bi-plus me-1"></i> New Transaction
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Student</th>
                    <th>Book</th>
                    <th>Borrowed</th>
                    <th>Due</th>
                    <th>Returned</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $t)
                <tr>
                    <td><code style="font-size:11px">{{ $t->transaction_code }}</code></td>
                    <td>
                        <div style="font-weight:500">{{ $t->student_info?->full_name ?? 'N/A' }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">{{ $t->student_info?->student_id ?? '' }}</div>
                    </td>
                    <td>
                        <div style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $t->book->title }}">
                            {{ $t->book->title }}
                        </div>
                    </td>
                    <td>{{ $t->borrowed_date->format('M d, Y') }}</td>
                    <td class="{{ $t->isOverdue() ? 'text-danger' : '' }}">
                        {{ $t->due_date->format('M d, Y') }}
                        @if($t->isOverdue())
                            <br><span style="font-size:11px;color:#dc2626">+{{ $t->overdue_days }}d overdue</span>
                        @endif
                    </td>
                    <td>{{ $t->returned_date ? $t->returned_date->format('M d, Y') : '—' }}</td>
                    <td>
                        <span class="badge-status badge-{{ $t->status }}">
                            @if($t->status === 'overdue') <span class="pulse-dot me-1"></span> @endif
                            {{ ucfirst($t->status) }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('borrowing.show', $t) }}" class="btn btn-sm btn-outline-primary" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            @if(in_array($t->status, ['borrowed', 'overdue']))
                                <button type="button" class="btn btn-sm btn-outline-success"
                                        onclick="showReturnModal({{ $t->id }}, '{{ $t->transaction_code }}', '{{ addslashes($t->book->title) }}')"
                                        title="Return">
                                    <i class="bi bi-arrow-down-circle"></i>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <i class="bi bi-clock-history"></i>
                            No transactions found.
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($transactions->hasPages())
    <div class="card-body pt-0 d-flex justify-content-between align-items-center">
        <span style="font-size:13px;color:var(--text-secondary)">
            Showing {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} of {{ $transactions->total() }}
        </span>
        {{ $transactions->links() }}
    </div>
    @endif
</div>

<!-- Return Modal -->
<div class="modal fade" id="returnModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 8px 32px rgba(0,0,0,0.15)">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold">Return Book</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="returnForm" method="POST">
                @csrf
                <div class="modal-body">
                    <p style="font-size:13.5px;color:var(--text-secondary)" id="returnBookTitle"></p>

                    <div class="mb-3">
                        <label class="form-label">Return Status</label>
                        <select name="status" class="form-select">
                            <option value="returned">Returned</option>
                            <option value="lost">Lost</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-check me-1"></i> Confirm Return
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function showReturnModal(id, code, title) {
    document.getElementById('returnBookTitle').innerHTML =
        `<strong>${code}</strong> — ${title}`;
    document.getElementById('returnForm').action = `/borrowing/${id}/return`;
    new bootstrap.Modal(document.getElementById('returnModal')).show();
}
</script>
@endpush
