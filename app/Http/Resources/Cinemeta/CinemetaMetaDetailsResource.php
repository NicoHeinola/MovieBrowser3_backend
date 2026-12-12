<?php

namespace App\Http\Resources\Cinemeta;

use App\Dtos\Cinemeta\CinemetaMetaDetailsResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CinemetaMetaDetailsResultData */
class CinemetaMetaDetailsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $meta = $this->result->meta;

        return [
            ...(new CinemetaMetaResource($this->result))->toArray($request),
            'runtime' => $meta->runtime,
            'status' => $meta->status,
            'cast' => $meta->cast ?? [],
            'directors' => $meta->director ?? [],
            'writers' => $meta->writer ?? [],
            'country' => $meta->country,
            'awards' => $meta->awards,
            'season_count' => $meta->seasonCount,
            'episode_count' => $meta->episodeCount,
            'related' => CinemetaMetaResource::collection($this->related),
        ];
    }
}
