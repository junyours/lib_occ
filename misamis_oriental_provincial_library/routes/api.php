<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Controllers
use App\Http\Controllers\Api\StaffAuthController;
use App\Http\Controllers\Api\StaffBorrowController;
use App\Http\Controllers\Api\BorrowerAuthController;
use App\Http\Controllers\Api\StaffReportController;
use App\Http\Controllers\Admin\BookController; 
use App\Http\Controllers\Admin\LoanController;

// Borrower Controllers
use App\Http\Controllers\Api\BorrowerBookController;
use App\Http\Controllers\Api\BorrowerReservationController;
use App\Http\Controllers\Api\BorrowerBorrowingController;
use App\Http\Controllers\Api\BorrowerProfileController;
use App\Http\Controllers\Api\BorrowerNotificationController;
use App\Http\Controllers\Api\StaffNotificationController;
use App\Http\Controllers\Api\FloorLayoutApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

//  STAFF AUTH (PUBLIC - password flow)
    Route::post('/staff/check-code', [StaffAuthController::class, 'checkCode']);          // Step 1: verify ref code & check if password exists
    Route::post('/staff/setup-password', [StaffAuthController::class, 'setupPassword']);  // Step 2: first-time password creation
    Route::post('/staff/login', [StaffAuthController::class, 'login']);                   // Step 3: normal login with code + password

//  STAFF FORGOT PASSWORD (PUBLIC)
Route::post('/staff/forgot-password', [StaffAuthController::class, 'forgotPassword']); // Request OTP
Route::post('/staff/reset-password', [StaffAuthController::class, 'resetPassword']);   // Reset password with OTP

//  Borrower Auth Routes (PUBLIC)
Route::post('/borrower/register', [BorrowerAuthController::class, 'register']);
Route::post('/borrower/login', [BorrowerAuthController::class, 'login']);
Route::post('/borrower/verify-otp', [BorrowerAuthController::class, 'verifyOtp']);
Route::post('/borrower/send-otp', [BorrowerAuthController::class, 'sendOtp']);
Route::post('/borrower/forgot-password', [BorrowerAuthController::class, 'sendResetOtp']);
Route::post('/borrower/reset-password', [BorrowerAuthController::class, 'resetPassword']);

//  Test Route
Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

// GLOBAL APP SETTINGS (Library Logo)
Route::get('/app-settings', function () {
    $settings = \App\Models\AdminSetting::getGlobalSettings();

    return response()->json([
        'logo_url' => $settings->logo_path
            ? asset('storage/' . $settings->logo_path)
            : asset('storage/images/adaptive-icon.png'),
    ]);
});


//FLOOR LAYOUT API — moved to protected borrower routes below

