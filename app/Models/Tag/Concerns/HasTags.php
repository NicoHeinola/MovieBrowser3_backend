<?php

namespace App\Models\Tag\Concerns;

use App\Models\Tag\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Gives a model tags through `taggables`. Add the model to `TagType` too.
 *
 * `taggables` has no foreign key to the model, so the database keeps its rows when the model is deleted. Every action
 * that deletes such a model, also through a cascade, runs `DeleteOrphanTaggablesAction` afterwards.
 *
 * @mixin Model
 */
trait HasTags
{
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withTimestamps()->orderByRaw('lower(tags.name)');
    }
}
