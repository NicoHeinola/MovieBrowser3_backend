<?php

namespace App\Dtos\ShowEntry;

use App\Dtos\ShowEntryLink\ShowEntryLinkData;
use App\Enums\ShowEntryType;
use App\Models\ShowEntry\ShowEntry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

#[MapOutputName(SnakeCaseMapper::class)]
class UpdateShowEntryData extends Data
{
    /**
     * @param  array<int, ShowEntryLinkData>|Optional  $links  The entry's links, in the order they show. Left out keeps them
     */
    public function __construct(
        public ShowEntry $showEntry,
        public ShowEntryType|Optional $type,
        public string|Optional $name,
        public int|Optional $sortOrder,
        #[DataCollectionOf(ShowEntryLinkData::class)]
        public array|Optional $links,
    ) {}
}
