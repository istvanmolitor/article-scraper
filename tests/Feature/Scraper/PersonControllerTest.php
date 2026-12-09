<?php

use App\Models\Article;
use App\Models\Domain;
use App\Models\Link;
use App\Models\Person;
use App\Models\User;

test('guests are redirected to login', function () {
    $this->get(route('people.index'))->assertRedirect(route('login'));
});

test('people index page is displayed', function () {
    $user = User::factory()->create();
    Person::factory()->count(3)->create();

    $this->actingAs($user)
        ->get(route('people.index'))
        ->assertOk();
});

test('people can be searched by name', function () {
    $user = User::factory()->create();
    Person::factory()->create(['name' => 'Orbán Viktor']);
    Person::factory()->create(['name' => 'Magyar Péter']);

    $response = $this->actingAs($user)
        ->get(route('people.index', ['search' => 'Orbán']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('people.data', 1)
        ->where('people.data.0.name', 'Orbán Viktor'));
});

test('people can be sorted by name', function () {
    $user = User::factory()->create();
    Person::factory()->create(['name' => 'Zebra Zoltán']);
    Person::factory()->create(['name' => 'Alma Anna']);

    $response = $this->actingAs($user)
        ->get(route('people.index', ['sort' => 'name', 'direction' => 'asc']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('people.data.0.name', 'Alma Anna')
        ->where('people.data.1.name', 'Zebra Zoltán'));
});

test('people index paginates results', function () {
    $user = User::factory()->create();
    Person::factory()->count(25)->create();

    $response = $this->actingAs($user)->get(route('people.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('people.data', 20)
        ->where('people.last_page', 2));
});

test('person show page displays the articles mentioning them in reverse chronological order', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create();
    $person = Person::factory()->create();

    $older = Article::factory()->for(Link::factory()->for($domain))->create(['published_at' => now()->subDay()]);
    $newer = Article::factory()->for(Link::factory()->for($domain))->create(['published_at' => now()]);

    $person->articles()->attach([$older->id, $newer->id]);

    $response = $this->actingAs($user)->get(route('people.show', $person));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('articles.data.0.id', $newer->id)
        ->where('articles.data.1.id', $older->id));
});

test('person show page paginates articles', function () {
    $user = User::factory()->create();
    $person = Person::factory()->create();
    $articles = Article::factory()->count(15)->create();

    $person->articles()->attach($articles->pluck('id'));

    $response = $this->actingAs($user)->get(route('people.show', $person));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('articles.data', 10)
        ->where('articles.last_page', 2));
});
