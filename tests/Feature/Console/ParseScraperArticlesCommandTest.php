<?php

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Article;
use App\Models\ArticleImage;
use App\Models\Domain;
use App\Models\Link;
use Illuminate\Support\Facades\Storage;

test('parses a downloaded article html into the articles table', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'html_path' => 'example.hu/cikk.html',
    ]);

    Storage::fake('articles');
    Storage::disk('articles')->put($link->html_path, '<html><body><h1>Cikk cím</h1><p>Ez a cikk tartalma.</p></body></html>');

    $this->artisan('scraper:parse-articles', ['--limit' => 10])->assertSuccessful();

    $link->refresh();

    expect($link->parsed_at)->not->toBeNull();

    $this->assertDatabaseHas('articles', [
        'link_id' => $link->id,
        'title' => 'Cikk cím',
    ]);

    expect(Article::where('link_id', $link->id)->first()->content)->toContain('Ez a cikk tartalma.');
});

test('stores the content image urls found in the article html', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'html_path' => 'example.hu/cikk.html',
    ]);

    Storage::fake('articles');
    Storage::disk('articles')->put(
        $link->html_path,
        '<html><body><h1>Cím</h1><article><p>Tartalom.</p><img src="/kep1.jpg"><img src="/kep2.jpg"></article></body></html>',
    );

    $this->artisan('scraper:parse-articles', ['--limit' => 10])->assertSuccessful();

    $article = Article::where('link_id', $link->id)->first();

    expect($article->images)->toHaveCount(2)
        ->and($article->images->pluck('url')->all())->toBe([
            'https://example.hu/kep1.jpg',
            'https://example.hu/kep2.jpg',
        ]);
});

test('replaces stored images with the freshly parsed set when reprocessing', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'html_path' => 'example.hu/cikk.html',
        'parsed_at' => now()->subDay(),
    ]);
    $article = Article::factory()->for($link, 'link')->create(['title' => 'Cím']);
    ArticleImage::factory()->for($article)->create(['url' => 'https://example.hu/regi.jpg']);

    Storage::fake('articles');
    Storage::disk('articles')->put(
        $link->html_path,
        '<html><body><h1>Cím</h1><article><p>Tartalom.</p><img src="/uj.jpg"></article></body></html>',
    );

    $this->artisan('scraper:parse-articles', ['--limit' => 10, '--all' => true])->assertSuccessful();

    $images = $article->images()->get();

    expect($images)->toHaveCount(1)
        ->and($images->first()->url)->toBe('https://example.hu/uj.jpg');
});

test('marks a non-article page as parsed without creating an article', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/nem-cikk',
        'html_path' => 'example.hu/nem-cikk.html',
    ]);

    Storage::fake('articles');
    Storage::disk('articles')->put($link->html_path, '<html><body><p>Ez nem egy cikk.</p></body></html>');

    $this->artisan('scraper:parse-articles', ['--limit' => 10])->assertSuccessful();

    expect($link->refresh()->parsed_at)->not->toBeNull()
        ->and(Article::where('link_id', $link->id)->exists())->toBeFalse();
});

test('skips links without a stored html file but still marks them parsed', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/hianyzik',
        'html_path' => 'example.hu/hianyzik.html',
    ]);

    Storage::fake('articles');

    $this->artisan('scraper:parse-articles', ['--limit' => 10])->assertSuccessful();

    expect($link->refresh()->parsed_at)->not->toBeNull()
        ->and(Article::where('link_id', $link->id)->exists())->toBeFalse();
});

test('does not reprocess a link that was already parsed', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'html_path' => 'example.hu/cikk.html',
        'parsed_at' => now(),
    ]);

    Storage::fake('articles');
    Storage::disk('articles')->put($link->html_path, '<html><body><h1>Cikk cím</h1><p>Tartalom.</p></body></html>');

    $this->artisan('scraper:parse-articles', ['--limit' => 10])->assertSuccessful();

    expect(Article::where('link_id', $link->id)->exists())->toBeFalse();
});

test('ignores pending and sitemap links', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    Link::factory()->for($domain)->sitemap()->downloaded()->create(['url' => 'https://example.hu/sitemap.xml']);
    Link::factory()->for($domain)->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/meg-nincs-letoltve',
        'status' => LinkStatus::Pending,
    ]);

    $this->artisan('scraper:parse-articles', ['--limit' => 10])->assertSuccessful();

    expect(Article::count())->toBe(0);
});

test('--all reprocesses links that were already parsed', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'html_path' => 'example.hu/cikk.html',
        'parsed_at' => now()->subDay(),
    ]);

    Storage::fake('articles');
    Storage::disk('articles')->put($link->html_path, '<html><body><h1>Új cím</h1><p>Friss tartalom.</p></body></html>');

    $this->artisan('scraper:parse-articles', ['--limit' => 10, '--all' => true])->assertSuccessful();

    $this->assertDatabaseHas('articles', [
        'link_id' => $link->id,
        'title' => 'Új cím',
    ]);
});

test('--since reprocesses links downloaded on or after the given date, already parsed or not', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);

    $old = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/regi-cikk',
        'html_path' => 'example.hu/regi-cikk.html',
        'downloaded_at' => '2026-01-01 00:00:00',
        'parsed_at' => now(),
    ]);
    Article::factory()->for($old, 'link')->create(['title' => 'Régi cím']);

    $new = Link::factory()->for($domain)->downloaded()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/uj-cikk',
        'html_path' => 'example.hu/uj-cikk.html',
        'downloaded_at' => '2026-02-01 00:00:00',
        'parsed_at' => now(),
    ]);
    Article::factory()->for($new, 'link')->create(['title' => 'Régi cím (új cikk)']);

    Storage::fake('articles');
    Storage::disk('articles')->put($old->html_path, '<html><body><h1>Régi cím újraírva</h1><p>Tartalom.</p></body></html>');
    Storage::disk('articles')->put($new->html_path, '<html><body><h1>Új cím</h1><p>Tartalom.</p></body></html>');

    $this->artisan('scraper:parse-articles', ['--limit' => 10, '--since' => '2026-01-15'])->assertSuccessful();

    $this->assertDatabaseHas('articles', ['link_id' => $old->id, 'title' => 'Régi cím']);
    $this->assertDatabaseHas('articles', ['link_id' => $new->id, 'title' => 'Új cím']);
});

test('fails with an invalid --since value', function () {
    $this->artisan('scraper:parse-articles', ['--since' => 'nem-egy-datum'])->assertFailed();
});

test('limit caps how many links are parsed in one run', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);

    $links = Link::factory()->for($domain)->downloaded()->count(3)->create([
        'type' => LinkType::Article,
    ]);

    Storage::fake('articles');

    foreach ($links as $index => $link) {
        $path = "example.hu/cikk-{$index}.html";
        Storage::disk('articles')->put($path, '<html><body><h1>Cím '.$index.'</h1><p>Tartalom.</p></body></html>');
        $link->update(['html_path' => $path]);
    }

    $this->artisan('scraper:parse-articles', ['--limit' => 2])->assertSuccessful();

    expect(Article::count())->toBe(2)
        ->and(Link::whereNull('parsed_at')->count())->toBe(1);
});
