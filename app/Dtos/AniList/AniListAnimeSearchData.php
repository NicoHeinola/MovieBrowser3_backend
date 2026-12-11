<?php

namespace App\Dtos\AniList;

use App\Enums\AniListGenre;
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
     * @param  string|null  $search  Only anime with a title that matches this text
     * @param  list<AniListGenre>  $genres  Only anime that have all of these genres
     * @param  list<AniListGenre>  $excludedGenres  Only anime that have none of these genres
     * @param  int|null  $minStartYear  Only anime that started in this year or later
     * @param  int|null  $maxStartYear  Only anime that started in this year or earlier
     * @param  AniListSeason|null  $season  Only anime of this season of `$seasonYear`
     * @param  int|null  $seasonYear  Only anime that started in this year, or of its season when `$season` is set
     */
    public function __construct(
        public AniListSort $sort = AniListSort::Popularity,
        public bool $descending = true,
        public ?string $search = null,
        public array $genres = [],
        public array $excludedGenres = [],
        public ?int $minStartYear = null,
        public ?int $maxStartYear = null,
        public ?AniListSeason $season = null,
        public ?int $seasonYear = null,
        public int $page = 1,
    ) {}

    /**
     * The search an index request asks for, from its validated input: `sort` (`-popularity`, the default),
     * `filter[search]`, `filter[genres]`, `filter[exclude_genres]`, `filter[min_start_year]`,
     * `filter[max_start_year]`, `filter[season]`, `filter[season_year]` and `page[number]`, each optional.
     *
     * @param  array{filter?: array{search?: string, genres?: list<string>, exclude_genres?: list<string>, min_start_year?: int|string, max_start_year?: int|string, season?: string, season_year?: int|string}, sort?: string, page?: array{number?: int|string}}  $validated
     */
    public static function fromValidatedRequest(array $validated): self
    {
        $filter = $validated['filter'] ?? [];
        $sort = $validated['sort'] ?? '-popularity';
        $season = $filter['season'] ?? null;

        return new self(
            sort: AniListSort::from(ltrim($sort, '-')),
            descending: str_starts_with($sort, '-'),
            search: $filter['search'] ?? null,
            genres: array_map(AniListGenre::from(...), $filter['genres'] ?? []),
            excludedGenres: array_map(AniListGenre::from(...), $filter['exclude_genres'] ?? []),
            minStartYear: self::getYear($filter, 'min_start_year'),
            maxStartYear: self::getYear($filter, 'max_start_year'),
            season: $season !== null ? AniListSeason::from($season) : null,
            seasonYear: self::getYear($filter, 'season_year'),
            page: (int) ($validated['page']['number'] ?? 1),
        );
    }

    /**
     * A year filter of the validated input, which comes as a number or as a numeric text.
     *
     * @param  array<string, mixed>  $filter
     */
    private static function getYear(array $filter, string $key): ?int
    {
        return isset($filter[$key]) ? (int) $filter[$key] : null;
    }
}
