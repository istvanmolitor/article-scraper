<?php

use App\Models\Article;
use App\Models\ArticleImage;
use App\Models\Face;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('guests are redirected to login', function () {
    $this->get(route('faces.index'))->assertRedirect(route('login'));
});

test('faces index page is displayed', function () {
    $user = User::factory()->create();
    $image = ArticleImage::factory()->for(Article::factory())->create();
    Face::factory()->for($image)->count(3)->create();

    $this->actingAs($user)
        ->get(route('faces.index'))
        ->assertOk();
});

test('faces index paginates results', function () {
    $user = User::factory()->create();
    $image = ArticleImage::factory()->for(Article::factory())->create();
    Face::factory()->for($image)->count(30)->create();

    $response = $this->actingAs($user)->get(route('faces.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('faces.data', 24)
        ->where('faces.last_page', 2));
});

test('faces index orders by created_at descending by default', function () {
    $user = User::factory()->create();
    $image = ArticleImage::factory()->for(Article::factory())->create();
    $older = Face::factory()->for($image)->create(['created_at' => now()->subDay()]);
    $newer = Face::factory()->for($image)->create(['created_at' => now()]);

    $response = $this->actingAs($user)->get(route('faces.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('faces.data.0.id', $newer->id)
        ->where('faces.data.1.id', $older->id));
});

test('a face image is streamed from the faces disk', function () {
    Storage::fake('faces');

    $user = User::factory()->create();
    $image = ArticleImage::factory()->for(Article::factory())->create();
    $face = Face::factory()->for($image)->create(['path' => 'telex.hu/ab/cd/abcd-0.jpg']);

    Storage::disk('faces')->put($face->path, 'fake-face-bytes');

    $response = $this->actingAs($user)->get(route('faces.image', $face));

    $response->assertOk();
    expect($response->streamedContent())->toBe('fake-face-bytes');
});
