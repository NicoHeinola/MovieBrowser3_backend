<?php

use App\Models\User\User;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config(['cinemeta.api_url' => 'https://cinemeta.test', 'cinemeta.imdb_url' => 'https://www.imdb.test']);
});

/**
 * A saved Cinemeta answer for Breaking Bad with a special and three episodes over two seasons.
 *
 * @return array<string, mixed>
 */
function cinemetaSeriesDetailsAnswer(): array
{
    return json_decode(file_get_contents(base_path('tests/Fixtures/cinemeta/series-details.json')), true);
}

/**
 * Answers Breaking Bad's meta and a page of popular crime series that has Breaking Bad in it too.
 */
function fakeBreakingBadAnswers(): void
{
    $catalog = json_decode(file_get_contents(base_path('tests/Fixtures/cinemeta/catalog-series.json')), true);
    $catalog['metas'][] = ['id' => 'tt0903747', 'type' => 'series', 'name' => 'Breaking Bad'];

    Saloon::fake([
        'cinemeta.test/meta/*' => MockResponse::make(cinemetaSeriesDetailsAnswer()),
        'cinemeta.test/catalog/*' => MockResponse::make($catalog),
    ]);
}

test('a Cinemeta meta requires an admin', function () {
    getJson('/api/v1/cinemeta-metas/tt0903747?type=series')->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test')->plainTextToken);
    getJson('/api/v1/cinemeta-metas/tt0903747?type=series')->assertForbidden();

    Saloon::assertNothingSent();
});

test('an admin gets a series with its cast, crew, counts and popular series of its first genre', function () {
    actingAsAdmin();
    fakeBreakingBadAnswers();

    getJson('/api/v1/cinemeta-metas/tt0903747?type=series')
        ->assertOk()
        ->assertJsonPath('name', 'Breaking Bad')
        ->assertJsonPath('template_url', 'https://www.imdb.test/title/tt0903747/')
        ->assertJsonPath('runtime', '49 min')
        ->assertJsonPath('status', 'Ended')
        ->assertJsonPath('cast', ['Bryan Cranston', 'Aaron Paul', 'Anna Gunn'])
        ->assertJsonPath('directors', [])
        ->assertJsonPath('writers', ['Vince Gilligan'])
        ->assertJsonPath('country', 'United States')
        // The special in season 0 doesn't count
        ->assertJsonPath('season_count', 2)
        ->assertJsonPath('episode_count', 3)
        // Breaking Bad itself is left out of the series like it
        ->assertJsonPath('related.*.name', ['The Hunting Wives', 'Pride and Prejudice']);

    expect(saloonSentUrls())->toBe([
        'https://cinemeta.test/meta/series/tt0903747.json',
        'https://cinemeta.test/catalog/series/top/genre=Crime.json',
    ]);
});

test('the meta and the titles like it have their show when the library has them', function () {
    actingAsAdmin();
    $breakingBad = showTitled('breaking bad');
    fakeBreakingBadAnswers();

    getJson('/api/v1/cinemeta-metas/tt0903747?type=series')
        ->assertOk()
        ->assertJsonPath('show_id', $breakingBad->id)
        ->assertJsonPath('related.0.show_id', null);
});

test('a title Cinemeta does not have is not found, and Cinemeta being down is unavailable', function (callable $answer, int $status, string $code) {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => $answer]);

    getJson('/api/v1/cinemeta-metas/tt0903747?type=movie')->assertStatus($status)->assertJsonPath('code', $code);
})->with([
    'unknown id' => [fn () => MockResponse::make('Not found', 404), 404, 'discover_title_not_found'],
    'a series asked for as a movie' => [fn () => MockResponse::make('{}'), 404, 'discover_title_not_found'],
    'an error' => [fn () => MockResponse::make('', 500), 502, 'cinemeta_unavailable'],
]);

test('a Cinemeta meta needs its type and an IMDb id', function (string $url, int $status) {
    actingAsAdmin();

    getJson($url)->assertStatus($status);
    Saloon::assertNothingSent();
})->with([
    'no type' => ['/api/v1/cinemeta-metas/tt0903747', 422],
    'unknown type' => ['/api/v1/cinemeta-metas/tt0903747?type=anime', 422],
    'not an IMDb id' => ['/api/v1/cinemeta-metas/breaking-bad?type=series', 404],
]);
