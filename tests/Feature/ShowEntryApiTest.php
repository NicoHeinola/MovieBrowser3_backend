<?php

use App\Actions\ShowEntry\UpdateShowEntryAction;
use App\Dtos\ShowEntry\UpdateShowEntryData;
use App\Enums\ShowEntryType;
use App\Models\Episode\Episode;
use App\Models\Setting\Setting;
use App\Models\Show\Show;
use App\Models\ShowEntry\ShowEntry;
use App\Models\ShowEntryLink\ShowEntryLink;
use App\Models\Tag\Tag;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

test('show entry read endpoints require authentication', function () {
    global $videoBaseFolder;
    $show = Show::factory()->create();

    getJson("/api/v1/shows/{$show->id}/entries")->assertUnauthorized();
});

test('show entry write endpoints require admin', function () {
    global $videoBaseFolder;
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    withToken($token);

    $show = Show::factory()->create();

    postJson("/api/v1/shows/{$show->id}/entries", [])
        ->assertForbidden();
});

test('authenticated users can list show entries', function () {
    global $videoBaseFolder;
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    withToken($token);

    $show = Show::factory()->create();
    ShowEntry::factory()->for($show)->create(['name' => 'Season 1', 'type' => ShowEntryType::Season, 'sort_order' => 1]);
    ShowEntry::factory()->for($show)->tvSpecial()->create(['sort_order' => 2]);

    getJson("/api/v1/shows/{$show->id}/entries")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('authenticated users can view a single entry', function () {
    global $videoBaseFolder;
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    withToken($token);

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create([
        'name' => 'Season 1: Stone Wars',
        'type' => ShowEntryType::Season,
    ]);

    getJson("/api/v1/entries/{$entry->id}")
        ->assertOk()
        ->assertJsonPath('id', $entry->id)
        ->assertJsonPath('name', 'Season 1: Stone Wars')
        ->assertJsonPath('type', 'season');
});

test('an admin can create a show entry', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    $show = Show::factory()->create();

    $response = postJson("/api/v1/shows/{$show->id}/entries", [
        'type' => 'season',
        'name' => 'Season 1',
        'sort_order' => 1,
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('name', 'Season 1')
        ->assertJsonPath('type', 'season')
        ->assertJsonPath('show_id', $show->id)
        ->assertJsonPath('sort_order', 1);

    assertDatabaseHas('show_entries', [
        'show_id' => $show->id,
        'type' => 'season',
        'name' => 'Season 1',
        'sort_order' => 1,
    ]);
});

test('an admin can update a show entry', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create([
        'name' => 'Season 1',
        'type' => ShowEntryType::Season,
    ]);

    patchJson("/api/v1/entries/{$entry->id}", [
        'name' => 'Season 1: Stone Wars',
        'sort_order' => 5,
    ])
        ->assertOk()
        ->assertJsonPath('name', 'Season 1: Stone Wars')
        ->assertJsonPath('type', 'season')
        ->assertJsonPath('sort_order', 5);

    assertDatabaseHas('show_entries', [
        'id' => $entry->id,
        'name' => 'Season 1: Stone Wars',
        'sort_order' => 5,
    ]);
});

test('renaming a show entry moves its episode files', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    Setting::query()->whereKey('video_base_folder')->update(['value' => $videoBaseFolder]);

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create(['name' => 'Season 1']);
    $episode = Episode::factory()->for($entry, 'entry')->create([
        'name' => 'Episode 1',
        'filename' => 'episode_1.mkv',
    ]);

    $oldPath = "$videoBaseFolder/{$show->id}_{$show->id}/{$entry->id}_Season 1/{$episode->id}_Episode 1.mkv";
    $newPath = "$videoBaseFolder/{$show->id}_{$show->id}/{$entry->id}_Season 1 Stone Wars/{$episode->id}_Episode 1.mkv";
    File::ensureDirectoryExists(dirname($oldPath));
    File::put($oldPath, 'video-bytes');

    patchJson("/api/v1/entries/{$entry->id}", [
        'name' => 'Season 1 Stone Wars',
    ])
        ->assertOk()
        ->assertJsonPath('name', 'Season 1 Stone Wars');

    expect(File::exists($oldPath))->toBeFalse();
    expect(File::exists($newPath))->toBeTrue();
});

test('an admin can delete a show entry', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create();

    deleteJson("/api/v1/entries/{$entry->id}")
        ->assertNoContent();

    assertDatabaseMissing('show_entries', ['id' => $entry->id]);
});

