import React from 'react';
import ReactDOM from 'react-dom/client';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { AuthProvider, RequireAuth } from './lib/auth';
import AppLayout from './components/AppLayout';
import Login from './pages/Login';
import Dashboard from './pages/Dashboard';
import BooksList from './pages/BooksList';
import BookForm from './pages/BookForm';
import BookShow from './pages/BookShow';
import Categories from './pages/Categories';
import Authors from './pages/Authors';
import BorrowingList from './pages/BorrowingList';
import BorrowingCreate from './pages/BorrowingCreate';
import BorrowingShow from './pages/BorrowingShow';
import ReportsBorrowed from './pages/ReportsBorrowed';
import ReportsReturned from './pages/ReportsReturned';
import ReportsOverdue from './pages/ReportsOverdue';
import ReportsFines from './pages/ReportsFines';
import './index.css';

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <BrowserRouter>
      <AuthProvider>
        <Routes>
          <Route path="/login" element={<Login />} />
          <Route element={<RequireAuth><AppLayout /></RequireAuth>}>
            <Route index element={<Dashboard />} />
            <Route path="books" element={<BooksList />} />
            <Route path="books/create" element={<BookForm />} />
            <Route path="books/:id" element={<BookShow />} />
            <Route path="books/:id/edit" element={<BookForm />} />
            <Route path="categories" element={<Categories />} />
            <Route path="authors" element={<Authors />} />
            <Route path="borrowing" element={<BorrowingList />} />
            <Route path="borrowing/create" element={<BorrowingCreate />} />
            <Route path="borrowing/:id" element={<BorrowingShow />} />
            <Route path="reports/borrowed" element={<ReportsBorrowed />} />
            <Route path="reports/returned" element={<ReportsReturned />} />
            <Route path="reports/overdue" element={<ReportsOverdue />} />
            <Route path="reports/fines" element={<ReportsFines />} />
          </Route>
        </Routes>
      </AuthProvider>
    </BrowserRouter>
  </React.StrictMode>
);
