import { useState, useEffect } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { supabase, formatDate, statusBadge } from '../lib/supabase';

export default function BooksList() {
  const [searchParams, setSearchParams] = useSearchParams();
  const [books, setBooks] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const search = searchParams.get('search') || '';
  const categoryId = searchParams.get('category') || '';
  const statusFilter = searchParams.get('status') || '';

  useEffect(() => {
    loadBooks();
    supabase.from('categories').select('id, name').eq('is_active', true).order('name').then(r => setCategories(r.data || []));
  }, [search, categoryId, statusFilter]);

  async function loadBooks() {
    setLoading(true);
    let query = supabase.from('books').select('id, title, isbn, total_copies, available_copies, status, cover_image, categories(id, name, color), authors(id, name)').is('deleted_at', null).order('title');

    if (search) query = query.or(`title.ilike.%${search}%,isbn.ilike.%${search}%`);
    if (categoryId) query = query.eq('category_id', categoryId);
    if (statusFilter === 'available') query = query.gt('available_copies', 0);
    if (statusFilter === 'unavailable') query = query.eq('available_copies', 0);

    const { data } = await query;
    setBooks(data || []);
    setLoading(false);
  }

  async function deleteBook(id) {
    const { data: activeBorrows } = await supabase.from('borrow_transactions').select('id').eq('book_id', id).in('status', ['borrowed', 'overdue']).limit(1);
    if (activeBorrows?.length > 0) return alert('Cannot delete: book has active borrows.');
    if (!confirm('Delete this book?')) return;
    await supabase.from('books').update({ deleted_at: new Date().toISOString() }).eq('id', id);
    loadBooks();
  }

  function updateFilter(key, val) {
    const params = new URLSearchParams(searchParams);
    if (val) params.set(key, val); else params.delete(key);
    setSearchParams(params);
  }

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">All Books</h1>
        <Link to="/books/create" className="btn-primary btn-sm">
          <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}><path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4"/></svg>
          Add Book
        </Link>
      </div>

      <div className="card mb-4">
        <div className="card-body flex flex-wrap gap-3 items-end">
          <div className="flex-1 min-w-[200px]">
            <input className="form-input" placeholder="Search title, ISBN..." value={search} onChange={e => updateFilter('search', e.target.value)} />
          </div>
          <select className="form-input w-auto" value={categoryId} onChange={e => updateFilter('category', e.target.value)}>
            <option value="">All Categories</option>
            {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
          <select className="form-input w-auto" value={statusFilter} onChange={e => updateFilter('status', e.target.value)}>
            <option value="">All Status</option>
            <option value="available">Available</option>
            <option value="unavailable">Unavailable</option>
          </select>
        </div>
      </div>

      <div className="card">
        <div className="table-container">
          {loading ? (
            <div className="p-8 text-center text-slate-400">Loading...</div>
          ) : books.length === 0 ? (
            <div className="empty-state"><svg className="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg><p>No books found</p></div>
          ) : (
            <table className="data-table">
              <thead>
                <tr><th>Title</th><th>Author</th><th>Category</th><th>ISBN</th><th>Copies</th><th>Available</th><th>Status</th><th>Actions</th></tr>
              </thead>
              <tbody>
                {books.map(b => (
                  <tr key={b.id}>
                    <td className="font-medium">{b.title}</td>
                    <td>{b.authors?.name}</td>
                    <td>
                      {b.categories && (
                        <span className="badge" style={{ backgroundColor: b.categories.color + '20', color: b.categories.color }}>{b.categories.name}</span>
                      )}
                    </td>
                    <td className="font-mono text-xs text-slate-500">{b.isbn || '—'}</td>
                    <td>{b.total_copies}</td>
                    <td>{b.available_copies}</td>
                    <td><span className={statusBadge(b.available_copies > 0 ? 'available' : 'unavailable')}>{b.available_copies > 0 ? 'Available' : 'Unavailable'}</span></td>
                    <td>
                      <div className="flex gap-1">
                        <Link to={`/books/${b.id}`} className="btn-secondary btn-sm">View</Link>
                        <Link to={`/books/${b.id}/edit`} className="btn-secondary btn-sm">Edit</Link>
                        <button onClick={() => deleteBook(b.id)} className="btn-danger btn-sm">Delete</button>
                      </div>
                    </td>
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
