<?php

namespace App\Dtos\Cinemeta;

use App\Dtos\ShowTemplate\ShowTemplateData;
use App\Enums\CinemetaType;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

class CinemetaMetaData extends Data
{
    /**
     * A movie or series as Cinemeta describes it, from IMDb's data.
     *
     * @param  string|null  $id  The IMDb id, such as `tt0903747`
     * @param  string|null  $poster  A poster, 300 by 450 pixels
     * @param  string|null  $background  A wide still
     * @param  string|null  $logo  The title drawn as a picture, on a clear background
     * @param  list<string>|null  $genres
     * @param  list<array{source?: string, type?: string}>|null  $trailers  Each `source` is a YouTube video id
     * @param  string|null  $imdbRating  Such as `8.4`; null until IMDb has one
     * @param  string|null  $releaseInfo  The year, or the years a series ran, such as `2008–2013` or `2023–`
     */
    public function __construct(
        public string $name,
        public ?string $id = null,
        public ?CinemetaType $type = null,
        public ?string $description = null,
        public ?string $poster = null,
        public ?string $background = null,
        public ?string $logo = null,
        public ?array $genres = null,
        public ?array $trailers = null,
        #[MapInputName('imdbRating')]
        public ?string $imdbRating = null,
        #[MapInputName('releaseInfo')]
        public ?string $releaseInfo = null,
    ) {}

    /**
     * Changes Cinemeta's word for "no rating yet", an empty text, to null.
     *
     * @param  array<string, mixed>  $properties  Cinemeta's meta, before the names are mapped
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (($properties['imdbRating'] ?? null) === '') {
            $properties['imdbRating'] = null;
        }

        return $properties;
    }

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
    public function getTrailerUrl(): ?string
    {
        $trailer = collect($this->trailers ?? [])->first(fn (array $trailer): bool => ($trailer['type'] ?? null) === 'Trailer' && isset($trailer['source']));

        return $trailer !== null ? "https://www.youtube.com/watch?v={$trailer['source']}" : null;
    }
}
