<?php

namespace App\Traits;

use Carbon\Carbon;

trait BorrowingPolicy
{
    /**
     * Get the current time in Asia/Manila.
     */
    protected function now(): Carbon
    {
        return Carbon::now('Asia/Manila');
    }

    /**
     * Check if the current time is within library operating hours.
     * Operating hours: 7:00 AM – 4:59 PM (Philippine Time).
     * At exactly 5:00 PM and later, borrowing is blocked.
     */
    protected function isWithinOperatingHours(): bool
    {
        $hour = $this->now()->hour;
        return $hour >= 7 && $hour < 17; // 7 AM to 4:59 PM
    }

    /**
     * Get the due date for an in‑library loan (borrowed_in).
     * Always due at 5:00 PM on the same day.
     */
    protected function getInLibraryDueDate(): Carbon
    {
        return $this->now()->setTime(17, 0, 0);
    }

    /**
     * Get the due date for a take‑home loan (borrowed_out).
     * Due 5 days later at 4:00 PM.
     */
    protected function getTakeHomeDueDate(): Carbon
    {
        return $this->now()->addDays(5)->setTime(16, 0, 0);
    }

    /**
     * Return a standard error response when borrowing is not allowed.
     */
    protected function borrowingNotAllowedResponse()
    {
        return response()->json([
            'message' => 'Borrowing is only available from 7:00 AM to 5:00 PM.'
        ], 403);
    }
}