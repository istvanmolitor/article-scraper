<?php

use App\Models\Article;
use Illuminate\Support\Facades\Http;

test('analyzes a hungarian article and stores the nlp results', function () {
    $article = Article::factory()->create(['title' => 'Cikk cím', 'content' => 'Tartalom.']);

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response([
        'language' => 'hu',
        'language_confidence' => 0.97,
        'analysis' => [
            'entities' => [['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1]],
            'keywords' => [['lemma' => 'kormány', 'count' => 2]],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ])]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 10])->assertSuccessful();

    $article->refresh();

    expect($article->language)->toBe('hu')
        ->and($article->analyzed_at)->not->toBeNull()
        ->and($article->nlp_analysis['keywords'][0])->toMatchArray(['lemma' => 'kormány', 'count' => 2]);
});

test('marks a non-hungarian article language without storing analysis', function () {
    $article = Article::factory()->create();

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response([
        'language' => 'en',
        'language_confidence' => 0.89,
        'analysis' => null,
    ])]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 10])->assertSuccessful();

    $article->refresh();

    expect($article->language)->toBe('en')
        ->and($article->analyzed_at)->not->toBeNull()
        ->and($article->nlp_analysis)->toBeNull();
});

test('leaves analyzed_at null when the nlp service is unreachable', function () {
    $article = Article::factory()->create();

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response(['error' => 'boom'], 500)]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 10])->assertSuccessful();

    expect($article->refresh()->analyzed_at)->toBeNull();
});

test('does not reprocess an article that was already analyzed', function () {
    $article = Article::factory()->create(['analyzed_at' => now()]);

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response(['language' => 'hu', 'language_confidence' => 0.9, 'analysis' => null])]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 10])->assertSuccessful();

    Http::assertNothingSent();
    expect($article->refresh()->language)->toBeNull();
});

test('--all reprocesses articles that were already analyzed', function () {
    $article = Article::factory()->create(['analyzed_at' => now()->subDay(), 'language' => 'en']);

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response(['language' => 'hu', 'language_confidence' => 0.95, 'analysis' => null])]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 10, '--all' => true])->assertSuccessful();

    expect($article->refresh()->language)->toBe('hu');
});

test('--since reprocesses articles updated on or after the given date, already analyzed or not', function () {
    $old = Article::factory()->create(['analyzed_at' => now(), 'language' => 'hu', 'updated_at' => '2026-01-01 00:00:00']);
    $new = Article::factory()->create(['analyzed_at' => now(), 'language' => 'hu', 'updated_at' => '2026-02-01 00:00:00']);

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response(['language' => 'en', 'language_confidence' => 0.9, 'analysis' => null])]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 10, '--since' => '2026-01-15'])->assertSuccessful();

    expect($old->refresh()->language)->toBe('hu')
        ->and($new->refresh()->language)->toBe('en');
});

test('fails with an invalid --since value', function () {
    $this->artisan('scraper:analyze-articles', ['--since' => 'nem-egy-datum'])->assertFailed();
});

test('limit caps how many articles are analyzed in one run', function () {
    Article::factory()->count(3)->create();

    Http::fake(['http://nlp:8001/v1/analyze' => Http::response(['language' => 'hu', 'language_confidence' => 0.9, 'analysis' => null])]);

    $this->artisan('scraper:analyze-articles', ['--limit' => 2])->assertSuccessful();

    expect(Article::whereNull('analyzed_at')->count())->toBe(1);
});
