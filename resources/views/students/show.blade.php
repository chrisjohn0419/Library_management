@extends('layouts.app')

@section('title', $student->full_name)
@section('page-title', 'Student Profile')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-3 text-center p-4">
            <div style="width:80px;height:80px;background:#1d4ed8;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:32px;font-weight:700;margin:0 auto 16px">
                {{ strtoupper($student->first_name[0]) }}
            </div>
            <h5 class="fw-bold mb-1">{{ $student->full_name }}</h5>
            <p class="text-secondary mb-3" style="font-size:13px">{{ $student->student_id }}</p>

            <span class="badge-status badge-{{ $student->enrollment_status }} mx-auto">
                <i class="bi bi-{{ $student->isActive() ? 'check-circle' : 'x-circle' }} me-1"></i>
                {{ ucfirst($student->enrollment_status) }}
            </span>

            <div class="row g-2 mt-3">
                <div class="col-6">
                    <div style="background:var(--bg);border-radius:8px;padding:10px">
                        <div style="font-size:20px;font-weight:700;color:var(--primary)">{{ $activeBorrows->count() }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">Active Borrows</div>
                    </div>
                </div>
                <div class="col-6">
                    <div style="background:var(--bg);border-radius:8px;padding:10px">
                        <div style="font-size:20px;font-weight:700;color:#d97706">₱{{ number_format($fines->where('status','pending')->sum('amount'), 0) }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">Pending Fines</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Student Information</div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--text-secondary)">Course / Program</div>
                        <div>{{ $student->course ?? $student->program ?? '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary)">Year Level</div>
                        <div>{{ $student->year_level_label }}</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary)">Section</div>
                        <div>{{ $student->section ?? '—' }}</div>
                    </div>
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--text-secondary)">Email</div>
                        <div>{{ $student->email ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Active borrows -->
        @if($activeBorrows->count() > 0)
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-arrow-up-circle me-2 text-warning"></i>Active Borrows</span>
                <span class="badge bg-warning text-dark">{{ $activeBorrows->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($activeBorrows as $borrow)
                        <tr>
                            <td>
                                <div style="font-weight:500">{{ $borrow->book->title }}</div>
                                <div style="font-size:11px;color:var(--text-secondary)">{{ $borrow->book->author->name }}</div>
                            </td>
                            <td>{{ $borrow->borrowed_date->format('M d, Y') }}</td>
                            <td class="{{ $borrow->isOverdue() ? 'text-danger' : '' }}">{{ $borrow->due_date->format('M d, Y') }}</td>
                            <td><span class="badge-status badge-{{ $borrow->status }}">{{ ucfirst($borrow->status) }}</span></td>
                            <td><a href="{{ route('borrowing.show', $borrow) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Transaction history -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Transaction History</div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Book</th><th>Borrowed</th><th>Returned</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                        <tr>
                            <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $t->book->title }}</td>
                            <td>{{ $t->borrowed_date->format('M d, Y') }}</td>
                            <td>{{ $t->returned_date ? $t->returned_date->format('M d, Y') : '—' }}</td>
                            <td><span class="badge-status badge-{{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
                            <td><a href="{{ route('borrowing.show', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No transactions.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
            <div class="card-body pt-0">{{ $transactions->links() }}</div>
            @endif
        </div>

        <!-- Fines -->
        @if($fines->count() > 0)
        <div class="card">
            <div class="card-header"><i class="bi bi-cash me-2 text-warning"></i>Fine History</div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Book</th><th>Amount</th><th>Overdue Days</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($fines as $fine)
                        <tr>
                            <td>{{ $fine->transaction->book->title }}</td>
                            <td style="color:#d97706;font-weight:600">₱{{ number_format($fine->amount, 2) }}</td>
                            <td>{{ $fine->overdue_days }}d</td>
                            <td>
                                <span class="badge-status {{ $fine->status === 'paid' ? 'badge-returned' : ($fine->status === 'waived' ? 'badge-inactive' : 'badge-overdue') }}">
                                    {{ ucfirst($fine->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
