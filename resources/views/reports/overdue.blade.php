@extends('layouts.app')

@section('title', 'Overdue Books Report')
@section('page-title', 'Overdue Books')

@section('content')
<div class="section-header mb-4">
    <div>
        <h2 class="section-title"><span class="pulse-dot me-2"></span>Overdue Books</h2>
        <p style="margin:2px 0 0;font-size:12px;color:var(--text-secondary)">{{ $transactions->total() }} overdue transactions</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.export.overdue') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <form method="POST" action="{{ route('borrowing.update-overdue') }}">
            @csrf
            <button type="submit" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-arrow-repeat me-1"></i> Sync Status
            </button>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Transaction</th>
                    <th>Student</th>
                    <th>Book</th>
                    <th>Borrowed</th>
                    <th>Due Date</th>
                    <th>Overdue Days</th>
                    <th>Fine</th>
                    <th>Action</th>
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
                        <div style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $t->book->title }}</div>
                        <div style="font-size:11px;color:var(--text-secondary)">{{ $t->book->author->name }}</div>
                    </td>
                    <td>{{ $t->borrowed_date->format('M d, Y') }}</td>
                    <td class="text-danger fw-500">{{ $t->due_date->format('M d, Y') }}</td>
                    <td>
                        <span style="background:#fee2e2;color:#dc2626;padding:3px 8px;border-radius:20px;font-size:12px;font-weight:600">
                            {{ $t->overdue_days }} days
                        </span>
                    </td>
                    <td style="color:#d97706;font-weight:600">
                        ₱{{ number_format($t->calculateFine(), 2) }}
                    </td>
                    <td>
                        <a href="{{ route('borrowing.show', $t) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <i class="bi bi-check-circle text-success"></i>
                            <p class="text-success fw-500">No overdue books! Great job!</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
    <div class="card-body pt-0">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
