<?php

namespace App\Actions\Discover;

use App\Dtos\AniList\AniListAnimeData;
use App\Dtos\AniList\AniListAnimeResultData;
use App\Services\AniList\AniListService;
use Lorisleiva\Actions\Concerns\AsAction;

class MatchAniListAnimeToShowsAction
{
    use AsAction;

    public function __construct(
        private readonly AniListService $aniListService,
        private readonly ResolveShowIdsByTitleAction $resolveShowIdsByTitle,
    ) {}

    /**
     * Matches each anime to the library's show of it, with one query for all of them. Each result also gets the
     * anime's AniList page, which a new show is filled in from.
     *
     * @param  list<AniListAnimeData>  $anime
     * @return list<AniListAnimeResultData> In the order of `$anime`
     */
    public function handle(array $anime): array
    {
        $titlesByAniListId = collect($anime)->mapWithKeys(fn (AniListAnimeData $oneAnime): array => [$oneAnime->id => $oneAnime->titles])->all();
        $showIds = $this->resolveShowIdsByTitle->handle($titlesByAniListId);

        return array_map(fn (AniListAnimeData $oneAnime): AniListAnimeResultData => new AniListAnimeResultData(
            anime: $oneAnime,
            templateUrl: $this->aniListService->getAnimeUrl($oneAnime->id),
            showId: $showIds[$oneAnime->id] ?? null,
        ), $anime);
    }
}
