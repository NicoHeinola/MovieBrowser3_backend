<?php

namespace App\Dtos\PirateBay;

use App\Enums\PirateBayKind;
use App\Enums\PirateBaySort;
use Spatie\LaravelData\Data;

class PirateBaySearchData extends Data
{
    /**
     * The search. Without a search term, it lists the site's most seeded videos.
     *
     * @param  list<PirateBayKind>  $kinds  Any of these kinds; empty allows every kind
     * @param  bool  $trustedOnly  Only uploads of uploaders the site vouches for
     */
    public function __construct(
        public ?string $search,
        public array $kinds = [],
        public bool $trustedOnly = false,
        public PirateBaySort $sort = PirateBaySort::Seeders,
        public bool $descending = true,
    ) {}

    /**
     * The search an index request asks for, from its validated input. Every part is optional: a blank search term is
     * no search term, no kinds means every kind, and the sort starts with the most seeded torrents.
     *
     * @param  array{filter?: array{search?: string|null, kinds?: list<string>, trusted?: string}, sort?: string}  $validated
     */
    public static function fromValidatedRequest(array $validated): self
    {
        $filter = $validated['filter'] ?? [];
        $searchTerm = trim($filter['search'] ?? '');
        $kinds = array_map(fn (string $kind): PirateBayKind => PirateBayKind::from($kind), $filter['kinds'] ?? []);

        // The sort is a field name, with a leading `-` for descending, such as `-seeders`
        $sort = $validated['sort'] ?? '-seeders';
        $sortField = PirateBaySort::from(ltrim($sort, '-'));
        $isDescending = str_starts_with($sort, '-');

        return new self(
            search: $searchTerm !== '' ? $searchTerm : null,
            kinds: $kinds,
            trustedOnly: ($filter['trusted'] ?? 'false') === 'true',
            sort: $sortField,
            descending: $isDescending,
        );
    }

    /**
     * @return list<PirateBayKind> The kinds to search, every kind when none is picked
     */
    public function getKinds(): array
    {
        return $this->kinds !== [] ? $this->kinds : PirateBayKind::cases();
    }
}
