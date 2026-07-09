<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Library Management System</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary: #1d4ed8;
            --primary-dark: #1e40af;
            --primary-light: #dbeafe;
            --secondary: #0f172a;
            --accent: #0ea5e9;
            --success: #16a34a;
            --warning: #d97706;
            --danger: #dc2626;
            --info: #0891b2;
            --sidebar-width: 260px;
            --header-height: 64px;
            --bg: #f8fafc;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --text-muted: #94a3b8;
        }

        [data-theme="dark"] {
            --bg: #0f172a;
            --surface: #1e293b;
            --border: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text-primary);
            font-size: 14px;
            line-height: 1.5;
            transition: background 0.2s, color 0.2s;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--secondary);
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .sidebar-logo {
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            flex-shrink: 0;
        }

        .sidebar-logo h5 {
            color: #fff;
            font-weight: 700;
            font-size: 15px;
            margin: 0;
            line-height: 1.3;
        }

        .sidebar-logo span {
            color: #60a5fa;
            font-size: 12px;
            font-weight: 400;
        }

        .sidebar-nav {
            padding: 12px 0;
            flex: 1;
        }

        .nav-section-label {
            padding: 8px 20px 4px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255,255,255,0.3);
        }

        .sidebar .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            color: rgba(255,255,255,0.65);
            font-size: 13.5px;
            font-weight: 400;
            text-decoration: none;
            border-radius: 0;
            transition: all 0.15s;
            position: relative;
        }

        .sidebar .nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,0.06);
        }

        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(59, 130, 246, 0.2);
            font-weight: 500;
        }

        .sidebar .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #3b82f6;
            border-radius: 0 2px 2px 0;
        }

        .sidebar .nav-link i {
            font-size: 15px;
            width: 18px;
            flex-shrink: 0;
        }

        .sidebar-footer {
            padding: 12px 16px;
            border-top: 1px solid rgba(255,255,255,0.08);
            flex-shrink: 0;
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-radius: 8px;
            transition: background 0.15s;
            text-decoration: none;
        }

        .user-badge:hover { background: rgba(255,255,255,0.06); }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .user-name {
            color: #fff;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.2;
        }

        .user-role {
            color: rgba(255,255,255,0.4);
            font-size: 11px;
        }

        /* Main content */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Topbar */
        .topbar {
            height: var(--header-height);
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .page-title {
            font-size: 17px;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            border: none;
            background: transparent;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.15s;
            font-size: 16px;
        }

        .btn-icon:hover {
            background: var(--border);
            color: var(--text-primary);
        }

        /* Content area */
        .content-area {
            flex: 1;
            padding: 24px;
        }

        /* Cards */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border);
            padding: 16px 20px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .card-body { padding: 20px; }

        /* Stat cards */
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.15s, box-shadow 0.15s;
        }

        .stat-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 2px;
            color: var(--text-primary);
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Tables */
        .table {
            color: var(--text-primary);
            margin: 0;
            font-size: 13.5px;
        }

        .table th {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            background: var(--bg);
            border-color: var(--border);
            padding: 10px 16px;
            white-space: nowrap;
        }

        .table td {
            border-color: var(--border);
            padding: 12px 16px;
            vertical-align: middle;
        }

        .table tbody tr:hover { background: rgba(59, 130, 246, 0.03); }

        /* Badges */
        .badge-status {
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-borrowed { background: #dbeafe; color: #1d4ed8; }
        .badge-returned { background: #dcfce7; color: #16a34a; }
        .badge-overdue { background: #fee2e2; color: #dc2626; }
        .badge-lost { background: #fef3c7; color: #d97706; }
        .badge-available { background: #dcfce7; color: #16a34a; }
        .badge-unavailable { background: #fee2e2; color: #dc2626; }
        .badge-active { background: #dcfce7; color: #16a34a; }
        .badge-inactive { background: #f1f5f9; color: #64748b; }

        /* Forms */
        .form-control, .form-select {
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13.5px;
            background: var(--surface);
            color: var(--text-primary);
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.1);
            background: var(--surface);
            color: var(--text-primary);
        }

        .form-label {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        /* Buttons */
        .btn {
            font-size: 13px;
            font-weight: 500;
            border-radius: 8px;
            padding: 8px 16px;
            transition: all 0.15s;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        /* Search results dropdown */
        .student-search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            z-index: 1000;
            max-height: 300px;
            overflow-y: auto;
            display: none;
        }

        .student-search-item {
            padding: 10px 14px;
            cursor: pointer;
            border-bottom: 1px solid var(--border);
            transition: background 0.1s;
        }

        .student-search-item:last-child { border-bottom: none; }
        .student-search-item:hover { background: var(--primary-light); }

        .student-search-item .s-name {
            font-weight: 600;
            font-size: 13.5px;
            color: var(--text-primary);
        }

        .student-search-item .s-meta {
            font-size: 12px;
            color: var(--text-secondary);
        }

        /* Student card */
        .student-card {
            background: var(--primary-light);
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 16px;
        }

        /* Book cover */
        .book-cover {
            width: 48px;
            height: 64px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid var(--border);
        }

        .book-cover-lg {
            width: 140px;
            height: 186px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        /* Alerts */
        .alert {
            border: none;
            border-radius: 10px;
            font-size: 13.5px;
        }

        /* Pagination */
        .pagination .page-link {
            border-color: var(--border);
            color: var(--text-primary);
            font-size: 13px;
        }

        .pagination .page-item.active .page-link {
            background: var(--primary);
            border-color: var(--primary);
        }

        /* Dark mode adjustments */
        [data-theme="dark"] .table th { background: #0f172a; }
        [data-theme="dark"] .form-control,
        [data-theme="dark"] .form-select { background: #1e293b; border-color: #334155; color: #f1f5f9; }
        [data-theme="dark"] .form-control::placeholder { color: #64748b; }
        [data-theme="dark"] .student-search-results { background: #1e293b; }
        [data-theme="dark"] .student-card { background: rgba(59,130,246,0.1); border-color: rgba(59,130,246,0.3); }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-wrapper { margin-left: 0; }
        }

        /* Breadcrumb */
        .breadcrumb { font-size: 13px; }
        .breadcrumb-item + .breadcrumb-item::before { color: var(--text-muted); }

        /* Section header */
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 12px;
            flex-wrap: wrap;
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }

        /* Overdue indicator pulse */
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
        .pulse-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #dc2626;
            animation: pulse-dot 1.5s infinite;
        }

        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 48px;
            opacity: 0.3;
            display: block;
            margin-bottom: 12px;
        }
    </style>

    @stack('styles')
</head>
<body>

{{-- Sidebar --}}
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div style="display:flex;align-items:center;gap:10px">
            <div style="width:32px;height:32px;background:#3b82f6;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="bi bi-book-fill" style="color:#fff;font-size:16px"></i>
            </div>
            <div>
                <h5>LibraryMS</h5>
                <span>School Library System</span>
            </div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        <div class="nav-section-label mt-2">Books</div>
        <a href="{{ route('books.index') }}" class="nav-link {{ request()->routeIs('books.*') ? 'active' : '' }}">
            <i class="bi bi-book"></i> All Books
        </a>
        <a href="{{ route('books.create') }}" class="nav-link {{ request()->routeIs('books.create') ? 'active' : '' }}">
            <i class="bi bi-plus-circle"></i> Add Book
        </a>
        <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
            <i class="bi bi-tag"></i> Categories
        </a>
        <a href="{{ route('authors.index') }}" class="nav-link {{ request()->routeIs('authors.*') ? 'active' : '' }}">
            <i class="bi bi-person-lines-fill"></i> Authors
        </a>

        <div class="nav-section-label mt-2">Circulation</div>
        <a href="{{ route('borrowing.create') }}" class="nav-link {{ request()->routeIs('borrowing.create') ? 'active' : '' }}">
            <i class="bi bi-arrow-up-circle"></i> Borrow Book
        </a>
        <a href="{{ route('borrowing.index') }}" class="nav-link {{ request()->routeIs('borrowing.index') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i> Transactions
        </a>

        <div class="nav-section-label mt-2">Reports</div>
        <a href="{{ route('reports.borrowed') }}" class="nav-link {{ request()->routeIs('reports.borrowed') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-text"></i> Borrowed
        </a>
        <a href="{{ route('reports.returned') }}" class="nav-link {{ request()->routeIs('reports.returned') ? 'active' : '' }}">
            <i class="bi bi-check-circle"></i> Returned
        </a>
        <a href="{{ route('reports.overdue') }}" class="nav-link {{ request()->routeIs('reports.overdue') ? 'active' : '' }}">
            <i class="bi bi-exclamation-circle"></i> Overdue
        </a>
        <a href="{{ route('reports.fines') }}" class="nav-link {{ request()->routeIs('reports.fines') ? 'active' : '' }}">
            <i class="bi bi-cash-stack"></i> Fines
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="{{ route('profile') }}" class="user-badge">
            <img src="{{ auth()->user()->avatar_url }}" alt="Avatar" class="user-avatar">
            <div>
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ ucfirst(auth()->user()->role) }}</div>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" style="width:100%;background:none;border:none;padding:8px;border-radius:8px;color:rgba(255,255,255,0.4);font-size:12px;cursor:pointer;text-align:left;transition:all .15s;" onmouseover="this.style.background='rgba(255,255,255,0.06)';this.style.color='rgba(255,255,255,0.7)'" onmouseout="this.style.background='none';this.style.color='rgba(255,255,255,0.4)'">
                <i class="bi bi-box-arrow-right me-2"></i> Sign Out
            </button>
        </form>
    </div>
</aside>

{{-- Main wrapper --}}
<div class="main-wrapper">
    {{-- Topbar --}}
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:12px">
            <button class="btn-icon d-md-none" onclick="document.getElementById('sidebar').classList.toggle('open')">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
        </div>

        <div class="topbar-actions">
            <button class="btn-icon" id="themeToggle" title="Toggle dark mode">
                <i class="bi bi-moon-fill" id="themeIcon"></i>
            </button>
            <a href="{{ route('borrowing.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus me-1"></i> Borrow Book
            </a>
        </div>
    </header>

    {{-- Flash messages --}}
    @if(session('success'))
    <div class="mx-4 mt-3">
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="mx-4 mt-3">
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    @endif

    @if($errors->any())
    <div class="mx-4 mt-3">
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    @endif

    {{-- Content --}}
    <main class="content-area">
        @yield('content')
    </main>

    <footer style="padding:16px 24px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted);text-align:center">
        &copy; {{ date('Y') }} School Library Management System
    </footer>
</div>

{{-- Overlay for mobile sidebar --}}
<div id="sidebarOverlay" onclick="document.getElementById('sidebar').classList.remove('open')" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999"></div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
// Dark mode toggle
const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const html = document.documentElement;

const savedTheme = localStorage.getItem('theme') || 'light';
html.dataset.theme = savedTheme;
themeIcon.className = savedTheme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-fill';

themeToggle.addEventListener('click', () => {
    const isDark = html.dataset.theme === 'dark';
    const newTheme = isDark ? 'light' : 'dark';
    html.dataset.theme = newTheme;
    localStorage.setItem('theme', newTheme);
    themeIcon.className = newTheme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-fill';
});

// Mobile sidebar
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

function updateSidebar() {
    if (window.innerWidth <= 768) {
        overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
    } else {
        overlay.style.display = 'none';
        sidebar.classList.remove('open');
    }
}

const origToggle = sidebar.classList.toggle.bind(sidebar.classList);
new MutationObserver(updateSidebar).observe(sidebar, { attributes: true, attributeFilter: ['class'] });
window.addEventListener('resize', updateSidebar);
</script>

@stack('scripts')
</body>
</html>
