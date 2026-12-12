<?php

namespace App\Dtos\AniList;

use App\Enums\AniListRelationType;
use Spatie\LaravelData\Data;

class AniListRelationData extends Data
{
    /**
     * An anime related to another one, such as its sequel.
     *
     * @param  AniListRelationType|null  $relationType  Null for a relation the app doesn't know yet
     */
    public function __construct(
        public ?AniListRelationType $relationType,
        public AniListAnimeData $anime,
    ) {}
}
