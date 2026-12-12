<?php

namespace App\Dtos\AniList;

use Spatie\LaravelData\Data;

class AniListAnimeDetailsResultData extends Data
{
    /**
     * One anime's details, with what the app knows about the anime and each anime it relates to.
     *
     * @param  list<AniListRelationResultData>  $relations
     * @param  list<AniListAnimeResultData>  $recommendations
     */
    public function __construct(
        public AniListAnimeDetailsData $details,
        public AniListAnimeResultData $result,
        public array $relations,
        public array $recommendations,
    ) {}
}
