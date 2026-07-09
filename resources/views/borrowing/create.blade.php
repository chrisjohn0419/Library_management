@extends('layouts.app')

@section('title', 'Borrow Book')
@section('page-title', 'Borrow a Book')

@push('styles')
<style>
.search-wrapper { position: relative; }
.step-badge {
    width: 28px; height: 28px;
    background: var(--primary);
    color: #fff;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
    flex-shrink: 0;
}
.step-card {
    border-left: 3px solid var(--primary);
    background: var(--surface);
    border-radius: 10px;
    padding: 20px;
    border: 1px solid var(--border);
}
.step-card .step-title {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
}
</style>
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <form method="POST" action="{{ route('borrowing.store') }}" id="borrowForm">
            @csrf

            <!-- Step 1: Find Student -->
            <div class="step-card mb-3">
                <div class="step-title">
                    <span class="step-badge">1</span>
                    Find Student
                </div>

                <div class="search-wrapper mb-3">
                    <label class="form-label">Search by Student ID, First Name, or Last Name</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent"><i class="bi bi-search text-secondary"></i></span>
                        <input type="text" id="studentSearch" class="form-control"
                               placeholder="Type to search active enrolled students..."
                               autocomplete="off">
                        <span class="input-group-text bg-transparent" id="searchSpinner" style="display:none">
                            <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                        </span>
                    </div>
                    <div class="student-search-results" id="searchResults"></div>
                </div>

                <!-- Hidden fields -->
                <input type="hidden" name="student_id" id="selectedStudentId">

                <!-- Student info card -->
                <div id="studentCard" style="display:none">
                    <div class="student-card">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width:44px;height:44px;background:#1d4ed8;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px;font-weight:700;flex-shrink:0" id="studentInitial">?</div>
                                <div>
                                    <div style="font-weight:700;font-size:15px" id="studentName">—</div>
                                    <div style="font-size:12px;color:var(--text-secondary)">
                                        <span id="studentIdDisplay"></span> &bull;
                                        <span id="studentCourse"></span> &bull;
                                        <span id="studentYear"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column align-items-end gap-1">
                                <span class="badge-status badge-active"><i class="bi bi-check-circle me-1"></i>Active</span>
                                <div style="font-size:11px;color:var(--text-secondary)">
                                    <span id="studentBorrowCount">0</span> book(s) currently borrowed
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="fineWarning" class="alert alert-warning mt-2 mb-0 d-none" style="font-size:13px">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Unpaid fines:</strong> <span id="fineAmount"></span> — Student must settle fines before borrowing.
                    </div>
                </div>

                <div id="noStudentMsg" class="text-center text-muted py-3" style="font-size:13px;display:block">
                    <i class="bi bi-person-search" style="font-size:28px;opacity:.3;display:block;margin-bottom:8px"></i>
                    Search and select an active student to continue
                </div>
            </div>

            <!-- Step 2: Select Book -->
            <div class="step-card mb-3">
                <div class="step-title">
                    <span class="step-badge">2</span>
                    Select Book
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Book <span class="text-danger">*</span></label>
                        <select name="book_id" id="bookSelect" class="form-select @error('book_id') is-invalid @enderror" required>
                            <option value="">— Select a book —</option>
                            @foreach($books as $book)
                                <option value="{{ $book->id }}"
                                        data-copies="{{ $book->available_copies }}"
                                        data-author="{{ $book->author->name }}"
                                        data-category="{{ $book->category->name }}"
                                        {{ request('book_id') == $book->id || old('book_id') == $book->id ? 'selected' : '' }}>
                                    {{ $book->title }} — {{ $book->author->name }} ({{ $book->available_copies }} available)
                                </option>
                            @endforeach
                        </select>
                        @error('book_id')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <div id="bookInfo" class="mt-2" style="display:none">
                            <div style="font-size:12px;color:var(--text-secondary);padding:6px 0">
                                <i class="bi bi-info-circle me-1"></i>
                                <span id="bookAuthorInfo"></span> &bull; <span id="bookCategoryInfo"></span> &bull;
                                <strong id="bookCopiesInfo" style="color:#16a34a"></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 3: Due Date -->
            <div class="step-card mb-4">
                <div class="step-title">
                    <span class="step-badge">3</span>
                    Set Due Date &amp; Remarks
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" id="dueDate"
                               class="form-control @error('due_date') is-invalid @enderror"
                               value="{{ old('due_date') }}"
                               min="{{ now()->addDay()->format('Y-m-d') }}"
                               required>
                        @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Default borrow period: {{ config('library.max_borrow_days', 14) }} days</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Remarks</label>
                        <input type="text" name="remarks" class="form-control" value="{{ old('remarks') }}"
                               placeholder="Optional notes">
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-5" id="submitBtn" disabled>
                    <i class="bi bi-check-circle me-2"></i> Confirm Borrow
                </button>
                <a href="{{ route('borrowing.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Set default due date
