import { useState, useEffect } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import { supabase, formatDate, statusBadge, FINE_PER_DAY } from '../lib/supabase';

export default function BookShow() {
  const { id } = useParams();
  const navigate = useNavigate();
  const [book, setBook] = useState(null);
  const [borrows, setBorrows] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => { loadBook(); }, [id]);

  async function loadBook() {
    const { data } = await supabase.from('books').select('*, categories(id, name, color), authors(id, name)').eq('id', id).single();
    setBook(data);
    const { data: activeBorrows } = await supabase
      .from('borrow_transactions')
      .select('id, transaction_code, borrowed_date, due_date, returned_date, status, librarian_id, users(name)')
      .eq('book_id', id)
      .in('status', ['borrowed', 'overdue'])
      .order('borrowed_date', { ascending: false })
      .limit(10);
    setBorrows(activeBorrows || []);
    setLoading(false);
  }

  if (loading) return <div className="p-8 text-center text-slate-400">Loading...</div>;
  if (!book) return <div className="p-8 text-center text-slate-400">Book not found</div>;

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">Book Details</h1>
        <div className="flex gap-2">
          <Link to={`/books/${id}/edit`} className="btn-secondary btn-sm">Edit</Link>
          <button onClick={() => navigate('/books')} className="btn-secondary btn-sm">Back</button>
        </div>
      </div>

      <div className="grid lg:grid-cols-3 gap-6">
        <div className="card">
          <div className="card-body text-center">
            <div className="w-32 h-44 mx-auto mb-4 bg-slate-100 dark:bg-slate-700 rounded-lg flex items-center justify-center">
              <svg className="w-12 h-12 text-slate-300 dark:text-slate-500" fill="currentColor" viewBox="0 0 24 24"><path d="M6 2a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6H6zm7 1.5L18.5 9H13V3.5z"/></svg>
            </div>
            <h2 className="text-lg font-bold mb-1">{book.title}</h2>
            <p className="text-slate-500 text-sm mb-3">{book.authors?.name}</p>
            <div className="flex justify-center gap-4 text-sm mb-4">
              <div><span className="text-slate-500">Total:</span> <strong>{book.total_copies}</strong></div>
              <div><span className="text-slate-500">Available:</span> <strong>{book.available_copies}</strong></div>
            </div>
            <span className={statusBadge(book.available_copies > 0 ? 'available' : 'unavailable')}>{book.available_copies > 0 ? 'Available' : 'Unavailable'}</span>
          </div>
        </div>

        <div className="lg:col-span-2 card">
          <div className="card-header">Book Information</div>
          <div className="card-body">
            <div className="grid grid-cols-2 gap-4 text-sm">
              {[
                ['ISBN', book.isbn], ['Barcode', book.barcode], ['Category', book.categories?.name],
                ['Author', book.authors?.name], ['Publisher', book.publisher],
                ['Year', book.publication_year], ['Location', book.location],
              ].map(([label, val]) => (
                <div key={label}><span className="text-slate-500">{label}:</span> <span className="font-medium">{val || '—'}</span></div>
              ))}
            </div>
            {book.description && <div className="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700"><p className="text-sm text-slate-600 dark:text-slate-400">{book.description}</p></div>}
          </div>
        </div>
      </div>

      {borrows.length > 0 && (
        <div className="card mt-6">
          <div className="card-header">Active Borrows</div>
          <div className="table-container">
            <table className="data-table">
              <thead><tr><th>Code</th><th>Borrowed</th><th>Due</th><th>Status</th><th>Librarian</th></tr></thead>
              <tbody>
                {borrows.map(b => (
                  <tr key={b.id}>
                    <td><Link to={`/borrowing/${b.id}`} className="text-primary hover:underline font-mono text-xs">{b.transaction_code}</Link></td>
                    <td>{formatDate(b.borrowed_date)}</td>
                    <td>{formatDate(b.due_date)}</td>
                    <td><span className={statusBadge(b.status)}>{b.status}</span></td>
                    <td>{b.users?.name}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
