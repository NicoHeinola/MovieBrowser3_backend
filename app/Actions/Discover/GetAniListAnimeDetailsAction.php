<?php

namespace App\Actions\Discover;

use App\Dtos\AniList\AniListAnimeData;
use App\Dtos\AniList\AniListAnimeDetailsResultData;
use App\Dtos\AniList\AniListAnimeResultData;
use App\Dtos\AniList\AniListRelationData;
use App\Dtos\AniList\AniListRelationResultData;
use App\Exceptions\AniListUnavailableException;
use App\Exceptions\DiscoverTitleNotFoundException;
use App\Services\AniList\AniListService;
use Lorisleiva\Actions\Concerns\AsAction;

class GetAniListAnimeDetailsAction
{
    use AsAction;

    public function __construct(
        private readonly AniListService $aniListService,
        private readonly MatchAniListAnimeToShowsAction $matchAniListAnimeToShows,
    ) {}

    /**
     * One anime's details. The anime, its related anime and its recommendations each come with their AniList page and
     * the library's show of them.
     *
     * @throws DiscoverTitleNotFoundException When AniList has no anime with that id
     * @throws AniListUnavailableException When AniList can't be reached or answers with an error
     */
    public function handle(int $animeId): AniListAnimeDetailsResultData
    {
        $details = $this->aniListService->getAnimeDetails($animeId);
        $relatedAnime = array_map(fn (AniListRelationData $relation): AniListAnimeData => $relation->anime, $details->relations);

        // One library query for every anime on the page
        $results = $this->matchAniListAnimeToShows->handle([$details->anime, ...$relatedAnime, ...$details->recommendations]);
        $resultsByAnimeId = collect($results)->keyBy(fn (AniListAnimeResultData $result): int => $result->anime->id);

        return new AniListAnimeDetailsResultData(
            details: $details,
            result: $resultsByAnimeId[$details->anime->id],
            relations: array_map(fn (AniListRelationData $relation): AniListRelationResultData => new AniListRelationResultData(
                relationType: $relation->relationType,
                result: $resultsByAnimeId[$relation->anime->id],
            ), $details->relations),
            recommendations: array_map(
                fn (AniListAnimeData $recommendation): AniListAnimeResultData => $resultsByAnimeId[$recommendation->id],
                $details->recommendations,
            ),
        );
    }
}
