import { useState, useEffect } from 'react';
import { supabase, formatCurrency, formatDate, FINE_PER_DAY, statusBadge } from '../lib/supabase';
import { Bar } from 'react-chartjs-2';
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend } from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

export default function Dashboard() {
  const [stats, setStats] = useState(null);
  const [recent, setRecent] = useState([]);
  const [overdue, setOverdue] = useState([]);
  const [chartData, setChartData] = useState(Array(12).fill(0));
  const [logs, setLogs] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadDashboard();
  }, []);

  async function loadDashboard() {
    try {
      const [booksRes, availableRes, borrowedRes, returnedRes, overdueRes, finesRes] = await Promise.all([
        supabase.from('books').select('id', { count: 'exact', head: true }),
        supabase.from('books').select('id', { count: 'exact', head: true }).gt('available_copies', 0),
        supabase.from('borrow_transactions').select('id', { count: 'exact', head: true }).eq('status', 'borrowed'),
        supabase.from('borrow_transactions').select('id', { count: 'exact', head: true }).eq('status', 'returned'),
        supabase.from('borrow_transactions').select('id, due_date', { count: 'exact' }).in('status', ['borrowed', 'overdue']).lt('due_date', new Date().toISOString()),
        supabase.from('fines').select('amount').eq('status', 'pending'),
      ]);

      setStats({
        total_books: booksRes.count || 0,
        available_books: availableRes.count || 0,
        borrowed_books: borrowedRes.count || 0,
        returned_books: returnedRes.count || 0,
        overdue_books: overdueRes.count || 0,
        pending_fines: finesRes.data?.reduce((s, f) => s + Number(f.amount), 0) || 0,
      });

      const { data: recentTxns } = await supabase
        .from('borrow_transactions')
        .select('id, transaction_code, borrowed_date, due_date, returned_date, status, book_id, books(title), librarian_id, users(name)')
        .order('created_at', { ascending: false })
        .limit(10);
      setRecent(recentTxns || []);

      const { data: overdueTxns } = await supabase
        .from('borrow_transactions')
        .select('id, transaction_code, due_date, status, book_id, books(title)')
        .in('status', ['borrowed', 'overdue'])
        .lt('due_date', new Date().toISOString())
        .order('due_date')
        .limit(5);
      setOverdue(overdueTxns || []);

      const { data: logData } = await supabase
        .from('activity_logs')
        .select('action, description, created_at, user_id, users(name)')
        .order('created_at', { ascending: false })
        .limit(10);
      setLogs(logData || []);

      const year = new Date().getFullYear();
      const { data: monthlyData } = await supabase
        .from('borrow_transactions')
        .select('borrowed_date')
        .gte('borrowed_date', `${year}-01-01`)
        .lte('borrowed_date', `${year}-12-31`);
      const monthCounts = Array(12).fill(0);
      (monthlyData || []).forEach(t => {
        const m = new Date(t.borrowed_date).getMonth();
        monthCounts[m]++;
      });
      setChartData(monthCounts);
    } finally {
      setLoading(false);
    }
  }

  if (loading) return <div className="flex justify-center py-12"><div className="animate-spin w-8 h-8 border-4 border-primary border-t-transparent rounded-full" /></div>;

  const statCards = stats ? [
    { label: 'Total Books', value: stats.total_books, icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', color: 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400' },
    { label: 'Available', value: stats.available_books, icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', color: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400' },
    { label: 'Borrowed', value: stats.borrowed_books, icon: 'M7 11l5-5m0 0l5 5m-5-5v12', color: 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400' },
    { label: 'Returned', value: stats.returned_books, icon: 'M5 13l4 4L19 7', color: 'bg-cyan-100 text-cyan-600 dark:bg-cyan-900/30 dark:text-cyan-400' },
    { label: 'Overdue', value: stats.overdue_books, icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', color: 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400' },
    { label: 'Pending Fines', value: formatCurrency(stats.pending_fines), icon: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', color: 'bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400' },
  ] : [];

  return (
    <div>
      <h1 className="page-title mb-6">Dashboard</h1>

      {/* Stats */}
      <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        {statCards.map(s => (
          <div key={s.label} className="stat-card">
            <div className={`stat-icon ${s.color}`}>
              <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}><path strokeLinecap="round" strokeLinejoin="round" d={s.icon}/></svg>
            </div>
            <div>
              <div className="text-xl font-bold text-slate-900 dark:text-white leading-tight">{s.value}</div>
              <div className="text-xs text-slate-500 font-medium">{s.label}</div>
            </div>
          </div>
        ))}
      </div>

      <div className="grid lg:grid-cols-2 gap-6 mb-6">
        {/* Chart */}
        <div className="card">
          <div className="card-header">Monthly Borrowing Trend</div>
          <div className="card-body">
            <Bar data={{
              labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
              datasets: [{ label: 'Books Borrowed', data: chartData, backgroundColor: '#3b82f6', borderRadius: 6 }],
            }} options={{ responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }} />
          </div>
        </div>

        {/* Overdue */}
        <div className="card">
          <div className="card-header flex items-center gap-2">
            <span className="pulse-dot" /> Overdue Books
          </div>
          <div className="card-body p-0">
            {overdue.length === 0 ? (
              <div className="empty-state py-8"><p>No overdue books</p></div>
            ) : (
              <table className="data-table">
                <thead><tr><th>Code</th><th>Book</th><th>Due</th></tr></thead>
                <tbody>
                  {overdue.map(t => (
                    <tr key={t.id}>
                      <td className="font-mono text-xs">{t.transaction_code}</td>
                      <td>{t.books?.title}</td>
                      <td className="text-red-600 font-medium">{formatDate(t.due_date)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>
      </div>

      <div className="grid lg:grid-cols-2 gap-6">
        {/* Recent Transactions */}
        <div className="card">
          <div className="card-header">Recent Transactions</div>
          <div className="card-body p-0">
            {recent.length === 0 ? (
              <div className="empty-state py-8"><p>No transactions yet</p></div>
            ) : (
              <table className="data-table">
                <thead><tr><th>Code</th><th>Book</th><th>Borrowed</th><th>Status</th></tr></thead>
                <tbody>
                  {recent.map(t => (
                    <tr key={t.id}>
                      <td className="font-mono text-xs">{t.transaction_code}</td>
                      <td>{t.books?.title}</td>
                      <td>{formatDate(t.borrowed_date)}</td>
                      <td><span className={statusBadge(t.status)}>{t.status}</span></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>

        {/* Activity Log */}
        <div className="card">
          <div className="card-header">Activity Log</div>
          <div className="card-body p-0">
            {logs.length === 0 ? (
              <div className="empty-state py-8"><p>No activity yet</p></div>
            ) : (
              <table className="data-table">
                <thead><tr><th>Action</th><th>Description</th><th>When</th></tr></thead>
                <tbody>
                  {logs.map((l, i) => (
                    <tr key={i}>
                      <td><span className="badge bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">{l.action}</span></td>
                      <td className="max-w-[200px] truncate">{l.description}</td>
                      <td className="text-slate-400 text-xs">{formatDate(l.created_at)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
