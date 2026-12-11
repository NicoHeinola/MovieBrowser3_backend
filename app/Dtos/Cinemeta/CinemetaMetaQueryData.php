<?php

namespace App\Dtos\Cinemeta;

use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaType;
use Spatie\LaravelData\Data;

class CinemetaMetaQueryData extends Data
{
    /**
     * Which page of which Cinemeta catalog of movies or series the discover page asks for.
     */
    public function __construct(
        public CinemetaType $type,
        public CinemetaCatalog $catalog,
        public int $page = 1,
    ) {}

    /**
     * The query of an index request, from its validated input: `filter[type]`, `filter[catalog]` and an optional
     * `page[number]`.
     *
     * @param  array{filter: array{type: string, catalog: string}, page?: array{number?: int|string}}  $validated
     */
    public static function fromValidatedRequest(array $validated): self
    {
        return new self(
            type: CinemetaType::from($validated['filter']['type']),
            catalog: CinemetaCatalog::from($validated['filter']['catalog']),
            page: (int) ($validated['page']['number'] ?? 1),
        );
    }
}
