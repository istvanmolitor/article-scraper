<?php

use App\Models\Article;
use App\Models\Domain;
use App\Models\Link;
use App\Models\User;

test('guests are redirected to login', function () {
    $this->get(route('articles.index'))->assertRedirect(route('login'));
});

test('articles index page is displayed', function () {
    $user = User::factory()->create();
    Article::factory()->count(3)->create();

    $this->actingAs($user)
        ->get(route('articles.index'))
        ->assertOk();
});

test('articles can be searched by title', function () {
    $user = User::factory()->create();
    Article::factory()->create(['title' => 'Elon Musk a Marsra megy']);
    Article::factory()->create(['title' => 'Budapesti hírek']);

    $response = $this->actingAs($user)
        ->get(route('articles.index', ['search' => 'Mars']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('articles.data', 1)
        ->where('articles.data.0.title', 'Elon Musk a Marsra megy'));
});

test('articles can be sorted by title', function () {
    $user = User::factory()->create();
    Article::factory()->create(['title' => 'Zebra cikk']);
    Article::factory()->create(['title' => 'Alma cikk']);

    $response = $this->actingAs($user)
        ->get(route('articles.index', ['sort' => 'title', 'direction' => 'asc']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('articles.data.0.title', 'Alma cikk')
        ->where('articles.data.1.title', 'Zebra cikk'));
});

test('articles index paginates results', function () {
    $user = User::factory()->create();
    Article::factory()->count(25)->create();

    $response = $this->actingAs($user)->get(route('articles.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('articles.data', 20)
        ->where('articles.last_page', 2));
});

test('article show page displays its details', function () {
    $user = User::factory()->create();
    $domain = Domain::factory()->create();
    $link = Link::factory()->for($domain)->create();
    $article = Article::factory()->for($link)->create();

    $this->actingAs($user)
        ->get(route('articles.show', $article))
        ->assertOk();
});
