<?php

namespace App\Http\Resources\ShowEntryLink;

use App\Http\Resources\Tag\TagResource;
use App\Models\ShowEntryLink\ShowEntryLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ShowEntryLink */
class ShowEntryLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            // The ids too, so a client can send a link back as it got it
            'tag_ids' => $this->whenLoaded('tags', fn (): array => $this->tags->modelKeys()),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
