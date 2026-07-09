<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with(['category', 'author']);

        if ($search = $request->input('search')) {
            $query->search($search);
        }

        if ($category = $request->input('category_id')) {
            $query->where('category_id', $category);
        }

        if ($status = $request->input('status')) {
            if ($status === 'available') {
                $query->where('available_copies', '>', 0);
            } elseif ($status === 'unavailable') {
                $query->where('available_copies', 0);
            }
        }

        $books = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::active()->orderBy('name')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $authors = Author::orderBy('name')->get();
        return view('books.create', compact('categories', 'authors'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author_id' => 'required|exists:authors,id',
            'isbn' => 'nullable|string|unique:books,isbn',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1800|max:' . (date('Y') + 1),
            'description' => 'nullable|string',
            'barcode' => 'nullable|string|unique:books,barcode',
            'total_copies' => 'required|integer|min:1',
            'location' => 'nullable|string|max:100',
            'cover_image' => 'nullable|image|max:2048',
        ]);

        $data['available_copies'] = $data['total_copies'];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $book = Book::create($data);

        ActivityLog::record('book_created', "Book '{$book->title}' was added to the library", $book);

        return redirect()->route('books.show', $book)->with('success', 'Book added successfully.');
    }

    public function show(Book $book)
    {
        $book->load(['category', 'author']);
        $activeBorrows = $book->activeBorrows()->with('librarian')->latest()->take(10)->get()
            ->map(function ($t) {
                $t->student_info = \App\Models\Student::find($t->student_id);
                return $t;
            });

        return view('books.show', compact('book', 'activeBorrows'));
    }

    public function edit(Book $book)
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $authors = Author::orderBy('name')->get();
        return view('books.edit', compact('book', 'categories', 'authors'));
    }

    public function update(Request $request, Book $book)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author_id' => 'required|exists:authors,id',
            'isbn' => 'nullable|string|unique:books,isbn,' . $book->id,
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1800|max:' . (date('Y') + 1),
            'description' => 'nullable|string',
            'barcode' => 'nullable|string|unique:books,barcode,' . $book->id,
            'total_copies' => 'required|integer|min:' . ($book->total_copies - $book->available_copies),
            'location' => 'nullable|string|max:100',
            'cover_image' => 'nullable|image|max:2048',
        ]);

        // Adjust available_copies based on total_copies change
        $diff = $data['total_copies'] - $book->total_copies;
        $data['available_copies'] = max(0, $book->available_copies + $diff);

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $book->update($data);

        ActivityLog::record('book_updated', "Book '{$book->title}' was updated", $book);

        return redirect()->route('books.show', $book)->with('success', 'Book updated successfully.');
    }

    public function destroy(Book $book)
    {
        if ($book->activeBorrows()->count() > 0) {
            return back()->with('error', 'Cannot delete a book with active borrows.');
        }

        ActivityLog::record('book_deleted', "Book '{$book->title}' was removed from the library", $book);
        $book->delete();

        return redirect()->route('books.index')->with('success', 'Book deleted successfully.');
    }
}
