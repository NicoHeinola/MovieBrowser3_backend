<?php

namespace App\Dtos\ShowEntryLink;

use Spatie\LaravelData\Data;

class ShowEntryLinkData extends Data
{
    /**
     * One link of an entry, as the entry's create and update requests send it.
     *
     * @param  list<int>  $tagIds  The link's tag, such as "Trailer": always exactly one
     */
    public function __construct(
        public string $url,
        public array $tagIds,
    ) {}
}
