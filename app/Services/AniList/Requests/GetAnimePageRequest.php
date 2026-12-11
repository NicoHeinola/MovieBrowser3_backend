<?php

namespace App\Services\AniList\Requests;

use App\Dtos\AniList\AniListAnimeSearchData;
use App\Enums\AniListGenre;
use App\Services\AniList\AniListAnimeFields;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * One page of the anime that match a search, in its order. Adult anime are left out.
 */
final class GetAnimePageRequest extends Request implements HasBody
{
    use HasJsonBody;

    // AniList answers GraphQL: every request is a POST with a query that names the fields to send back. The variables
    // fill in the `$` values
    private const string QUERY = <<<'GRAPHQL'
        query (
          $page: Int, $perPage: Int, $sort: [MediaSort], $search: String, $genres: [String], $excludedGenres: [String],
          $startedAfter: FuzzyDateInt, $startedBefore: FuzzyDateInt, $season: MediaSeason, $seasonYear: Int
        ) {
          Page(page: $page, perPage: $perPage) {
            pageInfo { hasNextPage }
            media(
              type: ANIME, isAdult: false, sort: $sort, search: $search, genre_in: $genres, genre_not_in: $excludedGenres,
              startDate_greater: $startedAfter, startDate_lesser: $startedBefore, season: $season, seasonYear: $seasonYear
            ) { ...AnimeFields }
          }
        }
        GRAPHQL;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly AniListAnimeSearchData $search,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        $getGenreNames = fn (array $genres): ?array => $genres !== [] ? array_map(fn (AniListGenre $genre): string => $genre->value, $genres) : null;

        // AniList compares start dates as `YYYYMMDD` numbers, with `00` for an unknown month or day. A start after
        // `20180000` is in 2018 or later, and a start before `20210000` is in 2020 or earlier
        $variables = [
            'page' => $this->search->page,
            'perPage' => AniListAnimeSearchData::PER_PAGE,
            'sort' => [$this->search->sort->getAniListValue($this->search->descending)],
            'search' => $this->search->search,
            'genres' => $getGenreNames($this->search->genres),
            'excludedGenres' => $getGenreNames($this->search->excludedGenres),
            'startedAfter' => $this->search->minStartYear !== null ? $this->search->minStartYear * 10000 : null,
            'startedBefore' => $this->search->maxStartYear !== null ? ($this->search->maxStartYear + 1) * 10000 : null,
            'season' => $this->search->season?->getAniListValue(),
            'seasonYear' => $this->search->seasonYear,
        ];

        // A filter that isn't set is left out: AniList reads a null `season` as "anime without a season", the ones whose
        // dates aren't known yet
        return [
            'query' => self::QUERY.AniListAnimeFields::FRAGMENT,
            'variables' => array_filter($variables, fn (mixed $value): bool => $value !== null),
        ];
    }
}
