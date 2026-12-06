<?php

namespace App\Dtos\PirateBay;

use App\Enums\PirateBayKind;
use App\Enums\PirateBayUploaderStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class PirateBayTorrentData extends Data
{
    /**
     * One Pirate Bay torrent of a search result. The site has no `.torrent` files: the magnet works in any torrent
     * client.
     *
     * @param  string  $id  The site's id, kept as a string like other sites' ids
     * @param  string|null  $uploader  Who uploaded it, or null when anonymous
     * @param  PirateBayUploaderStatus|null  $uploaderStatus  Null for a status the app doesn't know
     * @param  string|null  $imdbId  The IMDb id the uploader gave, such as `tt22248376`
     * @param  string|null  $imdbUrl  The IMDb page of that id, which a show template is made from
     */
    public function __construct(
        public string $id,
        public string $title,
        public int $sizeBytes,
        public CarbonImmutable $uploadedAt,
        public int $seeders,
        public int $leechers,
        public int $fileCount,
        public ?string $uploader,
        public ?PirateBayUploaderStatus $uploaderStatus,
        public PirateBayKind $kind,
        public ?string $imdbId,
        public string $magnetUrl,
        public string $viewUrl,
        public ?string $imdbUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $result  A result as the site sends it. A search sends every value as a string,
     *                                        the top list sends numbers.
     */
    public static function fromPirateBay(array $result): self
    {
        $givenImdbId = (string) ($result['imdb'] ?? '');
        $imdbId = preg_match('/^tt\d+$/', $givenImdbId) ? $givenImdbId : null;

        return new self(
            id: (string) $result['id'],
            title: $result['name'],
            sizeBytes: (int) ($result['size'] ?? 0),
            uploadedAt: CarbonImmutable::createFromTimestampUTC((int) $result['added']),
            seeders: (int) ($result['seeders'] ?? 0),
            leechers: (int) ($result['leechers'] ?? 0),
            fileCount: (int) ($result['num_files'] ?? 0),
            uploader: self::getUploaderName($result),
            uploaderStatus: PirateBayUploaderStatus::tryFrom((string) ($result['status'] ?? '')),
            kind: PirateBayKind::fromPirateBayCategory((int) $result['category']),
            imdbId: $imdbId,
            magnetUrl: self::getMagnetUrl($result),
            viewUrl: config('piratebay.site_url')."/description.php?id={$result['id']}",
            imdbUrl: $imdbId !== null ? config('cinemeta.imdb_url')."/title/{$imdbId}/" : null,
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private static function getUploaderName(array $result): ?string
    {
        $username = (string) ($result['username'] ?? '');
        $isAnonymous = (bool) ($result['anon'] ?? false) || $username === '' || strcasecmp($username, 'Anonymous') === 0;

        return $isAnonymous ? null : $username;
    }

    /**
     * The magnet link the site's own pages build: the info hash, the name and the trackers from the config.
     *
     * @param  array<string, mixed>  $result
     */
    private static function getMagnetUrl(array $result): string
    {
        $trackers = collect(config('piratebay.trackers'))->map(fn (string $tracker): string => '&tr='.rawurlencode($tracker))->implode('');
        $infoHash = strtolower($result['info_hash']);
        $name = rawurlencode($result['name']);

        return "magnet:?xt=urn:btih:{$infoHash}&dn={$name}{$trackers}";
    }
}
