@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@push('styles')
<style>
.chart-container { position: relative; height: 220px; }
.log-item { padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
.log-item:last-child { border-bottom: none; }
.log-time { font-size: 11px; color: var(--text-muted); }
</style>
@endpush

@section('content')
<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#1d4ed8">
                <i class="bi bi-book-fill"></i>
            </div>
            <div>
                <div class="stat-value">{{ number_format($stats['total_books']) }}</div>
                <div class="stat-label">Total Books</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#16a34a">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div>
                <div class="stat-value">{{ number_format($stats['available_books']) }}</div>
                <div class="stat-label">Available</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7;color:#d97706">
                <i class="bi bi-arrow-up-circle-fill"></i>
            </div>
            <div>
                <div class="stat-value">{{ number_format($stats['borrowed_books']) }}</div>
                <div class="stat-label">Borrowed</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#16a34a">
                <i class="bi bi-arrow-down-circle-fill"></i>
            </div>
            <div>
                <div class="stat-value">{{ number_format($stats['returned_books']) }}</div>
                <div class="stat-label">Returned</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#dc2626">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div>
                <div class="stat-value">{{ number_format($stats['overdue_books']) }}</div>
                <div class="stat-label">Overdue</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fce7f3;color:#db2777">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div>
                <div class="stat-value">₱{{ number_format($stats['pending_fines'], 0) }}</div>
                <div class="stat-label">Pending Fines</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Chart -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Monthly Borrowing — {{ date('Y') }}</span>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="borrowChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick actions -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-lightning-fill me-2 text-warning"></i>Quick Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                <a href="{{ route('borrowing.create') }}" class="btn btn-primary w-100 text-start">
                    <i class="bi bi-arrow-up-circle me-2"></i> Borrow a Book
                </a>
                <a href="{{ route('books.create') }}" class="btn btn-outline-primary w-100 text-start">
                    <i class="bi bi-plus-circle me-2"></i> Add New Book
                </a>
                <a href="{{ route('reports.overdue') }}" class="btn btn-outline-danger w-100 text-start">
                    <i class="bi bi-exclamation-circle me-2"></i> View Overdue Books
                    @if($stats['overdue_books'] > 0)
                        <span class="badge bg-danger float-end">{{ $stats['overdue_books'] }}</span>
                    @endif
                </a>
                <a href="{{ route('reports.fines') }}" class="btn btn-outline-warning w-100 text-start">
                    <i class="bi bi-cash me-2"></i> Manage Fines
                </a>
                <form method="POST" action="{{ route('borrowing.update-overdue') }}" class="mt-auto">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary w-100 text-start">
                        <i class="bi bi-arrow-repeat me-2"></i> Sync Overdue Status
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent transactions -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-2 text-info"></i>Recent Transactions</span>
                <a href="{{ route('borrowing.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Book</th>
                            <th>Borrowed</th>
                            <th>Due</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $t)
                        <tr>
                            <td>
                                <div class="fw-500" style="font-weight:500">{{ $t->student_info?->full_name ?? 'N/A' }}</div>
                                <div class="text-muted" style="font-size:11px">{{ $t->student_info?->student_id ?? '' }}</div>
                            </td>
                            <td>
                                <div style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $t->book->title }}">
                                    {{ $t->book->title }}
                                </div>
                            </td>
                            <td>{{ $t->borrowed_date->format('M d, Y') }}</td>
                            <td>
                                @if($t->isOverdue())
                                    <span class="text-danger fw-500">{{ $t->due_date->format('M d, Y') }}</span>
                                @else
                                    {{ $t->due_date->format('M d, Y') }}
                                @endif
                            </td>
                            <td>
                                <span class="badge-status badge-{{ $t->status }}">
                                    @if($t->status === 'overdue') <span class="pulse-dot me-1"></span> @endif
                                    {{ ucfirst($t->status) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No transactions yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Activity Log -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-activity me-2 text-success"></i>Recent Activity</div>
            <div class="card-body" style="max-height:360px;overflow-y:auto">
                @forelse($recentLogs as $log)
                <div class="log-item">
                    <div>{{ $log->description }}</div>
                    <div class="log-time">
                        <i class="bi bi-person me-1"></i>{{ $log->user?->name ?? 'System' }}
                        &mdash; {{ $log->created_at->diffForHumans() }}
                    </div>
                </div>
                @empty
                <p class="text-muted text-center py-3" style="font-size:13px">No activity yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const chartData = @json($chartData);
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

const isDark = document.documentElement.dataset.theme === 'dark';
const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
const textColor = isDark ? '#94a3b8' : '#64748b';

const ctx = document.getElementById('borrowChart').getContext('2d');
const chart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: months,
        datasets: [{
            label: 'Books Borrowed',
            data: chartData,
            backgroundColor: 'rgba(29, 78, 216, 0.8)',
            borderRadius: 6,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => ` ${ctx.parsed.y} books borrowed`
                }
            }
        },
        scales: {
            x: {
                grid: { color: gridColor },
                ticks: { color: textColor, font: { size: 11 } }
            },
            y: {
                beginAtZero: true,
                grid: { color: gridColor },
                ticks: { color: textColor, font: { size: 11 }, precision: 0 }
            }
        }
    }
});

// Update chart on theme change
document.getElementById('themeToggle')?.addEventListener('click', () => {
    setTimeout(() => {
        const d = document.documentElement.dataset.theme === 'dark';
        chart.options.scales.x.grid.color = d ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
        chart.options.scales.x.ticks.color = d ? '#94a3b8' : '#64748b';
        chart.options.scales.y.grid.color = d ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
        chart.options.scales.y.ticks.color = d ? '#94a3b8' : '#64748b';
        chart.update();
    }, 100);
});
</script>
@endpush
