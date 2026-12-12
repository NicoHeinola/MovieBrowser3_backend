<?php

namespace App\Services\Cinemeta;

use App\Dtos\Cinemeta\CinemetaCatalogPageData;
use App\Dtos\Cinemeta\CinemetaMetaData;
use App\Dtos\ShowTemplate\ShowTemplateData;
use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaType;
use App\Exceptions\CinemetaUnavailableException;
use App\Exceptions\ShowTemplateNotFoundException;
use App\Exceptions\ShowTemplateUnavailableException;
use App\Services\Cinemeta\Requests\GetCatalogRequest;
use App\Services\Cinemeta\Requests\GetMetaRequest;
use App\Services\LenientJsonResponse;
use App\Services\RemembersJson;
use App\Services\ShowTemplateSource;
use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\FatalRequestException;

/**
 * Talks to Cinemeta, Stremio's free catalog of IMDb's movies and series: it lists and searches the titles of its catalogs, and
 * describes the show behind an IMDb title page (`https://www.imdb.com/title/tt0903747/`) as a show template. IMDb itself
 * has no free API. The connector and requests next to it describe the calls and the DTOs translate the answers; this
 * class only asks and checks them.
 */
class CinemetaService implements ShowTemplateSource
{
    use RemembersJson;

    /** How many titles a catalog page holds. Cinemeta decides it; a page can't ask for more or fewer. */
    public const int CATALOG_PAGE_SIZE = 50;

    /**
     * One page of a catalog's movies or series, optionally of one genre. The year catalog takes a year as its genre.
     * Only the top catalog can search, and a search has one page only.
     *
     * @throws CinemetaUnavailableException When Cinemeta can't be reached or answers with an error
     */
    public function getCatalogPage(CinemetaType $type, CinemetaCatalog $catalog, ?string $genre, ?string $search, int $page): CinemetaCatalogPageData
    {
        $request = new GetCatalogRequest($type, $catalog, $genre, $search, ($page - 1) * self::CATALOG_PAGE_SIZE);
        $metas = $this->rememberJson($request, config('cinemeta.cache_seconds'), fn (): array => $this->fetchCatalogMetas($request));

        // Cinemeta sometimes leaves a title out of a full page, so a short page can still have more after it. Only an
        // empty page ends the catalog
        $hasMore = $search === null && $metas !== [];

        return new CinemetaCatalogPageData(
            metas: array_map(fn (array $meta): CinemetaMetaData => CinemetaMetaData::from($meta), $metas),
            page: $page,
            perPage: self::CATALOG_PAGE_SIZE,
            hasMore: $hasMore,
        );
    }

    /**
     * The link to an IMDb title page, such as `https://www.imdb.com/title/tt0903747/`.
     */
    public function getImdbTitleUrl(string $imdbId): string
    {
        return rtrim((string) config('cinemeta.imdb_url'), '/')."/title/{$imdbId}/";
    }

    /**
     * One movie or series, with its cast, crew and episode counts, or null when Cinemeta has no such title of that
     * type. A movie asked for as a series has no meta, but a series asked for as a movie can answer with another
     * title, so the type must be right.
     *
     * @throws CinemetaUnavailableException When Cinemeta can't be reached or answers with an error
     */
    public function findMeta(CinemetaType $type, string $imdbId): ?CinemetaMetaData
    {
        try {
            $response = (new CinemetaConnector)->send(new GetMetaRequest($type, $imdbId));
        } catch (FatalRequestException $exception) {
            Log::warning("Cinemeta did not answer: {$exception->getMessage()}");

            throw new CinemetaUnavailableException;
        }

        // An id Cinemeta doesn't know is a 404 page; a series request for a movie is an empty object
        if ($response->status() === 404 || trim($response->body()) === '{}') {
            return null;
        }

        if (!$response->successful() || !is_string($response->json('meta.name'))) {
            $this->logFailedResponse($response);

            throw new CinemetaUnavailableException;
        }

        return CinemetaMetaData::from($response->json('meta'));
    }

    public function supportsShowTemplateUrl(string $url): bool
    {
        return $this->getImdbIdFromUrl($url) !== null;
    }

    public function getShowTemplate(string $url): ShowTemplateData
    {
        $imdbId = $this->getImdbIdFromUrl($url) ?? throw new ShowTemplateNotFoundException;

        // An IMDb link doesn't say whether it is a series or a movie. Cinemeta answers a series request for a movie
        // with an empty `{}`, but a movie request for a series with another title, so the series is asked first.
        foreach (CinemetaType::cases() as $type) {
            try {
                $meta = $this->findMeta($type, $imdbId);
            } catch (CinemetaUnavailableException) {
                throw new ShowTemplateUnavailableException;
            }

            if ($meta !== null) {
                return $meta->toShowTemplate($url);
            }
        }

        throw new ShowTemplateNotFoundException;
    }

    /**
     * The IMDb id in a link to an IMDb title page, such as `tt0903747` in `https://www.imdb.com/title/tt0903747/`.
     */
    private function getImdbIdFromUrl(string $url): ?string
    {
        // Links come with `www.`, `m.` (the phone site) or neither, so the host is matched without it
        $siteHost = (string) parse_url(config('cinemeta.imdb_url'), PHP_URL_HOST);
        $host = preg_quote(preg_replace('/^www\./', '', $siteHost), '#');

        if (!preg_match("#^https?://(?:www\.|m\.)?{$host}/title/(tt\d+)/?(?:[/?\#].*)?$#i", trim($url), $matches)) {
            return null;
        }

        return strtolower($matches[1]);
    }

    /**
     * @return list<array<string, mixed>> Cinemeta's `metas`
     *
     * @throws CinemetaUnavailableException
     */
    private function fetchCatalogMetas(GetCatalogRequest $request): array
    {
        try {
            $response = (new CinemetaConnector)->send($request);
        } catch (FatalRequestException $exception) {
            Log::warning("Cinemeta did not answer: {$exception->getMessage()}");

            throw new CinemetaUnavailableException;
        }

        if (!$response->successful() || !is_array($response->json('metas'))) {
            $this->logFailedResponse($response);

            throw new CinemetaUnavailableException;
        }

        return $response->json('metas');
    }

    /**
     * Logs what Cinemeta answered instead of a usable answer.
     */
    private function logFailedResponse(LenientJsonResponse $response): void
    {
        $body = $response->getBodyStart();
        Log::warning("Cinemeta answered {$response->status()}: {$body}");
    }
}
