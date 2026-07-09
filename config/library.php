<?php

return [
    'fine_per_day' => env('FINE_PER_DAY', 5.00),
    'max_borrow_days' => env('MAX_BORROW_DAYS', 14),
    'max_books_per_student' => env('MAX_BOOKS_PER_STUDENT', 3),

    'book_statuses' => [
        'available' => 'Available',
        'borrowed' => 'Borrowed',
        'lost' => 'Lost',
        'damaged' => 'Damaged',
    ],

    'transaction_statuses' => [
        'borrowed' => 'Borrowed',
        'returned' => 'Returned',
        'overdue' => 'Overdue',
        'lost' => 'Lost',
    ],
];