test('deleting a show entry cascades to its episodes', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    Setting::query()->whereKey('video_base_folder')->update(['value' => $videoBaseFolder]);

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create();
    $episodeOne = Episode::factory()->for($entry, 'entry')->create([
        'name' => 'Episode 1',
        'filename' => 'episode_1.mkv',
        'sequence_number' => 1,
    ]);
    $episodeTwo = Episode::factory()->for($entry, 'entry')->create([
        'name' => 'Episode 2',
        'filename' => 'episode_2.mkv',
        'sequence_number' => 2,
    ]);

    $pathOne = "$videoBaseFolder/{$show->id}_{$show->id}/{$entry->id}_{$entry->name}/{$episodeOne->id}_Episode 1.mkv";
    $pathTwo = "$videoBaseFolder/{$show->id}_{$show->id}/{$entry->id}_{$entry->name}/{$episodeTwo->id}_Episode 2.mkv";
    $episodeDirectoryOne = dirname($pathOne);
    $episodeDirectoryTwo = dirname($pathTwo);
    File::ensureDirectoryExists($episodeDirectoryOne);
    File::ensureDirectoryExists($episodeDirectoryTwo);
    File::put($pathOne, 'video-bytes-1');
    File::put($pathTwo, 'video-bytes-2');

    assertDatabaseCount('episodes', 2);

    deleteJson("/api/v1/entries/{$entry->id}")
        ->assertNoContent();

    assertDatabaseCount('episodes', 0);
    expect(File::exists($pathOne))->toBeFalse();
    expect(File::exists($pathTwo))->toBeFalse();
    expect(File::exists($episodeDirectoryOne))->toBeFalse();
    expect(File::exists($episodeDirectoryTwo))->toBeFalse();
});

test('creating a show entry validates type enum', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    $show = Show::factory()->create();

    postJson("/api/v1/shows/{$show->id}/entries", [
        'type' => 'invalid_type',
        'name' => 'Season 1',
        'sort_order' => 1,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);
});

test('creating a show entry requires name, type, and sort_order', function () {
    global $videoBaseFolder;
    actingAsAdmin();

    $show = Show::factory()->create();

    postJson("/api/v1/shows/{$show->id}/entries", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'name', 'sort_order']);
});

test('updating a show entry without renaming leaves episode files in place', function () {
    actingAsAdmin();
    $base = useTestVideoBaseFolder();

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create(['name' => 'Season 1', 'sort_order' => 1]);
    $episode = Episode::factory()->for($entry, 'entry')->create(['name' => 'Episode 1', 'filename' => 'ep1.mkv']);
    $path = putVideoFile("$base/{$show->id}_{$show->id}/{$entry->id}_Season 1/{$episode->id}_Episode 1.mkv");

    patchJson("/api/v1/entries/{$entry->id}", ['sort_order' => 9, 'type' => 'movie'])->assertOk();

    expect(File::exists($path))->toBeTrue();
});

test('renaming a show entry moves all of its episodes and leaves other entries alone', function () {
    actingAsAdmin();
    $base = useTestVideoBaseFolder();

    $show = Show::factory()->create();
    $entry = ShowEntry::factory()->for($show)->create(['name' => 'Season 1']);
    $otherEntry = ShowEntry::factory()->for($show)->create(['name' => 'Season 2']);
    $episodes = Episode::factory()->for($entry, 'entry')->count(3)->sequence(
        ['name' => 'Episode 1', 'filename' => 'ep1.mkv'],
        ['name' => 'Episode 2', 'filename' => 'ep2.mkv'],
        ['name' => 'Episode 3', 'filename' => ''],
    )->create();
    $otherEpisode = Episode::factory()->for($otherEntry, 'entry')->create(['name' => 'Episode 1', 'filename' => 'ep1.mkv']);
    putVideoFile("$base/{$show->id}_{$show->id}/{$entry->id}_Season 1/{$episodes[0]->id}_Episode 1.mkv", 'one');
    putVideoFile("$base/{$show->id}_{$show->id}/{$entry->id}_Season 1/{$episodes[1]->id}_Episode 2.mkv", 'two');
    $otherPath = putVideoFile("$base/{$show->id}_{$show->id}/{$otherEntry->id}_Season 2/{$otherEpisode->id}_Episode 1.mkv", 'other');

    patchJson("/api/v1/entries/{$entry->id}", ['name' => 'Part One'])->assertOk();

    $newDirectory = "$base/{$show->id}_{$show->id}/{$entry->id}_Part One";
    expect(File::get("$newDirectory/{$episodes[0]->id}_Episode 1.mkv"))->toBe('one');
    expect(File::get("$newDirectory/{$episodes[1]->id}_Episode 2.mkv"))->toBe('two');
    expect(File::isDirectory("$base/{$show->id}_{$show->id}/{$entry->id}_Season 1"))->toBeFalse();
    expect(File::get($otherPath))->toBe('other');
});

