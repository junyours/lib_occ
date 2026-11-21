<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\ShelfSection;
use App\Models\ShelfSectionRow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;

class BookController extends Controller
{
    /**
     * Display a listing of active books (for admin web view).
     */
    public function index(Request $request)
    {
        $query = Book::where('is_active', true)
            // ✅ NEW: Exclude books that have any damaged copies
            ->whereDoesntHave('copies', function ($q) {
                $q->where('status', 'damaged');
            })
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

            // ✅ NEW: Date Added Filter
        if ($request->filled('date_added')) {
            $query->whereDate('created_at', $request->date_added);
        }

        $books = $query->with('category')->paginate(10);
        $categories = Category::withCount('books')->get();
        $totalBooks = Book::where('is_active', true)->count();

        return view('admin.books.index', compact('books', 'categories', 'totalBooks'));
    }

    /**
     * Display a listing of archived (inactive) books.
     */
    public function archive(Request $request)
    {
        $query = Book::where('is_active', false);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        $books = $query->with('category')->paginate(10);
        return view('admin.books.archive', compact('books'));
    }

    /**
     * Show the form for creating a new book.
     */
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.books.create', compact('categories'));
    }

    /**
     * Store a newly created book in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'          => 'required|string|max:255|unique:books,title',
            'author'         => 'required|string|max:255',
            'isbn'           => 'required|string|unique:books',
            'call_number'    => 'required|string|max:50|unique:books,call_number',
            'category_id'    => 'required|exists:categories,id',
            'year'           => 'required|integer|min:1800|max:' . date('Y'),
            'cover_image'    => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'available_copies' => 'required|integer|min:1',
        ]);

        $validated['total_copies'] = $validated['available_copies'];
        $validated['is_active'] = true;

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('book_covers', 'public');
            $validated['cover_image'] = $path;
        }

        $book = Book::create($validated);

        $numberOfCopies = $request->available_copies;
        for ($i = 1; $i <= $numberOfCopies; $i++) {
            $barcode = $this->generateUniqueCopyBarcode($book->id, $i);
            $barcodeImage = $this->generateCopyBarcodeImage($barcode);
            BookCopy::create([
                'book_id'       => $book->id,
                'barcode'       => $barcode,
                'barcode_image' => $barcodeImage,
                'status'        => 'available',
            ]);
        }

        return redirect()->route('admin.books.index')
            ->with('success', "Book added successfully. {$numberOfCopies} copies created.");
    }

    /**
     * Display the specified book.
     */
    public function show(Request $request, Book $book)
    {   
        $book->load([
            'category',
            'copies',
            'copies.activeBorrowing',
            'copies.activeBorrowing.borrowerInfo',
            // Location chain for canvas highlight
            'row.section.shelf.floorLayout.shelves.sections.rows',
            'row.section.shelf.floorLayout.objects',
        ]);

        // Capture the redirect URL from the query string (if any)
        $redirect = $request->query('redirect');

        return view('admin.books.show', compact('book', 'redirect'));
    }

    /**
     * Get borrowing history for a specific book copy (AJAX).
     */
    public function copyHistory($copyId)
    {
        $copy = BookCopy::find($copyId);

        if (!$copy) {
            return response()->json(['error' => 'Copy not found'], 404);
        }

        $history = $copy->borrowings()
            ->with('borrowerInfo', 'borrower')
            ->orderBy('borrowed_at', 'desc')
            ->get()
            ->map(function ($loan) {
                return [
                    'id'            => $loan->id,
                    'borrower_name' => $loan->borrowerInfo ? $loan->borrowerInfo->full_name : ($loan->borrower->name ?? '—'),
                    'borrowed_at'   => $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—',
                    'returned_at'   => $loan->returned_at ? $loan->returned_at->format('M d, Y') : '—',
                    'status'        => $loan->status,
                ];
            });
        return response()->json($history);
    }

    /**
     * Show the form for editing the specified book.
     */
    public function edit(Book $book)
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.books.edit', compact('book', 'categories'));
    }

    /**
     * Update the specified book in storage.
     */
    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title'          => 'required|string|max:255|unique:books,title,' . $book->id,
            'author'         => 'required|string|max:255',
            'isbn'           => 'required|string|unique:books,isbn,' . $book->id,
            'call_number'    => 'required|string|max:50|unique:books,call_number,' . $book->id,
            'category_id'    => 'required|exists:categories,id',
            'year'           => 'required|integer|min:1800|max:' . date('Y'),
            'cover_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }
            $path = $request->file('cover_image')->store('book_covers', 'public');
            $validated['cover_image'] = $path;
        } else {
            unset($validated['cover_image']);
        }

        $book->update($validated);

        return redirect()->route('admin.books.edit', [
        'book' => $book,
        'redirect' => $request->input('redirect')
        ])
        ->with('success', 'Book updated successfully.');
        }

    /**
     * Deactivate (soft‑archive) the book.
     */
    public function deactivate(Book $book)
    {
        $book->update(['is_active' => false]);
        return redirect()->route('admin.books.index')
            ->with('success', 'Book deactivated and moved to archive.');
    }

    /**
     * Reactivate an archived book.
     */
    public function activate(Book $book)
    {
        $book->update(['is_active' => true]);
        return redirect()->route('admin.books.index')
            ->with('success', 'Book activated and restored from archive.');
    }

    /**
     * Get available copies of a book (AJAX).
     */
    public function getCopies(Book $book)
    {
        $copies = $book->copies()->where('status', 'available')->get(['id', 'barcode']);
        return response()->json($copies);
    }


    public function printBarcodes(Request $request)
    {
        $query = BookCopy::with('book');

        // 1. Filter by Category IDs (Array gikan sa JavaScript)
        if ($request->filled('category_ids')) {
            $query->whereHas('book', function ($q) use ($request) {
                $q->whereIn('category_id', $request->category_ids);
            });
        }

        // 2. Filter by Date (Daily, Weekly, Monthly, Yearly)
        if ($request->filled('period') && $request->filled('date')) {
            $date = \Carbon\Carbon::parse($request->date)->startOfDay(); // Ensure start of day
            $period = $request->period;

            switch ($period) {
                case 'daily':
                    $query->whereDate('created_at', $date->toDateString());
                    break;
                case 'weekly':
                    // Kuhaon ang Lunes (startOfWeek) ug Domingo (endOfWeek)
                    $startOfWeek = $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
                    $endOfWeek   = $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
                    
                    $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
                    break;
                case 'monthly':
                    $query->whereMonth('created_at', $date->month)
                          ->whereYear('created_at', $date->year);
                    break;
                case 'yearly':
                    $query->whereYear('created_at', $date->year);
                    break;
            }
        }

        // 3. Filter for "Print All Copies" (scope=all)
        if ($request->filled('scope') && $request->scope === 'all') {
            // Optional: filter to available only
        }

        $copies = $query->get();

        return view('admin.books.print-barcodes', compact('copies'));
    }

    /**
     * ===================== NEW METHOD =====================
     * API endpoint for staff/admin mobile apps to fetch all books
     * (with category data) for manual loan transactions.
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiBooks()
    {
        return response()->json(Book::with('category')->get());
    }

    /**
     * Assign or un-assign a book to a shelf section (drag-drop endpoint).
     */
    public function assignSection(Request $request, Book $book)
    {
        $request->validate([
            'shelf_section_row_id' => 'nullable|exists:shelf_section_rows,id',
        ]);

        $rowId = $request->shelf_section_row_id;

        if ($rowId) {
            $row = ShelfSectionRow::with('section.shelf.sections.rows')->findOrFail($rowId);
            $section = $row->section;
            $shelf = $section->shelf;

            // Check Row Capacity
            if (!is_null($row->max_capacity)) {
                $currentRowBooks = Book::where('shelf_section_row_id', $row->id)->count();
                if (($currentRowBooks + 1) > $row->max_capacity) {
                    return response()->json(['message' => 'Row max capacity exceeded.'], 422);
                }
            }

            // Check Shelf Capacity
            if (!is_null($shelf->max_capacity)) {
                $rowIds = ShelfSectionRow::whereIn('shelf_section_id', $shelf->sections->pluck('id'))->pluck('id');
                $currentShelfBooks = Book::whereIn('shelf_section_row_id', $rowIds)->count();
                if (($currentShelfBooks + 1) > $shelf->max_capacity) {
                    return response()->json(['message' => 'Shelf max capacity exceeded.'], 422);
                }
            }
        }

        $book->update(['shelf_section_row_id' => $rowId]);

        return response()->json([
            'status'  => 'success',
            'message' => $rowId
                ? 'Book assigned to row.'
                : 'Book removed from row.',
            'book'    => $book->only('id', 'title', 'call_number', 'shelf_section_row_id'),
        ]);
    }

    public function bulkAssignSection(Request $request)
    {
        $request->validate([
            'book_ids'             => 'required|array',
            'book_ids.*'           => 'exists:books,id',
            'shelf_section_row_id' => 'nullable|exists:shelf_section_rows,id',
        ]);

        $rowId = $request->shelf_section_row_id;

        if ($rowId) {
            $row = ShelfSectionRow::with('section.shelf.sections.rows')->findOrFail($rowId);
            $section = $row->section;
            $shelf = $section->shelf;

            $numBooksBeingAdded = count($request->book_ids);

            // Check Row Capacity
            if (!is_null($row->max_capacity)) {
                $currentRowBooks = Book::where('shelf_section_row_id', $row->id)->count();
                if (($currentRowBooks + $numBooksBeingAdded) > $row->max_capacity) {
                    return response()->json(['message' => 'Row max capacity exceeded.'], 422);
                }
            }

            // Check Shelf Capacity
            if (!is_null($shelf->max_capacity)) {
                $rowIds = ShelfSectionRow::whereIn('shelf_section_id', $shelf->sections->pluck('id'))->pluck('id');
                $currentShelfBooks = Book::whereIn('shelf_section_row_id', $rowIds)->count();
                if (($currentShelfBooks + $numBooksBeingAdded) > $shelf->max_capacity) {
                    return response()->json(['message' => 'Shelf max capacity exceeded.'], 422);
                }
            }
        }

        Book::whereIn('id', $request->book_ids)->update(['shelf_section_row_id' => $rowId]);

        $updatedBooks = Book::whereIn('id', $request->book_ids)->get(['id', 'title', 'call_number', 'shelf_section_row_id']);

        return response()->json([
            'status'  => 'success',
            'message' => $rowId ? 'Books assigned to row.' : 'Books removed from row.',
            'books'   => $updatedBooks,
        ]);
    }

    /**
     * Search books that are NOT yet assigned to any shelf section.
     * Used by the unassigned books panel in the floor editor.
     */
    public function searchUnassigned(Request $request)
    {
        $query = Book::where('is_active', true)
            ->whereNull('shelf_section_row_id');

        // ✅ DATE FILTER
        if ($request->filled('date_filter') && $request->filled('date_value')) {
            $date = \Carbon\Carbon::parse($request->date_value);
            $filter = $request->date_filter;

            switch ($filter) {
                case 'daily':
                    $query->whereDate('created_at', $date);
                    break;
                case 'weekly':
                    $query->whereBetween('created_at', [
                        $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay(),
                        $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay()
                    ]);
                    break;
                case 'monthly':
                    $query->whereMonth('created_at', $date->month)
                          ->whereYear('created_at', $date->year);
                    break;
                case 'yearly':
                    $query->whereYear('created_at', $date->year);
                    break;
            }
        }

        // Category filter (existing)
        if ($request->filled('category_ids') && is_array($request->category_ids)) {
            $query->whereIn('category_id', $request->category_ids);
        }

        // Search filter (existing)
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('call_number', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%");
            });
        }

        // ✅ TOTAL COUNT (sa dili pa i-limit)
        $totalCount = $query->count();

        // ✅ FETCH BOOKS (limit 30)
        $books = $query->select('id', 'title', 'author', 'call_number', 'cover_image')
            ->limit(30)
            ->get()
            ->map(function ($book) {
                return [
                    'id'          => $book->id,
                    'title'       => $book->title,
                    'author'      => $book->author,
                    'call_number' => $book->call_number,
                    'cover_url'   => $book->cover_image ? asset('storage/' . $book->cover_image) : null,
                ];
            });

        // ✅ BAG-ONG RESPONSE FORMAT (books + total)
        return response()->json([
            'books' => $books,
            'total' => $totalCount,
        ]);
    }

    /* ─── Private Helpers ─── */

    /**
     * Generate a unique barcode for a book copy.
     */
    private function generateUniqueCopyBarcode($bookId, $copyNum)
    {
        $barcode = 'BK-' . $bookId . '-' . str_pad($copyNum, 3, '0', STR_PAD_LEFT);
        while (BookCopy::where('barcode', $barcode)->exists()) {
            $copyNum++;
            $barcode = 'BK-' . $bookId . '-' . str_pad($copyNum, 3, '0', STR_PAD_LEFT);
        }
        return $barcode;
    }

    /**
     * Generate a PNG barcode image and store it.
     */
    private function generateCopyBarcodeImage($barcodeNumber)
    {
        $generator = new BarcodeGeneratorPNG();
        $barcodeImageData = $generator->getBarcode(
            $barcodeNumber,
            BarcodeGeneratorPNG::TYPE_CODE_128,
            2,
            50
        );

        $fileName = 'copy_barcodes/' . $barcodeNumber . '.png';
        $fullPath = storage_path('app/public/' . $fileName);

        if (!file_exists(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        file_put_contents($fullPath, $barcodeImageData);

        return $fileName;
    }
}