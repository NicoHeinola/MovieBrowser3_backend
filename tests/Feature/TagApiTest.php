<?php

use App\Models\Show\Show;
use App\Models\ShowEntryLink\ShowEntryLink;
use App\Models\ShowSection\ShowSection;
use App\Models\Tag\Tag;
use App\Models\User\User;
use App\Models\Website\Website;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

test('tag endpoints require authentication', function () {
    $tag = Tag::factory()->create();

    getJson('/api/v1/tags')->assertUnauthorized();
    getJson("/api/v1/tags/{$tag->id}")->assertUnauthorized();
    postJson('/api/v1/tags', ['type' => 'website', 'name' => 'tools'])->assertUnauthorized();
    patchJson("/api/v1/tags/{$tag->id}", ['name' => 'tools'])->assertUnauthorized();
    deleteJson("/api/v1/tags/{$tag->id}")->assertUnauthorized();
    postJson("/api/v1/tags/{$tag->id}/merge", ['into_tag_id' => 1])->assertUnauthorized();
});

test('every user reads the show tags, but only an admin reads other tags and writes them', function () {
    $user = User::factory()->create();
    withToken($user->createToken('test-token')->plainTextToken);

    $tag = Tag::factory()->show()->create();
    $websiteTag = Tag::factory()->website()->create();

    // Categories show in the show search and on Home. Websites and links are admin-only, and so are their tags
    getJson('/api/v1/tags?filter[type]=show')->assertOk()->assertJsonPath('data.*.id', [$tag->id]);
    getJson("/api/v1/tags/{$tag->id}")->assertOk();
    getJson('/api/v1/tags')->assertForbidden();
    getJson('/api/v1/tags?filter[type]=website')->assertForbidden();
    getJson("/api/v1/tags/{$websiteTag->id}")->assertForbidden();
    postJson('/api/v1/tags', ['type' => 'website', 'name' => 'tools'])->assertForbidden();
    patchJson("/api/v1/tags/{$tag->id}", ['name' => 'tools'])->assertForbidden();
    deleteJson("/api/v1/tags/{$tag->id}")->assertForbidden();
    postJson("/api/v1/tags/{$tag->id}/merge", ['into_tag_id' => 1])->assertForbidden();
});

test('the tag list refuses a type that is not a tag type', function () {
    actingAsAdmin();

    getJson('/api/v1/tags?filter[type]=movie')->assertUnprocessable()->assertJsonValidationErrors('filter.type');
    getJson('/api/v1/tags?filter[type][]=show')->assertUnprocessable()->assertJsonValidationErrors('filter.type');
});

test('an admin can list and view tags with the count of things that have them', function () {
    actingAsAdmin();

    $tools = Tag::factory()->website()->create(['name' => 'tools']);
    $unused = Tag::factory()->website()->create(['name' => 'unused']);
    Website::factory()->count(2)->create()->each(fn (Website $website) => $website->tags()->attach($tools));

    getJson('/api/v1/tags?sort=name')
        ->assertOk()
        ->assertJsonPath('data', [
            ['id' => $tools->id, 'name' => 'tools', 'icon' => null, 'taggables_count' => 2],
            ['id' => $unused->id, 'name' => 'unused', 'icon' => null, 'taggables_count' => 0],
        ]);

    getJson("/api/v1/tags/{$tools->id}")
        ->assertOk()
        ->assertJsonPath('name', 'tools')
        ->assertJsonPath('taggables_count', 2);
});

test('link tags count their links', function () {
    actingAsAdmin();

    $trailer = Tag::factory()->showEntryLink()->create(['name' => 'Trailer']);
    ShowEntryLink::factory()->count(2)->create()->each(fn (ShowEntryLink $link) => $link->tags()->attach($trailer));

    getJson("/api/v1/tags/{$trailer->id}")->assertOk()->assertJsonPath('taggables_count', 2);
});

test('show tags count their shows', function () {
    actingAsAdmin();

    $drama = Tag::factory()->show()->create(['name' => 'Drama']);
    Show::factory()->count(2)->create()->each(fn (Show $show) => $show->tags()->attach($drama));

    getJson("/api/v1/tags/{$drama->id}")->assertOk()->assertJsonPath('taggables_count', 2);
});

test('tags can be filtered by type', function () {
    actingAsAdmin();

    $website = Tag::factory()->website()->create(['name' => 'tools']);
    $link = Tag::factory()->showEntryLink()->create(['name' => 'Trailer']);
    $category = Tag::factory()->show()->create(['name' => 'Drama']);

    getJson('/api/v1/tags?filter[type]=website')->assertOk()->assertJsonPath('data.*.id', [$website->id]);
    getJson('/api/v1/tags?filter[type]=show_entry_link')->assertOk()->assertJsonPath('data.*.id', [$link->id]);
    getJson('/api/v1/tags?filter[type]=show')->assertOk()->assertJsonPath('data.*.id', [$category->id]);
    getJson('/api/v1/tags?sort=id')->assertOk()->assertJsonPath('data.*.id', [$website->id, $link->id, $category->id]);
});

