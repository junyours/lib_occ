<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\OtpController;
use App\Models\AdminNotification;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\BorrowerVerificationController;
use App\Http\Controllers\Admin\AppearanceController;
use App\Http\Controllers\Admin\MonitoringController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->get('/dashboard', function () {
    if (auth()->user()->role !== 'admin') {
        auth()->logout();
        return redirect('/login')->withErrors(['email' => 'Administrator access only.']);
    }
    return redirect()->route('admin.dashboard');
})->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});


// =========================
// OTP ROUTES
// =========================
Route::get('/otp', [OtpController::class, 'show'])->name('otp.show');
Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify');
Route::post('/otp/resend', [OtpController::class, 'resend'])->name('otp.resend');


// =========================
// PASSWORD RESET ROUTESa
// =========================
Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetOtp'])->name('password.email');
Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/reset-password', [App\Http\Controllers\Auth\PasswordResetController::class, 'resetPassword'])->name('password.custom.update');

// =========================
// ADMIN ROUTES
// =========================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {

    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');

        // Global Appearance Settings
    Route::post('/appearance', [AppearanceController::class, 'update'])
        ->name('admin.appearance.update');

    Route::post('/appearance/reset', [AppearanceController::class, 'reset'])
        ->name('admin.appearance.reset');
    // =========================
    // MONITORING PAGES
    // =========================
    Route::prefix('monitoring')->name('admin.monitoring.')->group(function () {

        Route::get('/damage-reports', [MonitoringController::class, 'damageReports'])
            ->name('damage-reports');

        Route::get('/floor-layout', [MonitoringController::class, 'floorLayout'])
            ->name('floor-layout');

        Route::get('/transactions', [MonitoringController::class, 'transactions'])
            ->name('transactions');

        Route::get('/borrower-verification', [MonitoringController::class, 'borrowerVerification'])
            ->name('borrower-verification');

        Route::get('/borrow-requests', [MonitoringController::class, 'borrowRequests'])
            ->name('borrow-requests');

        Route::get('/collection-management', [MonitoringController::class, 'collectionManagement'])
            ->name('collection-management');

        Route::get('/returned-monitoring', [MonitoringController::class, 'returnedMonitoring'])
            ->name('returned-monitoring');

        Route::get('/manual-transactions', [MonitoringController::class, 'manualTransactions'])
            ->name('manual-transactions');

        Route::get('/staff-monitoring', [MonitoringController::class, 'staffMonitoring'])
            ->name('staff-monitoring');

    });

    // Books — specific routes BEFORE resource to avoid wildcard conflicts
    Route::get('/books/unassigned', [App\Http\Controllers\Admin\BookController::class, 'searchUnassigned'])
        ->name('admin.books.unassigned');
    Route::post('/books/{book}/assign-section', [App\Http\Controllers\Admin\BookController::class, 'assignSection'])
        ->name('admin.books.assign-section');
    Route::post('/books/bulk-assign-section', [App\Http\Controllers\Admin\BookController::class, 'bulkAssignSection'])
        ->name('admin.books.bulk-assign-section');

    Route::put('/books/{book}/deactivate', [App\Http\Controllers\Admin\BookController::class, 'deactivate'])->name('admin.books.deactivate');
    Route::put('/books/{book}/activate', [App\Http\Controllers\Admin\BookController::class, 'activate'])->name('admin.books.activate');
    Route::get('/books/archive', [App\Http\Controllers\Admin\BookController::class, 'archive'])->name('admin.books.archive');
    Route::get('/books/{book}/copies', [App\Http\Controllers\Admin\BookController::class, 'getCopies'])->name('admin.books.copies');
    Route::get('/copy/{copy}/history', [App\Http\Controllers\Admin\BookController::class, 'copyHistory'])->name('admin.copy.history');

        // ✅ Print Barcodes (para sa Option 2 ug 3)
    Route::get('/books/print-barcodes', [App\Http\Controllers\Admin\BookController::class, 'printBarcodes'])->name('admin.books.print-barcodes');

    Route::resource('books', App\Http\Controllers\Admin\BookController::class)->names('admin.books');

    // Floors
    Route::resource('floors', App\Http\Controllers\Admin\FloorLayoutController::class)->names('admin.floors');
    Route::get('/floors/{floor}/editor', [App\Http\Controllers\Admin\FloorLayoutController::class, 'editor'])
        ->name('admin.floors.editor');
    Route::post('/floors/{floor}/update-shelves', [App\Http\Controllers\Admin\FloorLayoutController::class, 'updateShelfPositions'])
        ->name('admin.floors.update-shelves');

    // Shelf CRUD (AJAX)
    Route::post('/floors/{floor}/shelves', [App\Http\Controllers\Admin\FloorLayoutController::class, 'storeShelf'])
        ->name('admin.floors.shelves.store');
    Route::put('/floors/{floor}/shelves/{shelf}', [App\Http\Controllers\Admin\FloorLayoutController::class, 'updateShelf'])
        ->name('admin.floors.shelves.update');
    Route::delete('/floors/{floor}/shelves/{shelf}', [App\Http\Controllers\Admin\FloorLayoutController::class, 'destroyShelf'])
        ->name('admin.floors.shelves.destroy');

    // Shelf Sections (AJAX) - bulk save per shelf
    Route::post('/floors/{floor}/shelves/{shelf}/sections', [App\Http\Controllers\Admin\FloorLayoutController::class, 'saveSections'])
        ->name('admin.floors.shelves.sections.save');

    // Shelf Section Rows (AJAX) - bulk save/delete per section
    Route::post('/floors/{floor}/shelves/{shelf}/sections/{section}/rows', [App\Http\Controllers\Admin\FloorLayoutController::class, 'saveRows'])
        ->name('admin.floors.shelves.sections.rows.save');
    Route::delete('/floors/{floor}/shelves/{shelf}/sections/{section}/rows/{row}', [App\Http\Controllers\Admin\FloorLayoutController::class, 'destroyRow'])
        ->name('admin.floors.shelves.sections.rows.destroy');

    // Floor Objects (AJAX)
    Route::post('/floors/{floor}/objects', [App\Http\Controllers\Admin\FloorLayoutController::class, 'storeObject'])
        ->name('admin.floors.objects.store');
    Route::post('/floors/{floor}/objects/positions', [App\Http\Controllers\Admin\FloorLayoutController::class, 'updateObjectPositions'])
        ->name('admin.floors.objects.positions');
    Route::delete('/floors/{floor}/objects/{object}', [App\Http\Controllers\Admin\FloorLayoutController::class, 'destroyObject'])
        ->name('admin.floors.objects.destroy');
    
        
    // Categories
    Route::get('/categories', [App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('admin.categories.index');
    Route::get('/categories/{category}/edit', [App\Http\Controllers\Admin\CategoryController::class, 'edit'])->name('admin.categories.edit');
    Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('admin.categories.show');
    Route::put('/categories/{category}', [App\Http\Controllers\Admin\CategoryController::class, 'update'])->name('admin.categories.update');
    Route::post('/categories', [App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('admin.categories.store');

    // Staff
    Route::get('/staff/archive', [App\Http\Controllers\Admin\StaffController::class, 'archive'])->name('admin.staff.archive');
    Route::resource('staff', App\Http\Controllers\Admin\StaffController::class)->names('admin.staff');
    Route::put('/staff/{staff}/activate', [App\Http\Controllers\Admin\StaffController::class, 'activate'])->name('admin.staff.activate');

    // Borrowers
    Route::get('/borrowers/archive', [App\Http\Controllers\Admin\BorrowerController::class, 'archive'])->name('admin.borrowers.archive');
    Route::resource('borrowers', App\Http\Controllers\Admin\BorrowerController::class)
        ->except(['create', 'store'])
        ->names('admin.borrowers');
    Route::put('/borrowers/{borrower}/activate', [App\Http\Controllers\Admin\BorrowerController::class, 'activate'])->name('admin.borrowers.activate');
    Route::post('/borrowers/{borrower}/approve', [App\Http\Controllers\Admin\BorrowerVerificationController::class, 'approve'])->name('admin.borrowers.approve');
    Route::post('/borrowers/{borrower}/reject', [App\Http\Controllers\Admin\BorrowerVerificationController::class, 'reject'])->name('admin.borrowers.reject');

    // ✅ NEW: Borrow-out request admin actions
    Route::put('/admin/borrow-out/{borrowing}/approve', [BorrowerVerificationController::class, 'approveBorrowOut'])->name('admin.borrow-out.approve');
    Route::put('/admin/borrow-out/{borrowing}/reject', [BorrowerVerificationController::class, 'rejectBorrowOut'])->name('admin.borrow-out.reject');

    // Borrow-out requests management
    Route::get('/borrow-requests', [App\Http\Controllers\Admin\BorrowRequestController::class, 'index'])->name('admin.borrow-requests.index');
    Route::get('/borrow-requests/{borrowing}', [App\Http\Controllers\Admin\BorrowRequestController::class, 'show'])->name('admin.borrow-requests.show');
    Route::put('/borrow-requests/{borrowing}/approve', [App\Http\Controllers\Admin\BorrowRequestController::class, 'approve'])->name('admin.borrow-requests.approve');
    Route::put('/borrow-requests/{borrowing}/reject', [App\Http\Controllers\Admin\BorrowRequestController::class, 'reject'])->name('admin.borrow-requests.reject');

    // Notifications
    Route::post('/notifications/mark-all-read', function () {
        AdminNotification::where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        return back();
    })->name('admin.notifications.mark-all-read');

     // 👇 The `create` route is removed – manual entry form is disabled
     // Loans
    Route::get('/loans/borrower/{borrower}', [App\Http\Controllers\Admin\LoanController::class, 'borrowerLoans'])->name('admin.loans.borrower');
    // Route::resource('loans', App\Http\Controllers\Admin\LoanController::class)
    //     ->except(['create'])->names('admin.loans');
    Route::resource('loans', App\Http\Controllers\Admin\LoanController::class)->names('admin.loans');
    Route::put('/loans/{loan}/return', [App\Http\Controllers\Admin\LoanController::class, 'returnBook'])->name('admin.loans.return');
    Route::get('/loans/overdue', [App\Http\Controllers\Admin\LoanController::class, 'overdue'])->name('admin.loans.overdue');

    // 👇 NEW: Manual Borrowing page
    Route::get('/manual-borrowings', [App\Http\Controllers\Admin\LoanController::class, 'manualBorrowings'])->name('admin.manual-borrowings.index');

    // ✅ NEW: Damaged Books (separate page under Collections)
    Route::prefix('damaged-books')->name('admin.damaged-books.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\DamageReportController::class, 'index'])->name('index');
        Route::get('/{damageReport}', [App\Http\Controllers\Admin\DamageReportController::class, 'show'])->name('show');
        Route::put('/{damageReport}', [App\Http\Controllers\Admin\DamageReportController::class, 'update'])->name('update');
    });

    // REPORTS
    Route::prefix('reports')->name('admin.reports.')->group(function () {

    Route::get('/', [App\Http\Controllers\Admin\ReportController::class, 'index'])->name('index');

    // ================= REPORT VIEW PAGES =================
    Route::get('/unreturned', [App\Http\Controllers\Admin\ReportController::class, 'unreturned'])->name('unreturned');
    Route::get('/inventory', [App\Http\Controllers\Admin\ReportController::class, 'inventoryReport'])->name('inventory');
    
    Route::get('/most-borrowed', [App\Http\Controllers\Admin\ReportController::class, 'mostBorrowed'])->name('most-borrowed');
    Route::get('/most-borrowed/excel', [ReportController::class, 'exportMostBorrowedExcel'])->name('most-borrowed.excel');
    Route::get('/most-borrowed/pdf', [ReportController::class, 'exportMostBorrowedPdf'])->name('most-borrowed.pdf');
    
    Route::get('/borrowed-list', [App\Http\Controllers\Admin\ReportController::class, 'borrowedList'])->name('borrowed-list');
    Route::get('/borrowed-list/excel', [ReportController::class, 'exportBorrowedListExcel'])->name('borrowed-list.excel');
    Route::get('/borrowed-list/pdf', [ReportController::class, 'exportBorrowedListPdf'])->name('borrowed-list.pdf');
    Route::get('/overdue', [App\Http\Controllers\Admin\ReportController::class, 'overdue'])->name('overdue');
    Route::get('/lost-damaged', [App\Http\Controllers\Admin\ReportController::class, 'lostDamaged'])->name('lost-damaged');

    Route::get('/lost-damaged/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportLostDamagedExcel'])->name('lost-damaged.excel');
    Route::get('/lost-damaged/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportLostDamagedPdf'])->name('lost-damaged.pdf');

    // ✅ KINI ANG SAKTONG BORROWERS ROUTES
    Route::get('/borrowers', [ReportController::class, 'borrowers'])->name('borrowers');
    Route::get('/borrowers/excel', [ReportController::class, 'exportBorrowersExcel'])->name('borrowers.excel');
    Route::get('/borrowers/pdf', [ReportController::class, 'exportBorrowersPdf'])->name('borrowers.pdf');

        // ✅ NEW: Transactions Report
    Route::get('/transactions', [App\Http\Controllers\Admin\ReportController::class, 'transactionsReport'])->name('transactions');
    Route::get('/transactions/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportTransactionsExcel'])->name('transactions.excel');
    Route::get('/transactions/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportTransactionsPdf'])->name('transactions.pdf');

    // ================= EXPORT REPORTS =================
    Route::get('/books/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportBooksExcel'])->name('books.excel');
    Route::get('/books/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportBooksPdf'])->name('books.pdf');

    Route::get('/active-loans/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportActiveLoansExcel'])->name('active-loans.excel');
    Route::get('/overdue-loans/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportOverdueLoansExcel'])->name('overdue-loans.excel');

    Route::get('/active-loans/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportActiveLoansPdf'])->name('active-loans.pdf');
    Route::get('/overdue-loans/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportOverdueLoansPdf'])->name('overdue-loans.pdf');

    Route::get('/inventory/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportInventoryExcel'])->name('inventory.excel');
    Route::get('/inventory/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportInventoryPdf'])->name('inventory.pdf');

    // ================= LOAN REPORTS =================
    Route::get('/loans/daily', [App\Http\Controllers\Admin\ReportController::class, 'exportDailyLoansPdf'])->name('loans.daily.pdf');
    Route::get('/loans/weekly', [App\Http\Controllers\Admin\ReportController::class, 'exportWeeklyLoansPdf'])->name('loans.weekly.pdf');
    Route::get('/loans/monthly', [App\Http\Controllers\Admin\ReportController::class, 'exportMonthlyLoansPdf'])->name('loans.monthly.pdf');
    Route::get('/loans/yearly', [App\Http\Controllers\Admin\ReportController::class, 'exportYearlyLoansPdf'])->name('loans.yearly.pdf');
    Route::get('/loans/custom', [App\Http\Controllers\Admin\ReportController::class, 'exportCustomLoansPdf'])->name('loans.custom.pdf');

    // ================= BOOK LIST REPORT =================
    Route::get('/books/list', [App\Http\Controllers\Admin\ReportController::class, 'bookList'])->name('books.list');
    Route::get('/books/list/excel', [App\Http\Controllers\Admin\ReportController::class, 'exportBooksListExcel'])->name('books.list.excel');
    Route::get('/books/list/pdf', [App\Http\Controllers\Admin\ReportController::class, 'exportBooksListPdf'])->name('books.list.pdf');
    });

    Route::get('/reservations', function () {
        return view('admin.placeholder');
    })->name('admin.reservations.index');

});

require __DIR__.'/auth.php';