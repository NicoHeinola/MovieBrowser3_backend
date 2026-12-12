<?php

namespace App\Http\Controllers;

use App\Actions\Discover\GetAniListAnimeDetailsAction;
use App\Actions\Discover\GetAniListAnimePageAction;
use App\Dtos\AniList\AniListAnimeSearchData;
use App\Http\Requests\AniList\IndexAniListAnimeRequest;
use App\Http\Resources\AniList\AniListAnimeDetailsResource;
use App\Http\Resources\AniList\AniListAnimeResource;
use Illuminate\Http\JsonResponse;

class AniListAnimeController extends Controller
{
    public function index(IndexAniListAnimeRequest $request, GetAniListAnimePageAction $action): JsonResponse
    {
        $page = $action->handle(AniListAnimeSearchData::fromValidatedRequest($request->validated()));
        $anime = $this->paginateUncounted($request, $page->results, $page->perPage, $page->page, $page->hasMore);

        return AniListAnimeResource::collection($anime)->response();
    }

    /**
     * @param  int  $anilistAnime  The AniList id; the route takes digits only
     */
    public function show(int $anilistAnime, GetAniListAnimeDetailsAction $action): JsonResponse
    {
        return (new AniListAnimeDetailsResource($action->handle($anilistAnime)))->response();
    }
}
