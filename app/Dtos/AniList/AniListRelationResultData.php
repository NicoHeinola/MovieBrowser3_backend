<?php

namespace App\Dtos\AniList;

use App\Enums\AniListRelationType;
use Spatie\LaravelData\Data;

class AniListRelationResultData extends Data
{
    /**
     * A related anime with what the app knows about it.
     *
     * @param  AniListRelationType|null  $relationType  Null for a relation the app doesn't know yet
     */
    public function __construct(
        public ?AniListRelationType $relationType,
        public AniListAnimeResultData $result,
    ) {}
}
