<?php

namespace App\Http\Controllers;

use App\Actions\Tag\CreateTagAction;
use App\Actions\Tag\DeleteTagAction;
use App\Actions\Tag\UpdateTagAction;
use App\Dtos\Tag\CreateTagData;
use App\Dtos\Tag\UpdateTagData;
use App\Enums\TagType;
use App\Http\Requests\Tag\IndexTagRequest;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Http\Resources\Tag\TagResource;
use App\Models\Tag\Tag;
use Illuminate\Http\JsonResponse;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class TagController extends Controller
{
    public function index(IndexTagRequest $request): JsonResponse
    {
        // Who may list the tags depends on their type. Without a type the list has every type, so it is for admins only
        $type = TagType::tryFrom($request->validated('filter.type') ?? '');
        $this->authorize('viewAny', [Tag::class, $type]);

        $tags = QueryBuilder::for(Tag::query()->withCount('taggables'))
            ->allowedFilters(...Tag::getAllowedFilters())
            ->allowedSorts(...Tag::getAllowedSorts())
            ->jsonPaginate();

        return TagResource::collection($tags)->response();
    }

    public function show(Tag $tag): JsonResponse
    {
        $this->authorize('view', $tag);

        return TagResource::make($tag->loadCount('taggables'))->response();
    }

    public function store(StoreTagRequest $request, CreateTagAction $action): JsonResponse
    {
        $this->authorize('create', Tag::class);

        $tag = $action->handle(CreateTagData::from($request->validated()));

        return TagResource::make($tag->loadCount('taggables'))->response()->setStatusCode(201);
    }

    public function update(Tag $tag, UpdateTagRequest $request, UpdateTagAction $action): JsonResponse
    {
        $this->authorize('update', $tag);

        $updatedTag = $action->handle(UpdateTagData::from([
            ...$request->validated(),
            'tag' => $tag,
        ]));

        return TagResource::make($updatedTag->loadCount('taggables'))->response();
    }

    public function destroy(Tag $tag, DeleteTagAction $action): Response
    {
        $this->authorize('delete', $tag);

        $action->handle($tag);

        return response()->noContent();
    }
}
