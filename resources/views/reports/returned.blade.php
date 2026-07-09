@extends('layouts.app')

@section('title', 'Returned Books Report')
@section('page-title', 'Returned Books Report')

@section('content')
<div class="section-header mb-4">
    <div>
        <h2 class="section-title">Returned Books</h2>
        <p style="margin:2px 0 0;font-size:12px;color:var(--text-secondary)">{{ $transactions->total() }} returns total</p>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Return Date From</label>
                <input type="date" name="from" class="form-control" value="{{ request('from') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">To</label>
                <input type="date" name="to" class="form-control" value="{{ request('to') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('reports.returned') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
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
                    <th>Late?</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $t)
                @php $wasLate = $t->returned_date && $t->returned_date->gt($t->due_date); @endphp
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
                    <td>{{ $t->due_date->format('M d, Y') }}</td>
                    <td>{{ $t->returned_date->format('M d, Y') }}</td>
                    <td>
                        @if($wasLate)
                            <span class="badge-status badge-overdue">Late</span>
                        @else
                            <span class="badge-status badge-returned">On Time</span>
                        @endif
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
                        <div class="empty-state"><i class="bi bi-check-circle"></i>No returned books found.</div>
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
