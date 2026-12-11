<?php

namespace App\Models\Tag\Concerns;

use App\Models\Tag\Tag;
use Illuminate\Database\Eloquent\Builder;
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
    /**
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withTimestamps()->orderByRaw('lower(tags.name)');
    }

    /**
     * Models with every one of the given tag ids, for `filter[tags.id]`; non-numeric ids match nothing.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithTags(Builder $query, int|string ...$ids): void
    {
        foreach (array_map('intval', $ids) as $id) {
            $query->whereHas('tags', function (Builder $query) use ($id) {
                $query->where('tags.id', $id);
            });
        }
    }

    /**
     * Models with none of the given tag ids, for `filter[exclude_tags]`; non-numeric ids are ignored.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithoutTags(Builder $query, int|string ...$ids): void
    {
        $query->whereDoesntHave('tags', function (Builder $query) use ($ids) {
            $query->whereIn('tags.id', array_map('intval', $ids));
        });
    }
}
