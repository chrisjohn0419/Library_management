@extends('layouts.app')

@section('title', 'Fines Management')
@section('page-title', 'Fines Management')

@section('content')
<!-- Totals -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#dc2626"><i class="bi bi-exclamation-circle-fill"></i></div>
            <div>
                <div class="stat-value">₱{{ number_format($totals['pending'], 2) }}</div>
                <div class="stat-label">Pending Fines</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#16a34a"><i class="bi bi-check-circle-fill"></i></div>
            <div>
                <div class="stat-value">₱{{ number_format($totals['paid'], 2) }}</div>
                <div class="stat-label">Paid Fines</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#f1f5f9;color:#64748b"><i class="bi bi-dash-circle-fill"></i></div>
            <div>
                <div class="stat-value">₱{{ number_format($totals['waived'], 2) }}</div>
                <div class="stat-label">Waived Fines</div>
            </div>
        </div>
    </div>
</div>

<div class="section-header mb-3">
    <h2 class="section-title">All Fines</h2>
</div>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="waived" {{ request('status') === 'waived' ? 'selected' : '' }}>Waived</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('reports.fines') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Book</th>
                    <th>Overdue Days</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Processed By</th>
                    <th>Paid At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($fines as $fine)
                <tr>
                    <td>
                        <div style="font-weight:500">{{ $fine->student_info?->full_name ?? 'N/A' }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">{{ $fine->student_info?->student_id ?? '' }}</div>
                    </td>
                    <td>
                        <a href="{{ route('borrowing.show', $fine->transaction) }}" style="color:var(--primary);text-decoration:none">
                            <div style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                {{ $fine->transaction->book->title }}
                            </div>
                        </a>
                    </td>
                    <td>{{ $fine->overdue_days }} days</td>
                    <td style="font-weight:700;color:#d97706">₱{{ number_format($fine->amount, 2) }}</td>
                    <td>
                        <span class="badge-status {{ $fine->status === 'paid' ? 'badge-returned' : ($fine->status === 'waived' ? 'badge-inactive' : 'badge-overdue') }}">
                            {{ ucfirst($fine->status) }}
                        </span>
                    </td>
                    <td>{{ $fine->processedBy?->name ?? '—' }}</td>
                    <td>{{ $fine->paid_at ? $fine->paid_at->format('M d, Y') : '—' }}</td>
                    <td>
                        @if($fine->isPending())
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal"
                                data-bs-target="#fineModal{{ $fine->id }}">
                            Process
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="empty-state"><i class="bi bi-cash-stack"></i>No fines found.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($fines->hasPages())
    <div class="card-body pt-0">{{ $fines->links() }}</div>
    @endif
</div>

<!-- Fine Modals -->
@foreach($fines as $fine)
@if($fine->isPending())
<div class="modal fade" id="fineModal{{ $fine->id }}" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content" style="border-radius:12px;border:none">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold">Process Fine — ₱{{ number_format($fine->amount, 2) }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('reports.fines.pay', $fine) }}">
                @csrf
                <div class="modal-body">
                    <p style="font-size:13px;color:var(--text-secondary)">
                        Student: <strong>{{ $fine->student_info?->full_name ?? 'N/A' }}</strong><br>
                        Book: <strong>{{ $fine->transaction->book->title }}</strong>
                    </p>
                    <div class="mb-3">
                        <label class="form-label">Action</label>
                        <select name="action" class="form-select">
                            <option value="paid">Mark as Paid</option>
                            <option value="waived">Waive Fine</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach
@endsection
