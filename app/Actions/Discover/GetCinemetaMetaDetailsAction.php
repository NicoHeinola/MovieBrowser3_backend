<?php

namespace App\Actions\Discover;

use App\Dtos\Cinemeta\CinemetaMetaData;
use App\Dtos\Cinemeta\CinemetaMetaDetailsResultData;
use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaType;
use App\Exceptions\CinemetaUnavailableException;
use App\Exceptions\DiscoverTitleNotFoundException;
use App\Services\Cinemeta\CinemetaService;
use Lorisleiva\Actions\Concerns\AsAction;

class GetCinemetaMetaDetailsAction
{
    use AsAction;

    /** How many titles like it to list. */
    private const int RELATED_COUNT = 12;

    public function __construct(
        private readonly CinemetaService $cinemetaService,
        private readonly MatchCinemetaMetasToShowsAction $matchCinemetaMetasToShows,
    ) {}

    /**
     * One movie or series with its details, and titles like it, each with its IMDb page and the library's show of it.
     * Cinemeta knows no related titles, so "like it" is the most popular titles of its first genre.
     *
     * @throws DiscoverTitleNotFoundException When Cinemeta has no title of that type with that id
     * @throws CinemetaUnavailableException When Cinemeta can't be reached or answers with an error
     */
    public function handle(CinemetaType $type, string $imdbId): CinemetaMetaDetailsResultData
    {
        $meta = $this->cinemetaService->findMeta($type, $imdbId);

        if ($meta === null) {
            throw new DiscoverTitleNotFoundException;
        }

        $related = $this->getRelatedMetas($type, $meta);

        // One library query for the title and every title like it. The results keep that order: the title comes first.
        $results = $this->matchCinemetaMetasToShows->handle([$meta, ...$related]);

        return new CinemetaMetaDetailsResultData(
            result: $results[0],
            related: array_slice($results, 1),
        );
    }

    /**
     * The most popular titles of the meta's first genre, without the meta itself.
     *
     * @return list<CinemetaMetaData>
     */
    private function getRelatedMetas(CinemetaType $type, CinemetaMetaData $meta): array
    {
        $genre = $meta->genres[0] ?? null;

        if ($genre === null) {
            return [];
        }

        $catalogPage = $this->cinemetaService->getCatalogPage($type, CinemetaCatalog::Top, $genre, null, 1);
        $others = array_filter($catalogPage->metas, fn (CinemetaMetaData $other): bool => $other->id !== $meta->id);

        return array_slice(array_values($others), 0, self::RELATED_COUNT);
    }
}
