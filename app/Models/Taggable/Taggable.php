<?php

namespace App\Models\Taggable;

use App\Models\Taggable\Relations\HasTaggableRelations;
use Illuminate\Database\Eloquent\Model;

/**
 * One tag on one thing. Tags are attached through `HasTags`; this model is for counts and cleanup.
 */
class Taggable extends Model
{
    use HasTaggableRelations;

    protected $table = 'taggables';
}
