<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $term = $request->input('q');

        $students = Student::active()
            ->search($term)
            ->select(['id', 'student_id', 'first_name', 'last_name', 'middle_name', 'course', 'program', 'year_level', 'enrollment_status', 'section'])
            ->limit(10)
            ->get()
            ->map(function ($student) {
                return [
                    'id' => $student->id,
                    'student_id' => $student->student_id,
                    'full_name' => $student->full_name,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'course' => $student->course ?? $student->program,
                    'year_level' => $student->year_level_label,
                    'enrollment_status' => $student->enrollment_status,
                    'section' => $student->section,
                    'active_borrows' => $student->activeBorrows()->count(),
                    'pending_fines' => $student->pendingFines()->sum('amount'),
                ];
            });

        return response()->json(['students' => $students]);
    }

    public function show(int $id)
    {
        $student = Student::findOrFail($id);

        $transactions = $student->borrowTransactions()
            ->with('book')
            ->latest('borrowed_date')
            ->paginate(10);

        $activeBorrows = $student->activeBorrows()->with('book')->get();
        $fines = $student->fines()->with('transaction.book')->latest()->get();

        return view('students.show', compact('student', 'transactions', 'activeBorrows', 'fines'));
    }
}
