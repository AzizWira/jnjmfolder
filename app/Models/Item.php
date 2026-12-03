<?php

namespace App\Models;

use App\Services\ItemImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'era_id', 'member', 'category', 'benefit', 'image', 'description'];

    protected static function booted(): void
    {
        static::updated(function (Item $item) {
            if ($item->wasChanged('image')) {
                $previous = $item->getRawOriginal('image');
                DB::afterCommit(fn () => app(ItemImages::class)->deleteIfUnused($previous));
            }
        });
        static::forceDeleted(function (Item $item) {
            $image = $item->image;
            DB::afterCommit(fn () => app(ItemImages::class)->deleteIfUnused($image));
        });
    }

    public function era()
    {
        return $this->belongsTo(Era::class);
    }

    public function states()
    {
        return $this->hasMany(CollectionState::class);
    }
}