//  PROTECTED ROUTES (Require Sanctum Token)
Route::middleware('auth:sanctum')->group(function () {

    //  Authenticated User
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    /* =========================
       STAFF FUNCTIONS (PROTECTED)
    ========================= */
    Route::post('/staff/borrow', [StaffBorrowController::class, 'borrow']);
    Route::post('/staff/return', [StaffBorrowController::class, 'returnBook']);
    Route::post('/staff/return-with-damage', [StaffBorrowController::class, 'returnWithDamage']);
    Route::get('/staff/active-borrowings', [StaffBorrowController::class, 'activeBorrowings']);
    Route::put('/staff/change-password', [StaffAuthController::class, 'changePassword']);
    Route::get('/staff/dashboard-stats', [StaffBorrowController::class, 'dashboardStats']);

    //  NEW: Staff issues a borrow-out request (only staff)
    Route::post('/staff/issue-borrow-out', [StaffBorrowController::class, 'issueBorrowOut'])->middleware('role:staff');
    
    //  NEW: Locate book by barcode
    Route::get('/staff/books/locate/{barcode}', [StaffBorrowController::class, 'locateBook']);

    //  REPORT ENDPOINTS (NEW)
    Route::get('/staff/summary-stats', [StaffReportController::class, 'summaryStats']);

    Route::get('/staff/reports/unreturned', [StaffReportController::class, 'unreturned']);
    Route::get('/staff/reports/inventory', [StaffReportController::class, 'inventory']);
    Route::get('/staff/reports/most-borrowed', [StaffReportController::class, 'mostBorrowed']);
    Route::get('/staff/reports/borrowed-list', [StaffReportController::class, 'borrowedList']);
    Route::get('/staff/reports/overdue-list', [StaffReportController::class, 'overdueList']);
    Route::get('/staff/reports/lost-damage', [StaffReportController::class, 'lostDamage']);

    // ==================== NEW: ADMIN BOOK API ====================
    // For staff mobile app to fetch books for manual transactions
    Route::get('/admin/books', [BookController::class, 'apiBooks']);
    Route::get('/admin/books/{book}/copies', [App\Http\Controllers\Admin\BookController::class, 'getCopies']);
    Route::post('/admin/loans', [App\Http\Controllers\Admin\LoanController::class, 'store']);


    //  NEW: Staff submits a manual borrow-out request (pending approval)
    Route::post('/admin/borrow-out-request', [LoanController::class, 'storeBorrowOutRequest']);

// ==================== STAFF NOTIFICATIONS ====================
    //  NEW: Staff notifications endpoints
    Route::prefix('/staff/notifications')->group(function () {
    Route::get('/', [StaffNotificationController::class, 'index']);
    Route::put('/{id}/read', [StaffNotificationController::class, 'markAsRead']);
    Route::put('/read-all', [StaffNotificationController::class, 'markAllAsRead']);
    });


    /* =========================
       BORROWER FUNCTIONS (PROTECTED)
    ========================= */
    //  Floor Layouts (for Floor Map tab)
    Route::get('/borrower/floor-layouts', [FloorLayoutApiController::class, 'index']);
    Route::get('/borrower/floor-layouts/{floorLayout}', [FloorLayoutApiController::class, 'show']);

    //  Books
    Route::get('/borrower/books', [BorrowerBookController::class, 'index']);
    Route::get('/borrower/books/{id}', [BorrowerBookController::class, 'show']);

    //  Categories
    Route::get('/borrower/categories', [BorrowerBookController::class, 'categories']);

    //  NEW: Dashboard stats (top borrower + top borrowed books)
    Route::get('/borrower/stats', [BorrowerBookController::class, 'stats']);
    
    //  Borrowings
    Route::post('/borrower/borrow-in', [BorrowerBorrowingController::class, 'borrowIn']);
    //  NEW: Borrow-in request (staff-confirmed)
    Route::post('/borrower/request-borrow-in', [BorrowerBorrowingController::class, 'requestBorrowIn']);
    Route::post('/borrower/borrow-out', [BorrowerBorrowingController::class, 'borrowOut']);
    Route::get('/borrower/borrowings', [BorrowerBorrowingController::class, 'index']);

    // ✅ IDUGANG KINI NGA ROUTE
    Route::put('/borrower/borrowings/{id}/located', [BorrowerBorrowingController::class, 'markAsLocated']);
    
    //  NEW: Borrow-out request workflow endpoints
    Route::post('/borrower/request-borrow-out', [BorrowerBorrowingController::class, 'requestBorrowOut']);
    // Route::post('/borrower/confirm-location/{borrowingId}', [BorrowerBorrowingController::class, 'confirmLocation']);

        //  NEW: Fines
    Route::get('/borrower/fines', [BorrowerBorrowingController::class, 'fines']);

    // //  NEW: Get copy by barcode (for borrower location confirmation)
    // Route::get('/borrower/copy-by-barcode/{barcode}', [BorrowerBorrowingController::class, 'getCopyByBarcode']);

    //  Profile
    Route::get('/borrower/profile', [BorrowerProfileController::class, 'show']);
    Route::put('/borrower/profile', [BorrowerProfileController::class, 'update']);
    Route::post('/borrower/profile-image', [BorrowerProfileController::class, 'updateProfileImage']);

    Route::post('/borrower/resubmit-verification', [BorrowerAuthController::class, 'resubmitVerification']);

    // Change Password
    Route::put('/borrower/change-password', [BorrowerProfileController::class, 'changePassword']);

    // NOTIFICATIONS
    Route::get('/borrower/notifications', [BorrowerNotificationController::class, 'index']);
    Route::put('/borrower/notifications/{id}/read', [BorrowerNotificationController::class, 'markAsRead']);
    Route::put('/borrower/notifications/read-all', [BorrowerNotificationController::class, 'markAllAsRead']);
});