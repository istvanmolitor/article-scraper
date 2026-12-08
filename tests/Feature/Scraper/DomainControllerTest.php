<?php

use App\Enums\LinkType;
use App\Models\Domain;
use App\Models\Link;
use App\Models\User;

test('guests are redirected to login', function () {
    $this->get(route('domains.index'))->assertRedirect(route('login'));
});

test('domains index page is displayed', function () {
    $user = User::factory()->create();
    Domain::factory()->count(3)->create();

    $this->actingAs($user)
        ->get(route('domains.index'))
        ->assertOk();
});

test('a domain can be created', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('domains.store'), [
        'name' => 'Telex',
        'base_url' => 'https://telex.hu',
        'is_active' => true,
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('domains.index'));

    $domain = Domain::firstWhere('base_url', 'https://telex.hu');

    expect($domain)->not->toBeNull()
        ->and($domain->host)->toBe('telex.hu');
});

test('a robots.txt link is seeded when fetch_robots_txt is enabled on create', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('domains.store'), [
        'name' => 'Telex',
        'base_url' => 'https://telex.hu',
        'is_active' => true,
        'fetch_robots_txt' => true,
    ])->assertSessionHasNoErrors();

    $domain = Domain::firstWhere('base_url', 'https://telex.hu');

    $this->assertDatabaseHas('links', [
        'domain_id' => $domain->id,
        'type' => LinkType::RobotsTxt->value,
        'url' => 'https://telex.hu/robots.txt',
    ]);
});

test('no robots.txt link is seeded when fetch_robots_txt is disabled on create', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('domains.store'), [
        'name' => 'Telex',
        'base_url' => 'https://telex.hu',
        'is_active' => true,
        'fetch_robots_txt' => false,
    ])->assertSessionHasNoErrors();

    $domain = Domain::firstWhere('base_url', 'https://telex.hu');

    $this->assertDatabaseMissing('links', ['domain_id' => $domain->id]);
});

test('enabling fetch_robots_txt on update seeds the robots.txt link', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create(['fetch_robots_txt' => false]);

    $this->actingAs($user)->patch(route('domains.update', $domain), [
        'name' => $domain->name,
        'base_url' => $domain->base_url,
        'is_active' => true,
        'fetch_robots_txt' => true,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('links', [
        'domain_id' => $domain->id,
        'type' => LinkType::RobotsTxt->value,
        'url' => rtrim($domain->base_url, '/').'/robots.txt',
    ]);
});

test('base_url must be unique', function () {
    $user = User::factory()->create();
    Domain::factory()->create(['base_url' => 'https://telex.hu']);

    $response = $this->actingAs($user)
        ->from(route('domains.create'))
        ->post(route('domains.store'), [
            'name' => 'Telex',
            'base_url' => 'https://telex.hu',
        ]);

    $response->assertSessionHasErrors('base_url')->assertRedirect(route('domains.create'));
});

test('base_url must be a valid url', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('domains.create'))
        ->post(route('domains.store'), [
            'name' => 'Telex',
            'base_url' => 'not-a-url',
        ]);

    $response->assertSessionHasErrors('base_url')->assertRedirect(route('domains.create'));
});

test('a domain can be updated', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create(['name' => 'Old name']);

    $response = $this->actingAs($user)->patch(route('domains.update', $domain), [
        'name' => 'New name',
        'base_url' => $domain->base_url,
        'is_active' => false,
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('domains.index'));

    expect($domain->refresh()->name)->toBe('New name')
        ->and($domain->is_active)->toBeFalse();
});

test('deleting a domain cascades its links', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create();
    $link = Link::factory()->for($domain)->create();

    $this->actingAs($user)->delete(route('domains.destroy', $domain))
        ->assertRedirect(route('domains.index'));

    $this->assertDatabaseMissing('domains', ['id' => $domain->id]);
    $this->assertDatabaseMissing('links', ['id' => $link->id]);
});
