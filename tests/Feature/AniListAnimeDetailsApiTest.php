<?php

use App\Models\User\User;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config(['anilist.api_url' => 'https://anilist.test', 'anilist.base_url' => 'https://anilist.test']);
});

/**
 * A saved AniList answer for Attack on Titan with three relations (a manga, a sequel and a prequel) and three
 * recommendations (Vinland Saga, The Promised Neverland and a removed one), optionally changed before it's sent.
 *
 * @param  callable(array<string, mixed>): array<string, mixed>|null  $change
 * @return array<string, mixed>
 */
function aniListDetailsAnswer(?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path('tests/Fixtures/anilist/anime-details-16498.json')), true);

    return $change !== null ? $change($answer) : $answer;
}

test('an AniList anime requires an admin', function () {
    getJson('/api/v1/anilist-anime/16498')->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test')->plainTextToken);
    getJson('/api/v1/anilist-anime/16498')->assertForbidden();

    Saloon::assertNothingSent();
});

test('an admin gets an anime with its facts, related anime and recommendations', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListDetailsAnswer())]);

    getJson('/api/v1/anilist-anime/16498')
        ->assertOk()
        ->assertJsonPath('id', 16498)
        ->assertJsonPath('title', 'Attack on Titan')
        ->assertJsonPath('template_url', 'https://anilist.test/anime/16498')
        ->assertJsonPath('format', 'tv')
        ->assertJsonPath('status', 'finished')
        ->assertJsonPath('season', 'spring')
        ->assertJsonPath('duration', 24)
        ->assertJsonPath('studios', ['WIT STUDIO'])
        // The manga adaptation is left out
        ->assertJsonCount(2, 'relations')
        ->assertJsonPath('relations.0.relation_type', 'sequel')
        ->assertJsonPath('relations.0.anime.title', 'Attack on Titan Season 2')
        ->assertJsonPath('relations.1.relation_type', 'prequel')
        // The removed recommendation is left out
        ->assertJsonPath('recommendations.*.title', ['Vinland Saga', 'The Promised Neverland']);
});

test('the anime and each anime it relates to have their show when the library has them', function () {
    actingAsAdmin();
    $titan = showTitled('Attack on Titan');
    $vinland = showTitled('VINLAND SAGA');
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListDetailsAnswer())]);

    getJson('/api/v1/anilist-anime/16498')
        ->assertOk()
        ->assertJsonPath('show_id', $titan->id)
        ->assertJsonPath('relations.0.anime.show_id', null)
        ->assertJsonPath('recommendations.0.show_id', $vinland->id)
        ->assertJsonPath('recommendations.1.show_id', null);
});

test('adult anime and relations or formats the app does not know are handled', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListDetailsAnswer(function (array $answer): array {
        $answer['data']['Media']['format'] = 'HOLOGRAM';
        $answer['data']['Media']['relations']['edges'][1]['relationType'] = 'REMAKE';
        $answer['data']['Media']['recommendations']['nodes'][0]['mediaRecommendation']['isAdult'] = true;

        return $answer;
    }))]);

    getJson('/api/v1/anilist-anime/16498')
        ->assertOk()
        ->assertJsonPath('format', null)
        ->assertJsonPath('relations.0.relation_type', null)
        ->assertJsonPath('recommendations.*.title', ['The Promised Neverland']);
});

test('an anime AniList does not have is not found, and AniList being down is unavailable', function (int $status, array $body, int $expectedStatus, string $code) {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make($body, $status)]);

    getJson('/api/v1/anilist-anime/16498')->assertStatus($expectedStatus)->assertJsonPath('code', $code);
})->with([
    'not found' => [404, ['errors' => [['message' => 'Not Found.']]], 404, 'discover_title_not_found'],
    'an error' => [500, [], 502, 'anilist_unavailable'],
    'too many requests' => [429, ['errors' => [['message' => 'Too Many Requests.']]], 502, 'anilist_unavailable'],
]);

test('a repeated anime is answered from the cache', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListDetailsAnswer())]);

    getJson('/api/v1/anilist-anime/16498')->assertOk();
    getJson('/api/v1/anilist-anime/16498')->assertOk();

    expect(saloonSent())->toHaveCount(1);
});

test('an AniList id is a number', function () {
    actingAsAdmin();

    getJson('/api/v1/anilist-anime/titan')->assertNotFound();
    Saloon::assertNothingSent();
});
