<?php

namespace App\Dtos\AniList;

use App\Dtos\ShowTemplate\ShowTemplateData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

class AniListAnimeData extends Data
{
    /**
     * One anime as AniList describes it. Details it doesn't know are null.
     *
     * @param  int  $id  AniList's anime id
     * @param  int|null  $malId  The same anime's MyAnimeList id
     * @param  list<string>  $titles  Every title AniList knows: English, romanized Japanese, Japanese, then the other
     *                                names. The first one is the one to show
     * @param  string|null  $description  Plain text, paragraphs split by empty lines
     * @param  string|null  $coverUrl  A tall cover, about 460 by 650 pixels
     * @param  string|null  $bannerUrl  A wide still, about 1900 by 400 pixels
     * @param  string|null  $trailerUrl  A YouTube link
     * @param  list<string>  $genres
     * @param  int|null  $averageScore  From 0 to 100
     * @param  int|null  $episodes  Null while it is airing or not known
     */
    public function __construct(
        public int $id,
        #[MapInputName('idMal')]
        public ?int $malId,
        public array $titles,
        public ?string $description,
        #[MapInputName('coverImage.extraLarge')]
        public ?string $coverUrl,
        #[MapInputName('bannerImage')]
        public ?string $bannerUrl,
        public ?string $trailerUrl,
        public array $genres,
        #[MapInputName('averageScore')]
        public ?int $averageScore,
        public ?int $episodes,
        #[MapInputName('seasonYear')]
        public ?int $seasonYear,
    ) {}

    /**
     * The title to show: the English one, or the romanized Japanese one when there is no English one.
     */
    public function getTitle(): string
    {
        return $this->titles[0];
    }

    /**
     * @param  string  $sourceUrl  The AniList anime page the template is made from
     */
    public function toShowTemplate(string $sourceUrl): ShowTemplateData
    {
        return new ShowTemplateData(
            sourceUrl: $sourceUrl,
            titles: $this->titles,
            description: $this->description,
            bannerUrl: $this->bannerUrl,
            cardImageUrl: $this->coverUrl,
            previewUrl: $this->trailerUrl,
            genres: $this->genres,
        );
    }

    /**
     * Lists the titles, turns the description's markup into plain text and the trailer into a link.
     *
     * @param  array<string, mixed>  $properties  AniList's anime, before the names are mapped
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $title = $properties['title'];
        // Every anime has a romanized title; the others can be null
        $titles = [$title['english'] ?? null, $title['romaji'], $title['native'] ?? null, ...$properties['synonyms'] ?? []];
        $properties['titles'] = array_values(array_unique(array_filter($titles)));
        $properties['description'] = self::toPlainText($properties['description'] ?? null);

        $trailer = $properties['trailer'] ?? null;
        // Some trailer ids end in a tab
        $properties['trailer_url'] = ($trailer['site'] ?? null) === 'youtube' ? 'https://www.youtube.com/watch?v='.trim($trailer['id']) : null;

        return $properties;
    }

    /**
     * AniList's description without its HTML: `<br>` breaks become new lines, and tags such as `<i>` go.
     */
    private static function toPlainText(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        // Some descriptions end their lines with `\r\n`
        $withUnixLineEnds = str_replace("\r\n", "\n", $description);
        $withLineBreaks = (string) preg_replace('#<br\s*/?>#i', "\n", $withUnixLineEnds);
        $text = html_entity_decode(strip_tags($withLineBreaks), ENT_QUOTES | ENT_HTML5);
        // A paragraph break comes as two or more `<br>` with new lines around them
        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", $text));

        return $text === '' ? null : $text;
    }
}
