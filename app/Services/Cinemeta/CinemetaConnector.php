<?php

namespace App\Services\Cinemeta;

use App\Services\ServiceConnector;

/**
 * Cinemeta's JSON API. Only `CinemetaService` uses it.
 */
final class CinemetaConnector extends ServiceConnector
{
    public function resolveBaseUrl(): string
    {
        return rtrim((string) config('cinemeta.api_url'), '/');
    }

    public function getRequestTimeout(): float
    {
        return (float) config('cinemeta.timeout_seconds');
    }
}
