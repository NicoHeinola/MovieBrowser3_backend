<?php

use App\Models\User\User;
use App\Services\PirateBay\Requests\GetTopTorrentsRequest;
use App\Services\PirateBay\Requests\SearchTorrentsRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config([
        'piratebay.api_url' => 'https://apibay.test',
        'piratebay.site_url' => 'https://piratebay.test',
        'piratebay.trackers' => ['udp://tracker.one.test:1337/announce', 'udp://tracker.two.test:80'],
        'cinemeta.imdb_url' => 'https://imdb.test',
    ]);
});

/**
 * A saved Pirate Bay answer, optionally changed before it's sent.
 *
 * @param  string  $name  `search` (three results with every value a string: two TV, one movie) or `top` (the top
 *                        list, with numbers: two movies and one TV)
 * @param  callable(list<array<string, mixed>>): list<array<string, mixed>>|null  $change
 * @return list<array<string, mixed>>
 */
function pirateBayAnswer(string $name, ?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path("tests/Fixtures/piratebay/{$name}.json")), true);

    return $change !== null ? $change($answer) : $answer;
}

/** Every video category, the ones a search asks for when no kind is picked */
const PIRATEBAY_VIDEO_CATEGORIES = '201,202,207,209,210,211,205,208,212,203,204,206,299';

test('Pirate Bay torrent search requires an admin', function () {
    getJson('/api/v1/piratebay-torrents')->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test-token')->plainTextToken);

    getJson('/api/v1/piratebay-torrents')->assertForbidden();
    Saloon::assertNothingSent();
});

test('an admin gets the matching torrents, the most seeded first', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search'))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=frieren')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.*.id', ['75005578', '82059058', '82431804'])
        ->assertJsonPath('data.1', [
            'id' => '82059058',
            'title' => 'Frieren Beyond Journeys End S01 Season 1 1080p WEBRip Dual Audio 10bits x265-R',
            'size_bytes' => 6753086437,
            'uploaded_at' => '2026-02-07T08:02:54.000000Z',
            'seeders' => 379,
            'leechers' => 122,
            'file_count' => 28,
            'uploader' => 'RaptaGzus',
            'uploader_status' => 'vip',
            'kind' => 'tv',
            'imdb_id' => 'tt22248376',
            'magnet_url' => 'magnet:?xt=urn:btih:fd41effc804fb49ae2e25150e0e1ed8b393d6d10'
                .'&dn=Frieren%20Beyond%20Journeys%20End%20S01%20Season%201%201080p%20WEBRip%20Dual%20Audio%2010bits%20x265-R'
                .'&tr=udp%3A%2F%2Ftracker.one.test%3A1337%2Fannounce&tr=udp%3A%2F%2Ftracker.two.test%3A80',
            'torrent_url' => null,
            'view_url' => 'https://piratebay.test/description.php?id=82059058',
            'media_url' => 'https://imdb.test/title/tt22248376/',
        ])
        ->assertJsonPath('data.0.kind', 'movie')
        // An empty IMDb id is no IMDb id
        ->assertJsonPath('data.2.imdb_id', null)
        ->assertJsonPath('data.2.media_url', null)
        ->assertJsonMissingPath('meta');

    expect(saloonSentUrls())->toBe(['https://apibay.test/q.php?q=frieren&cat='.rawurlencode(PIRATEBAY_VIDEO_CATEGORIES)]);
});

test('the picked kinds reach the site as its categories', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search'))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=dune&filter[kinds][]=movie&filter[kinds][]=other_video')->assertOk();

    expect(saloonSent(SearchTorrentsRequest::class)->sole()['request']->query()->get('cat'))->toBe('201,202,207,209,210,211,203,204,206,299');
});

test('results of kinds that were not picked are left out', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search'))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=dune&filter[kinds][]=movie')
        ->assertOk()
        ->assertJsonPath('data.*.id', ['75005578']);
});

test('an empty search lists the top videos of the picked kinds', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('top'))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=%20&filter[kinds][]=tv')
        ->assertOk()
        ->assertJsonPath('data.*.id', ['85244152'])
        // The top list sends numbers instead of strings
        ->assertJsonPath('data.0.file_count', 0)
        ->assertJsonPath('data.0.imdb_id', 'tt33043892');

    expect(saloonSentUrls())->toBe(['https://apibay.test/precompiled/data_top100_200.json']);
});

test('a top-list result without an IMDb id has none', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('top'))]);

    // The top list sends a missing IMDb id as null, a search as an empty string
    getJson('/api/v1/piratebay-torrents?filter[kinds][]=movie')
        ->assertOk()
        ->assertJsonPath('data.*.id', ['85143823', '83082043'])
        ->assertJsonPath('data.*.imdb_id', ['tt45368240', null]);
});

