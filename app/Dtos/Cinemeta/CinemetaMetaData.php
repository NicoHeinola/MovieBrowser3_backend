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
     * @param  string|null  $runtime  Such as `49 min`, for one episode of a series
     * @param  string|null  $status  A series' status, such as `Ended` or `Continuing`
     * @param  list<string>|null  $cast  The best known actors
     * @param  list<string>|null  $director
     * @param  list<string>|null  $writer
     * @param  string|null  $awards  Such as `Won 16 Primetime Emmys`
     * @param  int|null  $seasonCount  A series' seasons, without the specials; only one meta has its episodes
     * @param  int|null  $episodeCount  A series' episodes, without the specials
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
        public ?string $runtime = null,
        public ?string $status = null,
        public ?array $cast = null,
        public ?array $director = null,
        public ?array $writer = null,
        public ?string $country = null,
        public ?string $awards = null,
        #[MapInputName('seasonCount')]
        public ?int $seasonCount = null,
        #[MapInputName('episodeCount')]
        public ?int $episodeCount = null,
    ) {}

    /**
     * Changes Cinemeta's word for "no rating yet", an empty text, to null, and counts a series' seasons and episodes.
     *
     * @param  array<string, mixed>  $properties  Cinemeta's meta, before the names are mapped
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (($properties['imdbRating'] ?? null) === '') {
            $properties['imdbRating'] = null;
        }

        // Only one meta lists a series' episodes; season 0 holds the specials, and a movie has none
        $episodes = array_filter($properties['videos'] ?? [], fn (array $video): bool => ($video['season'] ?? 0) > 0);

        if ($episodes !== []) {
            $properties['seasonCount'] = count(array_unique(array_column($episodes, 'season')));
            $properties['episodeCount'] = count($episodes);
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
