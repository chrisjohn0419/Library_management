import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { supabase, MAX_BORROW_DAYS, MAX_BOOKS_PER_STUDENT, FINE_PER_DAY } from '../lib/supabase';
import { useAuth } from '../lib/auth';

export default function BorrowingCreate() {
  const navigate = useNavigate();
  const { dbUser } = useAuth();
  const [availableBooks, setAvailableBooks] = useState([]);
  const [studentQuery, setStudentQuery] = useState('');
  const [studentResults, setStudentResults] = useState([]);
  const [selectedStudent, setSelectedStudent] = useState(null);
  const [selectedBook, setSelectedBook] = useState('');
  const [dueDate, setDueDate] = useState('');
  const [remarks, setRemarks] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    const defaultDue = new Date();
    defaultDue.setDate(defaultDue.getDate() + MAX_BORROW_DAYS);
    setDueDate(defaultDue.toISOString().split('T')[0]);

    supabase.from('books').select('id, title, available_copies, authors(name), categories(name)').gt('available_copies', 0).is('deleted_at', null).order('title').then(r => setAvailableBooks(r.data || []));
  }, []);

  async function searchStudents() {
    if (studentQuery.length < 2) return;
    const { data } = await supabase.from('students').select('*').eq('enrollment_status', 'active').or(`student_id.ilike.%${studentQuery}%,first_name.ilike.%${studentQuery}%,last_name.ilike.%${studentQuery}%`).limit(10);
    setStudentResults(data || []);
  }

  async function selectStudent(student) {
    const { data: activeBorrows } = await supabase.from('borrow_transactions').select('id').eq('student_id', student.id).in('status', ['borrowed', 'overdue']);
    const { data: pendingFines } = await supabase.from('fines').select('amount').eq('student_id', student.id).eq('status', 'pending');

    setSelectedStudent({
      ...student,
      active_borrows: activeBorrows?.length || 0,
      pending_fines: pendingFines?.reduce((s, f) => s + Number(f.amount), 0) || 0,
    });
    setStudentResults([]);
    setStudentQuery('');
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      if (!selectedStudent) throw new Error('Please select a student');
      if (!selectedBook) throw new Error('Please select a book');
      if (!dueDate) throw new Error('Please set a due date');

      const book = availableBooks.find(b => b.id === Number(selectedBook));
      if (!book || book.available_copies <= 0) throw new Error('Book is no longer available');

      const { data: activeBorrows } = await supabase.from('borrow_transactions').select('id').eq('student_id', selectedStudent.id).in('status', ['borrowed', 'overdue']);
      if ((activeBorrows?.length || 0) >= MAX_BOOKS_PER_STUDENT) throw new Error(`Student already has ${MAX_BOOKS_PER_STUDENT} active borrows`);

      const { data: sameBook } = await supabase.from('borrow_transactions').select('id').eq('student_id', selectedStudent.id).eq('book_id', book.id).in('status', ['borrowed', 'overdue']);
      if (sameBook?.length > 0) throw new Error('Student already has this book borrowed');

      const { data: pendingFines } = await supabase.from('fines').select('amount').eq('student_id', selectedStudent.id).eq('status', 'pending');
      const finesTotal = pendingFines?.reduce((s, f) => s + Number(f.amount), 0) || 0;
      if (finesTotal > 0) throw new Error('Student has pending fines. Clear fines before borrowing.');

      const code = 'TXN-' + Math.random().toString(36).substring(2, 10).toUpperCase();

      const { data: txn } = await supabase.from('borrow_transactions').insert({
        student_id: selectedStudent.id,
        book_id: book.id,
        librarian_id: dbUser.id,
        transaction_code: code,
        borrowed_date: new Date().toISOString().split('T')[0],
        due_date: dueDate,
        status: 'borrowed',
        remarks: remarks || null,
      }).select('id').single();

      const newAvail = book.available_copies - 1;
      await supabase.from('books').update({
        available_copies: newAvail,
        status: newAvail > 0 ? 'available' : 'unavailable',
        updated_at: new Date().toISOString(),
      }).eq('id', book.id);

      await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'book_borrowed', description: `Book "${book.title}" borrowed by ${selectedStudent.first_name} ${selectedStudent.last_name}` });

      navigate(`/borrowing/${txn.id}`, { state: { success: `Book borrowed successfully. Transaction: ${code}` } });
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">Borrow Book</h1>
        <button onClick={() => navigate('/borrowing')} className="btn-secondary btn-sm">Back to Transactions</button>
      </div>

      {error && <div className="alert-danger mb-4">{error}</div>}

      <div className="card max-w-3xl">
        <div className="card-body">
          <form onSubmit={handleSubmit} className="space-y-6">
            {/* Student Search */}
            <div>
              <h3 className="font-semibold text-sm mb-3">1. Select Student</h3>
              <div className="relative">
                <input className="form-input" placeholder="Search student ID or name..." value={studentQuery} onChange={e => { setStudentQuery(e.target.value); searchStudents(); }} />
                {studentResults.length > 0 && (
                  <div className="absolute top-full left-0 right-0 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg shadow-lg z-50 max-h-64 overflow-y-auto">
                    {studentResults.map(s => (
                      <div key={s.id} onClick={() => selectStudent(s)} className="px-3 py-2.5 cursor-pointer border-b border-slate-100 dark:border-slate-700 hover:bg-blue-50 dark:hover:bg-slate-700 last:border-0">
                        <div className="font-semibold text-sm">{s.first_name} {s.last_name}</div>
                        <div className="text-xs text-slate-500">{s.student_id} &middot; {s.course} &middot; {s.year_level ? `${s.year_level}th Year` : ''}</div>
                      </div>
                    ))}
                  </div>
                )}
              </div>

              {selectedStudent && (
                <div className="mt-3 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                  <div className="font-semibold">{selectedStudent.first_name} {selectedStudent.last_name}</div>
                  <div className="text-xs text-slate-600 dark:text-slate-400 mt-1 space-x-2">
                    <span>{selectedStudent.student_id}</span>
                    <span>&middot;</span>
                    <span>{selectedStudent.course}</span>
                    <span>&middot;</span>
                    <span>Active borrows: {selectedStudent.active_borrows}/{MAX_BOOKS_PER_STUDENT}</span>
                  </div>
                  {selectedStudent.pending_fines > 0 && (
                    <div className="text-xs text-red-600 mt-1">Pending fines: ₱{selectedStudent.pending_fines.toFixed(2)}</div>
                  )}
                </div>
              )}
            </div>

            {/* Book Selection */}
            <div>
              <h3 className="font-semibold text-sm mb-3">2. Select Book</h3>
              <select value={selectedBook} onChange={e => setSelectedBook(e.target.value)} required className="form-input">
                <option value="">Choose a book</option>
                {availableBooks.map(b => (
                  <option key={b.id} value={b.id}>{b.title} — {b.authors?.name} ({b.available_copies} available)</option>
                ))}
              </select>
            </div>

            {/* Due Date & Remarks */}
            <div>
              <h3 className="font-semibold text-sm mb-3">3. Due Date & Remarks</h3>
              <div className="grid grid-cols-2 gap-4">
                <div><label className="form-label">Due Date *</label><input type="date" value={dueDate} onChange={e => setDueDate(e.target.value)} min={tomorrow.toISOString().split('T')[0]} required className="form-input" /></div>
                <div><label className="form-label">Remarks</label><input value={remarks} onChange={e => setRemarks(e.target.value)} placeholder="Optional" className="form-input" /></div>
              </div>
            </div>

            <button type="submit" disabled={loading || !selectedStudent || !selectedBook} className="btn-primary">
              {loading ? 'Processing...' : 'Confirm Borrow'}
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}
