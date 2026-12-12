<?php

use App\Models\User\User;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\travel;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config([
        'releases.backend_repo_url' => 'https://github.com/owner/backend',
        'releases.frontend_repo_url' => 'git@github.com:owner/frontend.git',
    ]);
});

function fakeGithubReleases(string $backendTag, string $frontendTag): void
{
    Saloon::fake([
        'api.github.com/repos/owner/backend/releases/latest' => MockResponse::make([
            'tag_name' => $backendTag,
            'html_url' => "https://github.com/owner/backend/releases/tag/{$backendTag}",
        ]),
        'api.github.com/repos/owner/frontend/releases/latest' => MockResponse::make([
            'tag_name' => $frontendTag,
            'html_url' => "https://github.com/owner/frontend/releases/tag/{$frontendTag}",
        ]),
    ]);
}

function runningBackendVersion(): string
{
    return trim(file_get_contents(base_path('VERSION')));
}

test('the app version requires an admin', function () {
    getJson('/api/v1/app-version')->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test-token')->plainTextToken);

    getJson('/api/v1/app-version')->assertForbidden();
    Saloon::assertNothingSent();
});

test('an admin can read the running version and the latest releases', function () {
    fakeGithubReleases('v9.0.0', 'v8.1.0');
    actingAsAdmin();

    getJson('/api/v1/app-version')
        ->assertOk()
        ->assertExactJson([
            'backend' => [
                'current' => runningBackendVersion(),
                'latest' => '9.0.0',
                'release_url' => 'https://github.com/owner/backend/releases/tag/v9.0.0',
            ],
            'frontend' => [
                'latest' => '8.1.0',
                'release_url' => 'https://github.com/owner/frontend/releases/tag/v8.1.0',
            ],
        ]);
});

test('github answers are cached between requests', function () {
    fakeGithubReleases('v9.0.0', 'v8.1.0');
    actingAsAdmin();

    getJson('/api/v1/app-version')->assertOk();
    getJson('/api/v1/app-version')->assertOk()->assertJsonPath('backend.latest', '9.0.0');

    Saloon::assertSentCount(2);

    // Past the cache time GitHub is asked again
    travel(config('releases.cache_seconds') + 1)->seconds();
    getJson('/api/v1/app-version')->assertOk();

    Saloon::assertSentCount(4);
});

test('a refresh asks GitHub again and keeps the new answer', function () {
    actingAsAdmin();
    fakeGithubReleases('v9.0.0', 'v8.1.0');
    getJson('/api/v1/app-version')->assertOk();

    fakeGithubReleases('v9.1.0', 'v8.2.0');
    getJson('/api/v1/app-version?refresh=1')->assertOk()->assertJsonPath('backend.latest', '9.1.0');
    getJson('/api/v1/app-version')->assertOk()->assertJsonPath('frontend.latest', '8.2.0');
});

test('a failed refresh keeps the last answer', function () {
    actingAsAdmin();
    fakeGithubReleases('v9.0.0', 'v8.1.0');
    getJson('/api/v1/app-version')->assertOk();

    // The same patterns again: a wildcard would lose to the ones faked above
    $rateLimited = MockResponse::make(['message' => 'rate limited'], 403);
    Saloon::fake([
        'api.github.com/repos/owner/backend/releases/latest' => $rateLimited,
        'api.github.com/repos/owner/frontend/releases/latest' => $rateLimited,
    ]);
    getJson('/api/v1/app-version?refresh=1')->assertOk()->assertJsonPath('backend.latest', null);
    getJson('/api/v1/app-version')->assertOk()->assertJsonPath('backend.latest', '9.0.0');
});

test('a failed github check returns no latest release, and is tried again the next time', function () {
    // One fake switches from failing to answering
    $online = false;
    Saloon::fake([
        // By reference: an arrow function would freeze $online at false
        'api.github.com/repos/owner/backend/*' => function () use (&$online) {
            return $online
                ? MockResponse::make(['tag_name' => 'v9.0.0', 'html_url' => 'https://github.com/owner/backend/releases/tag/v9.0.0'])
                : MockResponse::make(['message' => 'rate limited'], 403);
        },
        'api.github.com/repos/owner/frontend/*' => saloonConnectionRefused(),
    ]);
    actingAsAdmin();

    getJson('/api/v1/app-version')
        ->assertOk()
        ->assertJsonPath('backend.current', runningBackendVersion())
        ->assertJsonPath('backend.latest', null)
        ->assertJsonPath('backend.release_url', null)
        ->assertJsonPath('frontend.latest', null)
        ->assertJsonPath('frontend.release_url', null);

    $online = true;
    getJson('/api/v1/app-version')->assertOk()->assertJsonPath('backend.latest', '9.0.0');
});

test('a repo that is not on GitHub is not checked', function () {
    config(['releases.backend_repo_url' => 'https://gitlab.com/owner/backend']);
    fakeGithubReleases('v9.0.0', 'v8.1.0');
    actingAsAdmin();

    getJson('/api/v1/app-version')
        ->assertOk()
        ->assertJsonPath('backend.latest', null)
        ->assertJsonPath('frontend.latest', '8.1.0');

    Saloon::assertSentCount(1);
});

test('a release tag that is not vX.Y.Z counts as no release', function () {
    fakeGithubReleases('nightly', 'v1.2');
    actingAsAdmin();

    getJson('/api/v1/app-version')
        ->assertOk()
        ->assertJsonPath('backend.latest', null)
        ->assertJsonPath('frontend.latest', null);
});
