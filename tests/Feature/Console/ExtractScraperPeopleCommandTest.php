<?php

use App\Models\Article;
use App\Models\Person;

test('extracts people from the nlp analysis entities and links them to the article', function () {
    $article = Article::factory()->create([
        'analyzed_at' => now(),
        'nlp_analysis' => [
            'entities' => [
                ['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 2],
                ['text' => 'Budapest', 'label' => 'LOC', 'count' => 1],
                ['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 2],
            ],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10])->assertSuccessful();

    expect(Person::query()->count())->toBe(1);

    $person = Person::query()->first();

    expect($person->name)->toBe('Orbán Viktor')
        ->and($article->refresh()->people->pluck('id'))->toEqual(collect([$person->id]))
        ->and($article->people_extracted_at)->not->toBeNull();
});

test('reuses an existing person instead of creating a duplicate', function () {
    $existing = Person::factory()->create(['name' => 'Orbán Viktor']);

    $article = Article::factory()->create([
        'analyzed_at' => now(),
        'nlp_analysis' => [
            'entities' => [['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1]],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10])->assertSuccessful();

    expect(Person::query()->count())->toBe(1)
        ->and($article->refresh()->people->first()->id)->toBe($existing->id);
});

test('ignores person entities whose name is only a single word', function () {
    $article = Article::factory()->create([
        'analyzed_at' => now(),
        'nlp_analysis' => [
            'entities' => [
                ['text' => 'Orbán', 'label' => 'PER', 'count' => 1],
                ['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1],
            ],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10])->assertSuccessful();

    expect(Person::query()->count())->toBe(1)
        ->and($article->refresh()->people->first()->name)->toBe('Orbán Viktor');
});

test('marks people_extracted_at even when no person entities are found', function () {
    $article = Article::factory()->create([
        'analyzed_at' => now(),
        'nlp_analysis' => [
            'entities' => [['text' => 'Budapest', 'label' => 'LOC', 'count' => 1]],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10])->assertSuccessful();

    expect($article->refresh()->people_extracted_at)->not->toBeNull()
        ->and(Person::query()->count())->toBe(0);
});

test('ignores articles without an nlp analysis', function () {
    Article::factory()->create(['nlp_analysis' => null]);

    $this->artisan('scraper:extract-people', ['--limit' => 10])->assertSuccessful();

    expect(Person::query()->count())->toBe(0);
});

test('does not reprocess an article whose people were already extracted', function () {
    Article::factory()->create([
        'analyzed_at' => now(),
        'people_extracted_at' => now(),
        'nlp_analysis' => [
            'entities' => [['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1]],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10])->assertSuccessful();

    expect(Person::query()->count())->toBe(0);
});

test('--all reprocesses articles that were already extracted', function () {
    $article = Article::factory()->create([
        'analyzed_at' => now(),
        'people_extracted_at' => now()->subDay(),
        'nlp_analysis' => [
            'entities' => [['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1]],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10, '--all' => true])->assertSuccessful();

    expect($article->refresh()->people)->toHaveCount(1);
});

test('--since reprocesses articles analyzed on or after the given date, already extracted or not', function () {
    $entities = [
        'entities' => [['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1]],
        'keywords' => [],
        'model' => 'hu_core_news_lg',
        'pipeline_version' => '1.0',
    ];

    $old = Article::factory()->create([
        'analyzed_at' => '2026-01-01 00:00:00',
        'people_extracted_at' => now(),
        'nlp_analysis' => $entities,
    ]);
    $new = Article::factory()->create([
        'analyzed_at' => '2026-02-01 00:00:00',
        'people_extracted_at' => now(),
        'nlp_analysis' => $entities,
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 10, '--since' => '2026-01-15'])->assertSuccessful();

    expect($old->refresh()->people)->toHaveCount(0)
        ->and($new->refresh()->people)->toHaveCount(1);
});

test('fails with an invalid --since value', function () {
    $this->artisan('scraper:extract-people', ['--since' => 'nem-egy-datum'])->assertFailed();
});

test('limit caps how many articles are processed in one run', function () {
    Article::factory()->count(3)->create([
        'analyzed_at' => now(),
        'nlp_analysis' => [
            'entities' => [['text' => 'Orbán Viktor', 'label' => 'PER', 'count' => 1]],
            'keywords' => [],
            'model' => 'hu_core_news_lg',
            'pipeline_version' => '1.0',
        ],
    ]);

    $this->artisan('scraper:extract-people', ['--limit' => 2])->assertSuccessful();

    expect(Article::whereNull('people_extracted_at')->count())->toBe(1);
});
