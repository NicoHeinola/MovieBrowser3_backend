<?php

namespace App\Http\Controllers;

use App\Actions\Discover\GetCinemetaMetaPageAction;
use App\Dtos\Cinemeta\CinemetaMetaQueryData;
use App\Http\Requests\Cinemeta\IndexCinemetaMetaRequest;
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
}
