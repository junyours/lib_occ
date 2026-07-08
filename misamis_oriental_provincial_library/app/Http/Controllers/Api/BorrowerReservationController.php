<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Reservation;
use Illuminate\Http\Request;

class BorrowerReservationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id'
        ]);

        $book = Book::find($request->book_id);

        if ($book->available_copies < 1) {
            return response()->json(['message' => 'No copies available for reservation'], 400);
        }

        // Check if user already has an active reservation for this book
        $existingReservation = Reservation::where('user_id', auth()->id())
            ->where('book_id', $request->book_id)
            ->whereIn('status', ['pending', 'approved'])
            ->first();

        if ($existingReservation) {
            return response()->json(['message' => 'You already have a reservation for this book'], 400);
        }

        $reservation = Reservation::create([
            'user_id' => auth()->id(),
            'book_id' => $request->book_id,
            'reserved_at' => now(),
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Reservation created successfully', 'reservation' => $reservation], 201);
    }

    public function index()
    {
        $reservations = Reservation::with('book')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reservations);
    }

    public function destroy($id)
    {
        $reservation = Reservation::where('user_id', auth()->id())
            ->where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        $reservation->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Reservation cancelled']);
    }
}