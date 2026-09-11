<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FloorObject extends Model
{
    protected $table = 'floor_objects';

    protected $fillable = [
        'floor_layout_id',
        'type',
        'label',
        'x_position',
        'y_position',
        'width',
        'height',
        'rotation',
        'color',
    ];

    public function floorLayout()
    {
        return $this->belongsTo(FloorLayout::class);
    }
}
