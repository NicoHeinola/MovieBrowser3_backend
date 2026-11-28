<?php

namespace App\Http\Controllers;

use App\Actions\Tag\CreateTagAction;
use App\Actions\Tag\DeleteTagAction;
use App\Actions\Tag\UpdateTagAction;
use App\Dtos\Tag\CreateTagData;
use App\Dtos\Tag\UpdateTagData;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Http\Resources\Tag\TagResource;
use App\Models\Tag\Tag;
use Illuminate\Http\JsonResponse;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class TagController extends Controller
{
    public function index(): JsonResponse
    {
        $tags = QueryBuilder::for(Tag::query()->withCount('taggables'))
            ->allowedFilters(...Tag::getAllowedFilters())
            ->allowedSorts(...Tag::getAllowedSorts())
            ->jsonPaginate();

        return TagResource::collection($tags)->response();
    }

    public function show(Tag $tag): JsonResponse
    {
        return TagResource::make($tag->loadCount('taggables'))->response();
    }

    public function store(StoreTagRequest $request, CreateTagAction $action): JsonResponse
    {
        $tag = $action->handle(CreateTagData::from($request->validated()));

        return TagResource::make($tag->loadCount('taggables'))->response()->setStatusCode(201);
    }

    public function update(Tag $tag, UpdateTagRequest $request, UpdateTagAction $action): JsonResponse
    {
        $updatedTag = $action->handle(UpdateTagData::from([
            ...$request->validated(),
            'tag' => $tag,
        ]));

        return TagResource::make($updatedTag->loadCount('taggables'))->response();
    }

    public function destroy(Tag $tag, DeleteTagAction $action): Response
    {
        $action->handle($tag);

        return response()->noContent();
    }
}
