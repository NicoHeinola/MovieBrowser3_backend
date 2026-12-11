<?php

namespace App\Dtos\AniList;

use Spatie\LaravelData\Data;

class AniListAnimeResultData extends Data
{
    /**
     * An AniList anime with what the app knows about it.
     *
     * @param  string  $templateUrl  The AniList page a new show is filled in from
     * @param  int|null  $showId  The library's show of this anime, or null when it isn't in the library
     */
    public function __construct(
        public AniListAnimeData $anime,
        public string $templateUrl,
        public ?int $showId,
    ) {}
}
