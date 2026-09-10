<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Borrowing;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'barcode_number',
        'barcode_image',
        'call_number',
        'category_id',
        'year',
        'cover_image',
        'floor_layout_id',
        'target_x',
        'target_y',
        'route_data',
        'is_active',
        'shelf_section_row_id',
    ];

    protected $casts = [
        'route_data' => 'array',
    ];

    // ✅ Append computed attributes to JSON
    protected $appends = ['available_copies'];

    /**
     * Get all copies of this book.
     */
    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }

    /**
     * Get the total number of copies (computed from book_copies).
     */
    public function getTotalCopiesAttribute()
    {
        return $this->copies()->count();
    }

    /**
     * Get the number of available copies (computed from book_copies).
     */
    public function getAvailableCopiesAttribute()
    {
        return $this->copies()->where('status', 'available')->count();
    }

    /**
     * Relationship: Book belongs to Category.
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Relationship: Book has many Borrowings (kept for backward compatibility).
     * For precise copy tracking, use the copy's borrowings instead.
     */
    public function borrowings()
    {
        return $this->hasMany(Borrowing::class);
    }

    /**
     * Relationship: Book belongs to a FloorLayout.
     */
    public function floorLayout()
    {
        return $this->belongsTo(FloorLayout::class);
    }

    public function row()
    {
        return $this->belongsTo(ShelfSectionRow::class, 'shelf_section_row_id');
    }
}