<?php

use App\Services\Scraper\ArticleParsing\GenericArticleParser;

test('extracts title, content and open graph metadata from an article page', function () {
    $html = <<<'HTML'
    <html>
    <head>
        <meta property="og:title" content="Cím az og tagből">
        <meta property="og:description" content="Rövid leírás.">
        <meta property="og:image" content="https://example.hu/kep.jpg">
        <meta property="article:published_time" content="2026-01-02T10:00:00+01:00">
        <meta name="author" content="Kiss Anna">
    </head>
    <body>
        <article>Ez a cikk tartalma.</article>
    </body>
    </html>
    HTML;

    $article = (new GenericArticleParser)->parse($html, 'https://example.hu/cikk');

    expect($article)->not->toBeNull()
        ->and($article->title)->toBe('Cím az og tagből')
        ->and($article->content)->toBe('Ez a cikk tartalma.')
        ->and($article->excerpt)->toBe('Rövid leírás.')
        ->and($article->author)->toBe('Kiss Anna')
        ->and($article->imageUrl)->toBe('https://example.hu/kep.jpg')
        ->and($article->publishedAt?->toDateString())->toBe('2026-01-02');
});

test('falls back to h1 and body when open graph tags are missing', function () {
    $html = '<html><body><h1>Cikk cím</h1><p>Ez a cikk tartalma.</p></body></html>';

    $article = (new GenericArticleParser)->parse($html, 'https://example.hu/cikk');

    expect($article)->not->toBeNull()
        ->and($article->title)->toBe('Cikk cím')
        ->and($article->content)->toContain('Ez a cikk tartalma.')
        ->and($article->excerpt)->toBeNull()
        ->and($article->publishedAt)->toBeNull();
});

test('returns null when the page has no title at all', function () {
    $html = '<html><body><p>Nincs cím ezen az oldalon.</p></body></html>';

    expect((new GenericArticleParser)->parse($html, 'https://example.hu/nem-cikk'))->toBeNull();
});

test('ignores an unparseable published_time value instead of failing', function () {
    $html = <<<'HTML'
    <html>
    <head><meta property="article:published_time" content="not-a-date"></head>
    <body><h1>Cím</h1><p>Tartalom.</p></body>
    </html>
    HTML;

    $article = (new GenericArticleParser)->parse($html, 'https://example.hu/cikk');

    expect($article)->not->toBeNull()
        ->and($article->publishedAt)->toBeNull();
});
