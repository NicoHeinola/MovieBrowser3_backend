<?php

namespace App\Http\Controllers;

use App\Actions\Discover\GetCinemetaMetaDetailsAction;
use App\Actions\Discover\GetCinemetaMetaPageAction;
use App\Dtos\Cinemeta\CinemetaMetaQueryData;
use App\Enums\CinemetaType;
use App\Http\Requests\Cinemeta\IndexCinemetaMetaRequest;
use App\Http\Requests\Cinemeta\ShowCinemetaMetaRequest;
use App\Http\Resources\Cinemeta\CinemetaMetaDetailsResource;
use App\Http\Resources\Cinemeta\CinemetaMetaResource;
use Illuminate\Http\JsonResponse;

class CinemetaMetaController extends Controller
{
    public function index(IndexCinemetaMetaRequest $request, GetCinemetaMetaPageAction $action): JsonResponse
    {
        $page = $action->handle(CinemetaMetaQueryData::fromValidatedRequest($request->validated()));
        $metas = $this->paginateUncounted($request, $page->results, $page->perPage, $page->page, $page->hasMore);

        return CinemetaMetaResource::collection($metas)->response();
    }

    /**
     * @param  string  $cinemetaMeta  The IMDb id; the route takes `tt` and digits only
     */
    public function show(ShowCinemetaMetaRequest $request, string $cinemetaMeta, GetCinemetaMetaDetailsAction $action): JsonResponse
    {
        $type = CinemetaType::from($request->validated('type'));

        return (new CinemetaMetaDetailsResource($action->handle($type, $cinemetaMeta)))->response();
    }
}
