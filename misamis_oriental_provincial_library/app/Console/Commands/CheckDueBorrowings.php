<?php

namespace App\Console\Commands;

use App\Models\Borrowing;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckDueBorrowings extends Command
{
    protected $signature = 'notifications:check-due';
    protected $description = 'Check active in‑library borrowings and send due‑related notifications';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Manila');
        $this->info("Running at {$now}");

        $borrowings = Borrowing::with(['book'])
            ->where('type', 'borrowed_in')
            ->whereNull('returned_at')
            ->whereNotNull('due_date')
            ->get();

        $createdCount = 0;

        foreach ($borrowings as $borrowing) {
            if (is_null($borrowing->user_id)) {
                $this->warn("Borrowing {$borrowing->id} has null user_id – skipping");
                continue;
            }

            $dueDate = Carbon::parse($borrowing->due_date)->timezone('Asia/Manila');
            $borrowingId = $borrowing->id;
            $bookTitle = $borrowing->book->title ?? 'Unknown Book';
            $userId = $borrowing->user_id;

            // 🆕 Mark as overdue if past due and status is still 'borrowed'
            if ($now->gt($dueDate) && $borrowing->status === Borrowing::STATUS_BORROWED) {
                $borrowing->markAsOverdue();
                $borrowing->save();
                $this->info("Marked borrowing {$borrowingId} as overdue.");
                Log::info('Borrowing marked overdue', ['borrowing_id' => $borrowingId]);
            }

            // Existing notification types for this borrowing
            $existingTypes = Notification::where('data->borrowing_id', $borrowingId)
                ->pluck('type')
                ->toArray();

            // 1. Due Soon – exactly 1 hour before due
            $oneHourBefore = $dueDate->copy()->subHour();
            if (
                $now->format('Y-m-d H:i') === $oneHourBefore->format('Y-m-d H:i')
                && !in_array('due_soon', $existingTypes)
            ) {
                $this->createNotification(
                    $borrowingId,
                    $borrowing->book_id,
                    $userId,
                    'due_soon',
                    'Book Due Soon',
                    "Your borrowed book \"{$bookTitle}\" is due at {$dueDate->format('g:i A')} today. Please prepare to return it."
                );
                $createdCount++;
            }

            // 2. Due Notification – at exact due time (or immediately after, but only once)
            if ($now->gte($dueDate) && !in_array('due_book', $existingTypes)) {
                $this->createNotification(
                    $borrowingId,
                    $borrowing->book_id,
                    $userId,
                    'due_book',
                    'Book Due for Return',
                    "Your borrowed book \"{$bookTitle}\" is now due. Please return it to the library."
                );
                $createdCount++;
            }

            // 3. Overdue Notification – after due time, only once
            if ($now->gt($dueDate) && !in_array('overdue_book', $existingTypes)) {
                $this->createNotification(
                    $borrowingId,
                    $borrowing->book_id,
                    $userId,
                    'overdue_book',
                    'Overdue Book',
                    "Your borrowed book \"{$bookTitle}\" is overdue. Please return it immediately."
                );
                $createdCount++;
            }
        }

        $this->info("Created {$createdCount} new notifications.");
        Log::info('CheckDueBorrowings completed', ['created' => $createdCount]);

        return 0;
    }

    private function createNotification(int $borrowingId, int $bookId, int $userId, string $type, string $title, string $message): void
    {
        Notification::create([
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'data'    => [
                'borrowing_id' => $borrowingId,
                'book_id'      => $bookId,
            ],
            'user_id' => $userId,
            'is_read' => false,
        ]);
    }
}