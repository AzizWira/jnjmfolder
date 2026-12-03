<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionState extends Model
{
    protected $fillable = ['user_id', 'item_id', 'status', 'favorite'];

    protected function casts(): array
    {
        return ['favorite' => 'boolean'];
    }
}
