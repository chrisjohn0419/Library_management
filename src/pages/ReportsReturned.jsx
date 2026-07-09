import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { supabase, formatDate, statusBadge } from '../lib/supabase';

export default function ReportsReturned() {
  const [transactions, setTransactions] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    supabase.from('borrow_transactions').select('id, transaction_code, student_id, borrowed_date, due_date, returned_date, status, book_id, books(title, authors(name))').eq('status', 'returned').order('returned_date', { ascending: false }).then(r => {
      setTransactions(r.data || []);
      setLoading(false);
    });
  }, []);

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">Returned Books Report</h1>
      </div>

      <div className="card">
        <div className="table-container">
          {loading ? <div className="p-8 text-center text-slate-400">Loading...</div> : transactions.length === 0 ? (
            <div className="empty-state py-12"><p>No returned books</p></div>
          ) : (
            <table className="data-table">
              <thead><tr><th>Code</th><th>Book</th><th>Author</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>View</th></tr></thead>
              <tbody>
                {transactions.map(t => (
                  <tr key={t.id}>
                    <td className="font-mono text-xs">{t.transaction_code}</td>
                    <td>{t.books?.title}</td>
                    <td>{t.books?.authors?.name}</td>
                    <td>{formatDate(t.borrowed_date)}</td>
                    <td>{formatDate(t.due_date)}</td>
                    <td>{formatDate(t.returned_date)}</td>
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
