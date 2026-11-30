<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrower; // Added
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BorrowerBookController extends Controller
{
    //  GET ALL BOOKS (with search + category_id filter + available copies count)
    public function index(Request $request)
    {
        $query = Book::with('category');

        //  Search by title, author, or year
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('year', 'like', "%{$search}%");
            });
        }

        //  Filter by category_id ONLY
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        //  Count available copies (where status = 'available')
        $books = $query->withCount(['copies as available_copies' => function ($q) {
            $q->where('status', 'available');
        }])->get();

        return response()->json($books);
    }

    //  GET SINGLE BOOK (also include available copies + floor layout info)
    public function show($id): JsonResponse
    {
        //  GIGAMIT NATO ANG 'row' BASE SA IMONG BOOK MODEL
        $book = Book::with([
            'category',
            'row.section.shelf.floorLayout.objects',
            'row.section.shelf.floorLayout.shelves.sections.rows',
        ])
        ->withCount(['copies as available_copies' => function ($q) {
            $q->where('status', 'available');
        }])
        ->findOrFail($id);

        //  I-CONSTRUCT ANG FLOOR LAYOUT OBJECT
        $shelf = $book->row?->section?->shelf;
        $floorLayout = null;

        if ($shelf && $shelf->floorLayout) {
            $layout = $shelf->floorLayout;
            $floorLayout = [
                'id'          => $layout->id,
                'name'        => $layout->name,
                'image_url'   => $layout->background_image ? asset('storage/' . $layout->background_image) : null,
                'entrance_x'  => $layout->entrance_x,
                'entrance_y'  => $layout->entrance_y,
                'objects'     => $layout->objects,
                'shelves'     => $layout->shelves,
            ];
        }

        // I-ATTACH ANG floor_layout SA RESPONSE
        $book->setAttribute('floor_layout', $floorLayout);

        return response()->json($book);
    }

    // GET ALL CATEGORIES (for mobile app)
    public function categories()
    {
        $categories = Category::orderBy('name')->get(['id', 'name']);
        return response()->json($categories);
    }

    // GET DASHBOARD STATS (Top 5 borrowers + Top 5 borrowed books)
    public function stats()
{
    // Top 5 most active borrowers
        $topBorrowers = Borrower::withCount('borrowings')
            ->orderBy('borrowings_count', 'desc')
            ->limit(5)
            ->get();

        // Top 5 most borrowed books
        $topBooks = Book::withCount('borrowings')
            ->orderBy('borrowings_count', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'top_borrowers' => $topBorrowers->map(function ($borrower) {
                return [
                    'name'  => $borrower->full_name,
                    'count' => $borrower->borrowings_count,
                ];
            }),

            'top_books' => $topBooks->map(function ($book) {
                return [
                    'id'           => $book->id,
                    'title'        => $book->title,
                    'author'       => $book->author,
                    'cover_image'  => $book->cover_image,
                    'borrow_count' => $book->borrowings_count,
                ];
            }),
        ]);
    }
}