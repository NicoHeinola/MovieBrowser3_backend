<?php

namespace App\Dtos\Discover;

use Spatie\LaravelData\Data;

/**
 * @template TResult of Data
 */
class DiscoverPageData extends Data
{
    /**
     * One page of an outside catalog's results. Catalogs don't say how many results there are, only whether more may
     * follow.
     *
     * @param  list<TResult>  $results
     */
    public function __construct(
        public array $results,
        public int $page,
        public int $perPage,
        public bool $hasMore,
    ) {}
}
