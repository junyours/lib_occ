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
        'is_active',
        'shelf_section_row_id',
        // ✅ Gitangtang nako ang floor_layout_id, target_x, target_y, ug route_data
    ];

    // ✅ Gitangtang nako ang $casts kay wala nay route_data

    // ✅ Append computed attributes to JSON
    protected $appends = ['available_copies'];

    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }

    public function getTotalCopiesAttribute()
    {
        return $this->copies()->count();
    }

    public function getAvailableCopiesAttribute()
    {
        return $this->copies()->where('status', 'available')->count();
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function borrowings()
    {
        return $this->hasMany(Borrowing::class);
    }

    // ✅ Gitangtang nako ang floorLayout() relationship kay naa nay row() -> section() -> shelf() -> floorLayout()

    public function row()
    {
        return $this->belongsTo(ShelfSectionRow::class, 'shelf_section_row_id');
    }
}