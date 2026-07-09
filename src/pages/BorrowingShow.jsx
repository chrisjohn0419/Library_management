import { useState, useEffect } from 'react';
import { useParams, useLocation, Link, useNavigate } from 'react-router-dom';
import { supabase, formatDate, formatCurrency, statusBadge, FINE_PER_DAY } from '../lib/supabase';
import { useAuth } from '../lib/auth';
import Modal from '../components/Modal';

export default function BorrowingShow() {
  const { id } = useParams();
  const navigate = useNavigate();
  const location = useLocation();
  const { dbUser } = useAuth();
  const [txn, setTxn] = useState(null);
  const [student, setStudent] = useState(null);
  const [fine, setFine] = useState(null);
  const [loading, setLoading] = useState(true);
  const [returnModal, setReturnModal] = useState(false);
  const [returnForm, setReturnForm] = useState({ status: 'returned', remarks: '' });
  const [flash, setFlash] = useState(location.state?.success ? { success: location.state.success } : null);

  useEffect(() => { loadTransaction(); }, [id]);

  async function loadTransaction() {
    const { data } = await supabase.from('borrow_transactions').select('*, books(title, isbn, authors(name), categories(name, color)), users(name)').eq('id', id).single();
    setTxn(data);
    if (data) {
      const { data: s } = await supabase.from('students').select('*').eq('id', data.student_id).single();
      setStudent(s);
      const { data: f } = await supabase.from('fines').select('*').eq('transaction_id', data.id).order('created_at', { ascending: false }).limit(1);
      setFine(f?.[0] || null);
    }
    setLoading(false);
  }

  async function handleReturn() {
    const today = new Date().toISOString().split('T')[0];
    const dueDate = new Date(txn.due_date);
    const returnDate = new Date(today);
    const overdueDays = Math.max(0, Math.ceil((returnDate - dueDate) / 86400000));

    await supabase.from('borrow_transactions').update({
      returned_date: today,
      status: returnForm.status,
      remarks: returnForm.remarks || null,
      updated_at: new Date().toISOString(),
    }).eq('id', txn.id);

    if (overdueDays > 0 && !fine) {
      await supabase.from('fines').insert({
        transaction_id: txn.id,
        student_id: txn.student_id,
        amount: overdueDays * FINE_PER_DAY,
        overdue_days: overdueDays,
        status: 'pending',
      });
    }

    if (returnForm.status === 'returned') {
      const { data: book } = await supabase.from('books').select('available_copies').eq('id', txn.book_id).single();
      if (book) {
        const newAvail = book.available_copies + 1;
        await supabase.from('books').update({ available_copies: newAvail, status: newAvail > 0 ? 'available' : 'unavailable' }).eq('id', txn.book_id);
      }
    }

    await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'book_returned', description: `Book returned, ${overdueDays} days overdue` });

    setReturnModal(false);
    setFlash({ success: 'Book returned successfully' });
    loadTransaction();
  }

  if (loading) return <div className="p-8 text-center text-slate-400">Loading...</div>;
  if (!txn) return <div className="p-8 text-center text-slate-400">Transaction not found</div>;

  const overdueDays = ['borrowed', 'overdue'].includes(txn.status) && new Date(txn.due_date) < new Date()
    ? Math.ceil((new Date() - new Date(txn.due_date)) / 86400000)
    : 0;

  const studentInitials = student ? `${student.first_name?.[0] || ''}${student.last_name?.[0] || ''}` : '??';

  return (
    <div>
      {flash?.success && <div className="alert-success mb-4">{flash.success}</div>}

      <div className="section-header">
        <h1 className="section-title">Transaction Details</h1>
        <button onClick={() => navigate('/borrowing')} className="btn-secondary btn-sm">Back</button>
      </div>

      <div className="grid lg:grid-cols-5 gap-6">
        <div className="lg:col-span-2 space-y-4">
          <div className="card">
            <div className="card-header">Transaction</div>
            <div className="card-body space-y-3 text-sm">
              <div><span className="text-slate-500">Code:</span> <strong className="font-mono">{txn.transaction_code}</strong></div>
              <div><span className="text-slate-500">Borrowed:</span> {formatDate(txn.borrowed_date)}</div>
              <div><span className="text-slate-500">Due:</span> <span className={overdueDays > 0 ? 'text-red-600 font-medium' : ''}>{formatDate(txn.due_date)}</span></div>
              {txn.returned_date && <div><span className="text-slate-500">Returned:</span> {formatDate(txn.returned_date)}</div>}
              <div><span className="text-slate-500">Status:</span> <span className={statusBadge(txn.status)}>{txn.status}</span></div>
              <div><span className="text-slate-500">Librarian:</span> {txn.users?.name}</div>
              {txn.remarks && <div><span className="text-slate-500">Remarks:</span> {txn.remarks}</div>}
              {overdueDays > 0 && <div><span className="text-slate-500">Overdue:</span> <strong className="text-red-600">{overdueDays} days</strong></div>}
            </div>
          </div>

          {['borrowed', 'overdue'].includes(txn.status) && (
            <button onClick={() => setReturnModal(true)} className="btn-primary w-full">Return Book</button>
          )}

          {fine && (
            <div className="card border-amber-200 dark:border-amber-800">
              <div className="card-header text-amber-700 dark:text-amber-400">Fine</div>
              <div className="card-body space-y-2 text-sm">
                <div><span className="text-slate-500">Amount:</span> <strong>{formatCurrency(fine.amount)}</strong></div>
                <div><span className="text-slate-500">Overdue Days:</span> {fine.overdue_days}</div>
                <div><span className="text-slate-500">Status:</span> <span className={statusBadge(fine.status)}>{fine.status}</span></div>
              </div>
            </div>
          )}

          {overdueDays > 0 && !fine && (
            <div className="alert-danger">
              Estimated fine: <strong>{formatCurrency(overdueDays * FINE_PER_DAY)}</strong> ({overdueDays} days x {formatCurrency(FINE_PER_DAY)}/day)
            </div>
          )}
        </div>

        <div className="lg:col-span-3 space-y-4">
          <div className="card">
            <div className="card-header">Book</div>
            <div className="card-body flex gap-4">
              <div className="w-24 h-32 bg-slate-100 dark:bg-slate-700 rounded-lg flex items-center justify-center flex-shrink-0">
                <svg className="w-8 h-8 text-slate-300 dark:text-slate-500" fill="currentColor" viewBox="0 0 24 24"><path d="M6 2a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6H6z"/></svg>
              </div>
              <div className="text-sm space-y-1">
                <div className="font-bold text-base">{txn.books?.title}</div>
                <div><span className="text-slate-500">Author:</span> {txn.books?.authors?.name}</div>
                <div><span className="text-slate-500">Category:</span> {txn.books?.categories?.name}</div>
                <div><span className="text-slate-500">ISBN:</span> {txn.books?.isbn || '—'}</div>
              </div>
            </div>
          </div>

          {student && (
            <div className="card">
              <div className="card-header">Student</div>
              <div className="card-body flex gap-4">
                <div className="w-12 h-12 rounded-full bg-blue-600 flex items-center justify-center text-white font-semibold flex-shrink-0">{studentInitials}</div>
                <div className="text-sm space-y-1">
                  <div className="font-bold">{student.first_name} {student.last_name}</div>
                  <div className="text-slate-500">{student.student_id} &middot; {student.course} &middot; {student.year_level ? `${student.year_level}th Year` : ''}</div>
                  <div><span className="text-slate-500">Section:</span> {student.section || '—'}</div>
                  <div><span className="text-slate-500">Status:</span> <span className={statusBadge(student.enrollment_status)}>{student.enrollment_status}</span></div>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>

      <Modal open={returnModal} onClose={() => setReturnModal(false)} title="Return Book">
        <form onSubmit={e => { e.preventDefault(); handleReturn(); }} className="space-y-4">
          <div><label className="form-label">Status</label><select value={returnForm.status} onChange={e => setReturnForm(f => ({ ...f, status: e.target.value }))} className="form-input"><option value="returned">Returned</option><option value="lost">Lost</option></select></div>
          <div><label className="form-label">Remarks</label><textarea value={returnForm.remarks} onChange={e => setReturnForm(f => ({ ...f, remarks: e.target.value }))} className="form-input" rows={3} /></div>
          <div className="flex gap-2">
            <button type="submit" className="btn-primary">Confirm Return</button>
            <button type="button" onClick={() => setReturnModal(false)} className="btn-secondary">Cancel</button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