test('the results come back in the asked sort', function (string $sort, array $ids) {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search'))]);

    getJson("/api/v1/piratebay-torrents?filter[search]=frieren&sort={$sort}")
        ->assertOk()
        ->assertJsonPath('data.*.id', $ids);
})->with([
    ['seeders', ['82431804', '82059058', '75005578']],
    ['-size', ['82059058', '75005578', '82431804']],
    ['size', ['82431804', '75005578', '82059058']],
    ['-date', ['82431804', '82059058', '75005578']],
    ['date', ['75005578', '82059058', '82431804']],
    ['-leechers', ['75005578', '82059058', '82431804']],
]);

test('the trusted filter leaves out uploads of plain members', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search', function (array $answer): array {
        $answer[0]['status'] = 'member';
        $answer[1]['status'] = 'trusted';
        $answer[2]['status'] = 'moderator';

        return $answer;
    }))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=frieren&filter[trusted]=true')
        ->assertOk()
        ->assertJsonPath('data.*.id', ['75005578', '82431804']);

    getJson('/api/v1/piratebay-torrents?filter[search]=frieren&filter[trusted]=false')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

test('anonymous uploads and unknown statuses come back empty', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search', function (array $answer): array {
        $answer[0]['username'] = 'Anonymous';
        $answer[1]['username'] = '';
        $answer[2]['status'] = 'pirate-king';

        return $answer;
    }))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=frieren&sort=-date')
        ->assertOk()
        ->assertJsonPath('data.*.uploader', [null, null, 'vtwin88cube'])
        ->assertJsonPath('data.2.uploader_status', null);
});

test('no results is an empty list', function () {
    actingAsAdmin();
    // The site's own answer when nothing matches: one placeholder row
    Saloon::fake(['apibay.test/*' => MockResponse::make([[
        'id' => '0',
        'name' => 'No results returned',
        'info_hash' => '0000000000000000000000000000000000000000',
        'leechers' => '0',
        'seeders' => '0',
        'num_files' => '0',
        'size' => '0',
        'username' => '',
        'added' => '0',
        'status' => 'member',
        'category' => '0',
        'imdb' => '',
        'total_found' => '1',
    ]])]);

    getJson('/api/v1/piratebay-torrents?filter[search]=nothing like this')->assertOk()->assertExactJson(['data' => []]);
});

test('when the site can not answer the search is unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => $answer()]);

    getJson('/api/v1/piratebay-torrents?filter[search]=frieren')
        ->assertStatus(502)
        ->assertExactJson(['code' => 'torrent_site_unavailable', 'params' => ['site' => 'piratebay']]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'bot check' => fn () => fn () => MockResponse::make('<html>Just a moment...</html>'),
    'not a list' => fn () => fn () => MockResponse::make(['error' => 'busy']),
]);

test('a repeated search is answered from the cache, and another one asks the site', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => MockResponse::make(pirateBayAnswer('search'))]);

    getJson('/api/v1/piratebay-torrents?filter[search]=frieren')->assertOk();
    // Sorting and filtering again reuse the answer
    getJson('/api/v1/piratebay-torrents?filter[search]=frieren&sort=size&filter[trusted]=true')->assertOk()->assertJsonCount(3, 'data');
    Saloon::assertSentCount(1);

    getJson('/api/v1/piratebay-torrents?filter[search]=dune')->assertOk();
    Saloon::assertSentCount(2);
});

test('a failed search is not cached', function () {
    actingAsAdmin();
    Saloon::fake(['apibay.test/*' => saloonSequence([MockResponse::make('error code: 502', 502), MockResponse::make(pirateBayAnswer('top'))])]);

    getJson('/api/v1/piratebay-torrents')->assertStatus(502);
    getJson('/api/v1/piratebay-torrents')->assertOk()->assertJsonCount(3, 'data');
    expect(saloonSent(GetTopTorrentsRequest::class))->toHaveCount(2);
});

test('Pirate Bay torrent search validates its query', function (string $query, string $field) {
    actingAsAdmin();

    getJson("/api/v1/piratebay-torrents?{$query}")->assertUnprocessable()->assertJsonValidationErrors([$field]);
    Saloon::assertNothingSent();
})->with([
    'unknown sort' => ['sort=-title', 'sort'],
    'search too long' => ['filter[search]='.str_repeat('a', 256), 'filter.search'],
    'unknown kind' => ['filter[kinds][]=music', 'filter.kinds.0'],
    'trusted not true or false' => ['filter[trusted]=1', 'filter.trusted'],
]);
