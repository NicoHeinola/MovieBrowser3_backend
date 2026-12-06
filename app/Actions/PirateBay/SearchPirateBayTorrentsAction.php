<?php

namespace App\Actions\PirateBay;

use App\Dtos\PirateBay\PirateBaySearchData;
use App\Dtos\PirateBay\PirateBayTorrentData;
use App\Enums\PirateBaySort;
use App\Exceptions\TorrentSiteUnavailableException;
use App\Services\PirateBay\PirateBayService;
use Lorisleiva\Actions\Concerns\AsAction;

class SearchPirateBayTorrentsAction
{
    use AsAction;

    public function __construct(private readonly PirateBayService $pirateBayService) {}

    /**
     * The Pirate Bay torrents the search asks for. The site can't filter its top list by kind, filter by uploader or
     * sort, so this does all three on the list it sends.
     *
     * @return list<PirateBayTorrentData>
     *
     * @throws TorrentSiteUnavailableException When the site can't be reached or answers with an error
     */
    public function handle(PirateBaySearchData $search): array
    {
        $kinds = $search->getKinds();
        // Without a search term the site's top list stands in, which holds every kind
        $siteTorrents = $search->search !== null
            ? $this->pirateBayService->searchTorrents($search->search, $kinds)
            : $this->pirateBayService->getTopTorrents();

        $torrents = collect($siteTorrents)->filter(fn (PirateBayTorrentData $torrent): bool => in_array($torrent->kind, $kinds, true));

        if ($search->trustedOnly) {
            $torrents = $torrents->filter(fn (PirateBayTorrentData $torrent): bool => $torrent->uploaderStatus?->isTrusted() === true);
        }

        return $torrents
            ->sortBy(fn (PirateBayTorrentData $torrent): int => $this->getSortValue($torrent, $search->sort), descending: $search->descending)
            ->values()
            ->all();
    }

    private function getSortValue(PirateBayTorrentData $torrent, PirateBaySort $sort): int
    {
        return match ($sort) {
            PirateBaySort::Date => $torrent->uploadedAt->getTimestamp(),
            PirateBaySort::Size => $torrent->sizeBytes,
            PirateBaySort::Seeders => $torrent->seeders,
            PirateBaySort::Leechers => $torrent->leechers,
        };
    }
}
