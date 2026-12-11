<?php

namespace App\Http\Resources\AniList;

use App\Dtos\AniList\AniListAnimeResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AniListAnimeResultData */
class AniListAnimeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->anime->id,
            'mal_id' => $this->anime->malId,
            'title' => $this->anime->getTitle(),
            'description' => $this->anime->description,
            'cover_url' => $this->anime->coverUrl,
            'banner_url' => $this->anime->bannerUrl,
            'trailer_url' => $this->anime->trailerUrl,
            'genres' => $this->anime->genres,
            'average_score' => $this->anime->averageScore,
            'episodes' => $this->anime->episodes,
            'season_year' => $this->anime->seasonYear,
            'template_url' => $this->templateUrl,
            'show_id' => $this->showId,
        ];
    }
}
