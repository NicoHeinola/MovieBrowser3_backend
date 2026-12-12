<?php

namespace App\Services\AniList;

use App\Dtos\AniList\AniListAnimeData;
use App\Dtos\AniList\AniListAnimeDetailsData;
use App\Dtos\AniList\AniListAnimePageData;
use App\Dtos\AniList\AniListAnimeSearchData;
use App\Dtos\ShowTemplate\ShowTemplateData;
use App\Exceptions\AniListUnavailableException;
use App\Exceptions\DiscoverTitleNotFoundException;
use App\Exceptions\ShowTemplateNotFoundException;
use App\Exceptions\ShowTemplateUnavailableException;
use App\Services\AniList\Requests\GetAnimeDetailsRequest;
use App\Services\AniList\Requests\GetAnimePageRequest;
use App\Services\AniList\Requests\GetAnimeRequest;
use App\Services\LenientJsonResponse;
use App\Services\RemembersJson;
use App\Services\ShowTemplateSource;
use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Request;

/**
 * Talks to AniList, a free anime database with a GraphQL API. It lists and searches anime in AniList's orders, genres
 * and seasons. It also describes the show behind one of its anime pages (`/anime/16498/Shingeki-no-Kyojin`) as a show
 * template. The connector and requests next to it describe the calls and the DTOs translate the answers; this class
 * only asks and checks them.
 */
class AniListService implements ShowTemplateSource
{
    use RemembersJson;

    /**
     * One page of anime.
     *
     * @throws AniListUnavailableException When AniList can't be reached, answers with an error or asks to wait
     */
    public function getAnimePage(AniListAnimeSearchData $search): AniListAnimePageData
    {
        $request = new GetAnimePageRequest($search);
        $page = $this->rememberJson($request, config('anilist.cache_seconds'), fn (): array => $this->fetchPage($request));

        return new AniListAnimePageData(
            anime: array_map(fn (array $anime): AniListAnimeData => AniListAnimeData::from($anime), $page['media']),
            page: $search->page,
            perPage: AniListAnimeSearchData::PER_PAGE,
            hasMore: (bool) ($page['pageInfo']['hasNextPage'] ?? false),
        );
    }

    /**
     * One anime with its facts, related anime and recommendations.
     *
     * @throws DiscoverTitleNotFoundException When AniList has no anime with that id
     * @throws AniListUnavailableException When AniList can't be reached, answers with an error or asks to wait
     */
    public function getAnimeDetails(int $animeId): AniListAnimeDetailsData
    {
        $request = new GetAnimeDetailsRequest($animeId);
        $media = $this->rememberJson($request, config('anilist.cache_seconds'), fn (): array => $this->fetchMedia($request));

        return AniListAnimeDetailsData::fromMedia($media);
    }

    public function supportsShowTemplateUrl(string $url): bool
    {
        return $this->getAnimeIdFromUrl($url) !== null;
    }

    public function getShowTemplate(string $url): ShowTemplateData
    {
        $animeId = $this->getAnimeIdFromUrl($url) ?? throw new ShowTemplateNotFoundException;
        $response = $this->sendRequest(new GetAnimeRequest($animeId));

        // A mistyped or removed id is the user's to fix, not AniList being down
        if ($response?->status() === 404) {
            throw new ShowTemplateNotFoundException;
        }

        if ($response === null || !$response->successful() || !is_array($response->json('data.Media'))) {
            $this->logFailedResponse($response);

            throw new ShowTemplateUnavailableException;
        }

        $anime = AniListAnimeData::from($response->json('data.Media'));

        return $anime->toShowTemplate($url);
    }

    /**
     * The link to an AniList anime page, without the name AniList adds after the id; AniList answers it all the same.
     */
    public function getAnimeUrl(int $animeId): string
    {
        return rtrim((string) config('anilist.base_url'), '/')."/anime/{$animeId}";
    }

    /**
     * The anime id in a link to an AniList anime page, such as `16498` in `https://anilist.co/anime/16498/Shingeki`.
     */
    private function getAnimeIdFromUrl(string $url): ?int
    {
        $host = preg_quote((string) parse_url(config('anilist.base_url'), PHP_URL_HOST), '#');

        if (!preg_match("#^https?://(?:www\.)?{$host}/anime/(\d+)(?:/[^?\#]*)?(?:[?\#].*)?$#i", trim($url), $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Sends a request to AniList.
     *
     * @return LenientJsonResponse|null The answer, or null when AniList didn't answer (logged)
     */
    private function sendRequest(Request $request): ?LenientJsonResponse
    {
        try {
            return (new AniListConnector)->send($request);
        } catch (FatalRequestException $exception) {
            Log::warning("AniList did not answer: {$exception->getMessage()}");

            return null;
        }
    }

    /**
     * Logs what AniList answered instead of a usable answer; a missing answer was logged when it happened.
     */
    private function logFailedResponse(?LenientJsonResponse $response): void
    {
        if ($response !== null) {
            $body = $response->getBodyStart();
            Log::warning("AniList answered {$response->status()}: {$body}");
        }
    }

    /**
     * @return array<string, mixed> AniList's `Media`
     *
     * @throws DiscoverTitleNotFoundException
     * @throws AniListUnavailableException
     */
    private function fetchMedia(GetAnimeDetailsRequest $request): array
    {
        $response = $this->sendRequest($request);

        // A removed id is a 404; the cache keeps only answers, so a later request asks again
        if ($response?->status() === 404) {
            throw new DiscoverTitleNotFoundException;
        }

        if ($response === null || !$response->successful() || !is_array($response->json('data.Media'))) {
            $this->logFailedResponse($response);

            throw new AniListUnavailableException;
        }

        return $response->json('data.Media');
    }

    /**
     * @return array{pageInfo: array<string, mixed>, media: list<array<string, mixed>>} AniList's `Page`
     *
     * @throws AniListUnavailableException
     */
    private function fetchPage(GetAnimePageRequest $request): array
    {
        $response = $this->sendRequest($request);

        // A GraphQL error, such as too many requests, comes with `errors` and no `data`
        if ($response === null || !$response->successful() || !is_array($response->json('data.Page.media'))) {
            $this->logFailedResponse($response);

            throw new AniListUnavailableException;
        }

        return $response->json('data.Page');
    }
}