test('a rolled back entry rename moves every video back', function () {
    $base = useTestVideoBaseFolder();
    $entry = ShowEntry::factory()->create(['name' => 'Season 1']);
    $folder = "$base/{$entry->show_id}_{$entry->show_id}/{$entry->id}_Season 1";
    $episodes = Episode::factory()->for($entry, 'entry')->count(2)->sequence(['name' => 'One'], ['name' => 'Two'])->create(['filename' => 'ep.mkv']);
    $paths = $episodes->map(fn (Episode $episode): string => putVideoFile("$folder/{$episode->id}_{$episode->name}.mkv", $episode->name));

    expect(fn () => DB::transaction(function () use ($entry): void {
        UpdateShowEntryAction::run(UpdateShowEntryData::from(['show_entry' => $entry, 'name' => 'Renamed']));

        throw new RuntimeException('Simulated failure');
    }))->toThrow(RuntimeException::class, 'Simulated failure');

    expect(File::get($paths[0]))->toBe('One')
        ->and(File::get($paths[1]))->toBe('Two')
        ->and(File::isDirectory("$base/{$entry->show_id}_{$entry->show_id}/{$entry->id}_Renamed"))->toBeFalse()
        ->and($entry->fresh()->name)->toBe('Season 1');
});

test('an entry can hold links to outside pages, in order, and starts without any', function () {
    actingAsAdmin();
    $show = Show::factory()->create();
    $trailer = Tag::factory()->showEntryLink()->create(['name' => 'Trailer']);
    $mal = Tag::factory()->showEntryLink()->create(['name' => 'MyAnimeList']);

    $withoutLinks = postJson("/api/v1/shows/{$show->id}/entries", ['type' => 'season', 'name' => 'Season 1', 'sort_order' => 1])
        ->assertCreated()
        ->assertJsonPath('links', []);

    $withLinks = postJson("/api/v1/shows/{$show->id}/entries", [
        'type' => 'season',
        'name' => 'Season 2',
        'sort_order' => 2,
        'links' => [
            ['tag_ids' => [$trailer->id], 'url' => 'https://youtube.com/watch?v=abc'],
            ['tag_ids' => [$mal->id], 'url' => 'https://myanimelist.net/anime/25777'],
            ['tag_ids' => [$trailer->id], 'url' => 'https://youtube.com/watch?v=def'],
        ],
    ])
        ->assertCreated()
        ->assertJsonCount(3, 'links')
        ->assertJsonPath('links.0.tag_ids', [$trailer->id])
        ->assertJsonPath('links.0.tags', [['id' => $trailer->id, 'name' => 'Trailer', 'icon' => null]])
        ->assertJsonPath('links.0.url', 'https://youtube.com/watch?v=abc')
        ->assertJsonPath('links.1.tag_ids', [$mal->id])
        ->assertJsonPath('links.1.url', 'https://myanimelist.net/anime/25777')
        ->assertJsonPath('links.2.url', 'https://youtube.com/watch?v=def');

    getJson("/api/v1/entries/{$withoutLinks->json('id')}")->assertOk()->assertJsonPath('links', []);
    getJson("/api/v1/entries/{$withLinks->json('id')}")->assertOk()->assertJsonCount(3, 'links');
    getJson("/api/v1/shows/{$show->id}")->assertOk()->assertJsonPath('entries.1.links.0.tags.0.name', 'Trailer');
    getJson("/api/v1/shows/{$show->id}/entries")->assertOk()->assertJsonCount(3, 'data.1.links');
});

