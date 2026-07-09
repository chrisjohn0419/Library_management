import { useState, useEffect } from 'react';
import { supabase } from '../lib/supabase';
import { useAuth } from '../lib/auth';

export default function Authors() {
  const { dbUser } = useAuth();
  const [authors, setAuthors] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editAuth, setEditAuth] = useState(null);
  const [form, setForm] = useState({ name: '', email: '', nationality: '', bio: '' });

  useEffect(() => { loadAuthors(); }, []);

  async function loadAuthors() {
    setLoading(true);
    const { data } = await supabase.from('authors').select('*, books(count)').order('name');
    setAuthors(data || []);
    setLoading(false);
  }

  function handleChange(e) {
    const { name, value } = e.target;
    setForm(f => ({ ...f, [name]: value }));
  }

  async function handleSubmit(e) {
    e.preventDefault();
    if (editAuth) {
      await supabase.from('authors').update({ name: form.name, email: form.email || null, nationality: form.nationality || null, bio: form.bio || null, updated_at: new Date().toISOString() }).eq('id', editAuth.id);
      await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'author_updated', description: `Author "${form.name}" updated` });
    } else {
      await supabase.from('authors').insert({ name: form.name, email: form.email || null, nationality: form.nationality || null, bio: form.bio || null });
      await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'author_created', description: `Author "${form.name}" created` });
    }
    setForm({ name: '', email: '', nationality: '', bio: '' });
    setEditAuth(null);
    loadAuthors();
  }

  async function deleteAuth(auth) {
    const booksCount = auth.books?.[0]?.count || 0;
    if (booksCount > 0) return alert('Cannot delete: author has books.');
    if (!confirm(`Delete author "${auth.name}"?`)) return;
    await supabase.from('authors').delete().eq('id', auth.id);
    await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'author_deleted', description: `Author "${auth.name}" deleted` });
    loadAuthors();
  }

  function startEdit(auth) {
    setEditAuth(auth);
    setForm({ name: auth.name, email: auth.email || '', nationality: auth.nationality || '', bio: auth.bio || '' });
  }

  return (
    <div>
      <h1 className="page-title mb-6">Authors</h1>

      <div className="grid lg:grid-cols-3 gap-6">
        <div className="lg:col-span-2 card">
          <div className="table-container">
            {loading ? (
              <div className="p-8 text-center text-slate-400">Loading...</div>
            ) : authors.length === 0 ? (
              <div className="empty-state py-12"><p>No authors yet</p></div>
            ) : (
              <table className="data-table">
                <thead><tr><th>Name</th><th>Email</th><th>Nationality</th><th>Books</th><th>Actions</th></tr></thead>
                <tbody>
                  {authors.map(a => (
                    <tr key={a.id}>
                      <td className="font-medium">{a.name}</td>
                      <td className="text-slate-500">{a.email || '—'}</td>
                      <td>{a.nationality || '—'}</td>
                      <td>{a.books?.[0]?.count || 0}</td>
                      <td>
                        <div className="flex gap-1">
                          <button onClick={() => startEdit(a)} className="btn-secondary btn-sm">Edit</button>
                          <button onClick={() => deleteAuth(a)} className="btn-danger btn-sm">Delete</button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>

        <div className="card">
          <div className="card-header">{editAuth ? 'Edit Author' : 'Add Author'}</div>
          <div className="card-body">
            <form onSubmit={handleSubmit} className="space-y-4">
              <div><label className="form-label">Name *</label><input name="name" value={form.name} onChange={handleChange} required className="form-input" /></div>
              <div><label className="form-label">Email</label><input name="email" type="email" value={form.email} onChange={handleChange} className="form-input" /></div>
              <div><label className="form-label">Nationality</label><input name="nationality" value={form.nationality} onChange={handleChange} className="form-input" /></div>
              <div><label className="form-label">Bio</label><textarea name="bio" value={form.bio} onChange={handleChange} rows={3} className="form-input" /></div>
              <div className="flex gap-2">
                <button type="submit" className="btn-primary">{editAuth ? 'Update' : 'Create'}</button>
                {editAuth && <button type="button" onClick={() => { setEditAuth(null); setForm({ name: '', email: '', nationality: '', bio: '' }); }} className="btn-secondary">Cancel</button>}
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  );
}
