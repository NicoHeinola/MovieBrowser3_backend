<?php

namespace App\Services;

use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Request;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * What every service's connector does: read answers leniently, and wait as long to connect as for an answer.
 *
 * `$response` makes every answer a `LenientJsonResponse`. The `@method` tag tells static analysis about it.
 *
 * @method LenientJsonResponse send(Request $request, ?MockClient $mockClient = null, ?callable $handleRetry = null)
 */
abstract class ServiceConnector extends Connector
{
    use HasTimeout;

    protected ?string $response = LenientJsonResponse::class;

    public function getConnectTimeout(): float
    {
        return $this->getRequestTimeout();
    }
}
