<?php

namespace App\Services\AniList;

use App\Services\ServiceConnector;

/**
 * AniList's GraphQL API. Only `AniListService` uses it.
 */
final class AniListConnector extends ServiceConnector
{
    public function resolveBaseUrl(): string
    {
        return rtrim((string) config('anilist.api_url'), '/');
    }

    public function getRequestTimeout(): float
    {
        return (float) config('anilist.timeout_seconds');
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Accept' => 'application/json'];
    }
}
