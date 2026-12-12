<?php

namespace App\Dtos\Cinemeta;

use Spatie\LaravelData\Data;

class CinemetaMetaDetailsResultData extends Data
{
    /**
     * One movie or series with its details, and titles like it, each with what the app knows about it.
     *
     * @param  list<CinemetaMetaResultData>  $related  Popular titles of its first genre
     */
    public function __construct(
        public CinemetaMetaResultData $result,
        public array $related,
    ) {}
}
