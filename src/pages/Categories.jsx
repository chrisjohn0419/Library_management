import { useState, useEffect } from 'react';
import { supabase, statusBadge } from '../lib/supabase';
import { useAuth } from '../lib/auth';
import Modal from '../components/Modal';

export default function Categories() {
  const { dbUser } = useAuth();
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editCat, setEditCat] = useState(null);
  const [form, setForm] = useState({ name: '', description: '', color: '#3B82F6' });

  useEffect(() => { loadCategories(); }, []);

  async function loadCategories() {
    setLoading(true);
    const { data } = await supabase.from('categories').select('*, books(count)').order('name');
    setCategories(data || []);
    setLoading(false);
  }

  function handleChange(e) {
    const { name, value } = e.target;
    setForm(f => ({ ...f, [name]: value }));
  }

  async function handleSubmit(e) {
    e.preventDefault();
    const slug = form.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
    if (editCat) {
      await supabase.from('categories').update({ name: form.name, slug, description: form.description, color: form.color, updated_at: new Date().toISOString() }).eq('id', editCat.id);
      await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'category_updated', description: `Category "${form.name}" updated` });
    } else {
      await supabase.from('categories').insert({ name: form.name, slug, description: form.description, color: form.color });
      await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'category_created', description: `Category "${form.name}" created` });
    }
    setForm({ name: '', description: '', color: '#3B82F6' });
    setEditCat(null);
    loadCategories();
  }

  async function deleteCat(cat) {
    const booksCount = cat.books?.[0]?.count || 0;
    if (booksCount > 0) return alert('Cannot delete: category has books.');
    if (!confirm(`Delete category "${cat.name}"?`)) return;
    await supabase.from('categories').delete().eq('id', cat.id);
    await supabase.from('activity_logs').insert({ user_id: dbUser.id, action: 'category_deleted', description: `Category "${cat.name}" deleted` });
    loadCategories();
  }

  function startEdit(cat) {
    setEditCat(cat);
    setForm({ name: cat.name, description: cat.description || '', color: cat.color || '#3B82F6' });
  }

  return (
    <div>
      <h1 className="page-title mb-6">Categories</h1>

      <div className="grid lg:grid-cols-3 gap-6">
        <div className="lg:col-span-2 card">
          <div className="table-container">
            {loading ? (
              <div className="p-8 text-center text-slate-400">Loading...</div>
            ) : categories.length === 0 ? (
              <div className="empty-state py-12"><p>No categories yet</p></div>
            ) : (
              <table className="data-table">
                <thead><tr><th>Name</th><th>Description</th><th>Books</th><th>Active</th><th>Actions</th></tr></thead>
                <tbody>
                  {categories.map(c => (
                    <tr key={c.id}>
                      <td>
                        <span className="inline-flex items-center gap-2">
                          <span className="w-3 h-3 rounded-full" style={{ backgroundColor: c.color }} />
                          {c.name}
                        </span>
                      </td>
                      <td className="text-slate-500 max-w-[200px] truncate">{c.description || '—'}</td>
                      <td>{c.books?.[0]?.count || 0}</td>
                      <td><span className={c.is_active ? 'badge-active' : 'badge-inactive'}>{c.is_active ? 'Active' : 'Inactive'}</span></td>
                      <td>
                        <div className="flex gap-1">
                          <button onClick={() => startEdit(c)} className="btn-secondary btn-sm">Edit</button>
                          <button onClick={() => deleteCat(c)} className="btn-danger btn-sm">Delete</button>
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
          <div className="card-header">{editCat ? 'Edit Category' : 'Add Category'}</div>
          <div className="card-body">
            <form onSubmit={handleSubmit} className="space-y-4">
              <div><label className="form-label">Name *</label><input name="name" value={form.name} onChange={handleChange} required className="form-input" /></div>
              <div><label className="form-label">Description</label><textarea name="description" value={form.description} onChange={handleChange} rows={3} className="form-input" /></div>
              <div><label className="form-label">Color</label><input name="color" type="color" value={form.color} onChange={handleChange} className="h-10 w-full rounded-lg cursor-pointer" /></div>
              <div className="flex gap-2">
                <button type="submit" className="btn-primary">{editCat ? 'Update' : 'Create'}</button>
                {editCat && <button type="button" onClick={() => { setEditCat(null); setForm({ name: '', description: '', color: '#3B82F6' }); }} className="btn-secondary">Cancel</button>}
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  );
}
