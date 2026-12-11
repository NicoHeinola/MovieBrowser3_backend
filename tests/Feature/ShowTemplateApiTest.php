<?php

use App\Models\Tag\Tag;
use App\Models\User\User;
use App\Services\AniList\Requests\GetAnimeRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

beforeEach(function () {
    Saloon::fake([]);
    config([
        'nekobt.base_url' => 'https://nekobt.test',
        'mal.base_url' => 'https://mal.test',
        'cinemeta.api_url' => 'https://cinemeta.test',
        'cinemeta.imdb_url' => 'https://www.imdb.test',
        'anilist.api_url' => 'https://graphql.anilist.test',
        'anilist.base_url' => 'https://anilist.test',
    ]);
});

/**
 * A saved nekoBT media answer, optionally changed before it's sent.
 *
 * @param  string  $kind  `series` (Saga of Tanya the Evil, with specials) or `movie`
 * @param  callable(array<string, mixed>): array<string, mixed>|null  $change
 * @return array<string, mixed>
 */
function nekoBtMediaAnswer(string $kind, ?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path("tests/Fixtures/nekobt/media-{$kind}.json")), true);

    return $change !== null ? $change($answer) : $answer;
}

/**
 * A saved, trimmed MyAnimeList anime page, optionally changed before it's sent.
 *
 * @param  int  $id  `16498` (Shingeki no Kyojin: English title and synonyms) or `50265` (Spy x Family: neither)
 * @param  callable(string): string|null  $change
 */
function malAnimePage(int $id, ?callable $change = null): string
{
    $page = file_get_contents(base_path("tests/Fixtures/mal/anime-{$id}.html"));

    return $change !== null ? $change($page) : $page;
}

/**
 * A saved Cinemeta answer, optionally changed before it's sent.
 *
 * @param  string  $type  `series` (Breaking Bad) or `movie` (The Matrix, with several trailers)
 * @param  callable(array<string, mixed>): array<string, mixed>|null  $change
 * @return array<string, mixed>
 */
function cinemetaAnswer(string $type, ?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path("tests/Fixtures/cinemeta/{$type}.json")), true);

    return $change !== null ? $change($answer) : $answer;
}

/**
 * A saved AniList answer for Attack on Titan, optionally changed before it's sent.
 *
 * @param  callable(array<string, mixed>): array<string, mixed>|null  $change
 * @return array<string, mixed>
 */
function aniListAnimeAnswer(?callable $change = null): array
{
    $answer = json_decode(file_get_contents(base_path('tests/Fixtures/anilist/anime-16498.json')), true);

    return $change !== null ? $change($answer) : $answer;
}

function showTemplateUrl(string $url): string
{
    return '/api/v1/show-template?'.http_build_query(['url' => $url]);
}

test('show templates require an admin', function () {
    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))->assertUnauthorized();

    withToken(User::factory()->create()->createToken('test-token')->plainTextToken);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))->assertForbidden();
    Saloon::assertNothingSent();
});

test('a nekoBT series page becomes a show template', function () {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/api/v1/media/s1453' => MockResponse::make(nekoBtMediaAnswer('series'))]);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))
        ->assertOk()
        ->assertJsonPath('source_url', 'https://nekobt.test/media/s1453')
        // The English title first, then romaji and the alternate titles, each once
        ->assertJsonPath('titles', ['Saga of Tanya the Evil', 'Youjo Senki', 'Youjo Senki S2', 'Youjo Senki II'])
        ->assertJsonPath('description', fn (string $description): bool => str_starts_with($description, 'The novel series centers'))
        ->assertJsonPath('banner_url', 'https://s4.anilist.co/file/anilistcdn/media/anime/banner/21613-FGAqKSTvfxuA.png')
        ->assertJsonPath('card_image_url', 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx21613-qT3NiwYP5dYc.png')
        ->assertJsonPath('preview_url', null)
        ->assertJsonMissingPath('entries');
});

test('a nekoBT movie page becomes a show template too, keeping only Latin-script titles', function () {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/api/v1/media/m134' => MockResponse::make(nekoBtMediaAnswer('movie'))]);

    getJson(showTemplateUrl('https://nekobt.test/media/m134?ref=search'))
        ->assertOk()
        ->assertJsonPath('titles', [
            'Saga of Tanya the Evil - the Movie -',
            'Youjo Senki Movie',
            'Gekijouban Youjo Senki',
            'Yōjo Senki Movie',
            'Saga of Tanya the Evil: La película',
        ]);
});

test('genres match categories by name, ignoring case, and the rest are listed', function () {
    actingAsAdmin();
    $action = Tag::factory()->show()->create(['name' => 'action']);
    $scienceFiction = Tag::factory()->show()->create(['name' => 'sci-fi']);
    Tag::factory()->show()->create(['name' => 'Romance']);
    // Only categories match: a link tag with a genre's name is no category
    Tag::factory()->showEntryLink()->create(['name' => 'Fantasy']);
    Saloon::fake(['nekobt.test/*' => MockResponse::make(nekoBtMediaAnswer('series', function (array $answer): array {
        $answer['data']['genres'] = ['Action', 'Sci-Fi', 'Fantasy'];

        return $answer;
    }))]);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))
        ->assertOk()
        ->assertJsonPath('tags.*.id', [$action->id, $scienceFiction->id])
        ->assertJsonPath('unmatched_genres', ['Fantasy']);
});

