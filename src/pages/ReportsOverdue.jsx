import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { supabase, formatDate, formatCurrency, FINE_PER_DAY, statusBadge } from '../lib/supabase';
import { useAuth } from '../lib/auth';

export default function ReportsOverdue() {
  const { dbUser } = useAuth();
  const [transactions, setTransactions] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => { loadReport(); }, []);

  async function loadReport() {
    setLoading(true);
    const { data } = await supabase.from('borrow_transactions').select('id, transaction_code, student_id, borrowed_date, due_date, status, book_id, books(title)').in('status', ['borrowed', 'overdue']).lt('due_date', new Date().toISOString()).order('due_date');
    setTransactions(data || []);
    setLoading(false);
  }

  async function syncOverdue() {
    const { data: borrowed } = await supabase.from('borrow_transactions').select('id').eq('status', 'borrowed').lt('due_date', new Date().toISOString());
    if (borrowed?.length) {
      await supabase.from('borrow_transactions').update({ status: 'overdue', updated_at: new Date().toISOString() }).in('id', borrowed.map(b => b.id));
    }
    loadReport();
  }

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title flex items-center gap-2"><span className="pulse-dot" /> Overdue Books</h1>
        <button onClick={syncOverdue} className="btn-secondary btn-sm">Sync Status</button>
      </div>

      <div className="card">
        <div className="table-container">
          {loading ? <div className="p-8 text-center text-slate-400">Loading...</div> : transactions.length === 0 ? (
            <div className="empty-state py-12"><p>No overdue books</p></div>
          ) : (
            <table className="data-table">
              <thead><tr><th>Code</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Days Overdue</th><th>Fine</th><th>View</th></tr></thead>
              <tbody>
                {transactions.map(t => {
                  const days = Math.ceil((new Date() - new Date(t.due_date)) / 86400000);
                  return (
                    <tr key={t.id}>
                      <td className="font-mono text-xs">{t.transaction_code}</td>
                      <td>{t.books?.title}</td>
                      <td>{formatDate(t.borrowed_date)}</td>
                      <td className="text-red-600">{formatDate(t.due_date)}</td>
                      <td><span className="badge-overdue">{days} days</span></td>
                      <td className="font-medium">{formatCurrency(days * FINE_PER_DAY)}</td>
                      <td><Link to={`/borrowing/${t.id}`} className="btn-secondary btn-sm">View</Link></td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          )}
        </div>
      </div>
    </div>
  );
}
