<?php

namespace App\Http\Resources\AniList;

use App\Dtos\AniList\AniListAnimeDetailsResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AniListAnimeDetailsResultData */
class AniListAnimeDetailsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new AniListAnimeResource($this->result))->toArray($request),
            'format' => $this->details->format,
            'status' => $this->details->status,
            'season' => $this->details->season,
            'duration' => $this->details->duration,
            'studios' => $this->details->studios,
            'relations' => AniListRelationResource::collection($this->relations),
            'recommendations' => AniListAnimeResource::collection($this->recommendations),
        ];
    }
}
