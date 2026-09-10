<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShelfSection extends Model
{
    protected $fillable = [
        'shelf_id',
        'section_code',
        'label',
        'color',
        'sort_order',
        'max_capacity',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function shelf()
    {
        return $this->belongsTo(Shelf::class);
    }

    public function rows()
    {
        return $this->hasMany(ShelfSectionRow::class);
    }
}