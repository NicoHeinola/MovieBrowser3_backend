<?php

namespace App\Dtos\Cinemeta;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

class CinemetaCatalogPageData extends Data
{
    /**
     * One page of a Cinemeta catalog. Cinemeta doesn't say whether more follow: a full page means there may be more.
     *
     * @param  list<CinemetaMetaData>  $metas
     */
    public function __construct(
        #[DataCollectionOf(CinemetaMetaData::class)]
        public array $metas,
        public int $page,
        public int $perPage,
        public bool $hasMore,
    ) {}
}
