<?php

use App\Services\LenientJsonResponse;
use App\Services\ServiceConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;

/**
 * Sends one request through a service connector that answers with the given body.
 */
function sendWithBody(string $body): LenientJsonResponse
{
    $connector = new class extends ServiceConnector
    {
        public function resolveBaseUrl(): string
        {
            return 'https://system.test';
        }
    };

    $request = new class extends Request
    {
        protected Method $method = Method::GET;

        public function resolveEndpoint(): string
        {
            return '/answer';
        }
    };

    return $connector->withMockClient(new MockClient([MockResponse::make($body, 503)]))->send($request);
}

it('reads a body that is not JSON as no JSON values', function () {
    $response = sendWithBody('<html>Checking your browser</html>');

    expect($response->json())->toBe([])
        ->and($response->json('message', 'none'))->toBe('none');
});

it('keeps a short body whole', function () {
    expect(sendWithBody('Bad gateway')->getBodyStart())->toBe('Bad gateway');
});

it('cuts a long body to 200 characters, or to the length given', function () {
    $response = sendWithBody(str_repeat('a', 600));

    expect($response->getBodyStart())->toBe(str_repeat('a', 200))
        ->and($response->getBodyStart(500))->toBe(str_repeat('a', 500));
});

it('never splits a UTF-8 character', function () {
    $start = sendWithBody(str_repeat('ä', 300))->getBodyStart();

    expect($start)->toBe(str_repeat('ä', 200))
        ->and(mb_check_encoding($start, 'UTF-8'))->toBeTrue();
});
