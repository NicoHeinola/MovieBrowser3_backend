<?php

use App\Models\User\User;
use App\Services\AniList\Requests\GetAnimePageRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config(['anilist.api_url' => 'https://anilist.test', 'anilist.base_url' => 'https://anilist.test', 'mal.base_url' => 'https://mal.test']);
});

/**
 * A saved AniList answer with two anime (Cyberpunk: Edgerunners 2 and SPY x FAMILY), optionally changed before it's
 * sent.
 *
 * @param  callable(array<string, mixed>): array<string, mixed>|null  $change
 * @return array<string, mixed>
 */
function aniListAnswer(?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path('tests/Fixtures/anilist/anime-page.json')), true);

    return $change !== null ? $change($answer) : $answer;
}

/**
 * The GraphQL variables of the one AniList request sent.
 *
 * @return array<string, mixed>
 */
function aniListSentVariables(): array
{
    return saloonSent(GetAnimePageRequest::class)->sole()['fields']['variables'];
}

test('AniList anime require an admin', function () {
    getJson('/api/v1/anilist-anime?sort=-trending')->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test-token')->plainTextToken);

    getJson('/api/v1/anilist-anime?sort=-trending')->assertForbidden();
    Saloon::assertNothingSent();
});

test('an admin gets a page of anime', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer())]);

    getJson('/api/v1/anilist-anime?sort=-trending')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0', [
            'id' => 195539,
            'mal_id' => 61990,
            'title' => 'Cyberpunk: Edgerunners 2',
            'description' => "Cyberpunk: Edgerunners 2 pulls you back into Night City, where lives become entangled to the extreme. Weak, a washed-up cyberpunk legend, is now forced to live without chrome as he searches for a sense of purpose in a world that’s passed him by. Meanwhile, the deadly nomad D sets out on a path to revenge that brings him close to corpo secrets never meant to be found. Across this ten-episode standalone series, uncover a story of family, obsession, legacy — and how your lens reflects the stories of the people around you..\n\nWhen the world is blinded by spectacle, what extremes do you have to go to make your story matter?\n\n(Source: Cyberpunk: Edgerunners 2 Official Site, Official Twitter)",
            'cover_url' => 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx195539-4LdfmKIHzuxr.png',
            'banner_url' => 'https://s4.anilist.co/file/anilistcdn/media/anime/banner/195539-lO5SUdp4SOrq.jpg',
            'trailer_url' => 'https://www.youtube.com/watch?v=AtJMSUpG9GQ',
            'genres' => ['Action', 'Drama', 'Sci-Fi'],
            'average_score' => 82,
            'episodes' => 10,
            'season_year' => 2026,
            'template_url' => 'https://anilist.test/anime/195539',
            'show_id' => null,
        ])
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 25)
        ->assertJsonPath('links.next', fn (?string $next): bool => str_contains((string) $next, 'page%5Bnumber%5D=2'));

    $sent = saloonSent(GetAnimePageRequest::class)->sole()['request'];
    expect($sent->getUrl())->toBe('https://anilist.test/')
        ->and(aniListSentVariables())->toBe(['page' => 1, 'perPage' => 25, 'sort' => ['TRENDING_DESC']]);
});

test('the sort and filters are sent to AniList in its own words', function (string $query, array $variables) {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer())]);

    getJson("/api/v1/anilist-anime?{$query}")->assertOk();

    expect(aniListSentVariables())->toBe(['page' => 1, 'perPage' => 25, ...$variables]);
})->with([
    'most popular by default' => ['', ['sort' => ['POPULARITY_DESC']]],
    'most trending' => ['sort=-trending', ['sort' => ['TRENDING_DESC']]],
    'lowest score' => ['sort=score', ['sort' => ['SCORE']]],
    'a season' => ['filter[season]=fall&filter[season_year]=2026', ['sort' => ['POPULARITY_DESC'], 'season' => 'FALL', 'seasonYear' => 2026]],
    'a year' => ['sort=-score&filter[season_year]=2025', ['sort' => ['SCORE_DESC'], 'seasonYear' => 2025]],
    'a search' => ['filter[search]=titan', ['sort' => ['POPULARITY_DESC'], 'search' => 'titan']],
    'the best match of a search' => ['sort=relevance&filter[search]=titan', ['sort' => ['SEARCH_MATCH'], 'search' => 'titan']],
    'genres to include and exclude' => [
        'filter[genres][]=Action&filter[genres][]=Slice of Life&filter[exclude_genres][]=Sci-Fi',
        ['sort' => ['POPULARITY_DESC'], 'genres' => ['Action', 'Slice of Life'], 'excludedGenres' => ['Sci-Fi']],
    ],
    'start years from and to' => [
        'filter[min_start_year]=2018&filter[max_start_year]=2020',
        ['sort' => ['POPULARITY_DESC'], 'startedAfter' => 20180000, 'startedBefore' => 20210000],
    ],
]);

