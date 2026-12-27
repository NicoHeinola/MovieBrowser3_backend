<?php

namespace App\Actions\Tag;

use App\Models\ShowSection\ShowSection;
use App\Models\Tag\Tag;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class MergeTagsAction
{
    use AsAction;

    /**
     * Gives `$into` to everything that has `$tag`, then deletes `$tag`. Both tags have the same type.
     *
     * A Home page section of `$tag` then shows `$into`. If `$into` already has a section, the section of `$tag` is
     * deleted instead.
     */
    public function handle(Tag $tag, Tag $into): void
    {
        DB::transaction(function () use ($tag, $into): void {
            $model = $tag->type->model();
            $taggedIds = $tag->morphedByMany($model, 'taggable')->allRelatedIds();
            // Adds only what `$into` doesn't have yet. The rows of `$tag` go with it through the foreign key
            $into->morphedByMany($model, 'taggable')->withTimestamps()->syncWithoutDetaching($taggedIds);

            if (ShowSection::query()->where('tag_id', $into->id)->doesntExist()) {
                ShowSection::query()->where('tag_id', $tag->id)->update(['tag_id' => $into->id]);
            }

            $tag->delete();
        });
    }
}
