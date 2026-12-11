<?php

namespace App\Services\AniList\Requests;

use App\Services\AniList\AniListAnimeFields;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * One anime by its AniList id. AniList answers 404 when it has no anime with that id.
 */
final class GetAnimeRequest extends Request implements HasBody
{
    use HasJsonBody;

    private const string QUERY = <<<'GRAPHQL'
        query ($id: Int) {
          Media(id: $id, type: ANIME) { ...AnimeFields }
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
            'variables' => ['id' => $this->animeId],
        ];
    }
}
