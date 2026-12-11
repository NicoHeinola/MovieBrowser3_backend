<?php

namespace App\Http\Resources\Cinemeta;

use App\Dtos\Cinemeta\CinemetaMetaResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CinemetaMetaResultData */
class CinemetaMetaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->meta->id,
            'type' => $this->meta->type,
            'name' => $this->meta->name,
            'description' => $this->meta->description,
            'poster_url' => $this->meta->poster,
            'background_url' => $this->meta->background,
            'logo_url' => $this->meta->logo,
            'trailer_url' => $this->meta->getTrailerUrl(),
            'genres' => $this->meta->genres ?? [],
            'imdb_rating' => $this->meta->imdbRating,
            'release_info' => $this->meta->releaseInfo,
            'template_url' => $this->templateUrl,
            'show_id' => $this->showId,
        ];
    }
}
