<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shelf extends Model
{
    protected $fillable = [
        'floor_layout_id', 'category_ids', 'code', 'name', 
        'x_position', 'y_position', 'width', 'height', 'rotation', 'max_capacity'
    ];

    protected $casts = [
        'category_ids' => 'array',
    ];

    public function floorLayout()
    {
        return $this->belongsTo(FloorLayout::class);
    }


    public function sections()
    {
        return $this->hasMany(ShelfSection::class);
    }
}