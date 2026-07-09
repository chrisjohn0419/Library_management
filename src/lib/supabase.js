import { createClient } from '@supabase/supabase-js';

const supabaseUrl = import.meta.env.VITE_SUPABASE_URL;
const supabaseAnonKey = import.meta.env.VITE_SUPABASE_ANON_KEY;

export const supabase = createClient(supabaseUrl, supabaseAnonKey);

export const FINE_PER_DAY = 5;
export const MAX_BORROW_DAYS = 14;
export const MAX_BOOKS_PER_STUDENT = 3;

export function generateTransactionCode() {
  return 'TXN-' + Math.random().toString(36).substring(2, 10).toUpperCase();
}

export function formatCurrency(amount) {
  return `₱${Number(amount).toFixed(2)}`;
}

export function formatDate(date) {
  if (!date) return '—';
  return new Date(date).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
}

export function statusBadge(status) {
  const map = {
    borrowed: 'badge-borrowed',
    returned: 'badge-returned',
    overdue: 'badge-overdue',
    lost: 'badge-lost',
    available: 'badge-available',
    unavailable: 'badge-unavailable',
    active: 'badge-active',
    inactive: 'badge-inactive',
    pending: 'badge-pending',
    paid: 'badge-paid',
    waived: 'badge-waived',
  };
  return map[status] || 'badge';
}
