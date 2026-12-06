<?php

namespace App\Dtos\Cinemeta;

use App\Dtos\ShowTemplate\ShowTemplateData;
use Spatie\LaravelData\Data;

class CinemetaMetaData extends Data
{
    /**
     * A movie or series as Cinemeta describes it, from IMDb's data.
     *
     * @param  string|null  $poster  A poster, 300 by 450 pixels
     * @param  string|null  $background  A wide still
     * @param  list<string>|null  $genres
     * @param  list<array{source?: string, type?: string}>|null  $trailers  Each `source` is a YouTube video id
     */
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?string $poster = null,
        public ?string $background = null,
        public ?array $genres = null,
        public ?array $trailers = null,
    ) {}

    /**
     * @param  string  $sourceUrl  The IMDb page the user linked
     */
    public function toShowTemplate(string $sourceUrl): ShowTemplateData
    {
        return new ShowTemplateData(
            sourceUrl: $sourceUrl,
            titles: [$this->name],
            description: $this->description,
            bannerUrl: $this->background,
            cardImageUrl: $this->poster,
            previewUrl: $this->getTrailerUrl(),
            genres: $this->genres ?? [],
        );
    }

    /**
     * The first trailer, as a YouTube link.
     */
    private function getTrailerUrl(): ?string
    {
        $trailer = collect($this->trailers ?? [])->first(fn (array $trailer): bool => ($trailer['type'] ?? null) === 'Trailer' && isset($trailer['source']));

        return $trailer !== null ? "https://www.youtube.com/watch?v={$trailer['source']}" : null;
    }
}
