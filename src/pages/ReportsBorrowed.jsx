import { useState, useEffect } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { supabase, formatDate, statusBadge } from '../lib/supabase';

export default function ReportsBorrowed() {
  const [searchParams, setSearchParams] = useSearchParams();
  const [transactions, setTransactions] = useState([]);
  const [loading, setLoading] = useState(true);
  const dateFrom = searchParams.get('from') || '';
  const dateTo = searchParams.get('to') || '';

  useEffect(() => { loadReport(); }, [dateFrom, dateTo]);

  async function loadReport() {
    setLoading(true);
    let query = supabase.from('borrow_transactions').select('id, transaction_code, student_id, borrowed_date, due_date, status, book_id, books(title, authors(name), categories(name)), users(name)').eq('status', 'borrowed').order('borrowed_date', { ascending: false });
    if (dateFrom) query = query.gte('borrowed_date', dateFrom);
    if (dateTo) query = query.lte('borrowed_date', dateTo);
    const { data } = await query;
    setTransactions(data || []);
    setLoading(false);
  }

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">Borrowed Books Report</h1>
      </div>

      <div className="card mb-4">
        <div className="card-body flex flex-wrap gap-3 items-end">
          <div><label className="form-label">From</label><input type="date" className="form-input" value={dateFrom} onChange={e => { const p = new URLSearchParams(searchParams); if (e.target.value) p.set('from', e.target.value); else p.delete('from'); setSearchParams(p); }} /></div>
          <div><label className="form-label">To</label><input type="date" className="form-input" value={dateTo} onChange={e => { const p = new URLSearchParams(searchParams); if (e.target.value) p.set('to', e.target.value); else p.delete('to'); setSearchParams(p); }} /></div>
          <div className="text-sm text-slate-500 pt-5">{transactions.length} records</div>
        </div>
      </div>

      <div className="card">
        <div className="table-container">
          {loading ? <div className="p-8 text-center text-slate-400">Loading...</div> : transactions.length === 0 ? (
            <div className="empty-state py-12"><p>No borrowed books</p></div>
          ) : (
            <table className="data-table">
              <thead><tr><th>Code</th><th>Book</th><th>Author</th><th>Category</th><th>Borrowed</th><th>Due</th><th>View</th></tr></thead>
              <tbody>
                {transactions.map(t => (
                  <tr key={t.id}>
                    <td className="font-mono text-xs">{t.transaction_code}</td>
                    <td>{t.books?.title}</td>
                    <td>{t.books?.authors?.name}</td>
                    <td>{t.books?.categories?.name}</td>
                    <td>{formatDate(t.borrowed_date)}</td>
                    <td>{formatDate(t.due_date)}</td>
                    <td><Link to={`/borrowing/${t.id}`} className="btn-secondary btn-sm">View</Link></td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      </div>
    </div>
  );
}
