<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Author;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    public function index()
    {
        $authors = Author::withCount('books')->orderBy('name')->paginate(15);
        return view('authors.index', compact('authors'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:authors,email',
            'bio' => 'nullable|string',
            'nationality' => 'nullable|string|max:100',
        ]);

        $author = Author::create($data);
        ActivityLog::record('author_created', "Author '{$author->name}' was added", $author);

        return back()->with('success', 'Author added successfully.');
    }

    public function update(Request $request, Author $author)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:authors,email,' . $author->id,
            'bio' => 'nullable|string',
            'nationality' => 'nullable|string|max:100',
        ]);

        $author->update($data);
        ActivityLog::record('author_updated', "Author '{$author->name}' was updated", $author);

        return back()->with('success', 'Author updated successfully.');
    }

    public function destroy(Author $author)
    {
        if ($author->books()->count() > 0) {
            return back()->with('error', 'Cannot delete author with existing books.');
        }

        ActivityLog::record('author_deleted', "Author '{$author->name}' was deleted", $author);
        $author->delete();

        return back()->with('success', 'Author deleted successfully.');
    }
}
