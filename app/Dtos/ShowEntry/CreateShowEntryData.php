<?php

namespace App\Dtos\ShowEntry;

use App\Dtos\ShowEntryLink\ShowEntryLinkData;
use App\Enums\ShowEntryType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

class CreateShowEntryData extends Data
{
    /**
     * @param  array<int, ShowEntryLinkData>  $links  The entry's links, in the order they show
     */
    public function __construct(
        public ShowEntryType $type,
        public string $name,
        public int $sortOrder,
        #[DataCollectionOf(ShowEntryLinkData::class)]
        public array $links = [],
    ) {}
}
