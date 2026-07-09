import { useState, useEffect } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { supabase, formatCurrency, formatDate, statusBadge, FINE_PER_DAY } from '../lib/supabase';
import { useAuth } from '../lib/auth';
import Modal from '../components/Modal';

export default function ReportsFines() {
  const { dbUser } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const [fines, setFines] = useState([]);
  const [totals, setTotals] = useState({ pending: 0, paid: 0, waived: 0 });
  const [loading, setLoading] = useState(true);
  const [processModal, setProcessModal] = useState(null);
  const [processForm, setProcessForm] = useState({ action: 'paid', notes: '' });
  const statusFilter = searchParams.get('status') || '';

  useEffect(() => { loadFines(); }, [statusFilter]);

  async function loadFines() {
    setLoading(true);
    let query = supabase.from('fines').select('*, borrow_transactions(transaction_code, book_id, books(title)), users!fines_processed_by_fkey(name)').order('created_at', { ascending: false });
    if (statusFilter) query = query.eq('status', statusFilter);
    const { data } = await query;
    setFines(data || []);

    const [pendingRes, paidRes, waivedRes] = await Promise.all([
      supabase.from('fines').select('amount').eq('status', 'pending'),
      supabase.from('fines').select('amount').eq('status', 'paid'),
      supabase.from('fines').select('amount').eq('status', 'waived'),
    ]);
    setTotals({
      pending: pendingRes.data?.reduce((s, f) => s + Number(f.amount), 0) || 0,
      paid: paidRes.data?.reduce((s, f) => s + Number(f.amount), 0) || 0,
      waived: waivedRes.data?.reduce((s, f) => s + Number(f.amount), 0) || 0,
    });
    setLoading(false);
  }

  async function handleProcess() {
    if (!processModal) return;
    await supabase.from('fines').update({
      status: processForm.action,
      processed_by: dbUser.id,
      paid_at: new Date().toISOString(),
      notes: processForm.notes || null,
    }).eq('id', processModal.id);
    setProcessModal(null);
    setProcessForm({ action: 'paid', notes: '' });
    loadFines();
  }

  function updateFilter(val) {
    const params = new URLSearchParams(searchParams);
    if (val) params.set('status', val); else params.delete('status');
    setSearchParams(params);
  }

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">Fines Report</h1>
      </div>

      <div className="grid grid-cols-3 gap-4 mb-4">
        <div className="stat-card"><div className="stat-icon bg-amber-100 text-amber-600"><svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}><path strokeLinecap="round" strokeLinejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div><div className="text-xl font-bold">{formatCurrency(totals.pending)}</div><div className="text-xs text-slate-500">Pending</div></div></div>
        <div className="stat-card"><div className="stat-icon bg-emerald-100 text-emerald-600"><svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}><path strokeLinecap="round" strokeLinejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div><div className="text-xl font-bold">{formatCurrency(totals.paid)}</div><div className="text-xs text-slate-500">Paid</div></div></div>
        <div className="stat-card"><div className="stat-icon bg-slate-100 text-slate-600"><svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}><path strokeLinecap="round" strokeLinejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></div><div><div className="text-xl font-bold">{formatCurrency(totals.waived)}</div><div className="text-xs text-slate-500">Waived</div></div></div>
      </div>

      <div className="card mb-4">
        <div className="card-body">
          <select className="form-input w-auto" value={statusFilter} onChange={e => updateFilter(e.target.value)}>
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="paid">Paid</option>
            <option value="waived">Waived</option>
          </select>
        </div>
      </div>

      <div className="card">
        <div className="table-container">
          {loading ? <div className="p-8 text-center text-slate-400">Loading...</div> : fines.length === 0 ? (
            <div className="empty-state py-12"><p>No fines found</p></div>
          ) : (
            <table className="data-table">
              <thead><tr><th>Transaction</th><th>Book</th><th>Days</th><th>Amount</th><th>Status</th><th>Processed By</th><th>Paid At</th><th>Action</th></tr></thead>
              <tbody>
                {fines.map(f => (
                  <tr key={f.id}>
                    <td className="font-mono text-xs">{f.borrow_transactions?.transaction_code}</td>
                    <td>{f.borrow_transactions?.books?.title}</td>
                    <td>{f.overdue_days}</td>
                    <td className="font-medium">{formatCurrency(f.amount)}</td>
                    <td><span className={statusBadge(f.status)}>{f.status}</span></td>
                    <td>{f.users?.name || '—'}</td>
                    <td>{f.paid_at ? formatDate(f.paid_at) : '—'}</td>
                    <td>
                      {f.status === 'pending' && (
                        <button onClick={() => { setProcessModal(f); setProcessForm({ action: 'paid', notes: '' }); }} className="btn-primary btn-sm">Process</button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      </div>

      <Modal open={!!processModal} onClose={() => setProcessModal(null)} title="Process Fine">
        <form onSubmit={e => { e.preventDefault(); handleProcess(); }} className="space-y-4">
          <p className="text-sm text-slate-600 dark:text-slate-400">Amount: <strong>{formatCurrency(processModal?.amount)}</strong></p>
          <div><label className="form-label">Action</label><select value={processForm.action} onChange={e => setProcessForm(f => ({ ...f, action: e.target.value }))} className="form-input"><option value="paid">Mark as Paid</option><option value="waived">Waive Fine</option></select></div>
          <div><label className="form-label">Notes</label><textarea value={processForm.notes} onChange={e => setProcessForm(f => ({ ...f, notes: e.target.value }))} className="form-input" rows={3} /></div>
          <div className="flex gap-2">
            <button type="submit" className="btn-primary">Confirm</button>
            <button type="button" onClick={() => setProcessModal(null)} className="btn-secondary">Cancel</button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
