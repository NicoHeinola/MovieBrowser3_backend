<?php

namespace App\Dtos\AniList;

use App\Enums\AniListFormat;
use App\Enums\AniListRelationType;
use App\Enums\AniListSeason;
use App\Enums\AniListStatus;
use Spatie\LaravelData\Data;

class AniListAnimeDetailsData extends Data
{
    /**
     * One anime with the facts, related anime and recommendations that a list of anime leaves out. Related manga and
     * adult anime are left out.
     *
     * @param  AniListSeason|null  $season  The season it started in, of the anime's season year
     * @param  int|null  $duration  The minutes of one episode
     * @param  list<string>  $studios  The main studios
     * @param  list<AniListRelationData>  $relations
     * @param  list<AniListAnimeData>  $recommendations  The best rated first
     */
    public function __construct(
        public AniListAnimeData $anime,
        public ?AniListFormat $format,
        public ?AniListStatus $status,
        public ?AniListSeason $season,
        public ?int $duration,
        public array $studios,
        public array $relations,
        public array $recommendations,
    ) {}

    /**
     * The details from AniList's `Media`.
     *
     * @param  array<string, mixed>  $media
     */
    public static function fromMedia(array $media): self
    {
        $season = $media['season'] ?? null;
        $relatedAnime = array_filter($media['relations']['edges'] ?? [], fn (array $edge): bool => self::isAnimeToShow($edge['node']));
        $recommendedAnime = array_filter(
            array_column($media['recommendations']['nodes'] ?? [], 'mediaRecommendation'),
            fn (?array $anime): bool => $anime !== null && self::isAnimeToShow($anime),
        );

        return new self(
            anime: AniListAnimeData::from($media),
            format: AniListFormat::fromAniListValue($media['format'] ?? null),
            status: AniListStatus::fromAniListValue($media['status'] ?? null),
            season: $season !== null ? AniListSeason::tryFrom(strtolower($season)) : null,
            duration: $media['duration'] ?? null,
            studios: array_column($media['studios']['nodes'] ?? [], 'name'),
            relations: array_values(array_map(fn (array $edge): AniListRelationData => new AniListRelationData(
                relationType: AniListRelationType::fromAniListValue($edge['relationType'] ?? null),
                anime: AniListAnimeData::from($edge['node']),
            ), $relatedAnime)),
            recommendations: array_values(array_map(fn (array $anime): AniListAnimeData => AniListAnimeData::from($anime), $recommendedAnime)),
        );
    }

    /**
     * Whether related media is an anime the discover page may show: not a manga and not adult.
     *
     * @param  array<string, mixed>  $media
     */
    private static function isAnimeToShow(array $media): bool
    {
        return ($media['type'] ?? null) === 'ANIME' && !($media['isAdult'] ?? false);
    }
}
