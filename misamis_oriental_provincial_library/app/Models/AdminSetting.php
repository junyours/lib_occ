<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'theme_color',
        'logo_path',
    ];

    public static function getGlobalSettings()
    {
        return self::findOrFail(1);
    }
}