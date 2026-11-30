<?php

namespace App\Http\Resources\ShowSection;

use App\Http\Resources\Tag\TagResource;
use App\Models\ShowSection\ShowSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ShowSection */
class ShowSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tag_id' => $this->tag_id,
            'description' => $this->description,
            'sort_order' => $this->sort_order,
            'tag' => TagResource::make($this->whenLoaded('tag')),
        ];
    }
}
