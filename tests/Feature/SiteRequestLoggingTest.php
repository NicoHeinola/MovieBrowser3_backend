<?php

use App\Services\Mal\MalConnector;
use App\Services\Mal\Requests\SearchAnimeRequest;
use App\Services\SendsSiteRequests;
use App\Services\ServiceConnector;
use Illuminate\Support\Facades\Log;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/** A service with only the shared part, so the log lines are tested once and not per site */
function siteService(): object
{
    return new class
    {
        use SendsSiteRequests {
            sendRequest as public;
            logFailedResponse as public;
        }

        private function getSiteName(): string
        {
            return 'Some Site';
        }

        private function createConnector(): ServiceConnector
        {
            return new MalConnector;
        }
    };
}

beforeEach(fn () => Log::spy());

it('logs a missing answer under the site name', function () {
    Saloon::fake([SearchAnimeRequest::class => saloonConnectionRefused()]);
    $service = siteService();

    $response = $service->sendRequest(new SearchAnimeRequest('frieren'));
    $service->logFailedResponse($response);

    expect($response)->toBeNull();
    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $line): bool => str_starts_with($line, 'Some Site did not answer: '));
});

it('logs the body of a bad answer, or the message the service read from it', function (?string $message, string $expected) {
    Saloon::fake([SearchAnimeRequest::class => MockResponse::make('Bad gateway', 502)]);
    $service = siteService();

    $service->logFailedResponse($service->sendRequest(new SearchAnimeRequest('frieren')), $message);

    Log::shouldHaveReceived('warning')->once()->with($expected);
})->with([
    'the body' => [null, 'Some Site answered 502: Bad gateway'],
    'the message' => ['Too many requests', 'Some Site answered 502: Too many requests'],
]);
