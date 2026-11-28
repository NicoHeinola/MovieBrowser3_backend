<?php

namespace App\Models\Website\Relations;

use App\Models\Tag\Concerns\HasTags;
use Illuminate\Database\Eloquent\Model;

/** @mixin Model */
trait HasWebsiteRelations
{
    use HasTags;
}
