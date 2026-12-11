<?php

namespace App\Dtos\AniList;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

class AniListAnimePageData extends Data
{
    /**
     * One page of AniList anime. AniList says whether more follow; its count stops at 5000, so it isn't used.
     *
     * @param  list<AniListAnimeData>  $anime
     */
    public function __construct(
        #[DataCollectionOf(AniListAnimeData::class)]
        public array $anime,
        public int $page,
        public int $perPage,
        public bool $hasMore,
    ) {}
}
