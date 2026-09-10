<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class FloorLayout extends Model
{
    use HasFactory;

    protected $table = 'floor_layouts';

    protected $fillable = [
        'name',
        'slug',
        'background_image',
        'entrance_x',
        'entrance_y',
    ];

    /**
     * Type casting for integer coordinates
     */
    protected $casts = [
        'entrance_x' => 'integer',
        'entrance_y' => 'integer',
    ];

    /**
     * Append accessors to JSON output
     */
    protected $appends = [
        'image_url',
    ];

    /**
     * Accessor to get the full public URL for the floor image.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->background_image) {
            return null;
        }

        // url() wraps the storage path into a full absolute URL (http://host/storage/...)
        // This is required for React Native which cannot resolve relative paths.
        return url(Storage::url($this->background_image));
    }

    /**
     * Relationship: One floor layout has many shelves.
     */
    public function shelves(): HasMany
    {
        return $this->hasMany(Shelf::class);
    }

    /**
     * Relationship: One floor layout has many books (legacy).
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * Relationship: One floor layout has many objects (furniture, entrance, etc).
     */
    public function objects(): HasMany
    {
        return $this->hasMany(FloorObject::class);
    }
}