const defaultDays = {{ config('library.max_borrow_days', 14) }};
const dueDate = document.getElementById('dueDate');
if (!dueDate.value) {
    const d = new Date();
    d.setDate(d.getDate() + defaultDays);
    dueDate.value = d.toISOString().split('T')[0];
}

// Student search
let searchTimeout;
const searchInput = document.getElementById('studentSearch');
const searchResults = document.getElementById('searchResults');
const selectedStudentId = document.getElementById('selectedStudentId');
const studentCard = document.getElementById('studentCard');
const noStudentMsg = document.getElementById('noStudentMsg');
const submitBtn = document.getElementById('submitBtn');

function updateSubmitState() {
    const hasStudent = selectedStudentId.value !== '';
    const hasBook = document.getElementById('bookSelect').value !== '';
    submitBtn.disabled = !(hasStudent && hasBook);
}

searchInput.addEventListener('input', function () {
    clearTimeout(searchTimeout);
    const q = this.value.trim();
    if (q.length < 2) {
        searchResults.style.display = 'none';
        return;
    }
    document.getElementById('searchSpinner').style.display = 'flex';
    searchTimeout = setTimeout(() => fetchStudents(q), 300);
});

document.addEventListener('click', function (e) {
    if (!e.target.closest('.search-wrapper')) {
        searchResults.style.display = 'none';
    }
});

async function fetchStudents(q) {
    try {
        const res = await fetch(`{{ route('students.search') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        renderResults(data.students);
    } catch (e) {
        searchResults.innerHTML = '<div class="student-search-item text-danger">Error fetching students.</div>';
        searchResults.style.display = 'block';
    } finally {
        document.getElementById('searchSpinner').style.display = 'none';
    }
}

function renderResults(students) {
    if (!students.length) {
        searchResults.innerHTML = '<div class="student-search-item text-muted">No active students found.</div>';
        searchResults.style.display = 'block';
        return;
    }

    searchResults.innerHTML = students.map(s => `
        <div class="student-search-item" onclick="selectStudent(${JSON.stringify(s).replace(/"/g, '&quot;')})">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="s-name">${s.full_name}</div>
                    <div class="s-meta">${s.student_id} &bull; ${s.course || 'N/A'} &bull; ${s.year_level}</div>
                </div>
                <span class="badge-status badge-active" style="flex-shrink:0">Active</span>
            </div>
        </div>
    `).join('');
    searchResults.style.display = 'block';
}

function selectStudent(student) {
    selectedStudentId.value = student.id;
    searchInput.value = student.full_name;
    searchResults.style.display = 'none';

    // Populate student card
    document.getElementById('studentInitial').textContent = student.full_name.charAt(0).toUpperCase();
    document.getElementById('studentName').textContent = student.full_name;
    document.getElementById('studentIdDisplay').textContent = student.student_id;
    document.getElementById('studentCourse').textContent = student.course || 'N/A';
    document.getElementById('studentYear').textContent = student.year_level;
    document.getElementById('studentBorrowCount').textContent = student.active_borrows;

    const fineWarning = document.getElementById('fineWarning');
    if (student.pending_fines > 0) {
        document.getElementById('fineAmount').textContent = '₱' + parseFloat(student.pending_fines).toFixed(2);
        fineWarning.classList.remove('d-none');
    } else {
        fineWarning.classList.add('d-none');
    }

    studentCard.style.display = 'block';
    noStudentMsg.style.display = 'none';
    updateSubmitState();
}

// Book selection info
document.getElementById('bookSelect').addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (opt.value) {
        document.getElementById('bookAuthorInfo').textContent = opt.dataset.author;
        document.getElementById('bookCategoryInfo').textContent = opt.dataset.category;
        document.getElementById('bookCopiesInfo').textContent = opt.dataset.copies + ' copies available';
        document.getElementById('bookInfo').style.display = 'block';
    } else {
        document.getElementById('bookInfo').style.display = 'none';
    }
    updateSubmitState();
});

// Pre-select book if query param
@if(request('book_id'))
document.getElementById('bookSelect').dispatchEvent(new Event('change'));
@endif
</script>
@endpush
