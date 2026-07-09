<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Librarians / Admins
        User::create([
            'name' => 'System Administrator',
            'email' => 'admin@library.edu',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'employee_id' => 'EMP-001',
            'phone' => '09171234567',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Maria Santos',
            'email' => 'librarian@library.edu',
            'password' => Hash::make('password'),
            'role' => 'librarian',
            'employee_id' => 'EMP-002',
            'phone' => '09181234567',
            'is_active' => true,
        ]);

        // Categories
        $categories = [
            ['name' => 'Fiction', 'color' => '#3B82F6', 'description' => 'Fictional literature and novels'],
            ['name' => 'Science', 'color' => '#10B981', 'description' => 'Natural and applied sciences'],
            ['name' => 'History', 'color' => '#F59E0B', 'description' => 'Historical accounts and biographies'],
            ['name' => 'Technology', 'color' => '#6366F1', 'description' => 'Computing, programming, and technology'],
            ['name' => 'Mathematics', 'color' => '#EF4444', 'description' => 'Pure and applied mathematics'],
            ['name' => 'Philosophy', 'color' => '#8B5CF6', 'description' => 'Philosophy and ethics'],
            ['name' => 'Literature', 'color' => '#EC4899', 'description' => 'Classic and contemporary literature'],
            ['name' => 'Reference', 'color' => '#64748B', 'description' => 'Encyclopedias, dictionaries, and references'],
        ];

        foreach ($categories as $cat) {
            Category::create(array_merge($cat, ['slug' => \Illuminate\Support\Str::slug($cat['name'])]));
        }

        // Authors
        $authors = [
            ['name' => 'José Rizal', 'nationality' => 'Filipino', 'bio' => 'National hero of the Philippines'],
            ['name' => 'Nick Joaquin', 'nationality' => 'Filipino', 'bio' => 'National Artist for Literature'],
            ['name' => 'F. Sionil José', 'nationality' => 'Filipino', 'bio' => 'Most widely read Filipino author'],
            ['name' => 'George Orwell', 'nationality' => 'British', 'bio' => 'Author of 1984 and Animal Farm'],
            ['name' => 'Stephen Hawking', 'nationality' => 'British', 'bio' => 'Theoretical physicist and cosmologist'],
            ['name' => 'Robert C. Martin', 'nationality' => 'American', 'bio' => 'Software engineer and author'],
            ['name' => 'Donald Knuth', 'nationality' => 'American', 'bio' => 'Computer scientist and author'],
            ['name' => 'Yuval Noah Harari', 'nationality' => 'Israeli', 'bio' => 'Historian and author of Sapiens'],
        ];

        $authorModels = [];
        foreach ($authors as $author) {
            $authorModels[] = Author::create($author);
        }

        // Books
        $books = [
            ['title' => 'Noli Me Tangere', 'category' => 'Literature', 'author' => 'José Rizal', 'isbn' => '978-971-8731-01-1', 'copies' => 5, 'year' => 1887],
            ['title' => 'El Filibusterismo', 'category' => 'Literature', 'author' => 'José Rizal', 'isbn' => '978-971-8731-02-8', 'copies' => 4, 'year' => 1891],
            ['title' => 'The Woman Who Had Two Navels', 'category' => 'Fiction', 'author' => 'Nick Joaquin', 'isbn' => '978-971-0000-01-0', 'copies' => 3, 'year' => 1961],
            ['title' => '1984', 'category' => 'Fiction', 'author' => 'George Orwell', 'isbn' => '978-0-452-28423-4', 'copies' => 6, 'year' => 1949],
            ['title' => 'Animal Farm', 'category' => 'Fiction', 'author' => 'George Orwell', 'isbn' => '978-0-452-28424-1', 'copies' => 5, 'year' => 1945],
            ['title' => 'A Brief History of Time', 'category' => 'Science', 'author' => 'Stephen Hawking', 'isbn' => '978-0-553-38016-3', 'copies' => 4, 'year' => 1988],
            ['title' => 'Clean Code', 'category' => 'Technology', 'author' => 'Robert C. Martin', 'isbn' => '978-0-13-235088-4', 'copies' => 3, 'year' => 2008],
            ['title' => 'The Art of Computer Programming', 'category' => 'Technology', 'author' => 'Donald Knuth', 'isbn' => '978-0-201-89683-1', 'copies' => 2, 'year' => 1968],
            ['title' => 'Sapiens: A Brief History of Humankind', 'category' => 'History', 'author' => 'Yuval Noah Harari', 'isbn' => '978-0-06-231609-7', 'copies' => 4, 'year' => 2011],
            ['title' => 'Homo Deus', 'category' => 'History', 'author' => 'Yuval Noah Harari', 'isbn' => '978-0-06-246431-6', 'copies' => 3, 'year' => 2015],
        ];

        $categoryMap = Category::pluck('id', 'name')->toArray();
        $authorMap = Author::pluck('id', 'name')->toArray();

        foreach ($books as $book) {
            Book::create([
                'title' => $book['title'],
                'category_id' => $categoryMap[$book['category']] ?? 1,
                'author_id' => $authorMap[$book['author']] ?? 1,
                'isbn' => $book['isbn'],
                'total_copies' => $book['copies'],
                'available_copies' => $book['copies'],
                'publication_year' => $book['year'],
                'location' => 'Section ' . chr(64 + rand(1, 5)) . '-' . rand(1, 10),
            ]);
        }

        // Sample students
        $courses = ['BS Computer Science', 'BS Information Technology', 'BS Education', 'BS Nursing', 'BS Engineering'];
        $students = [
            ['student_id' => '2024-001', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'course' => $courses[0], 'year_level' => 2],
            ['student_id' => '2024-002', 'first_name' => 'Maria', 'last_name' => 'Garcia', 'course' => $courses[1], 'year_level' => 3],
            ['student_id' => '2024-003', 'first_name' => 'Pedro', 'last_name' => 'Reyes', 'course' => $courses[2], 'year_level' => 1],
            ['student_id' => '2024-004', 'first_name' => 'Ana', 'last_name' => 'Santos', 'course' => $courses[3], 'year_level' => 4],
            ['student_id' => '2024-005', 'first_name' => 'Carlos', 'last_name' => 'Bautista', 'course' => $courses[4], 'year_level' => 2],
            ['student_id' => '2023-010', 'first_name' => 'Rosa', 'last_name' => 'Mendoza', 'course' => $courses[0], 'year_level' => 3, 'enrollment_status' => 'inactive'],
            ['student_id' => '2024-006', 'first_name' => 'Jose', 'last_name' => 'Ramos', 'course' => $courses[1], 'year_level' => 1],
            ['student_id' => '2024-007', 'first_name' => 'Elena', 'last_name' => 'Torres', 'course' => $courses[2], 'year_level' => 2],
        ];

        foreach ($students as $student) {
            Student::create(array_merge([
                'enrollment_status' => 'active',
                'section' => 'A',
                'email' => strtolower($student['first_name']) . '.' . strtolower($student['last_name']) . '@school.edu',
            ], $student));
        }
    }
}
