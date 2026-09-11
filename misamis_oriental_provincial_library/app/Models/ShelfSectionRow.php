<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShelfSectionRow extends Model
{
    protected $fillable = [
        'shelf_section_id',
        'row_code',
        'label',
        'sort_order',
        'max_capacity',
    ];

    protected $casts = [
        'sort_order'   => 'integer',
        'max_capacity' => 'integer',
    ];

    /**
     * The section this row belongs to.
     */
    public function section()
    {
        return $this->belongsTo(ShelfSection::class, 'shelf_section_id');
    }

    /**
     * Books assigned to this row.
     */
    public function books()
    {
        return $this->hasMany(Book::class, 'shelf_section_row_id');
    }
}
