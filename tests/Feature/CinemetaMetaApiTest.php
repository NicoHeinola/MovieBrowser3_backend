<?php

use App\Models\User\User;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\travelTo;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config(['cinemeta.api_url' => 'https://cinemeta.test', 'cinemeta.imdb_url' => 'https://www.imdb.test']);
});

/**
 * A saved page of Cinemeta's popular series with two series (The Hunting Wives, rated, and Pride and Prejudice, not
 * rated yet), optionally changed before it's sent.
 *
 * @param  callable(array<string, mixed>): array<string, mixed>|null  $change
 * @return array<string, mixed>
 */
function cinemetaCatalogAnswer(?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path('tests/Fixtures/cinemeta/catalog-series.json')), true);

    return $change !== null ? $change($answer) : $answer;
}

test('Cinemeta movies and series require an admin', function () {
    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test-token')->plainTextToken);

    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')->assertForbidden();
    Saloon::assertNothingSent();
});

test('an admin gets a page of a catalog', function () {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => MockResponse::make(cinemetaCatalogAnswer())]);

    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0', [
            'id' => 'tt31038430',
            'type' => 'series',
            'name' => 'The Hunting Wives',
            'description' => "Sophie O'Neil moves to deep East Texas and succumbs to socialite Margo's charms. Her life is soon consumed by obsession, seduction, and murder.",
            'poster_url' => 'https://images.metahub.space/poster/small/tt31038430/img',
            'background_url' => 'https://images.metahub.space/background/medium/tt31038430/img',
            'logo_url' => 'https://images.metahub.space/logo/medium/tt31038430/img',
            'trailer_url' => 'https://www.youtube.com/watch?v=uZvZfqiAhdQ',
            'genres' => ['Drama', 'Mystery', 'Thriller'],
            'imdb_rating' => '6.8',
            'release_info' => '2025–',
            'template_url' => 'https://www.imdb.test/title/tt31038430/',
            'show_id' => null,
        ])
        ->assertJsonPath('data.1.imdb_rating', null)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 50);

    expect(saloonSentUrls())->toBe(['https://cinemeta.test/catalog/series/top.json']);
});

test('each catalog is asked for, and a later page skips the titles before it', function (string $query, string $url) {
    actingAsAdmin();
    travelTo('2026-12-11');
    Saloon::fake(['cinemeta.test/*' => MockResponse::make(cinemetaCatalogAnswer())]);

    getJson("/api/v1/cinemeta-metas?{$query}")->assertOk();

    expect(saloonSentUrls())->toBe([$url]);
})->with([
    'popular movies' => ['filter[type]=movie&filter[catalog]=top', 'https://cinemeta.test/catalog/movie/top.json'],
    'top rated series' => ['filter[type]=series&filter[catalog]=imdb_rating', 'https://cinemeta.test/catalog/series/imdbRating.json'],
    'this year' => ['filter[type]=movie&filter[catalog]=year', 'https://cinemeta.test/catalog/movie/year/genre=2026.json'],
    'page 3' => ['filter[type]=series&filter[catalog]=top&page[number]=3', 'https://cinemeta.test/catalog/series/top/skip=100.json'],
    'page 2 of this year' => ['filter[type]=movie&filter[catalog]=year&page[number]=2', 'https://cinemeta.test/catalog/movie/year/genre=2026&skip=50.json'],
    'a genre' => ['filter[type]=series&filter[catalog]=imdb_rating&filter[genre]=Sci-Fi&page[number]=2', 'https://cinemeta.test/catalog/series/imdbRating/genre=Sci-Fi&skip=50.json'],
    'a search of a genre' => ['filter[type]=movie&filter[catalog]=top&filter[search]=the matrix&filter[genre]=Action', 'https://cinemeta.test/catalog/movie/top/search=the%20matrix&genre=Action.json'],
]);

test('a page with titles has a next one, even a short one, and an empty page ends the catalog', function (int $titleCount, bool $hasNext) {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => MockResponse::make(cinemetaCatalogAnswer(function (array $answer) use ($titleCount): array {
        $answer['metas'] = array_fill(0, $titleCount, $answer['metas'][0]);

        return $answer;
    }))]);

    $response = getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')
        ->assertOk()
        ->assertJsonCount($titleCount, 'data');

    expect($response->json('links.next') !== null)->toBe($hasNext);
})->with([
    'a full page' => [50, true],
    // Cinemeta sometimes leaves one title out of a page that has more after it
    'a page short of one' => [49, true],
    'an empty page' => [0, false],
]);

test('a search has one page only', function () {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => MockResponse::make(cinemetaCatalogAnswer())]);

    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top&filter[search]=breaking')
        ->assertOk()
        ->assertJsonPath('links.next', null);
});

test('a title in the library has its show by name, ignoring case, the oldest when two shows have it', function () {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => MockResponse::make(cinemetaCatalogAnswer())]);
    $show = showTitled('Ylpeys ja ennakkoluulo', 'PRIDE AND PREJUDICE');
    showTitled('Pride and Prejudice');
    showTitled('The Hunting Wives 2');

    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')
        ->assertOk()
        ->assertJsonPath('data.0.show_id', null)
        ->assertJsonPath('data.1.show_id', $show->id);
});

test('when Cinemeta can not answer its catalogs are unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => $answer()]);

    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')
        ->assertStatus(502)
        ->assertExactJson(['code' => 'cinemeta_unavailable', 'params' => []]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'unexpected answer' => fn () => fn () => MockResponse::make('<html>Just a moment...</html>'),
]);

test('a repeated page is answered from the cache, and a failed one is not cached', function () {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => saloonSequence([MockResponse::make('error code: 502', 502), MockResponse::make(cinemetaCatalogAnswer())])]);

    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')->assertStatus(502);
    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')->assertOk();
    getJson('/api/v1/cinemeta-metas?filter[type]=series&filter[catalog]=top')->assertOk()->assertJsonCount(2, 'data');

    Saloon::assertSentCount(2);
});

test('Cinemeta catalogs validate their query', function (string $query, string $field) {
    actingAsAdmin();

    getJson("/api/v1/cinemeta-metas?{$query}")->assertUnprocessable()->assertJsonValidationErrors([$field]);
    Saloon::assertNothingSent();
})->with([
    'no filter' => ['', 'filter'],
    'no type' => ['filter[catalog]=top', 'filter.type'],
    'unknown type' => ['filter[type]=anime&filter[catalog]=top', 'filter.type'],
    'unknown catalog' => ['filter[type]=series&filter[catalog]=newest', 'filter.catalog'],
    'page zero' => ['filter[type]=series&filter[catalog]=top&page[number]=0', 'page.number'],
    'unknown genre' => ['filter[type]=series&filter[catalog]=top&filter[genre]=Anime', 'filter.genre'],
    'a search of a catalog that can not search' => ['filter[type]=series&filter[catalog]=imdb_rating&filter[search]=breaking', 'filter.search'],
    'a genre of the year catalog' => ['filter[type]=movie&filter[catalog]=year&filter[genre]=Drama', 'filter.genre'],
]);
