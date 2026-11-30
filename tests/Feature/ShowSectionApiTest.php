<?php

use App\Models\ShowSection\ShowSection;
use App\Models\Tag\Tag;
use App\Models\User\User;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

test('show section endpoints require authentication', function () {
    $section = ShowSection::factory()->create();

    getJson('/api/v1/show-sections')->assertUnauthorized();
    getJson("/api/v1/show-sections/{$section->id}")->assertUnauthorized();

    postJson('/api/v1/show-sections', [
        'tag_id' => $section->tag_id,
        'description' => 'Top picks',
        'sort_order' => 0,
    ])->assertUnauthorized();

    patchJson("/api/v1/show-sections/{$section->id}", [
        'description' => 'Updated',
    ])->assertUnauthorized();

    deleteJson("/api/v1/show-sections/{$section->id}")->assertUnauthorized();
});

test('authenticated non-admin users can read show sections but cannot write', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    withToken($token);

    $section = ShowSection::factory()->create([
        'sort_order' => 3,
    ]);

    getJson('/api/v1/show-sections')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $section->id);

    getJson("/api/v1/show-sections/{$section->id}")
        ->assertOk()
        ->assertJsonPath('id', $section->id);

    postJson('/api/v1/show-sections', [
        'tag_id' => Tag::factory()->show()->create()->id,
        'description' => 'Top picks',
        'sort_order' => 1,
    ])->assertForbidden();

    patchJson("/api/v1/show-sections/{$section->id}", [
        'description' => 'Updated',
    ])->assertForbidden();

    deleteJson("/api/v1/show-sections/{$section->id}")->assertForbidden();
});

test('show sections are listed in ascending sort order', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    withToken($token);

    $lastSection = ShowSection::factory()->create(['sort_order' => 20]);
    $firstSection = ShowSection::factory()->create(['sort_order' => 2]);
    $middleSection = ShowSection::factory()->create(['sort_order' => 10]);

    getJson('/api/v1/show-sections')
        ->assertOk()
        ->assertJsonPath('data.0.id', $firstSection->id)
        ->assertJsonPath('data.1.id', $middleSection->id)
        ->assertJsonPath('data.2.id', $lastSection->id);
});

test('an admin can create a show section', function () {
    actingAsAdmin();

    $category = Tag::factory()->show()->create(['name' => 'Drama']);

    postJson('/api/v1/show-sections', [
        'tag_id' => $category->id,
        'description' => 'Best drama picks right now.',
        'sort_order' => 4,
    ])
        ->assertCreated()
        ->assertJsonPath('tag_id', $category->id)
        ->assertJsonPath('description', 'Best drama picks right now.')
        ->assertJsonPath('sort_order', 4)
        ->assertJsonPath('tag.id', $category->id)
        ->assertJsonPath('tag.name', 'Drama');

    assertDatabaseHas('show_sections', [
        'tag_id' => $category->id,
        'description' => 'Best drama picks right now.',
        'sort_order' => 4,
    ]);
});

test('an admin can update a show section including sort order', function () {
    actingAsAdmin();

    $section = ShowSection::factory()->create([
        'description' => 'Original description',
        'sort_order' => 12,
    ]);

    patchJson("/api/v1/show-sections/{$section->id}", [
        'description' => 'Updated description',
        'sort_order' => 1,
    ])
        ->assertOk()
        ->assertJsonPath('id', $section->id)
        ->assertJsonPath('description', 'Updated description')
        ->assertJsonPath('sort_order', 1);

    assertDatabaseHas('show_sections', [
        'id' => $section->id,
        'description' => 'Updated description',
        'sort_order' => 1,
    ]);
});

test('an admin can delete a show section', function () {
    actingAsAdmin();

    $section = ShowSection::factory()->create();

    deleteJson("/api/v1/show-sections/{$section->id}")
        ->assertNoContent();

    assertDatabaseMissing('show_sections', [
        'id' => $section->id,
    ]);
});

test('a show section takes only a show tag', function () {
    actingAsAdmin();

    postJson('/api/v1/show-sections', [
        'tag_id' => Tag::factory()->website()->create()->id,
        'sort_order' => 0,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tag_id']);
});

test('store show section validates required fields and category uniqueness', function () {
    actingAsAdmin();

    $category = Tag::factory()->show()->create();
    ShowSection::factory()->create([
        'tag_id' => $category->id,
    ]);

    postJson('/api/v1/show-sections', [
        'tag_id' => $category->id,
        'sort_order' => -1,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tag_id', 'sort_order']);

    postJson('/api/v1/show-sections', [
        'description' => 'Missing required fields',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tag_id', 'sort_order']);
});
