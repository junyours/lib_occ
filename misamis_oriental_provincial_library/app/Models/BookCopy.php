<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookCopy extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'barcode',
        'barcode_image',
        'status',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function borrowings()
    {
        return $this->hasMany(Borrowing::class, 'copy_id');
    }

    public function activeBorrowing()
    {
        return $this->hasOne(Borrowing::class, 'copy_id')->whereNull('returned_at');
    }
    // ✅ NEW: Fines linked to this specific copy
    public function fines()
    {
        return $this->hasMany(Fine::class, 'copy_id');
    }

    // ✅ NEW: Damage reports linked to this specific copy
    public function damageReports()
    {
        return $this->hasMany(DamageReport::class, 'copy_id');
    }

}