test('the best match needs a search and has no other direction', function (string $query, string $field) {
    actingAsAdmin();
    Saloon::fake([]);

    getJson("/api/v1/anilist-anime?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
    Saloon::assertNothingSent();
})->with([
    'no search' => ['sort=relevance', 'filter.search'],
    'descending' => ['sort=-relevance&filter[search]=titan', 'sort'],
]);

test('a later page is asked for and the last page has no next one', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer(function (array $answer): array {
        $answer['data']['Page']['pageInfo']['hasNextPage'] = false;

        return $answer;
    }))]);

    getJson('/api/v1/anilist-anime?sort=-popularity&page[number]=3')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 3)
        ->assertJsonPath('links.next', null);

    expect(aniListSentVariables()['page'])->toBe(3);
});

test('an anime in the library has its show by title, ignoring case, the oldest when two shows have it', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer())]);
    $show = showTitled('cyberpunk: edgerunners 2');
    showTitled('Cyberpunk: Edgerunners 2');
    showTitled('Cyberpunk: Edgerunners');

    getJson('/api/v1/anilist-anime?sort=-trending')
        ->assertOk()
        ->assertJsonPath('data.0.show_id', $show->id)
        ->assertJsonPath('data.1.show_id', null);
});

test('any of an anime\'s titles finds its show, the oldest when several shows have one', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer())]);
    // A synonym, on a show older than the one with the English title
    $synonymShow = showTitled('Cyberpunk: Edgerunners II');
    showTitled('Edgerunners', 'Cyberpunk: Edgerunners 2');
    // The romanized title, not the first one
    $nativeTitleShow = showTitled('Spy Family', 'SPY×FAMILY');

    getJson('/api/v1/anilist-anime?sort=-trending')
        ->assertOk()
        ->assertJsonPath('data.0.show_id', $synonymShow->id)
        ->assertJsonPath('data.1.show_id', $nativeTitleShow->id);
});

test('an anime without a MAL id or an English title still comes, with its AniList page to fill a show from', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer(function (array $answer): array {
        $anime = &$answer['data']['Page']['media'][1];
        $anime['idMal'] = null;
        $anime['title']['english'] = null;
        $anime['description'] = null;
        $anime['trailer'] = null;
        $anime['bannerImage'] = null;
        $anime['averageScore'] = null;

        return $answer;
    }))]);

    getJson('/api/v1/anilist-anime?sort=-trending')
        ->assertOk()
        ->assertJsonPath('data.1.title', 'SPY×FAMILY')
        ->assertJsonPath('data.1.mal_id', null)
        ->assertJsonPath('data.1.description', null)
        ->assertJsonPath('data.1.trailer_url', null)
        ->assertJsonPath('data.1.banner_url', null)
        ->assertJsonPath('data.1.average_score', null)
        ->assertJsonPath('data.1.template_url', 'https://anilist.test/anime/140960')
        ->assertJsonPath('data.1.show_id', null);
});

test('when AniList can not answer the anime are unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => $answer()]);

    getJson('/api/v1/anilist-anime?sort=-trending')
        ->assertStatus(502)
        ->assertExactJson(['code' => 'anilist_unavailable', 'params' => []]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'too many requests' => fn () => fn () => MockResponse::make(['errors' => [['message' => 'Too Many Requests.', 'status' => 429]], 'data' => null], 429),
    'a GraphQL error' => fn () => fn () => MockResponse::make(['errors' => [['message' => 'Internal Server Error', 'status' => 500]], 'data' => null]),
]);

test('a repeated search is answered from the cache, another search is asked for', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => MockResponse::make(aniListAnswer())]);

    getJson('/api/v1/anilist-anime?sort=-trending')->assertOk();
    getJson('/api/v1/anilist-anime?sort=-trending')->assertOk()->assertJsonCount(2, 'data');
    Saloon::assertSentCount(1);

    getJson('/api/v1/anilist-anime?sort=-score')->assertOk();
    Saloon::assertSentCount(2);
});

test('a failed page is not cached', function () {
    actingAsAdmin();
    Saloon::fake(['anilist.test/*' => saloonSequence([MockResponse::make('error code: 502', 502), MockResponse::make(aniListAnswer())])]);

    getJson('/api/v1/anilist-anime?sort=-trending')->assertStatus(502);
    getJson('/api/v1/anilist-anime?sort=-trending')->assertOk()->assertJsonCount(2, 'data');
});

test('AniList anime validate their query', function (string $query, string $field) {
    actingAsAdmin();

    getJson("/api/v1/anilist-anime?{$query}")->assertUnprocessable()->assertJsonValidationErrors([$field]);
    Saloon::assertNothingSent();
})->with([
    'unknown sort' => ['sort=-newest', 'sort'],
    'unknown season' => ['filter[season]=monsoon&filter[season_year]=2026', 'filter.season'],
    'a season without a year' => ['filter[season]=fall', 'filter.season_year'],
    'a year that is not one' => ['filter[season_year]=twenty', 'filter.season_year'],
    'unknown genre' => ['filter[genres][]=Hentai', 'filter.genres.0'],
    'unknown excluded genre' => ['filter[exclude_genres][]=Isekai', 'filter.exclude_genres.0'],
    'a start year out of range' => ['filter[min_start_year]=1800', 'filter.min_start_year'],
    'a too long search' => ['filter[search]='.str_repeat('a', 101), 'filter.search'],
    'page zero' => ['page[number]=0', 'page.number'],
]);
