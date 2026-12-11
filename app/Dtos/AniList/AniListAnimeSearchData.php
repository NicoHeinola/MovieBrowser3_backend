<?php

namespace App\Dtos\AniList;

use App\Enums\AniListSeason;
use App\Enums\AniListSort;
use Spatie\LaravelData\Data;

class AniListAnimeSearchData extends Data
{
    /** How many anime a page holds: enough to fill a row of the discover page on a wide screen. */
    public const int PER_PAGE = 25;

    /**
     * Which anime to ask AniList for: its own filters and orders. AniList leaves out adult anime.
     *
     * @param  AniListSeason|null  $season  Only anime of this season of `$seasonYear`
     * @param  int|null  $seasonYear  Only anime that started in this year, or of its season when `$season` is set
     */
    public function __construct(
        public AniListSort $sort = AniListSort::Popularity,
        public bool $descending = true,
        public ?AniListSeason $season = null,
        public ?int $seasonYear = null,
        public int $page = 1,
    ) {}

    /**
     * The search an index request asks for, from its validated input: `sort` (`-popularity`, the default),
     * `filter[season]`, `filter[season_year]` and `page[number]`, each optional.
     *
     * @param  array{filter?: array{season?: string, season_year?: int|string}, sort?: string, page?: array{number?: int|string}}  $validated
     */
    public static function fromValidatedRequest(array $validated): self
    {
        $filter = $validated['filter'] ?? [];
        $sort = $validated['sort'] ?? '-popularity';
        $season = $filter['season'] ?? null;
        $seasonYear = $filter['season_year'] ?? null;

        return new self(
            sort: AniListSort::from(ltrim($sort, '-')),
            descending: str_starts_with($sort, '-'),
            season: $season !== null ? AniListSeason::from($season) : null,
            seasonYear: $seasonYear !== null ? (int) $seasonYear : null,
            page: (int) ($validated['page']['number'] ?? 1),
        );
    }
}
