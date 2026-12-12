<?php

namespace App\Http\Resources\AniList;

use App\Dtos\AniList\AniListRelationResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AniListRelationResultData */
class AniListRelationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'relation_type' => $this->relationType,
            'anime' => new AniListAnimeResource($this->result),
        ];
    }
}
