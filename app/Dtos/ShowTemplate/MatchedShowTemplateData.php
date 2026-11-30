<?php

namespace App\Dtos\ShowTemplate;

use App\Models\Tag\Tag;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class MatchedShowTemplateData extends Data
{
    /**
     * A show template with its genres matched to the app's categories, the show tags.
     *
     * @param  Collection<int, Tag>  $tags  The show tags whose name matches a genre
     * @param  list<string>  $unmatchedGenres  Genres no show tag matches
     */
    public function __construct(
        public ShowTemplateData $template,
        public Collection $tags,
        public array $unmatchedGenres,
    ) {}
}
