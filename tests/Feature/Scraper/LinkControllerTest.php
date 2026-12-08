<?php

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Domain;
use App\Models\Link;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('guests are redirected to login', function () {
    $this->get(route('links.index'))->assertRedirect(route('login'));
});

test('links index page is displayed', function () {
    $user = User::factory()->create();
    Link::factory()->count(3)->create();

    $this->actingAs($user)
        ->get(route('links.index'))
        ->assertOk();
});

test('link show page displays its lineage', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create();
    $parent = Link::factory()->for($domain)->sitemap()->create();
    $child = Link::factory()->for($domain)->create(['parent_link_id' => $parent->id]);

    $this->actingAs($user)
        ->get(route('links.show', $parent))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('links.show', $child))
        ->assertOk();
});

test('downloading a link fetches its url and saves the article html', function () {
    Storage::fake('articles');

    $user = User::factory()->create();
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
    ]);

    Http::fake([
        'https://example.hu/cikk' => Http::response('<html><body>ok</body></html>', 200),
    ]);

    $this->actingAs($user)
        ->post(route('links.download', $link))
        ->assertRedirect();

    $link->refresh();

    expect($link->status)->toBe(LinkStatus::Downloaded)
        ->and($link->html_path)->not->toBeNull();

    Storage::disk('articles')->assertExists($link->html_path);
});

test('downloading a link records the error on a failed fetch', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
    ]);

    Http::fake([
        'https://example.hu/cikk' => Http::response('Server Error', 500),
    ]);

    $this->actingAs($user)
        ->post(route('links.download', $link))
        ->assertRedirect();

    $link->refresh();

    expect($link->status)->toBe(LinkStatus::Pending)
        ->and($link->attempts)->toBe(1)
        ->and($link->error)->not->toBeNull();
});

test('deleting a link also deletes its stored html file', function () {
    Storage::fake('articles');

    $user = User::factory()->create();
    $domain = Domain::factory()->create();

    Storage::disk('articles')->put('telex.hu/ab/cd/abcd.html', '<html></html>');

    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'html_path' => 'telex.hu/ab/cd/abcd.html',
    ]);

    $this->actingAs($user)
        ->delete(route('links.destroy', $link))
        ->assertRedirect(route('links.index'));

    $this->assertDatabaseMissing('links', ['id' => $link->id]);
    Storage::disk('articles')->assertMissing('telex.hu/ab/cd/abcd.html');
});