test('missing images and descriptions fall back, then stay empty', function () {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/*' => MockResponse::make(nekoBtMediaAnswer('series', function (array $answer): array {
        unset($answer['data']['anilist']);
        $answer['data']['overview'] = null;

        return $answer;
    }))]);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))
        ->assertOk()
        // nekoBT's own image is a poster, so it can stand in for the card
        ->assertJsonPath('card_image_url', 'https://artworks.thetvdb.com/banners/v4/series/315500/posters/60d1cf343f374.jpg')
        ->assertJsonPath('banner_url', null)
        ->assertJsonPath('description', null)
        ->assertJsonPath('titles', ['Saga of Tanya the Evil', 'Youjo Senki', 'Youjo Senki S2', 'Youjo Senki II']);
});

test('without an overview, AniList\'s HTML description becomes plain text', function () {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/*' => MockResponse::make(nekoBtMediaAnswer('series', function (array $answer): array {
        $answer['data']['overview'] = '';
        $answer['data']['anilist']['primary']['description'] = '<i>Tanya</i> &amp; her battalion<br>fight on.';

        return $answer;
    }))]);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))
        ->assertOk()
        ->assertJsonPath('description', "Tanya & her battalion\nfight on.");
});

test('a show with no title in Latin script keeps its main title', function () {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/*' => MockResponse::make(nekoBtMediaAnswer('series', function (array $answer): array {
        $answer['data']['title'] = '幼女戦記';
        $answer['data']['alternate_titles'] = ['Колдунья в погонах'];
        unset($answer['data']['anilist']);

        return $answer;
    }))]);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))->assertOk()->assertJsonPath('titles', ['幼女戦記']);
});

test('a link no source reads is turned away', function (string $url, string $code) {
    actingAsAdmin();

    getJson(showTemplateUrl($url))
        ->assertUnprocessable()
        ->assertJsonPath('errors.url.0.code', $code);
    Saloon::assertNothingSent();
})->with([
    'another site' => ['https://kitsu.app/anime/attack-on-titan', 'unsupported_show_template_url'],
    'a nekoBT torrent page' => ['https://nekobt.test/torrents/7338487288586', 'unsupported_show_template_url'],
    'not a link' => ['nekobt media s1453', 'url'],
]);

test('a request without a link is turned away', function () {
    actingAsAdmin();

    getJson('/api/v1/show-template')->assertUnprocessable()->assertJsonValidationErrors(['url']);
});

test('a media page nekoBT does not have is not found', function () {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/*' => MockResponse::make(['error' => true, 'message' => 'Media not found.'], 404)]);

    getJson(showTemplateUrl('https://nekobt.test/media/s99999999'))
        ->assertNotFound()
        ->assertExactJson(['code' => 'show_template_not_found', 'params' => []]);
});

test('when nekoBT can not answer the template is unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['nekobt.test/*' => $answer()]);

    getJson(showTemplateUrl('https://nekobt.test/media/s1453'))
        ->assertStatus(502)
        ->assertExactJson(['code' => 'show_template_unavailable', 'params' => []]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'error answer' => fn () => fn () => MockResponse::make(['error' => true, 'message' => 'Something broke.'], 400),
    'unexpected answer' => fn () => fn () => MockResponse::make('<html>Just a moment...</html>'),
]);

test('a MAL anime page becomes a show template', function () {
    actingAsAdmin();
    $action = Tag::factory()->show()->create(['name' => 'Action']);
    Saloon::fake(['mal.test/anime/16498' => MockResponse::make(malAnimePage(16498))]);

    getJson(showTemplateUrl('https://mal.test/anime/16498/Shingeki_no_Kyojin'))
        ->assertOk()
        ->assertJsonPath('source_url', 'https://mal.test/anime/16498/Shingeki_no_Kyojin')
        // The page's title, English and the synonyms; the Japanese one isn't in Latin script
        ->assertJsonPath('titles', ['Shingeki no Kyojin', 'Attack on Titan', 'AoT', 'SnK'])
        ->assertJsonPath('description', fn (string $description): bool => str_starts_with($description, 'Centuries ago, mankind was slaughtered')
            && str_ends_with($description, 'before the last walls are breached.')
            && !str_contains($description, 'MAL Rewrite')
            // The fixture's indentation is source formatting, not text
            && !str_contains($description, '  '))
        ->assertJsonPath('banner_url', null)
        ->assertJsonPath('card_image_url', 'https://cdn.myanimelist.net/images/anime/10/47347l.jpg')
        ->assertJsonPath('preview_url', null)
        ->assertJsonPath('tags.0.id', $action->id)
        // Genres, themes and the demographic
        ->assertJsonPath('unmatched_genres', ['Award Winning', 'Drama', 'Suspense', 'Gore', 'Military', 'Survival', 'Shounen']);
});

test('a MAL anime page without an English title or synonyms keeps its own title, and a Japanese one in Latin script', function () {
    actingAsAdmin();
    Saloon::fake(['mal.test/anime/50265' => MockResponse::make(malAnimePage(50265))]);

    getJson(showTemplateUrl('https://www.mal.test/anime/50265'))
        ->assertOk()
        ->assertJsonPath('titles', ['Spy x Family', 'SPY×FAMILY'])
        ->assertJsonPath('card_image_url', 'https://cdn.myanimelist.net/images/anime/1441/122795l.jpg');
});

test('a MAL synopsis keeps its paragraphs, and a missing one stays empty', function () {
    actingAsAdmin();
    Saloon::fake(['mal.test/anime/50265' => saloonSequence([
        MockResponse::make(malAnimePage(50265, fn (string $page): string => preg_replace(
            '#<p itemprop="description">.*?</p>#s',
            "<p itemprop=\"description\">First part.<br />\n<br />\nSecond &amp; last part.<br />\n<br />\n(Source: Somewhere)</p>",
            $page,
        ))),
        MockResponse::make(malAnimePage(50265, fn (string $page): string => preg_replace(
            '#<p itemprop="description">.*?</p>#s',
            '<p itemprop="description">No synopsis information has been added to this title.</p>',
            $page,
        ))),
    ])]);

    getJson(showTemplateUrl('https://mal.test/anime/50265'))
        ->assertOk()
        ->assertJsonPath('description', "First part.\n\nSecond & last part.\n\n(Source: Somewhere)");
    getJson(showTemplateUrl('https://mal.test/anime/50265'))->assertOk()->assertJsonPath('description', null);
});

test('links MAL does not read as an anime page are turned away', function (string $url) {
    actingAsAdmin();

    getJson(showTemplateUrl($url))
        ->assertUnprocessable()
        ->assertJsonPath('errors.url.0.code', 'unsupported_show_template_url');
    Saloon::assertNothingSent();
})->with([
    'a manga page' => ['https://mal.test/manga/23390/Shingeki_no_Kyojin'],
    'the search page' => ['https://mal.test/search/all?q=spy'],
    'an anime without an id' => ['https://mal.test/anime/season'],
]);

test('an anime page MAL does not have is not found', function () {
    actingAsAdmin();
    Saloon::fake(['mal.test/*' => MockResponse::make('<html>404</html>', 404)]);

    getJson(showTemplateUrl('https://mal.test/anime/99999999'))
        ->assertNotFound()
        ->assertExactJson(['code' => 'show_template_not_found', 'params' => []]);
});

test('when MAL can not answer the template is unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['mal.test/*' => $answer()]);

    getJson(showTemplateUrl('https://mal.test/anime/16498'))
        ->assertStatus(502)
        ->assertExactJson(['code' => 'show_template_unavailable', 'params' => []]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'a page without a title' => fn () => fn () => MockResponse::make('<html><body>Just a moment...</body></html>'),
]);

test('an IMDb series page becomes a show template', function () {
    actingAsAdmin();
    $drama = Tag::factory()->show()->create(['name' => 'Drama']);
    Saloon::fake(['cinemeta.test/meta/series/tt0903747.json' => MockResponse::make(cinemetaAnswer('series'))]);

    getJson(showTemplateUrl('https://www.imdb.test/title/tt0903747/'))
        ->assertOk()
        ->assertJsonPath('source_url', 'https://www.imdb.test/title/tt0903747/')
        ->assertJsonPath('titles', ['Breaking Bad'])
        ->assertJsonPath('description', fn (string $description): bool => str_starts_with($description, 'A chemistry teacher'))
        ->assertJsonPath('banner_url', 'https://images.metahub.space/background/medium/tt0903747/img')
        ->assertJsonPath('card_image_url', 'https://images.metahub.space/poster/small/tt0903747/img')
        ->assertJsonPath('preview_url', 'https://www.youtube.com/watch?v=VFkjBy2b50Q')
        ->assertJsonPath('tags.0.id', $drama->id)
        ->assertJsonPath('unmatched_genres', ['Crime', 'Thriller']);

    // A series is found by the first request
    expect(saloonSentUrls())->toBe(['https://cinemeta.test/meta/series/tt0903747.json']);
});

test('an IMDb movie page becomes a show template after the series request finds nothing', function () {
    actingAsAdmin();
    Saloon::fake([
        'cinemeta.test/meta/series/*' => MockResponse::make('{}'),
        'cinemeta.test/meta/movie/tt0133093.json' => MockResponse::make(cinemetaAnswer('movie')),
    ]);

    getJson(showTemplateUrl('https://www.imdb.test/title/tt0133093/'))
        ->assertOk()
        ->assertJsonPath('titles', ['The Matrix'])
        // The first of several trailers
        ->assertJsonPath('preview_url', 'https://www.youtube.com/watch?v=FVI84Dfx2-I')
        ->assertJsonPath('unmatched_genres', ['Action', 'Sci-Fi']);

    expect(saloonSentUrls())->toBe([
        'https://cinemeta.test/meta/series/tt0133093.json',
        'https://cinemeta.test/meta/movie/tt0133093.json',
    ]);
});

test('a title without a description, images, genres or trailers keeps those empty', function () {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/meta/series/*' => MockResponse::make(cinemetaAnswer('series', fn (array $answer): array => [
        'meta' => ['id' => 'tt0903747', 'type' => 'series', 'name' => 'Breaking Bad'],
    ]))]);

    getJson(showTemplateUrl('https://www.imdb.test/title/tt0903747/'))
        ->assertOk()
        ->assertJsonPath('description', null)
        ->assertJsonPath('banner_url', null)
        ->assertJsonPath('card_image_url', null)
        ->assertJsonPath('preview_url', null)
        ->assertJsonPath('unmatched_genres', []);
});

test('IMDb title links are read with or without www, from the phone site and with a query', function (string $url) {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/meta/series/tt0903747.json' => MockResponse::make(cinemetaAnswer('series'))]);

    getJson(showTemplateUrl($url))->assertOk()->assertJsonPath('titles', ['Breaking Bad']);
})->with([
    'www' => ['https://www.imdb.test/title/tt0903747/'],
    'without www or slash' => ['https://imdb.test/title/tt0903747'],
    'the phone site' => ['https://m.imdb.test/title/tt0903747/'],
    'a query and a sub page' => ['https://www.imdb.test/title/tt0903747/episodes/?ref_=tt_ov'],
]);

test('IMDb links that are not a title page are turned away', function (string $url) {
    actingAsAdmin();

    getJson(showTemplateUrl($url))
        ->assertUnprocessable()
        ->assertJsonPath('errors.url.0.code', 'unsupported_show_template_url');
    Saloon::assertNothingSent();
})->with([
    'a person' => ['https://www.imdb.test/name/nm0186505/'],
    'a title without an id' => ['https://www.imdb.test/title/'],
    'an id with more after it' => ['https://www.imdb.test/title/tt0903747x/'],
]);

test('a title Cinemeta does not have is not found', function () {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => MockResponse::make('<pre>Cannot GET /movie/tt9999999999.json</pre>', 404)]);

    getJson(showTemplateUrl('https://www.imdb.test/title/tt9999999999/'))
        ->assertNotFound()
        ->assertExactJson(['code' => 'show_template_not_found', 'params' => []]);
    expect(saloonSentUrls())->toHaveCount(2);
});

test('when Cinemeta can not answer the template is unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['cinemeta.test/*' => $answer()]);

    getJson(showTemplateUrl('https://www.imdb.test/title/tt0903747/'))
        ->assertStatus(502)
        ->assertExactJson(['code' => 'show_template_unavailable', 'params' => []]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'unexpected answer' => fn () => fn () => MockResponse::make('<html>Just a moment...</html>'),
]);

test('an AniList anime page becomes a show template', function () {
    actingAsAdmin();
    $action = Tag::factory()->show()->create(['name' => 'Action']);
    Saloon::fake(['graphql.anilist.test/*' => MockResponse::make(aniListAnimeAnswer())]);

    getJson(showTemplateUrl('https://anilist.test/anime/16498/Shingeki-no-Kyojin/'))
        ->assertOk()
        ->assertJsonPath('source_url', 'https://anilist.test/anime/16498/Shingeki-no-Kyojin/')
        // English, romanized and the other names; the ones not in Latin script, such as the Japanese one, go
        ->assertJsonPath('titles', [
            'Attack on Titan', 'Shingeki no Kyojin', 'SnK', 'AoT', 'Ataque a los Titanes', 'Ataque dos Titãs',
            "L'Attacco dei Giganti", 'L’Attaque des Titans', 'Ataque de Titãs', 'Atak Tytanów', 'Đại Chiến Titan',
        ])
        ->assertJsonPath('description', fn (string $description): bool => str_starts_with($description, 'Several hundred years ago')
            && str_contains($description, "the biggest of titans.\n\nFlash forward")
            && str_ends_with($description, "\n\n(Source: MangaHelpers)"))
        ->assertJsonPath('banner_url', 'https://s4.anilist.co/file/anilistcdn/media/anime/banner/16498-8jpFCOcDmneX.jpg')
        ->assertJsonPath('card_image_url', 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx16498-buvcRTBx4NSm.jpg')
        // AniList sends this trailer id with a tab at its end
        ->assertJsonPath('preview_url', 'https://www.youtube.com/watch?v=LHtdKWJdif4')
        ->assertJsonPath('tags.0.id', $action->id)
        ->assertJsonPath('unmatched_genres', ['Drama', 'Fantasy', 'Mystery']);

    expect(saloonSent(GetAnimeRequest::class)->sole()['fields']['variables'])->toBe(['id' => 16498]);
});

test('AniList anime links are read with or without www, a name and a query', function (string $url) {
    actingAsAdmin();
    Saloon::fake(['graphql.anilist.test/*' => MockResponse::make(aniListAnimeAnswer())]);

    getJson(showTemplateUrl($url))->assertOk()->assertJsonPath('titles.0', 'Attack on Titan');
})->with([
    'only the id' => ['https://anilist.test/anime/16498'],
    'with www and a name' => ['http://www.anilist.test/anime/16498/Shingeki-no-Kyojin'],
    'with a query' => ['https://anilist.test/anime/16498/?tab=characters'],
]);

test('links AniList does not read as an anime page are turned away', function (string $url) {
    actingAsAdmin();

    getJson(showTemplateUrl($url))
        ->assertUnprocessable()
        ->assertJsonPath('errors.url.0.code', 'unsupported_show_template_url');
    Saloon::assertNothingSent();
})->with([
    'a manga page' => ['https://anilist.test/manga/53390/Shingeki-no-Kyojin'],
    'the search page' => ['https://anilist.test/search/anime?search=titan'],
    'an anime without an id' => ['https://anilist.test/anime/'],
]);

test('an anime AniList does not have is not found', function () {
    actingAsAdmin();
    Saloon::fake(['graphql.anilist.test/*' => MockResponse::make(['errors' => [['message' => 'Not Found.', 'status' => 404]], 'data' => ['Media' => null]], 404)]);

    getJson(showTemplateUrl('https://anilist.test/anime/999999999'))
        ->assertNotFound()
        ->assertExactJson(['code' => 'show_template_not_found', 'params' => []]);
});

test('when AniList can not answer the template is unavailable', function (callable $answer) {
    actingAsAdmin();
    Saloon::fake(['graphql.anilist.test/*' => $answer()]);

    getJson(showTemplateUrl('https://anilist.test/anime/16498'))
        ->assertStatus(502)
        ->assertExactJson(['code' => 'show_template_unavailable', 'params' => []]);
})->with([
    'no connection' => fn () => fn () => saloonConnectionRefused(),
    'server error' => fn () => fn () => MockResponse::make('error code: 502', 502),
    'too many requests' => fn () => fn () => MockResponse::make(['errors' => [['message' => 'Too Many Requests.', 'status' => 429]], 'data' => null], 429),
]);
