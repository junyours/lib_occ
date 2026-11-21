<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Borrowing extends Model
{
    use HasFactory;

    protected $table = 'borrowings';

    // Status constants
    const STATUS_PENDING   = 'pending';
    const STATUS_APPROVED  = 'approved';
    const STATUS_LOCATED   = 'located';
    const STATUS_BORROWED  = 'borrowed';
    const STATUS_RETURNED  = 'returned';
    const STATUS_REJECTED  = 'rejected';
    const STATUS_OVERDUE   = 'overdue';

    // ✅ Added 'created_by' and 'rejection_reason' to fillable
    protected $fillable = [
        'borrower_id',
        'book_id',
        'copy_id',
        'type',
        'borrowed_by',
        'borrowed_at',
        'due_date',
        'returned_at',
        'status',
        'type',
        'notes',
        'requested_data',
        'created_by',
        'rejection_reason', 
        'returned_by',
        'fine_amount',      // ✅ Kinahanglan
        'fine_paid_at',     // ✅ Kinahanglan
        'is_manual', // ✅ IDUGANG KINI
    ];

    protected $casts = [
        'borrowed_at'    => 'datetime',
        'due_date'       => 'datetime',
        'returned_at'    => 'datetime',
        'requested_data' => 'array',
    ];

    // ==================== RELATIONSHIPS ====================

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    // Alias for clarity
    public function borrowerInfo()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'borrowed_by');
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    // Relationship to the staff who created the manual transaction
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function returnedBy()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

        // ✅ NEW: Relationship to the damage report (linked via copy_id)
    // Since the damage_reports table doesn't have a borrowing_id column,
    // we link them through the shared copy_id.
    public function damageReport()
    {
        return $this->hasOne(DamageReport::class, 'copy_id', 'copy_id')
                    ->latestOfMany();
    }

    // ✅ NEW: Relationship to fines (linked via borrowing_id)
    public function fines()
    {
        return $this->hasMany(Fine::class, 'borrowing_id');
    }

    // ==================== STATUS HELPERS (no save – for transaction control) ====================

    public function markAsApproved()
    {
        $this->status = self::STATUS_APPROVED;
    }

    public function markLocationConfirmed()
    {
        $this->status = self::STATUS_LOCATED;
    }

    public function markAsBorrowed()
    {
        $this->status = self::STATUS_BORROWED;

        // If borrowed_at is not set, set it now
        if (!$this->borrowed_at) {
            $this->borrowed_at = now('Asia/Manila');
        }

        // Calculate due date based on loan type
        $this->due_date = self::calculateDueDate($this->type, $this->borrowed_at);
    }

    public function markAsReturned()
    {
        $this->status = self::STATUS_RETURNED;
        $this->returned_at = now('Asia/Manila');
        $this->save();

        if ($this->copy_id) {
            $copy = BookCopy::find($this->copy_id);
            if ($copy && $copy->status === 'borrowed') {
                $copy->update(['status' => 'available']);
            }
        }
    }

    public function markAsRejected()
    {
        $this->status = self::STATUS_REJECTED;
    }

    public function markAsOverdue()
    {
        $this->status = self::STATUS_OVERDUE;
    }

    // ==================== OTHER HELPERS ====================

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE;
    }

    /**
     * Calculate due date based on loan type and borrowing time.
     */
    public static function calculateDueDate(string $type, Carbon $borrowedAt): Carbon
    {
        if ($type === 'borrowed_out') {
            $due = $borrowedAt->copy()->addDays(5);
            $due->setTime(16, 0, 0);
            return $due;
        }

        $start = $borrowedAt->copy();
        $hour = $start->hour;

        if ($hour < 8) {
            $start->setTime(8, 0, 0);
        } elseif ($hour >= 17) {
            $start->addDay()->setTime(8, 0, 0);
        }

        $closing = $start->copy()->setTime(17, 0, 0);
        $remainingMinutes = $closing->diffInMinutes($start);
        $maxMinutes = 8 * 60;

        if ($remainingMinutes >= $maxMinutes) {
            return $start->copy()->addMinutes($maxMinutes);
        }

        return $closing;
    }

    // ==================== DISPLAY ACCESSORS ====================

    public function getBorrowerFullNameAttribute(): string
    {
        return $this->borrower?->full_name ?? '—';
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'borrowed_out' ? 'Take Home' : 'In‑Library';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_RETURNED => 'bg-green-100 text-green-800',
            self::STATUS_OVERDUE  => 'bg-red-100 text-red-800',
            self::STATUS_REJECTED => 'bg-red-100 text-red-800',
            self::STATUS_PENDING  => 'bg-yellow-100 text-yellow-800',
            self::STATUS_APPROVED => 'bg-blue-100 text-blue-800',
            self::STATUS_LOCATED  => 'bg-purple-100 text-purple-800',
            default               => 'bg-yellow-100 text-yellow-800',
        };
    }
}