<?php

namespace App\Actions\Discover;

use App\Models\ShowTitle\ShowTitle;
use Lorisleiva\Actions\Concerns\AsAction;

class ResolveShowIdsByTitleAction
{
    use AsAction;

    /**
     * The library's shows of an outside site's titles, so the discover page can mark them as in the library. A show is
     * a title's when one of its titles is one of the site's titles for it, ignoring case. When several shows are, the
     * oldest one counts.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, list<string>>  $titlesByKey  Each outside title's names, by its id on the site
     * @return array<TKey, int> Show ids by the site's id, for the titles in the library
     */
    public function handle(array $titlesByKey): array
    {
        $allTitles = array_values(array_unique(array_merge(...array_values($titlesByKey))));

        if ($allTitles === []) {
            return [];
        }

        // The oldest show of each title that is in the library
        $showIdsByLowercaseTitle = ShowTitle::query()
            ->titleIgnoringCaseIn($allTitles)
            ->selectRaw('lower(title) as lowercase_title, min(show_id) as show_id')
            ->groupByRaw('lower(title)')
            ->pluck('show_id', 'lowercase_title');

        // The oldest of the shows that have one of the outside title's names
        $showIds = collect($titlesByKey)->map(function (array $titles) use ($showIdsByLowercaseTitle): ?int {
            $lowercaseTitles = array_map(fn (string $title): string => mb_strtolower($title), $titles);
            $showId = $showIdsByLowercaseTitle->only($lowercaseTitles)->min();

            return $showId !== null ? (int) $showId : null;
        });

        return $showIds->filter()->all();
    }
}
