<?php

namespace App\Actions\Discover;

use App\Dtos\AniList\AniListAnimeResultData;
use App\Dtos\AniList\AniListAnimeSearchData;
use App\Dtos\Discover\DiscoverPageData;
use App\Exceptions\AniListUnavailableException;
use App\Services\AniList\AniListService;
use Lorisleiva\Actions\Concerns\AsAction;

class GetAniListAnimePageAction
{
    use AsAction;

    public function __construct(
        private readonly AniListService $aniListService,
        private readonly MatchAniListAnimeToShowsAction $matchAniListAnimeToShows,
    ) {}

    /**
     * One page of AniList's anime, each with its AniList page to fill a new show from and the library's show of it.
     *
     * @return DiscoverPageData<AniListAnimeResultData>
     *
     * @throws AniListUnavailableException When AniList can't be reached or answers with an error
     */
    public function handle(AniListAnimeSearchData $search): DiscoverPageData
    {
        $animePage = $this->aniListService->getAnimePage($search);
        $results = $this->matchAniListAnimeToShows->handle($animePage->anime);

        return new DiscoverPageData($results, $animePage->page, $animePage->perPage, $animePage->hasMore);
    }
}
