<?php

namespace App\Services\AniList\Requests;

use App\Services\AniList\AniListAnimeFields;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * One anime by its AniList id, with its facts, its related media and the anime AniList's users recommend with it.
 * AniList answers 404 when it has no anime with that id.
 */
final class GetAnimeDetailsRequest extends Request implements HasBody
{
    use HasJsonBody;

    /** How many recommendations to ask for, the best rated first. */
    private const int RECOMMENDATION_COUNT = 10;

    // Related media can be manga or adult anime, so their type and adult flag come along to leave them out
    private const string QUERY = <<<'GRAPHQL'
        query ($id: Int, $recommendationCount: Int) {
          Media(id: $id, type: ANIME) {
            ...AnimeFields
            format
            status
            season
            duration
            studios(isMain: true) { nodes { name } }
            relations { edges { relationType node { type isAdult ...AnimeFields } } }
            recommendations(perPage: $recommendationCount, sort: [RATING_DESC]) {
              nodes { mediaRecommendation { type isAdult ...AnimeFields } }
            }
          }
        }
        GRAPHQL;

    protected Method $method = Method::POST;

    public function __construct(private readonly int $animeId) {}

    public function resolveEndpoint(): string
    {
        return '/';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return [
            'query' => self::QUERY.AniListAnimeFields::FRAGMENT,
            'variables' => ['id' => $this->animeId, 'recommendationCount' => self::RECOMMENDATION_COUNT],
        ];
    }
}
