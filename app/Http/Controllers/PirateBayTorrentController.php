<?php

namespace App\Http\Controllers;

use App\Actions\PirateBay\SearchPirateBayTorrentsAction;
use App\Dtos\PirateBay\PirateBaySearchData;
use App\Http\Requests\PirateBay\IndexPirateBayTorrentRequest;
use App\Http\Resources\PirateBay\PirateBayTorrentResource;
use Illuminate\Http\JsonResponse;

class PirateBayTorrentController extends Controller
{
    public function index(IndexPirateBayTorrentRequest $request, SearchPirateBayTorrentsAction $action): JsonResponse
    {
        $torrents = $action->handle(PirateBaySearchData::fromValidatedRequest($request->validated()));

        // Not paginated: the site answers with at most 100 results and no further pages. The list goes under `data`
        // like every other list, as `MalAnimeController` does
        return response()->json(['data' => PirateBayTorrentResource::collection($torrents)]);
    }
}