test('updating an entry replaces its links, and leaves them alone when left out', function () {
    actingAsAdmin();
    $entry = ShowEntry::factory()->create();
    $mal = Tag::factory()->showEntryLink()->create(['name' => 'MAL']);
    $aniList = Tag::factory()->showEntryLink()->create(['name' => 'AniList']);
    ShowEntryLink::factory()->for($entry, 'entry')->create(['url' => 'https://myanimelist.net/anime/16498', 'sort_order' => 0]);

    patchJson("/api/v1/entries/{$entry->id}", ['sort_order' => 7])
        ->assertOk()
        ->assertJsonCount(1, 'links')
        ->assertJsonPath('links.0.url', 'https://myanimelist.net/anime/16498');

    // The frontend sends saved links back as it got them, with their id
    patchJson("/api/v1/entries/{$entry->id}", ['links' => [
        ['tag_ids' => [$aniList->id], 'url' => 'https://anilist.co/anime/16498'],
        ['id' => 1, 'tag_ids' => [$mal->id], 'url' => 'https://myanimelist.net/anime/16498'],
    ]])
        ->assertOk()
        ->assertJsonCount(2, 'links')
        ->assertJsonPath('links.0.url', 'https://anilist.co/anime/16498')
        ->assertJsonPath('links.1.tags.0.name', 'MAL');

    // The old links' tags go with them, so the tag counts stay right
    assertDatabaseCount('taggables', 2);

    patchJson("/api/v1/entries/{$entry->id}", ['links' => []])->assertOk()->assertJsonPath('links', []);
    assertDatabaseCount('show_entry_links', 0);
    assertDatabaseCount('taggables', 0);
    assertDatabaseHas('tags', ['id' => $mal->id]);
});

test('deleting an entry deletes its links and takes their tags off', function () {
    actingAsAdmin();
    $entry = ShowEntry::factory()->create();
    $trailer = Tag::factory()->showEntryLink()->create();
    ShowEntryLink::factory()->for($entry, 'entry')->count(2)->create()->each(fn (ShowEntryLink $link) => $link->tags()->attach($trailer));

    deleteJson("/api/v1/entries/{$entry->id}")->assertNoContent();

    assertDatabaseCount('show_entry_links', 0);
    assertDatabaseCount('taggables', 0);
    assertDatabaseHas('tags', ['id' => $trailer->id]);
});

test('an entry link must be a web address with exactly one link tag', function (Closure $link, string $field) {
    actingAsAdmin();
    $entry = ShowEntry::factory()->create();
    $link = $link();

    patchJson("/api/v1/entries/{$entry->id}", ['links' => [$link]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'no link' => [fn (): array => ['tag_ids' => [Tag::factory()->showEntryLink()->create()->id]], 'links.0.url'],
    'no tag' => [fn (): array => ['url' => 'https://myanimelist.net'], 'links.0.tag_ids'],
    'an empty tag list' => [fn (): array => ['tag_ids' => [], 'url' => 'https://myanimelist.net'], 'links.0.tag_ids'],
    'not a link' => [fn (): array => ['url' => 'myanimelist anime 16498'], 'links.0.url'],
    'another scheme' => [fn (): array => ['url' => 'javascript:alert(1)'], 'links.0.url'],
    'too long' => [fn (): array => ['url' => 'https://myanimelist.net/'.str_repeat('a', 2048)], 'links.0.url'],
    'not text' => [fn (): array => ['url' => [1]], 'links.0.url'],
    'unknown tag' => [fn (): array => ['tag_ids' => [999], 'url' => 'https://myanimelist.net'], 'links.0.tag_ids.0'],
    'tag not an id' => [fn (): array => ['tag_ids' => ['Trailer'], 'url' => 'https://myanimelist.net'], 'links.0.tag_ids.0'],
    'tags not a list' => [fn (): array => ['tag_ids' => 5, 'url' => 'https://myanimelist.net'], 'links.0.tag_ids'],
    'a website tag' => [fn (): array => ['tag_ids' => [Tag::factory()->website()->create()->id], 'url' => 'https://myanimelist.net'], 'links.0.tag_ids.0'],
    'two tags' => [fn (): array => ['tag_ids' => Tag::factory()->showEntryLink()->count(2)->create()->modelKeys(), 'url' => 'https://myanimelist.net'], 'links.0.tag_ids'],
]);

test('an entry holds at most 20 links', function () {
    actingAsAdmin();
    $entry = ShowEntry::factory()->create();
    $links = array_map(fn (int $index): array => ['url' => "https://example.com/{$index}"], range(1, 21));

    patchJson("/api/v1/entries/{$entry->id}", ['links' => $links])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['links']);
});
