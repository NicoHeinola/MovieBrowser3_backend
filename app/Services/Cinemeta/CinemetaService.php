<?php

namespace App\Services\Cinemeta;

use App\Dtos\Cinemeta\CinemetaMetaData;
use App\Dtos\ShowTemplate\ShowTemplateData;
use App\Enums\CinemetaType;
use App\Exceptions\ShowTemplateNotFoundException;
use App\Exceptions\ShowTemplateUnavailableException;
use App\Services\Cinemeta\Requests\GetMetaRequest;
use App\Services\LenientJsonResponse;
use App\Services\ShowTemplateSource;
use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\FatalRequestException;

/**
 * Talks to Cinemeta, Stremio's free catalog of IMDb's movies and series: it describes the show behind an IMDb title
 * page (`https://www.imdb.com/title/tt0903747/`) as a show template. IMDb itself has no free API. The connector and
 * request next to it describe the call and the mapper translates the answer; this class only asks and checks it.
 */
class CinemetaService implements ShowTemplateSource
{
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
            $meta = $this->findMeta($type, $imdbId);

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
     * What Cinemeta knows about a title of one type, or null when it has no such title of that type.
     *
     * @throws ShowTemplateUnavailableException When Cinemeta can't be reached or answers with an error
     */
    private function findMeta(CinemetaType $type, string $imdbId): ?CinemetaMetaData
    {
        try {
            $response = (new CinemetaConnector)->send(new GetMetaRequest($type, $imdbId));
        } catch (FatalRequestException $exception) {
            Log::warning("Cinemeta did not answer: {$exception->getMessage()}");

            throw new ShowTemplateUnavailableException;
        }

        // An id Cinemeta doesn't know is a 404 page; a series request for a movie is an empty object
        if ($response->status() === 404 || trim($response->body()) === '{}') {
            return null;
        }

        if (!$response->successful() || !is_string($response->json('meta.name'))) {
            $this->logFailedResponse($response);

            throw new ShowTemplateUnavailableException;
        }

        return CinemetaMetaData::from($response->json('meta'));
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
