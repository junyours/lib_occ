<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DamageReport extends Model
{
    use HasFactory;

    // ✅ Added 'copy_id' — kini ang link sa book copy
    protected $fillable = [
        'book_id',
        'copy_id',       
        'reported_by',
        'description',
        'borrower_name',
        'guarantor_name',    // ✅ NEW
        'image_path',       
        'status',
    ];

    // ==================== RELATIONSHIPS ====================

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // ✅ NEW: Relationship to the specific copy
    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    // ✅ NEW: Inverse relationship — a damage report may belong to a borrowing
    // (linked via the shared copy_id)
    public function borrowing()
    {
        return $this->hasOne(Borrowing::class, 'copy_id', 'copy_id')
                    ->latestOfMany();
    }
}