import { useState, useEffect } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { supabase, generateTransactionCode } from '../lib/supabase';
import { useAuth } from '../lib/auth';

export default function BookForm() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();
  const { dbUser } = useAuth();
  const [loading, setLoading] = useState(false);
  const [categories, setCategories] = useState([]);
  const [authors, setAuthors] = useState([]);
  const [form, setForm] = useState({
    title: '', category_id: '', author_id: '', isbn: '', publisher: '',
    publication_year: '', description: '', barcode: '', total_copies: '1',
    location: '', status: 'available',
  });

  useEffect(() => {
    supabase.from('categories').select('id, name').eq('is_active', true).order('name').then(r => setCategories(r.data || []));
    supabase.from('authors').select('id, name').order('name').then(r => setAuthors(r.data || []));
    if (isEdit) loadBook();
  }, [id]);

  async function loadBook() {
    const { data } = await supabase.from('books').select('*').eq('id', id).single();
    if (data) {
      setForm({
        title: data.title || '',
        category_id: data.category_id || '',
        author_id: data.author_id || '',
        isbn: data.isbn || '',
        publisher: data.publisher || '',
        publication_year: data.publication_year || '',
        description: data.description || '',
        barcode: data.barcode || '',
        total_copies: data.total_copies || 1,
        location: data.location || '',
        status: data.status || 'available',
        _available_copies: data.available_copies,
      });
    }
  }

  function handleChange(e) {
    const { name, value } = e.target;
    setForm(f => ({ ...f, [name]: value }));
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setLoading(true);
    try {
      const payload = {
        title: form.title,
        category_id: Number(form.category_id),
        author_id: Number(form.author_id),
        isbn: form.isbn || null,
        publisher: form.publisher || null,
        publication_year: form.publication_year ? Number(form.publication_year) : null,
        description: form.description || null,
        barcode: form.barcode || null,
        total_copies: Number(form.total_copies),
        location: form.location || null,
        status: form.status,
        updated_at: new Date().toISOString(),
      };

      if (isEdit) {
        const diff = payload.total_copies - Number(form.total_copies);
        payload.available_copies = Math.max(0, (form._available_copies || 0) + (payload.total_copies - Number(form.total_copies)));
        if (payload.available_copies > 0) payload.status = 'available';
        await supabase.from('books').update(payload).eq('id', id);
        await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'book_updated', description: `Book "${form.title}" updated` });
      } else {
        payload.available_copies = payload.total_copies;
        await supabase.from('books').insert(payload);
        await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'book_created', description: `Book "${form.title}" created` });
      }
      navigate('/books');
    } catch (err) {
      alert(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div>
      <div className="section-header">
        <h1 className="section-title">{isEdit ? 'Edit Book' : 'Add Book'}</h1>
        <button onClick={() => navigate('/books')} className="btn-secondary btn-sm">Back to Books</button>
      </div>

      <div className="card max-w-2xl">
        <div className="card-body">
          <form onSubmit={handleSubmit} className="space-y-4">
            <div><label className="form-label">Title *</label><input name="title" value={form.title} onChange={handleChange} required className="form-input" /></div>
            <div className="grid grid-cols-2 gap-4">
              <div><label className="form-label">Category *</label><select name="category_id" value={form.category_id} onChange={handleChange} required className="form-input"><option value="">Select category</option>{categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select></div>
              <div><label className="form-label">Author *</label><select name="author_id" value={form.author_id} onChange={handleChange} required className="form-input"><option value="">Select author</option>{authors.map(a => <option key={a.id} value={a.id}>{a.name}</option>)}</select></div>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div><label className="form-label">ISBN</label><input name="isbn" value={form.isbn} onChange={handleChange} className="form-input" /></div>
              <div><label className="form-label">Barcode</label><input name="barcode" value={form.barcode} onChange={handleChange} className="form-input" /></div>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div><label className="form-label">Publisher</label><input name="publisher" value={form.publisher} onChange={handleChange} className="form-input" /></div>
              <div><label className="form-label">Publication Year</label><input name="publication_year" type="number" min="1800" max={new Date().getFullYear() + 1} value={form.publication_year} onChange={handleChange} className="form-input" /></div>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div><label className="form-label">Total Copies *</label><input name="total_copies" type="number" min="1" value={form.total_copies} onChange={handleChange} required className="form-input" /></div>
              <div><label className="form-label">Location</label><input name="location" value={form.location} onChange={handleChange} className="form-input" /></div>
            </div>
            <div><label className="form-label">Description</label><textarea name="description" value={form.description} onChange={handleChange} rows={3} className="form-input" /></div>
            <div className="flex gap-3 pt-2">
              <button type="submit" disabled={loading} className="btn-primary">{loading ? 'Saving...' : isEdit ? 'Update Book' : 'Create Book'}</button>
              <button type="button" onClick={() => navigate('/books')} className="btn-secondary">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}