test('tags can be filtered by name and sorted', function () {
    actingAsAdmin();

    $subtitles = Tag::factory()->create(['name' => 'subtitles']);
    Tag::factory()->create(['name' => 'tools']);
    $anime = Tag::factory()->create(['name' => 'anime subs']);

    getJson('/api/v1/tags?filter[name]=like:sub&sort=name')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$anime->id, $subtitles->id]);

    getJson('/api/v1/tags?sort=-name')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['tools', 'subtitles', 'anime subs']);
});

test('tags can be searched by every word of the name ignoring case', function () {
    actingAsAdmin();

    $docs = Tag::factory()->create(['name' => 'Docs']);
    $apiDocs = Tag::factory()->create(['name' => 'API docs']);
    Tag::factory()->create(['name' => 'tools']);
    $percent = Tag::factory()->create(['name' => '100% free']);
    Tag::factory()->create(['name' => '1000 free']);
    $underscore = Tag::factory()->create(['name' => 'snake_case']);
    Tag::factory()->create(['name' => 'snakeXcase']);

    getJson('/api/v1/tags?filter[search]=doc&sort=id')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$docs->id, $apiDocs->id]);

    getJson('/api/v1/tags?filter[search]='.urlencode(' DOCS  api '))
        ->assertOk()
        ->assertJsonPath('data.*.id', [$apiDocs->id]);

    getJson('/api/v1/tags?filter[search]='.urlencode('100%'))
        ->assertOk()
        ->assertJsonPath('data.*.id', [$percent->id]);

    getJson('/api/v1/tags?filter[search]=snake_case')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$underscore->id]);

    getJson('/api/v1/tags?filter[search]=%20')
        ->assertOk()
        ->assertJsonCount(7, 'data');
});

test('an admin can create a tag of a type', function () {
    actingAsAdmin();

    postJson('/api/v1/tags', ['type' => 'show_entry_link', 'name' => 'Trailer'])
        ->assertCreated()
        ->assertJsonPath('name', 'Trailer')
        ->assertJsonPath('taggables_count', 0);

    assertDatabaseHas('tags', ['type' => 'show_entry_link', 'name' => 'Trailer']);
});

test('an admin can give a tag of any type an icon, and change or clear it', function (string $type) {
    actingAsAdmin();

    $id = postJson('/api/v1/tags', ['type' => $type, 'name' => 'Drama', 'icon' => 'mdi-drama-masks'])
        ->assertCreated()
        ->assertJsonPath('icon', 'mdi-drama-masks')
        ->json('id');

    patchJson("/api/v1/tags/{$id}", ['icon' => 'mdi-heart'])->assertOk()->assertJsonPath('icon', 'mdi-heart')->assertJsonPath('name', 'Drama');
    patchJson("/api/v1/tags/{$id}", ['name' => 'Dramas'])->assertOk()->assertJsonPath('icon', 'mdi-heart');
    patchJson("/api/v1/tags/{$id}", ['icon' => null])->assertOk()->assertJsonPath('icon', null);
})->with(['website', 'show_entry_link', 'show']);

test('an admin can rename a tag, but not change its type', function () {
    actingAsAdmin();

    $tag = Tag::factory()->website()->create(['name' => 'tools']);

    patchJson("/api/v1/tags/{$tag->id}", ['name' => 'Tools', 'type' => 'show_entry_link'])
        ->assertOk()
        ->assertJsonPath('id', $tag->id)
        ->assertJsonPath('name', 'Tools');

    assertDatabaseHas('tags', ['id' => $tag->id, 'type' => 'website', 'name' => 'Tools']);
});

test('deleting a category takes it off its shows, which stay, and deletes its home section', function () {
    actingAsAdmin();

    $drama = Tag::factory()->show()->create();
    $show = Show::factory()->create();
    $show->tags()->attach($drama);
    $section = ShowSection::factory()->create(['tag_id' => $drama->id]);

    deleteJson("/api/v1/tags/{$drama->id}")->assertNoContent();

    assertDatabaseMissing('taggables', ['tag_id' => $drama->id]);
    assertDatabaseMissing('show_sections', ['id' => $section->id]);
    assertDatabaseHas('shows', ['id' => $show->id]);
});

