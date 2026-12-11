<?php

namespace App\Dtos\Cinemeta;

use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaGenre;
use App\Enums\CinemetaType;
use Spatie\LaravelData\Data;

class CinemetaMetaQueryData extends Data
{
    /**
     * Which page of which Cinemeta catalog of movies or series the discover page asks for.
     *
     * @param  string|null  $search  Only titles that match this text. Only the top catalog can search
     * @param  CinemetaGenre|null  $genre  Only titles of this genre. The year catalog can't take one
     */
    public function __construct(
        public CinemetaType $type,
        public CinemetaCatalog $catalog,
        public ?string $search = null,
        public ?CinemetaGenre $genre = null,
        public int $page = 1,
    ) {}

    /**
     * The query of an index request, from its validated input: `filter[type]`, `filter[catalog]`, and an optional
     * `filter[search]`, `filter[genre]` and `page[number]`.
     *
     * @param  array{filter: array{type: string, catalog: string, search?: string, genre?: string}, page?: array{number?: int|string}}  $validated
     */
    public static function fromValidatedRequest(array $validated): self
    {
        $filter = $validated['filter'];
        $genre = $filter['genre'] ?? null;

        return new self(
            type: CinemetaType::from($filter['type']),
            catalog: CinemetaCatalog::from($filter['catalog']),
            search: $filter['search'] ?? null,
            genre: $genre !== null ? CinemetaGenre::from($genre) : null,
            page: (int) ($validated['page']['number'] ?? 1),
        );
    }
}
