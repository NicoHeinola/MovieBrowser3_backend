<?php

namespace App\Dtos\Cinemeta;

use Spatie\LaravelData\Data;

class CinemetaMetaResultData extends Data
{
    /**
     * A Cinemeta movie or series with what the app knows about it.
     *
     * @param  string  $templateUrl  The IMDb page a new show is filled in from
     * @param  int|null  $showId  The library's show of this title, or null when it isn't in the library
     */
    public function __construct(
        public CinemetaMetaData $meta,
        public string $templateUrl,
        public ?int $showId,
    ) {}
}
