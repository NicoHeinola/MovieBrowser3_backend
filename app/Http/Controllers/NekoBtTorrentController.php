<?php

namespace App\Http\Controllers;

use App\Dtos\NekoBt\NekoBtSearchData;
use App\Http\Requests\NekoBt\IndexNekoBtTorrentRequest;
use App\Http\Resources\NekoBt\NekoBtTorrentResource;
use App\Services\NekoBt\NekoBtService;
use Illuminate\Http\JsonResponse;

class NekoBtTorrentController extends Controller
{
    public function index(IndexNekoBtTorrentRequest $request, NekoBtService $nekoBtService): JsonResponse
    {
        $search = NekoBtSearchData::fromValidatedRequest($request->validated());
        $page = $nekoBtService->getTorrents($search);

        $torrents = $this->paginateUncounted($request, $page->torrents, $page->perPage, $page->page, $page->hasMore);

        return NekoBtTorrentResource::collection($torrents)->response();
    }
}
