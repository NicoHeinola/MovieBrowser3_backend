<?php

namespace App\Models\Tag\Relations;

use App\Models\Taggable\Taggable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @mixin Model */
trait HasTagRelations
{
    /**
     * The things that have this tag, of any type. Used to count them.
     *
     * @return HasMany<Taggable, $this>
     */
    public function taggables(): HasMany
    {
        return $this->hasMany(Taggable::class);
    }
}
