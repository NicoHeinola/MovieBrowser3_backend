<?php

namespace App\Http\Controllers;

use App\Actions\Tag\MergeTagsAction;
use App\Http\Requests\Tag\StoreTagMergeRequest;
use App\Http\Resources\Tag\TagResource;
use App\Models\Tag\Tag;
use Illuminate\Http\JsonResponse;

/**
 * Merges a tag into another one of its type, such as a misspelled category into the right one.
 */
class TagMergeController extends Controller
{
    public function store(Tag $tag, StoreTagMergeRequest $request, MergeTagsAction $action): JsonResponse
    {
        // A merge deletes the tag
        $this->authorize('delete', $tag);

        $into = Tag::query()->findOrFail($request->validated('into_tag_id'));
        $action->handle($tag, $into);

        return TagResource::make($into->loadCount('taggables'))->response();
    }
}
