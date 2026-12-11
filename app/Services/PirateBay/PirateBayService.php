<?php

namespace App\Services\PirateBay;

use App\Dtos\PirateBay\PirateBayTorrentData;
use App\Enums\PirateBayKind;
use App\Exceptions\TorrentSiteUnavailableException;
use App\Services\LenientJsonResponse;
use App\Services\PirateBay\Requests\GetTopTorrentsRequest;
use App\Services\PirateBay\Requests\SearchTorrentsRequest;
use App\Services\RemembersJson;
use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Request;

/**
 * Talks to The Pirate Bay through apibay, the JSON API its own pages read. It searches the site's video torrents.
 * The site answers with at most 100 results, the most seeded first, and can't sort or page them.
 */
class PirateBayService
{
    use RemembersJson;

    /** The site's category of every video, whose top list the app shows */
    private const VIDEO_CATEGORY = 200;

    /**
     * The torrents in these kinds' categories that match the search term, at most 100, the most seeded first.
     *
     * @param  list<PirateBayKind>  $kinds  Any of these kinds
     * @return list<PirateBayTorrentData>
     *
     * @throws TorrentSiteUnavailableException When the site can't be reached or answers with an error
     */
    public function searchTorrents(string $searchTerm, array $kinds): array
    {
        $categories = collect($kinds)->flatMap(fn (PirateBayKind $kind): array => $kind->getPirateBayCategories())->all();

        return $this->getTorrentList(new SearchTorrentsRequest($searchTerm, $categories));
    }

    /**
     * The site's 100 most seeded videos, of every kind: the site can't filter this list.
     *
     * @return list<PirateBayTorrentData>
     *
     * @throws TorrentSiteUnavailableException When the site can't be reached or answers with an error
     */
    public function getTopTorrents(): array
    {
        return $this->getTorrentList(new GetTopTorrentsRequest(self::VIDEO_CATEGORY));
    }

    /**
     * The torrents of a list the site sends, from the cache when it was asked lately.
     *
     * @return list<PirateBayTorrentData>
     *
     * @throws TorrentSiteUnavailableException
     */
    private function getTorrentList(Request $request): array
    {
        $results = $this->rememberJson($request, config('piratebay.cache_seconds'), fn (): array => $this->fetchResults($request));

        // The site answers "no results" with one placeholder row whose id is 0
        return collect($results)
            ->reject(fn (array $result): bool => (string) $result['id'] === '0')
            ->map(fn (array $result): PirateBayTorrentData => PirateBayTorrentData::fromPirateBay($result))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws TorrentSiteUnavailableException
     */
    private function fetchResults(Request $request): array
    {
        $response = $this->sendRequest($request);
        $results = $response?->json();

        // Both lists are a JSON array that is never empty: no results still send a placeholder. A bot check or an
        // error page reads as an empty array.
        if ($response === null || !$response->successful() || !is_array($results) || $results === [] || !array_is_list($results)) {
            $this->logFailedResponse($response);

            throw new TorrentSiteUnavailableException('piratebay');
        }

        return $results;
    }

    /**
     * Sends a request to the API.
     *
     * @return LenientJsonResponse|null The answer, or null when the site didn't answer (logged)
     */
    private function sendRequest(Request $request): ?LenientJsonResponse
    {
        try {
            return (new PirateBayConnector)->send($request);
        } catch (FatalRequestException $exception) {
            Log::warning("The Pirate Bay did not answer: {$exception->getMessage()}");

            return null;
        }
    }

    /**
     * Logs what the site answered instead of a usable answer; a missing answer was logged when it happened.
     */
    private function logFailedResponse(?LenientJsonResponse $response): void
    {
        if ($response !== null) {
            $body = $response->getBodyStart();
            Log::warning("The Pirate Bay answered {$response->status()}: {$body}");
        }
    }
}
