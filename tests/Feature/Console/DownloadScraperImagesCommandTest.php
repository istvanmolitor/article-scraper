<?php

use App\Models\Article;
use App\Models\ArticleImage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('downloads an image, stores it, and saves detected faces', function () {
    Storage::fake('images');
    Storage::fake('faces');

    $article = Article::factory()->create();
    $image = ArticleImage::factory()->for($article)->create(['url' => 'https://example.com/photo.jpg']);

    Http::fake([
        'https://example.com/photo.jpg' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        'http://nlp:8001/v1/detect-faces' => Http::response([
            'has_face' => true,
            'faces' => [['image_base64' => base64_encode('face-bytes')]],
        ]),
    ]);

    $this->artisan('scraper:download-images', ['--limit' => 10])->assertSuccessful();

    $image->refresh();

    expect($image->path)->not->toBeNull()
        ->and($image->has_face)->toBeTrue()
        ->and($image->faces)->toHaveCount(1);

    Storage::disk('images')->assertExists($image->path);
    Storage::disk('faces')->assertExists($image->faces->first()->path);
});

test('marks an image without faces and stores no face rows', function () {
    Storage::fake('images');
    Storage::fake('faces');

    $article = Article::factory()->create();
    $image = ArticleImage::factory()->for($article)->create(['url' => 'https://example.com/photo.jpg']);

    Http::fake([
        'https://example.com/photo.jpg' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        'http://nlp:8001/v1/detect-faces' => Http::response(['has_face' => false, 'faces' => []]),
    ]);

    $this->artisan('scraper:download-images', ['--limit' => 10])->assertSuccessful();

    $image->refresh();

    expect($image->path)->not->toBeNull()
        ->and($image->has_face)->toBeFalse()
        ->and($image->faces)->toHaveCount(0);
});

test('leaves path null when the image download fails', function () {
    $article = Article::factory()->create();
    $image = ArticleImage::factory()->for($article)->create(['url' => 'https://example.com/missing.jpg']);

    Http::fake(['https://example.com/missing.jpg' => Http::response('', 404)]);

    $this->artisan('scraper:download-images', ['--limit' => 10])->assertSuccessful();

    expect($image->refresh()->path)->toBeNull();
});

test('stores the image but leaves has_face null when the face detection service is unreachable', function () {
    Storage::fake('images');

    $article = Article::factory()->create();
    $image = ArticleImage::factory()->for($article)->create(['url' => 'https://example.com/photo.jpg']);

    Http::fake([
        'https://example.com/photo.jpg' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        'http://nlp:8001/v1/detect-faces' => Http::response(['error' => 'boom'], 500),
    ]);

    $this->artisan('scraper:download-images', ['--limit' => 10])->assertSuccessful();

    $image->refresh();

    expect($image->path)->not->toBeNull()
        ->and($image->has_face)->toBeNull();
});

test('does not redownload an image that already has a path', function () {
    $article = Article::factory()->create();
    ArticleImage::factory()->for($article)->create(['url' => 'https://example.com/photo.jpg', 'path' => 'already/stored.jpg']);

    Http::fake(['https://example.com/photo.jpg' => Http::response('fake-image-bytes', 200)]);

    $this->artisan('scraper:download-images', ['--limit' => 10])->assertSuccessful();

    Http::assertNothingSent();
});

test('--all redownloads images that already have a path', function () {
    Storage::fake('images');

    $article = Article::factory()->create();
    $image = ArticleImage::factory()->for($article)->create(['url' => 'https://example.com/photo.jpg', 'path' => 'already/stored.jpg']);

    Http::fake([
        'https://example.com/photo.jpg' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        'http://nlp:8001/v1/detect-faces' => Http::response(['has_face' => false, 'faces' => []]),
    ]);

    $this->artisan('scraper:download-images', ['--limit' => 10, '--all' => true])->assertSuccessful();

    expect($image->refresh()->path)->not->toBe('already/stored.jpg');
});

test('fails with an invalid --since value', function () {
    $this->artisan('scraper:download-images', ['--since' => 'nem-egy-datum'])->assertFailed();
});