test('deleting a tag takes it off websites and links, which stay', function () {
    actingAsAdmin();

    $tag = Tag::factory()->website()->create();
    $website = Website::factory()->create();
    $website->tags()->attach($tag);
    $linkTag = Tag::factory()->showEntryLink()->create();
    $link = ShowEntryLink::factory()->create();
    $link->tags()->attach($linkTag);

    deleteJson("/api/v1/tags/{$tag->id}")->assertNoContent();
    deleteJson("/api/v1/tags/{$linkTag->id}")->assertNoContent();

    assertDatabaseMissing('tags', ['id' => $tag->id]);
    assertDatabaseMissing('taggables', ['tag_id' => $tag->id]);
    assertDatabaseMissing('taggables', ['tag_id' => $linkTag->id]);
    assertDatabaseHas('websites', ['id' => $website->id]);
    assertDatabaseHas('show_entry_links', ['id' => $link->id]);
});

test('merging a category moves its shows and home section to the other one, and deletes it', function () {
    actingAsAdmin();

    $typo = Tag::factory()->show()->create(['name' => 'Dramma']);
    $drama = Tag::factory()->show()->create(['name' => 'Drama']);
    [$typoShow, $bothShow] = Show::factory()->count(2)->create();
    $typoShow->tags()->attach($typo);
    $bothShow->tags()->attach([$typo->id, $drama->id]);
    $section = ShowSection::factory()->create(['tag_id' => $typo->id]);

    postJson("/api/v1/tags/{$typo->id}/merge", ['into_tag_id' => $drama->id])
        ->assertOk()
        ->assertJsonPath('id', $drama->id)
        ->assertJsonPath('taggables_count', 2);

    assertDatabaseMissing('tags', ['id' => $typo->id]);
    assertDatabaseMissing('taggables', ['tag_id' => $typo->id]);
    assertDatabaseHas('show_sections', ['id' => $section->id, 'tag_id' => $drama->id]);
    expect($typoShow->tags()->pluck('tags.id')->all())->toBe([$drama->id])
        ->and($bothShow->tags()->pluck('tags.id')->all())->toBe([$drama->id]);
});

test('merging into a category with a home section deletes the merged one\'s section', function () {
    actingAsAdmin();

    $typo = Tag::factory()->show()->create();
    $drama = Tag::factory()->show()->create();
    $typoSection = ShowSection::factory()->create(['tag_id' => $typo->id]);
    $dramaSection = ShowSection::factory()->create(['tag_id' => $drama->id]);

    postJson("/api/v1/tags/{$typo->id}/merge", ['into_tag_id' => $drama->id])->assertOk();

    assertDatabaseMissing('show_sections', ['id' => $typoSection->id]);
    assertDatabaseHas('show_sections', ['id' => $dramaSection->id, 'tag_id' => $drama->id]);
});

test('a tag merges only into another existing tag of its type', function (Closure $intoId) {
    actingAsAdmin();

    $tag = Tag::factory()->website()->create();

    postJson("/api/v1/tags/{$tag->id}/merge", ['into_tag_id' => $intoId($tag)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('into_tag_id');

    assertDatabaseHas('tags', ['id' => $tag->id]);
})->with([
    'none' => [fn () => fn (Tag $tag) => null],
    'itself' => [fn () => fn (Tag $tag) => $tag->id],
    'unknown' => [fn () => fn (Tag $tag) => $tag->id + 100],
    'another type' => [fn () => fn (Tag $tag) => Tag::factory()->show()->create()->id],
]);

test('a tag needs a known type', function (array $payload) {
    actingAsAdmin();

    postJson('/api/v1/tags', $payload)->assertUnprocessable()->assertJsonValidationErrors(['type']);
})->with([
    'no type' => [['name' => 'tools']],
    'unknown type' => [['type' => 'movie', 'name' => 'tools']],
    'a list as type' => [['type' => ['show'], 'name' => 'tools']],
]);

test('tag names are unique per type ignoring case', function () {
    actingAsAdmin();

    Tag::factory()->website()->create(['name' => 'Tools']);
    $other = Tag::factory()->website()->create(['name' => 'anime']);
    $link = Tag::factory()->showEntryLink()->create(['name' => 'Trailer']);

    postJson('/api/v1/tags', ['type' => 'website'])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    postJson('/api/v1/tags', ['type' => 'website', 'name' => ['tools']])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    postJson('/api/v1/tags', ['type' => 'website', 'name' => 'tools'])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    patchJson("/api/v1/tags/{$other->id}", ['name' => 'TOOLS'])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    // Each type has its own names
    postJson('/api/v1/tags', ['type' => 'show_entry_link', 'name' => 'tools'])->assertCreated();
    patchJson("/api/v1/tags/{$link->id}", ['name' => 'ANIME'])->assertOk();
});
