<?php

namespace App\Actions\ShowTemplate;

use App\Services\AniList\AniListService;
use App\Services\Cinemeta\CinemetaService;
use App\Services\Mal\MalService;
use App\Services\NekoBt\NekoBtService;
use App\Services\ShowTemplateSource;
use Lorisleiva\Actions\Concerns\AsAction;

class ResolveShowTemplateSourceAction
{
    use AsAction;

    public function __construct(
        private readonly NekoBtService $nekoBtService,
        private readonly MalService $malService,
        private readonly CinemetaService $cinemetaService,
        private readonly AniListService $aniListService,
    ) {}

    /**
     * The template source that reads a link, or null when none does.
     */
    public function handle(string $url): ?ShowTemplateSource
    {
        // Asked in this order; another site is another service here
        $sources = [$this->nekoBtService, $this->malService, $this->cinemetaService, $this->aniListService];

        foreach ($sources as $source) {
            if ($source->supportsShowTemplateUrl($url)) {
                return $source;
            }
        }

        return null;
    }
}
