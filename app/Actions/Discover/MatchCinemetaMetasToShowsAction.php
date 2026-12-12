<?php

namespace App\Actions\Discover;

use App\Dtos\Cinemeta\CinemetaMetaData;
use App\Dtos\Cinemeta\CinemetaMetaResultData;
use App\Services\Cinemeta\CinemetaService;
use Lorisleiva\Actions\Concerns\AsAction;

class MatchCinemetaMetasToShowsAction
{
    use AsAction;

    public function __construct(
        private readonly CinemetaService $cinemetaService,
        private readonly ResolveShowIdsByTitleAction $resolveShowIdsByTitle,
    ) {}

    /**
     * Matches each movie or series to the library's show of it, with one query for all of them. Each result also gets
     * the title's IMDb page, which a new show is filled in from.
     *
     * @param  list<CinemetaMetaData>  $metas  Each with an IMDb id: Cinemeta's catalogs are IMDb's titles
     * @return list<CinemetaMetaResultData> In the order of `$metas`
     */
    public function handle(array $metas): array
    {
        $titlesByImdbId = collect($metas)->mapWithKeys(fn (CinemetaMetaData $meta): array => [(string) $meta->id => [$meta->name]])->all();
        $showIds = $this->resolveShowIdsByTitle->handle($titlesByImdbId);

        return array_map(fn (CinemetaMetaData $meta): CinemetaMetaResultData => new CinemetaMetaResultData(
            meta: $meta,
            templateUrl: $this->cinemetaService->getImdbTitleUrl((string) $meta->id),
            showId: $showIds[$meta->id] ?? null,
        ), $metas);
    }
}
