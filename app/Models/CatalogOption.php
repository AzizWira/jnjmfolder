<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogOption extends Model
{
    protected $fillable = ['kind', 'label', 'family', 'position'];

    public static function labels(string $kind): array
    {
        return static::where('kind', $kind)->orderBy('position')->orderBy('id')->pluck('label')->all();
    }
}
