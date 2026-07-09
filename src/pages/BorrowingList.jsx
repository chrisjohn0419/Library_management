import { useState, useEffect } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { supabase, formatDate, statusBadge } from '../lib/supabase';
import Modal from '../components/Modal';
import { useAuth } from '../lib/auth';

export default function BorrowingList() {
  const { dbUser } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const [transactions, setTransactions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [returnModal, setReturnModal] = useState(null);
  const [returnForm, setReturnForm] = useState({ status: 'returned', remarks: '' });

  const search = searchParams.get('search') || '';
  const statusFilter = searchParams.get('status') || '';

  useEffect(() => { loadTransactions(); }, [search, statusFilter]);

  async function loadTransactions() {
    setLoading(true);
    let query = supabase.from('borrow_transactions').select('id, transaction_code, student_id, borrowed_date, due_date, returned_date, status, book_id, librarian_id, books(title), users(name)').order('created_at', { ascending: false });

    if (statusFilter) query = query.eq('status', statusFilter);

    const { data } = await query;

    if (search && data) {
      const filtered = data.filter(t =>
        t.books?.title?.toLowerCase().includes(search.toLowerCase()) ||
        t.transaction_code?.toLowerCase().includes(search.toLowerCase())
      );
      setTransactions(filtered);
    } else {
      setTransactions(data || []);
    }
    setLoading(false);
  }

  async function handleReturn() {
    if (!returnModal) return;
    const txn = returnModal;
    const today = new Date().toISOString().split('T')[0];
    const dueDate = new Date(txn.due_date);
    const returnDate = new Date(today);
    const overdueDays = Math.max(0, Math.ceil((returnDate - dueDate) / 86400000));

    const updates = {
      returned_date: today,
      status: returnForm.status,
      remarks: returnForm.remarks || null,
      updated_at: new Date().toISOString(),
    };

    await supabase.from('borrow_transactions').update(updates).eq('id', txn.id);

    if (overdueDays > 0) {
      await supabase.from('fines').insert({
        transaction_id: txn.id,
        student_id: txn.student_id,
        amount: overdueDays * 5,
        overdue_days: overdueDays,
        status: 'pending',
      });
    }

    if (returnForm.status === 'returned') {
      const { data: book } = await supabase.from('books').select('available_copies, total_copies').eq('id', txn.book_id).single();
      if (book) {
        const newAvail = book.available_copies + 1;
        await supabase.from('books').update({
          available_copies: newAvail,
          status: newAvail > 0 ? 'available' : 'unavailable',
          updated_at: new Date().toISOString(),
        }).eq('id', txn.book_id);
      }
    }

    await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'book_returned', description: `Book returned, ${overdueDays} days overdue` });

    setReturnModal(null);
    setReturnForm({ status: 'returned', remarks: '' });
    loadTransactions();
  }

  function updateFilter(key, val) {
    const params = new URLSearchParams(searchParams);
    if (val) params.set(key, val); else params.delete(key);
    setSearchParams(params);
  }

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">Borrow Transactions</h1>
        <Link to="/borrowing/create" className="btn-primary btn-sm">
          <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}><path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4"/></svg>
          Borrow Book
        </Link>
      </div>

      <div className="card mb-4">
        <div className="card-body flex flex-wrap gap-3 items-end">
          <div className="flex-1 min-w-[200px]">
            <input className="form-input" placeholder="Search book title or transaction code..." value={search} onChange={e => updateFilter('search', e.target.value)} />
          </div>
          <select className="form-input w-auto" value={statusFilter} onChange={e => updateFilter('status', e.target.value)}>
            <option value="">All Status</option>
            <option value="borrowed">Borrowed</option>
            <option value="returned">Returned</option>
            <option value="overdue">Overdue</option>
            <option value="lost">Lost</option>
          </select>
        </div>
      </div>

      <div className="card">
        <div className="table-container">
          {loading ? (
            <div className="p-8 text-center text-slate-400">Loading...</div>
          ) : transactions.length === 0 ? (
            <div className="empty-state py-12"><p>No transactions found</p></div>
          ) : (
            <table className="data-table">
              <thead><tr><th>Code</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                {transactions.map(t => (
                  <tr key={t.id}>
                    <td><Link to={`/borrowing/${t.id}`} className="text-primary hover:underline font-mono text-xs">{t.transaction_code}</Link></td>
                    <td>{t.books?.title}</td>
                    <td>{formatDate(t.borrowed_date)}</td>
                    <td>{formatDate(t.due_date)}</td>
                    <td>{formatDate(t.returned_date)}</td>
                    <td><span className={statusBadge(t.status)}>{t.status}</span></td>
                    <td>
                      <div className="flex gap-1">
                        <Link to={`/borrowing/${t.id}`} className="btn-secondary btn-sm">View</Link>
                        {['borrowed', 'overdue'].includes(t.status) && (
                          <button onClick={() => setReturnModal(t)} className="btn-primary btn-sm">Return</button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      </div>

      <Modal open={!!returnModal} onClose={() => setReturnModal(null)} title="Return Book">
        <form onSubmit={e => { e.preventDefault(); handleReturn(); }} className="space-y-4">
          <p className="text-sm text-slate-600 dark:text-slate-400">Returning: <strong>{returnModal?.books?.title}</strong></p>
          <div>
            <label className="form-label">Status</label>
            <select value={returnForm.status} onChange={e => setReturnForm(f => ({ ...f, status: e.target.value }))} className="form-input">
              <option value="returned">Returned</option>
              <option value="lost">Lost</option>
            </select>
          </div>
          <div>
            <label className="form-label">Remarks</label>
            <textarea value={returnForm.remarks} onChange={e => setReturnForm(f => ({ ...f, remarks: e.target.value }))} className="form-input" rows={3} />
          </div>
          <div className="flex gap-2">
            <button type="submit" className="btn-primary">Confirm Return</button>
            <button type="button" onClick={() => setReturnModal(null)} className="btn-secondary">Cancel</button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
