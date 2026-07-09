@extends('layouts.app')

@section('title', 'Transaction ' . $borrow->transaction_code)
@section('page-title', 'Transaction Details')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-receipt me-2"></i>Transaction</span>
                <span class="badge-status badge-{{ $borrow->status }}">
                    @if($borrow->status === 'overdue') <span class="pulse-dot me-1"></span> @endif
                    {{ ucfirst($borrow->status) }}
                </span>
            </div>
            <div class="card-body">
                <div class="mb-3 text-center p-3" style="background:var(--bg);border-radius:8px">
                    <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Transaction Code</div>
                    <div style="font-size:18px;font-weight:700;font-family:monospace;color:var(--primary)">{{ $borrow->transaction_code }}</div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Borrowed</div>
                        <div style="margin-top:2px;font-weight:500">{{ $borrow->borrowed_date->format('M d, Y') }}</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Due Date</div>
                        <div style="margin-top:2px;font-weight:500" class="{{ $borrow->isOverdue() ? 'text-danger' : '' }}">
                            {{ $borrow->due_date->format('M d, Y') }}
                        </div>
                    </div>
                    @if($borrow->returned_date)
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Returned</div>
                        <div style="margin-top:2px;font-weight:500">{{ $borrow->returned_date->format('M d, Y') }}</div>
                    </div>
                    @endif
                    @if($borrow->isOverdue())
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Overdue</div>
                        <div style="margin-top:2px;font-weight:500;color:#dc2626">{{ $borrow->overdue_days }} day(s)</div>
                    </div>
                    @endif
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Processed By</div>
                        <div style="margin-top:2px">{{ $borrow->librarian->name }}</div>
                    </div>
                    @if($borrow->remarks)
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.05em">Remarks</div>
                        <div style="margin-top:2px;font-size:13px">{{ $borrow->remarks }}</div>
                    </div>
                    @endif
                </div>

                @if(in_array($borrow->status, ['borrowed', 'overdue']))
                <div class="mt-3">
                    <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#returnModal">
                        <i class="bi bi-arrow-down-circle me-2"></i> Process Return
                    </button>
                </div>
                @endif
            </div>
        </div>

        @if($borrow->fine)
        <div class="card">
            <div class="card-header"><i class="bi bi-cash me-2 text-warning"></i>Fine Details</div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary)">Amount</div>
                        <div style="font-size:20px;font-weight:700;color:#d97706">₱{{ number_format($borrow->fine->amount, 2) }}</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:11px;color:var(--text-secondary)">Status</div>
                        <div style="margin-top:4px">
                            <span class="badge-status {{ $borrow->fine->status === 'paid' ? 'badge-returned' : ($borrow->fine->status === 'waived' ? 'badge-inactive' : 'badge-overdue') }}">
                                {{ ucfirst($borrow->fine->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="col-12">
                        <div style="font-size:11px;color:var(--text-secondary)">Overdue Days</div>
                        <div>{{ $borrow->fine->overdue_days }} day(s)</div>
                    </div>
                    @if($borrow->fine->isPending())
                    <div class="col-12 mt-1">
                        <a href="{{ route('reports.fines') }}" class="btn btn-warning btn-sm w-100">
                            <i class="bi bi-cash me-1"></i> Process Fine Payment
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @elseif($borrow->isOverdue())
        <div class="alert alert-warning" style="font-size:13px">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Estimated Fine:</strong> ₱{{ number_format($borrow->calculateFine(), 2) }} ({{ $borrow->overdue_days }} days × ₱{{ config('library.fine_per_day') }}/day)
        </div>
        @endif
    </div>

    <div class="col-lg-7">
        <!-- Book info -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-book me-2"></i>Book</div>
            <div class="card-body">
                <div class="d-flex gap-3">
                    <img src="{{ $borrow->book->cover_url }}" alt="{{ $borrow->book->title }}"
                         class="book-cover-lg"
                         onerror="this.src='https://images.pexels.com/photos/1029141/pexels-photo-1029141.jpeg?w=140'">
                    <div>
                        <h6 class="fw-bold mb-1">{{ $borrow->book->title }}</h6>
                        <div style="font-size:13px;color:var(--text-secondary);margin-bottom:8px">by {{ $borrow->book->author->name }}</div>
                        <div style="font-size:12px;color:var(--text-secondary)">
                            <span style="background:{{ $borrow->book->category->color }}22;color:{{ $borrow->book->category->color }};padding:2px 8px;border-radius:20px;font-size:12px;font-weight:500">
                                {{ $borrow->book->category->name }}
                            </span>
                            @if($borrow->book->isbn)
                                <span class="ms-2"><code>{{ $borrow->book->isbn }}</code></span>
                            @endif
                        </div>
                        <div class="mt-2">
                            <a href="{{ route('books.show', $borrow->book) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye me-1"></i> View Book
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student info -->
        <div class="card">
            <div class="card-header"><i class="bi bi-person me-2"></i>Student</div>
            <div class="card-body">
                @if($borrow->student_info)
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="width:48px;height:48px;background:#1d4ed8;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;font-weight:700;flex-shrink:0">
                        {{ strtoupper($borrow->student_info->first_name[0]) }}
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:15px">{{ $borrow->student_info->full_name }}</div>
                        <div style="font-size:12px;color:var(--text-secondary)">
                            ID: {{ $borrow->student_info->student_id }} &bull;
                            {{ $borrow->student_info->course ?? $borrow->student_info->program ?? 'N/A' }} &bull;
                            {{ $borrow->student_info->year_level_label }}
                        </div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary)">Section</div>
                        <div>{{ $borrow->student_info->section ?? '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div style="font-size:11px;color:var(--text-secondary)">Enrollment Status</div>
                        <span class="badge-status badge-{{ $borrow->student_info->enrollment_status }}">
                            {{ ucfirst($borrow->student_info->enrollment_status) }}
                        </span>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('students.show', $borrow->student_info->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-person me-1"></i> View Student Profile
                    </a>
                </div>
                @else
                <p class="text-muted mb-0" style="font-size:13px">Student information not available.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Return Modal -->
@if(in_array($borrow->status, ['borrowed', 'overdue']))
<div class="modal fade" id="returnModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 8px 32px rgba(0,0,0,0.15)">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-arrow-down-circle me-2 text-success"></i>Process Return</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('borrowing.return', $borrow) }}">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:13px">
                        <i class="bi bi-info-circle me-2"></i>
                        Returning: <strong>{{ $borrow->book->title }}</strong>
                        @if($borrow->isOverdue())
                            <br><strong class="text-danger">⚠ Overdue by {{ $borrow->overdue_days }} day(s). Fine: ₱{{ number_format($borrow->calculateFine(), 2) }}</strong>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Return Status</label>
                        <select name="status" class="form-select">
                            <option value="returned">Returned (Book received)</option>
                            <option value="lost">Lost (Book not returned)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" placeholder="Optional notes about condition, etc."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-lg me-1"></i> Confirm Return
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
