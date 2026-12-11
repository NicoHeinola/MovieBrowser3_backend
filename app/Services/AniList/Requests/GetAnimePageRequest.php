<?php

namespace App\Services\AniList\Requests;

use App\Enums\AniListSeason;
use App\Enums\AniListSort;
use App\Services\AniList\AniListAnimeFields;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * One page of anime in an order, optionally of one season. Adult anime are left out.
 */
final class GetAnimePageRequest extends Request implements HasBody
{
    use HasJsonBody;

    // AniList answers GraphQL: every request is a POST with a query that names the fields to send back. The variables
    // fill in the `$` values
    private const string QUERY = <<<'GRAPHQL'
        query ($page: Int, $perPage: Int, $sort: [MediaSort], $season: MediaSeason, $seasonYear: Int) {
          Page(page: $page, perPage: $perPage) {
            pageInfo { hasNextPage }
            media(type: ANIME, isAdult: false, sort: $sort, season: $season, seasonYear: $seasonYear) { ...AnimeFields }
          }
        }
        GRAPHQL;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly AniListSort $sort,
        private readonly bool $descending,
        private readonly int $page,
        private readonly int $perPage,
        private readonly ?AniListSeason $season,
        private readonly ?int $seasonYear,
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
        $variables = [
            'page' => $this->page,
            'perPage' => $this->perPage,
            'sort' => [$this->sort->getAniListValue($this->descending)],
            'season' => $this->season?->getAniListValue(),
            'seasonYear' => $this->seasonYear,
        ];

        // A filter that isn't set is left out: AniList reads a null `season` as "anime without a season", the ones whose
        // dates aren't known yet
        return [
            'query' => self::QUERY.AniListAnimeFields::FRAGMENT,
            'variables' => array_filter($variables, fn (mixed $value): bool => $value !== null),
        ];
    }
}
