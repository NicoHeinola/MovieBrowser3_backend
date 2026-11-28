<?php

namespace App\Models\Taggable\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** @mixin Model */
trait HasTaggableRelations
{
    /**
     * The thing that has the tag, such as a website or a link.
     */
    public function taggable(): MorphTo
    {
        return $this->morphTo();
    }
}
