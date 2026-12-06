<?php

namespace App\Services\PirateBay;

use App\Services\ServiceConnector;
use Saloon\Traits\Plugins\AcceptsJson;

/**
 * The Pirate Bay's JSON API (apibay). Only `PirateBayService` uses it.
 */
final class PirateBayConnector extends ServiceConnector
{
    use AcceptsJson;

    public function resolveBaseUrl(): string
    {
        return rtrim((string) config('piratebay.api_url'), '/');
    }

    public function getRequestTimeout(): float
    {
        return (float) config('piratebay.timeout_seconds');
    }
}
