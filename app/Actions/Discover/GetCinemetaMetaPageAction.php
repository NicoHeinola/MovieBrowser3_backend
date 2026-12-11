<?php

namespace App\Actions\Discover;

use App\Dtos\Cinemeta\CinemetaMetaData;
use App\Dtos\Cinemeta\CinemetaMetaQueryData;
use App\Dtos\Cinemeta\CinemetaMetaResultData;
use App\Dtos\Discover\DiscoverPageData;
use App\Enums\CinemetaCatalog;
use App\Exceptions\CinemetaUnavailableException;
use App\Services\Cinemeta\CinemetaService;
use Lorisleiva\Actions\Concerns\AsAction;

class GetCinemetaMetaPageAction
{
    use AsAction;

    public function __construct(
        private readonly CinemetaService $cinemetaService,
        private readonly ResolveShowIdsByTitleAction $resolveShowIdsByTitle,
    ) {}

    /**
     * One page of a Cinemeta catalog's movies or series, each with its IMDb page to fill a new show from and the
     * library's show of it. The year catalog lists this year's titles.
     * Only the top catalog can search, and the year catalog can't filter by genre: the request checks both.
     *
     * @return DiscoverPageData<CinemetaMetaResultData>
     *
     * @throws CinemetaUnavailableException When Cinemeta can't be reached or answers with an error
     */
    public function handle(CinemetaMetaQueryData $query): DiscoverPageData
    {
        // The year catalog takes the year in place of a genre
        $genre = $query->catalog === CinemetaCatalog::Year ? (string) now()->year : $query->genre?->value;
        $catalogPage = $this->cinemetaService->getCatalogPage($query->type, $query->catalog, $genre, $query->search, $query->page);
        $titlesByImdbId = collect($catalogPage->metas)->mapWithKeys(fn (CinemetaMetaData $meta): array => [(string) $meta->id => [$meta->name]])->all();
        $showIds = $this->resolveShowIdsByTitle->handle($titlesByImdbId);

        // Every catalog title has an IMDb id: Cinemeta's catalogs are IMDb's titles
        $results = array_map(fn (CinemetaMetaData $meta): CinemetaMetaResultData => new CinemetaMetaResultData(
            meta: $meta,
            templateUrl: $this->cinemetaService->getImdbTitleUrl((string) $meta->id),
            showId: $showIds[$meta->id] ?? null,
        ), $catalogPage->metas);

        return new DiscoverPageData($results, $catalogPage->page, $catalogPage->perPage, $catalogPage->hasMore);
    }
}
