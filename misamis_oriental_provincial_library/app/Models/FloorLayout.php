<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FloorLayout extends Model
{
    use HasFactory;

    protected $table = 'floor_layouts'; // optional if table name matches plural convention

    protected $fillable = [
        'name',
        'slug',
        'background_image',
        'entrance_x',
        'entrance_y',
    ];

    // Relationship: one floor layout can be used by many books
    public function books()
    {
        return $this->hasMany(Book::class);
    }
}