<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Request;

/**
 * For services of outside sites: sends a request, and logs under the site's name why there is no usable answer. The
 * service decides what a usable answer is and what to throw.
 */
trait SendsSiteRequests
{
    /**
     * The site's name in log lines.
     */
    abstract private function getSiteName(): string;

    abstract private function createConnector(): ServiceConnector;

    /**
     * @return LenientJsonResponse|null The answer, or null when the site didn't answer (logged)
     */
    private function sendRequest(Request $request): ?LenientJsonResponse
    {
        try {
            return $this->createConnector()->send($request);
        } catch (FatalRequestException $exception) {
            Log::warning("{$this->getSiteName()} did not answer: {$exception->getMessage()}");

            return null;
        }
    }

    /**
     * Logs what the site answered instead of a usable answer; a missing answer was logged when it happened.
     *
     * @param  string|null  $message  What the answer says went wrong; without it, the start of the body is logged
     */
    private function logFailedResponse(?LenientJsonResponse $response, ?string $message = null): void
    {
        if ($response !== null) {
            $message ??= $response->getBodyStart();
            Log::warning("{$this->getSiteName()} answered {$response->status()}: {$message}");
        }
    }
}
