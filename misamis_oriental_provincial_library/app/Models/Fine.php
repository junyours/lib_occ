<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fine extends Model
{
    use HasFactory;

    protected $table = 'fines';

    const STATUS_UNPAID         = 'unpaid';
    const STATUS_PARTIALLY_PAID = 'partially_paid';
    const STATUS_PAID           = 'paid';
    const STATUS_LOST           = 'lost';

    protected $fillable = [
        'borrower_id',
        'borrowing_id',
        'book_id',
        'copy_id',
        'barcode',
        'fine_amount',
        'amount_paid',
        'balance',
        'status',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'fine_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance'     => 'decimal:2',
        'paid_at'     => 'datetime',
    ];

    // ==================== RELATIONSHIPS ====================

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function borrowing()
    {
        return $this->belongsTo(Borrowing::class, 'borrowing_id');
    }

    public function book()
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    public function payments()
    {
        return $this->hasMany(FinePayment::class, 'fine_id')
                    ->orderBy('paid_at', 'desc');
    }

    // ==================== HELPERS ====================

    /** Recalculate amount_paid + balance + status from payments */
    public function recalculate(): void
    {
        $this->amount_paid = $this->payments()->sum('amount');
        $this->balance     = max(0, $this->fine_amount - $this->amount_paid);

        if ($this->balance <= 0) {
            $this->status  = self::STATUS_PAID;
            $this->paid_at = $this->payments()->latest('paid_at')->value('paid_at');
        } elseif ($this->amount_paid > 0) {
            $this->status = self::STATUS_PARTIALLY_PAID;
        } else {
            $this->status = self::STATUS_UNPAID;
        }

        $this->save();
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}