<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadBatch extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public function rows()
    {
        return $this->hasMany(ItemDraft::class)->orderBy('position')->orderBy('created_at');
    }
}
